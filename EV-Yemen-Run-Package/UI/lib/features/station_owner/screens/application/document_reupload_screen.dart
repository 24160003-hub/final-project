import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import '../../../../core/models/business_document.dart';
import '../../services/station_owner_api_service.dart';
import '../../utils/owner_feedback.dart';
import '../../widgets/owner_widgets.dart';
import 'status_screen.dart';

class DocumentReuploadScreen extends StatefulWidget {
  const DocumentReuploadScreen({super.key});
  @override
  State<DocumentReuploadScreen> createState() => _DocumentReuploadScreenState();
}

class _DocumentReuploadScreenState extends State<DocumentReuploadScreen> {
  final Map<String, BusinessDocument> _files = {};
  bool _busy = false;
  static const _labels = {'identity': 'الهوية الشخصية', 'commercial_register': 'السجل التجاري', 'activity_license': 'ترخيص التشغيل', 'premises_proof': 'إثبات الموقع'};

  Future<void> _pick(String type) async {
    final result = await FilePicker.platform.pickFiles(type: FileType.custom, allowedExtensions: const ['pdf', 'png', 'jpg', 'jpeg'], withData: true);
    if (result == null || result.files.isEmpty) return;
    final file = result.files.single;
    if (file.bytes == null || file.size > 5 * 1024 * 1024) {
      if (mounted) showOwnerMessage(context, 'تعذر قراءة الملف أو تجاوز 5 MB.');
      return;
    }
    setState(() => _files[type] = BusinessDocument(name: file.name, size: file.size, path: encodeOwnerUpload(file.name, file.bytes!)));
  }

  Future<void> _submit() async {
    setState(() => _busy = true);
    try {
      await StationOwnerApiService.instance.uploadDocuments(_files);
      if (mounted) Navigator.pushReplacement(context, MaterialPageRoute(builder: (_) => const StatusScreen(status: ApplicationStatus.pending)));
    } on StationOwnerApiException catch (error) {
      if (mounted) showOwnerMessage(context, error.message);
    } finally { if (mounted) setState(() => _busy = false); }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('إعادة رفع الوثائق'), actions: [OwnerBackAction(onPressed: () => Navigator.pop(context))]),
    body: ListView(padding: const EdgeInsets.all(20), children: [
      const Text('اختر الوثائق المطلوب تحديثها', textAlign: TextAlign.right),
      for (final item in _labels.entries) ...[
        const SizedBox(height: 10),
        OwnerButton(label: _files[item.key]?.name ?? item.value, outlined: true, icon: Icons.upload_file_outlined, onPressed: () => _pick(item.key)),
      ],
    ]),
    bottomNavigationBar: OwnerStickyAction(child: OwnerButton(label: _busy ? 'جارٍ الرفع...' : 'إرسال للمراجعة', onPressed: _busy ? null : _submit)),
  );
}
