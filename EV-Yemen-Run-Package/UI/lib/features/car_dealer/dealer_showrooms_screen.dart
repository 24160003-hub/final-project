import 'package:flutter/material.dart';
import 'dart:typed_data';

import '../../core/api/api_client.dart';
import '../../core/models/business_document.dart';
import '../../core/services/business_document_picker.dart';
import '../../core/services/auth_validators.dart';
import '../../core/theme/app_colors.dart';
import '../../core/theme/app_text_styles.dart';
import '../../core/widgets/app_shared_components.dart';
import '../../core/widgets/branch_management_card.dart';
import '../../core/widgets/business_document_tile.dart';
import '../../core/widgets/store_image_picker.dart';
import 'dealer_account_service.dart';

class DealerShowroomsScreen extends StatefulWidget {
  const DealerShowroomsScreen({
    super.key,
    this.selectedShowroomId,
    this.openAddOnStart = false,
  });
  final int? selectedShowroomId;
  final bool openAddOnStart;

  @override
  State<DealerShowroomsScreen> createState() => _DealerShowroomsScreenState();
}

class _DealerShowroomsScreenState extends State<DealerShowroomsScreen> {
  final _service = DealerAccountService();
  late Future<List<Map<String, dynamic>>> _showrooms = _service.showrooms();

