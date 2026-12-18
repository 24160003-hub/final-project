import 'package:flutter/material.dart';

import '../../core/api/api_client.dart';
import '../../core/models/business_document.dart';
import '../../core/services/authenticated_session_cleanup.dart';
import '../../core/services/business_document_picker.dart';
import '../../core/services/provider_auth_service.dart';
import '../../core/theme/app_text_styles.dart';
import '../station_owner/widgets/owner_widgets.dart';

class ProviderDocumentsScreen extends StatefulWidget {
  const ProviderDocumentsScreen({super.key, required this.subtype});
  final String subtype;

  @override
  State<ProviderDocumentsScreen> createState() =>
      _ProviderDocumentsScreenState();
}

class _ProviderDocumentsScreenState extends State<ProviderDocumentsScreen> {
  static const documentsRequired = <String, String>{
    'identity': 'الهوية الشخصية',
    'commercial_register': 'السجل التجاري',
    'activity_license': 'ترخيص مزاولة النشاط',
    'premises_proof': 'إثبات ملكية / إيجار الموقع',
  };

  bool _loading = true;
  String? _error;
  Map<String, dynamic> _verification = {};
  Map<String, Map<String, dynamic>> _documents = {};
  final Map<String, BusinessDocument> _selectedFiles = {};
  bool _saving = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() { _loading = true; _error = null; });
    try {
      final result = await ProviderAuthService.instance.fetchVerificationDocuments();
      final rows = result['documents'];
      if (!mounted) return;
      setState(() {
        _verification = result;
        _documents = rows is List
            ? {
                for (final row in rows.whereType<Map>())
                  '${row['type']}': Map<String, dynamic>.from(row),
              }
            : <String, Map<String, dynamic>>{};
        _loading = false;
      });
    } on ApiException catch (error) {
      if (mounted) setState(() { _error = error.message; _loading = false; });
    } catch (_) {
      if (mounted) setState(() { _error = 'تعذر تحميل وثائق الحساب من الخادم.'; _loading = false; });
    }
  }

  String get _reviewStatus => switch (_verification['request_status']) {
        'approved' => 'معتمد من الإدارة',
        'rejected' => 'مرفوض من الإدارة',
        'pending' => 'قيد مراجعة الإدارة',
        _ => 'حالة الطلب غير متاحة',
      };

  Future<void> _pick(String type) async {
    try {
      final file = await BusinessDocumentPicker.pick(
        folder: 'provider-verification',
        maxBytes: 2 * 1024 * 1024,
        persistCopy: false,
      );
      if (file != null && mounted) {
        setState(() => _selectedFiles[type] = file);
      }
    } on BusinessDocumentPickerException catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.message)));
      }
    } catch (_) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('تعذر اختيار المستند.')),
        );
      }
    }
  }

  Future<void> _saveReplacements() async {
    if (_selectedFiles.isEmpty || _saving) return;
    setState(() => _saving = true);
    try {
      final result = await ProviderAuthService.instance.replaceVerificationDocuments({
        for (final entry in _selectedFiles.entries)
          'documents[${entry.key}]': entry.value.path,
      });
      if (!mounted) return;
      final message = result['message']?.toString() ??
          'تم إرسال الوثائق الجديدة للمراجعة.';
      await showDialog<void>(
        context: context,
        barrierDismissible: false,
        builder: (dialogContext) => AlertDialog(
          title: const Text('تم إرسال الوثائق'),
          content: Text(message, textAlign: TextAlign.right),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(dialogContext),
              child: const Text('متابعة'),
            ),
          ],
        ),
      );
      if (!mounted) return;
      await AuthenticatedSessionCleanup.clear();
      if (!mounted) return;
      AuthenticatedSessionCleanup.returnToAccountSelection(context);
    } on ApiException catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.message)));
      }
    } catch (_) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('تعذر إرسال الوثائق. حاول مجدداً.')),
        );
      }
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        resizeToAvoidBottomInset: true,
        appBar: AppBar(
          automaticallyImplyLeading: false,
          centerTitle: true,
          title: const Text('الوثائق والمتطلبات'),
          actions: [OwnerBackAction(onPressed: () => Navigator.pop(context))],
        ),
        body: _loading
            ? const Center(child: CircularProgressIndicator())
            : _error != null
                ? Center(child: Column(mainAxisSize: MainAxisSize.min, children: [
                    Text(_error!, textAlign: TextAlign.center),
                    TextButton(onPressed: _load, child: const Text('إعادة المحاولة')),
                  ]))
                : RefreshIndicator(
                    onRefresh: _load,
                    child: ListView(
                      physics: const AlwaysScrollableScrollPhysics(),
                      padding: const EdgeInsets.fromLTRB(24, 16, 24, 24),
                      children: [
            Text('وثائق ${widget.subtype}',
                textAlign: TextAlign.right, style: AppTextStyles.h1),
            const SizedBox(height: 6),
            const Text(
              'هذه الوثائق محفوظة في حسابك على الخادم وتُستخدم لمراجعة الإدارة.',
              textAlign: TextAlign.right,
              style: AppTextStyles.body,
            ),
            const SizedBox(height: 16),
            AppCard(child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
              Text('حالة الطلب: $_reviewStatus', textAlign: TextAlign.right),
              const SizedBox(height: 6),
              Text(
                _verification['email_verified'] == true
                    ? 'البريد الإلكتروني: مؤكد'
                    : 'البريد الإلكتروني: غير مؤكد',
                textAlign: TextAlign.right,
              ),
              if ((_verification['rejection_reason'] as String?)?.isNotEmpty == true) ...[
                const SizedBox(height: 6),
                Text('سبب الرفض: ${_verification['rejection_reason']}', textAlign: TextAlign.right),
              ],
            ])),
            const SizedBox(height: 12),
            for (final entry in documentsRequired.entries) ...[
              AppCard(child: Row(children: [
                Expanded(child: Column(crossAxisAlignment: CrossAxisAlignment.end, children: [
                  Text(entry.value, textAlign: TextAlign.right, style: AppTextStyles.label),
                  Text(
                    _selectedFiles[entry.key]?.name ??
                        (_documents[entry.key]?['available'] == true
                            ? '${_documents[entry.key]?['name'] ?? 'مرفق'} · ${_documents[entry.key]?['submission_date'] ?? ''}'
                            : 'لا يوجد ملف محفوظ لهذا المستند'),
                    textAlign: TextAlign.right,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: AppTextStyles.caption,
                  ),
                ])),
                IconButton(
                  tooltip: 'اختيار بديل',
                  onPressed: _saving ? null : () => _pick(entry.key),
                  icon: const Icon(Icons.upload_file_outlined),
                ),
              ])),
              const SizedBox(height: 12),
            ],
            const Text(
              'عند إرسال أي بديل، ستُحفظ النسخة الجديدة ويبقى الملف السابق محفوظاً. يُعاد الطلب لمراجعة الإدارة ويتوقف الدخول حتى الموافقة.',
              textAlign: TextAlign.right,
              style: AppTextStyles.caption,
            ),
          ],
                    ),
                  ),
        bottomNavigationBar: _selectedFiles.isEmpty
            ? null
            : OwnerStickyAction(
                keyboardAware: true,
                child: OwnerButton(
                  label: _saving ? 'جارٍ إرسال الوثائق...' : 'إرسال البدائل للمراجعة',
                  onPressed: _saving ? null : _saveReplacements,
                ),
              ),
      );
}
