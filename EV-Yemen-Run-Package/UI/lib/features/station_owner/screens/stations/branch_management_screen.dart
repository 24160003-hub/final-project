import 'package:flutter/material.dart';
import '../../../../core/theme/app_text_styles.dart';
import '../../services/station_owner_api_service.dart';
import '../../widgets/owner_widgets.dart';

class BranchManagementScreen extends StatelessWidget {
  const BranchManagementScreen({super.key, required this.service});
  final StationOwnerApiService service;

  Future<void> _edit(BuildContext context, [Map<String, dynamic>? branch]) async {
    final name = TextEditingController(text: '${branch?['branch_name'] ?? ''}');
    final address = TextEditingController(text: '${branch?['address'] ?? ''}');
    final phone = TextEditingController(text: '${branch?['contact_number'] ?? ''}');
    final result = await showDialog<bool>(context: context, builder: (dialogContext) => AlertDialog(
      title: Text(branch == null ? 'إضافة فرع' : 'تعديل الفرع', textAlign: TextAlign.right),
      content: Column(mainAxisSize: MainAxisSize.min, children: [TextField(controller: name, decoration: const InputDecoration(labelText: 'اسم الفرع')), TextField(controller: address, decoration: const InputDecoration(labelText: 'العنوان')), TextField(controller: phone, decoration: const InputDecoration(labelText: 'رقم التواصل'))]),
      actions: [TextButton(onPressed: () => Navigator.pop(dialogContext, false), child: const Text('إلغاء')), TextButton(onPressed: () => Navigator.pop(dialogContext, true), child: const Text('حفظ'))],
    ));
    if (result == true && name.text.trim().isNotEmpty && address.text.trim().isNotEmpty) {
      try { await service.saveBranch({'branch_name': name.text.trim(), 'address': address.text.trim(), 'contact_number': phone.text.trim().isEmpty ? null : phone.text.trim()}, id: int.tryParse('${branch?['id'] ?? ''}')); }
      on StationOwnerApiException catch (error) { if (context.mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(error.message))); }
    }
    name.dispose(); address.dispose(); phone.dispose();
  }

  @override
  Widget build(BuildContext context) => AnimatedBuilder(animation: service, builder: (context, _) => Scaffold(
    appBar: AppBar(title: const Text('إدارة الفروع'), actions: [OwnerBackAction(onPressed: () => Navigator.pop(context))]),
    body: ListView(padding: const EdgeInsets.all(20), children: [
      const Text('فروع المنشأة', textAlign: TextAlign.right, style: AppTextStyles.h1),
      OwnerButton(label: 'إضافة فرع', icon: Icons.add, onPressed: () => _edit(context)),
      if (service.branches.isEmpty) const OwnerCard(child: Text('لا توجد فروع مسجلة.', textAlign: TextAlign.right)),
      for (final branch in service.branches) ...[
        OwnerCard(child: ListTile(title: Text('${branch['branch_name'] ?? ''}', textAlign: TextAlign.right), subtitle: Text('${branch['address'] ?? ''} · ${branch['contact_number'] ?? ''}', textAlign: TextAlign.right), trailing: PopupMenuButton<String>(onSelected: (value) async { if (value == 'edit') await _edit(context, branch); else { try { await service.deleteBranch(int.parse('${branch['id']}')); } on StationOwnerApiException catch (error) { if (context.mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(error.message))); } } }, itemBuilder: (_) => const [PopupMenuItem(value: 'edit', child: Text('تعديل')), PopupMenuItem(value: 'delete', child: Text('حذف'))]))),
        const SizedBox(height: 10),
      ],
    ]),
  ));
}