  @override
  void initState() {
    super.initState();
    if (widget.openAddOnStart) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (mounted) _edit();
      });
    }
  }

  void _reload() => setState(() => _showrooms = _service.showrooms());

  Future<void> _edit([Map<String, dynamic>? showroom]) async {
    final saved = await Navigator.push<bool>(
      context,
      MaterialPageRoute<bool>(
        builder: (_) =>
            _DealerShowroomForm(service: _service, showroom: showroom),
      ),
    );
    if (saved != true || !mounted) return;
    if (widget.openAddOnStart) {
      // The screen was opened only to host the add form from the cars tab.
      // Return to the showroom chooser after a successful save instead of
      // leaving the old branch-management screen visible.
      Navigator.pop(context);
      return;
    }
    _reload();
  }

  Future<void> _delete(Map<String, dynamic> showroom) async {
    final confirm = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('حذف الفرع'),
        content: const Text('هل تريد حذف هذا الفرع؟'),
        actions: [
          TextButton(
              onPressed: () => Navigator.pop(context, false),
              child: const Text('إلغاء')),
          FilledButton(
              onPressed: () => Navigator.pop(context, true),
              child: const Text('حذف')),
        ],
      ),
    );
    if (confirm != true) return;
    try {
      await _service.deleteShowroom(showroom['id'] as int);
      if (!mounted) return;
      ScaffoldMessenger.of(context)
          .showSnackBar(const SnackBar(content: Text('تم حذف الفرع.')));
      _reload();
    } on ApiException catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.message)));
      }
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: const Text('إدارة الفروع'), actions: [
          IconButton(
            onPressed: () => Navigator.pop(context, -1),
            tooltip: 'عرض كل الفروع',
            icon: const Icon(Icons.store_mall_directory_outlined),
          ),
          IconButton(
              onPressed: _reload,
              icon: const Icon(Icons.refresh),
              tooltip: 'تحديث'),
        ]),
        floatingActionButton: FloatingActionButton.extended(
          onPressed: () => _edit(),
          icon: const Icon(Icons.add_business_outlined),
          label: const Text('إضافة فرع'),
          backgroundColor: AppColors.brand,
          foregroundColor: AppColors.white,
          elevation: 2,
          shape:
              RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        ),
        body: FutureBuilder<List<Map<String, dynamic>>>(
          future: _showrooms,
          builder: (context, snapshot) {
            if (snapshot.connectionState != ConnectionState.done) {
              return const Center(
                  child: CircularProgressIndicator(color: AppColors.brand));
            }
            if (snapshot.hasError) {
              final error = snapshot.error is ApiException
                  ? (snapshot.error as ApiException).message
                  : 'تعذر تحميل الفروع.';
              return Center(
                  child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(mainAxisSize: MainAxisSize.min, children: [
                  Text(error, textAlign: TextAlign.center),
                  const SizedBox(height: 12),
                  OutlinedButton(
                      onPressed: _reload, child: const Text('إعادة المحاولة')),
                ]),
              ));
            }
            final rows = snapshot.data ?? const [];
            if (rows.isEmpty) {
              return ListView(
                padding: const EdgeInsets.fromLTRB(20, 20, 20, 100),
                children: const [
                  Text('الفروع',
                      textAlign: TextAlign.right, style: AppTextStyles.h1),
                  SizedBox(height: 6),
                  Text('إدارة فروع معرضك ومواقعها وبيانات التحقق.',
                      textAlign: TextAlign.right, style: AppTextStyles.body),
                  SizedBox(height: 14),
                  AppCard(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Icon(Icons.store_mall_directory_outlined,
                            size: 36, color: AppColors.brand),
                        SizedBox(height: 8),
                        Text('لا توجد فروع مضافة',
                            textAlign: TextAlign.right,
                            style: AppTextStyles.h3),
                        Text('أضف فرعاً لعرضه هنا بعد إرساله للمراجعة.',
                            textAlign: TextAlign.right,
                            style: AppTextStyles.caption),
                      ],
                    ),
                  ),
                ],
              );
            }
            return ListView.separated(
              padding: const EdgeInsets.fromLTRB(20, 20, 20, 100),
              itemCount: rows.length + 1,
              separatorBuilder: (_, __) => const SizedBox(height: 10),
              itemBuilder: (context, index) {
                if (index == 0) {
                  return const Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Text('الفروع',
                          textAlign: TextAlign.right, style: AppTextStyles.h1),
                      SizedBox(height: 6),
                      Text('إدارة فروع معرضك ومواقعها وبيانات التحقق.',
                          textAlign: TextAlign.right,
                          style: AppTextStyles.body),
                    ],
                  );
                }
                final item = rows[index - 1];
                final id = item['id'] as int;
                final rawDocuments = item['documents'];
                final documentCount = rawDocuments is Map
                    ? rawDocuments.length
                    : rawDocuments is List
                        ? rawDocuments.length
                        : 0;
                final latitude = double.tryParse('${item['latitude'] ?? ''}');
                final longitude = double.tryParse('${item['longitude'] ?? ''}');
                final coordinates = latitude == null || longitude == null
                    ? '—'
                    : '${latitude.toStringAsFixed(5)}, ${longitude.toStringAsFixed(5)}';
                final image = (item['image_endpoint'] != null ||
                        item['image_available'] == true)
                    ? FutureBuilder<Uint8List>(
                        future: _service.showroomImage(id),
                        builder: (context, snapshot) {
                          if (snapshot.hasError) {
                            return const _ShowroomImageFallback();
                          }
                          if (!snapshot.hasData) {
                            return const Center(
                                child: CircularProgressIndicator(
                                    color: AppColors.brand));
                          }
                          return Image.memory(
                            snapshot.data!,
                            width: double.infinity,
                            height: 158,
                            fit: BoxFit.cover,
                            errorBuilder: (_, __, ___) =>
                                const _ShowroomImageFallback(),
                          );
                        },
                      )
                    : null;
                return BranchManagementCard(
                  name: '${item['name'] ?? 'فرع'}',
                  status: '${item['review_status'] ?? 'pending'}',
                  showApprovalText: false,
                  showVerifiedIcon: true,
                  image: image,
                  details: [
                    BranchCardDetail('الموقع', '${item['location'] ?? ''}'),
                    BranchCardDetail('العنوان', '${item['address'] ?? ''}'),
                    BranchCardDetail(
                        'السجل التجاري', '${item['registration'] ?? ''}'),
                    BranchCardDetail(
                        'الترخيص', '${item['license_number'] ?? ''}'),
                    BranchCardDetail('رقم التواصل', '${item['phone'] ?? ''}',
                        ltr: true),
                    BranchCardDetail('الإحداثيات', coordinates, ltr: true),
                  ],
                  documentCount: documentCount,
                  rejectionReason: item['rejection_reason']?.toString(),
                  showSelectAction: true,
                  selected: widget.selectedShowroomId == id,
                  onSelect: widget.selectedShowroomId == id
                      ? null
                      : () => Navigator.pop(context, id),
                  onEdit: () => _edit(item),
                  onDelete: () => _delete(item),
                );
              },
            );
          },
        ),
      );
}

class _ShowroomImageFallback extends StatelessWidget {
  const _ShowroomImageFallback();

  @override
  Widget build(BuildContext context) => const ColoredBox(
        color: AppColors.surface,
        child: Center(
          child: Icon(Icons.image_not_supported_outlined, color: AppColors.ink),
        ),
      );
}

class _DealerShowroomForm extends StatefulWidget {
  const _DealerShowroomForm({required this.service, this.showroom});
  final DealerAccountService service;
  final Map<String, dynamic>? showroom;

  @override
  State<_DealerShowroomForm> createState() => _DealerShowroomFormState();
}

class _DealerShowroomFormState extends State<_DealerShowroomForm> {
  static const _docs = <String, String>{
    'identity': 'هوية المسؤول عن الفرع',
    'commercial_register': 'السجل التجاري',
    'activity_license': 'ترخيص مزاولة النشاط',
    'premises_proof': 'إثبات ملكية أو إيجار الموقع',
  };
  late final _name =
      TextEditingController(text: widget.showroom?['name'] as String?);
  late final _registration =
      TextEditingController(text: widget.showroom?['registration'] as String?);
  late final _location =
      TextEditingController(text: widget.showroom?['location'] as String?);
  late final _address =
      TextEditingController(text: widget.showroom?['address'] as String?);
  late final _phone =
      TextEditingController(text: widget.showroom?['phone'] as String?);
  late final _license = TextEditingController(
      text: widget.showroom?['license_number'] as String?);
  late final _latitude =
      TextEditingController(text: '${widget.showroom?['latitude'] ?? ''}');
  late final _longitude =
      TextEditingController(text: '${widget.showroom?['longitude'] ?? ''}');
  final _documents = <String, BusinessDocument>{};
  String? _imagePath;
  bool _errors = false;
  bool _busy = false;

  @override
  void dispose() {
    _name.dispose();
    _registration.dispose();
    _location.dispose();
    _address.dispose();
    _phone.dispose();
    _license.dispose();
    _latitude.dispose();
    _longitude.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(
          centerTitle: true,
          title: Text(widget.showroom == null ? 'إضافة فرع' : 'تعديل الفرع'),
        ),
        body: ListView(
          padding: const EdgeInsets.fromLTRB(24, 16, 24, 28),
          children: [
            Text(
              widget.showroom == null ? 'بيانات الفرع الجديد' : 'بيانات الفرع',
              textAlign: TextAlign.right,
              style: AppTextStyles.h1,
            ),
            const SizedBox(height: 14),
            AppCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  _field('اسم الفرع', _name),
                  _field('رقم السجل التجاري', _registration),
                  _field('المدينة / الموقع', _location),
                  _field('العنوان التفصيلي', _address),
                  _field('رقم الهاتف', _phone),
                  _field('رقم الترخيص', _license),
                  Row(children: [
                    Expanded(child: _field('خط العرض', _latitude)),
                    const SizedBox(width: 10),
                    Expanded(child: _field('خط الطول', _longitude)),
                  ]),
                ],
              ),
            ),
            const SizedBox(height: 12),
            StoreImagePicker(
              onChanged: (path) => setState(() => _imagePath = path),
              error: _errors && widget.showroom == null && _imagePath == null,
              maxBytes: 2 * 1024 * 1024,
              persistCopy: false,
            ),
            const SizedBox(height: 14),
            const Text('وثائق الفرع',
                textAlign: TextAlign.right, style: AppTextStyles.h2),
            const SizedBox(height: 8),
            for (final entry in _docs.entries) ...[
              BusinessDocumentTile(
                title: entry.value,
                instruction: 'ترفع الوثيقة لهذا الفرع فقط.',
                document: _documents[entry.key],
                maxSizeMb: 2,
                error: _errors &&
                    widget.showroom == null &&
                    !_documents.containsKey(entry.key),
                onPick: () => _pickDocument(entry.key),
                onRemove: () => setState(() => _documents.remove(entry.key)),
              ),
              const SizedBox(height: 8),
            ],
            const SizedBox(height: 14),
            AppCard(
              child: const Text(
                'الفرع الجديد أو المعدل يظهر للعملاء بعد مراجعة الإدارة.',
                textAlign: TextAlign.right,
                style: AppTextStyles.caption,
              ),
            ),
            const SizedBox(height: 16),
            AppButton(
              label: _busy ? 'جارٍ الحفظ...' : 'حفظ الفرع وإرساله للمراجعة',
              onPressed: _busy ? null : _save,
            ),
          ],
        ),
      );

  Widget _field(String label, TextEditingController controller) => Padding(
        padding: const EdgeInsets.only(bottom: 10),
        child: TextField(
            controller: controller,
            textAlign: TextAlign.right,
            decoration: InputDecoration(
                labelText: label, border: const OutlineInputBorder())),
      );

  Future<void> _save() async {
    setState(() => _errors = true);
    final missing = <String>[];
    if (_name.text.trim().isEmpty) missing.add('اسم الفرع');
    if (_registration.text.trim().isEmpty) missing.add('رقم السجل التجاري');
    if (_location.text.trim().isEmpty) missing.add('المدينة / الموقع');
    if (_address.text.trim().isEmpty) missing.add('العنوان التفصيلي');
    if (!isValidYemenPhone(_phone.text)) {
      missing.add('رقم هاتف يمني صحيح');
    }
    if (_license.text.trim().isEmpty) missing.add('رقم الترخيص');
    if (double.tryParse(_latitude.text) == null) missing.add('خط العرض');
    if (double.tryParse(_longitude.text) == null) missing.add('خط الطول');
    if (widget.showroom == null) {
      if (_imagePath == null || _imagePath!.trim().isEmpty) {
        missing.add('صورة المحل');
      }
      for (final entry in _docs.entries) {
        if (!_documents.containsKey(entry.key)) missing.add(entry.value);
      }
    }
    if (missing.isNotEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(
        content: Text('أكملي البيانات التالية: ${missing.join('، ')}'),
        duration: const Duration(seconds: 5),
      ));
      return;
    }
    setState(() => _busy = true);
    final fields = <String, dynamic>{
      'showroom_name': _name.text.trim(),
      'commercial_registration_number': _registration.text.trim(),
      'showroom_location': _location.text.trim(),
      'showroom_address': _address.text.trim(),
      'showroom_phone': '+967${normalizeYemenPhone(_phone.text)}',
      'license_number': _license.text.trim(),
      'latitude': _latitude.text.trim(),
      'longitude': _longitude.text.trim(),
    };
    final files = <String, String>{};
    if (_imagePath != null) files['image'] = _imagePath!;
    for (final entry in _documents.entries) {
      files['documents[${entry.key}]'] = entry.value.path;
    }
    try {
      if (widget.showroom == null) {
        await widget.service.createShowroom(fields, filePaths: files);
      } else {
        await widget.service.updateShowroom(
            widget.showroom!['id'] as int, fields,
            filePaths: files);
      }
      if (!mounted) return;
      final messenger = ScaffoldMessenger.of(context);
      Navigator.pop(context, true);
      messenger.showSnackBar(const SnackBar(
          content: Text('تم حفظ الفرع وإرساله لمراجعة الإدارة.')));
    } on ApiException catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.message)));
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _pickDocument(String type) async {
    try {
      final document = await BusinessDocumentPicker.pick(
        folder: 'dealer_showroom_${widget.showroom?['id'] ?? 'new'}',
        persistCopy: false,
        maxBytes: 2 * 1024 * 1024,
      );
      if (mounted && document != null) {
        setState(() => _documents[type] = document);
      }
    } on BusinessDocumentPickerException catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.message)));
      }
    }
  }
}
