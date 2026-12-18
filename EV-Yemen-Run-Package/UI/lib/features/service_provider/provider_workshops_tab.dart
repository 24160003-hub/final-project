import 'package:flutter/material.dart';
import 'dart:typed_data';

import '../../core/api/api_client.dart';
import '../../core/services/provider_auth_service.dart';
import '../../core/theme/app_colors.dart';
import '../../core/theme/app_text_styles.dart';
import '../../core/widgets/app_shared_components.dart';
import '../../core/widgets/business_branches_screen.dart';

class ProviderWorkshopsTab extends StatefulWidget {
  const ProviderWorkshopsTab({
    super.key,
    required this.subtype,
    required this.onSelectBranch,
    required this.onBranchChanged,
  });

  final String subtype;
  final ValueChanged<String> onSelectBranch;
  final VoidCallback onBranchChanged;

  @override
  State<ProviderWorkshopsTab> createState() => _ProviderWorkshopsTabState();
}

class _ProviderWorkshopsTabState extends State<ProviderWorkshopsTab> {
  late Future<List<Map<String, dynamic>>> _branches =
      ProviderAuthService.instance.fetchBranches();

  Future<void> _reload() async {
    final request = ProviderAuthService.instance.fetchBranches();
    setState(() => _branches = request);
    await request;
  }

  Future<void> _addBranch() async {
    final saved = await Navigator.push<bool>(
      context,
      MaterialPageRoute<bool>(
        builder: (_) => AddBusinessBranchScreen(title: widget.subtype),
      ),
    );
    if (saved == true && mounted) {
      await _reload();
      widget.onBranchChanged();
    }
  }

  Future<void> _deleteBranch(Map<String, dynamic> branch) async {
    final id = (branch['id'] as num?)?.toInt();
    if (id == null) return;
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('حذف الفرع'),
        content: Text('هل تريد حذف فرع ${branch['name'] ?? ''}؟'),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialogContext, false),
            child: const Text('إلغاء'),
          ),
          FilledButton(
            style: FilledButton.styleFrom(backgroundColor: AppColors.error),
            onPressed: () => Navigator.pop(dialogContext, true),
            child: const Text('حذف'),
          ),
        ],
      ),
    );
    if (confirmed != true) return;
    try {
      await ProviderAuthService.instance.deleteBranch(id);
      await _reload();
      widget.onBranchChanged();
    } on ApiException catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.message)));
      }
    }
  }

  String _statusLabel(String status) => switch (status) {
        'rejected' => 'مرفوضة',
        _ => 'قيد مراجعة الأدمن',
      };

  @override
  Widget build(BuildContext context) =>
      FutureBuilder<List<Map<String, dynamic>>>(
        future: _branches,
        builder: (context, snapshot) {
          if (snapshot.connectionState != ConnectionState.done) {
            return const Center(
                child: CircularProgressIndicator(color: AppColors.brand));
          }
          if (snapshot.hasError) {
            final message = snapshot.error is ApiException
                ? (snapshot.error as ApiException).message
                : 'تعذر تحميل الفروع. تحقق من الاتصال ثم حاول مجدداً.';
            return Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(mainAxisSize: MainAxisSize.min, children: [
                  Text(message, textAlign: TextAlign.center),
                  const SizedBox(height: 12),
                  OutlinedButton.icon(
                    onPressed: _reload,
                    icon: const Icon(Icons.refresh),
                    label: const Text('إعادة المحاولة'),
                  ),
                ]),
              ),
            );
          }
          final branches = snapshot.data ?? const <Map<String, dynamic>>[];
          return RefreshIndicator(
            onRefresh: _reload,
            child: ListView(
              physics: const AlwaysScrollableScrollPhysics(),
              padding: const EdgeInsets.fromLTRB(20, 18, 20, 28),
              children: [
                const Text('الفروع',
                    textAlign: TextAlign.right, style: AppTextStyles.h1),
                const SizedBox(height: 6),
                const Text('اضغطي على الفرع لعرض موقعه وإدارة بياناته.',
                    textAlign: TextAlign.right, style: AppTextStyles.body),
                const SizedBox(height: 14),
                if (branches.isEmpty)
                  const AppCard(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Icon(Icons.store_mall_directory_outlined,
                            size: 36, color: AppColors.brand),
                        SizedBox(height: 8),
                        Text('لا توجد فروع مضافة',
                            textAlign: TextAlign.right,
                            style: AppTextStyles.h3),
                        Text('أضيفي فرعك لتبدئي إدارة بياناته وموقعه.',
                            textAlign: TextAlign.right,
                            style: AppTextStyles.caption),
                      ],
                    ),
                  ),
                for (final branch in branches)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 10),
                    child: AppCard(
                      child: InkWell(
                        borderRadius: BorderRadius.circular(14),
                        onTap: () => widget.onSelectBranch('${branch['id']}'),
                        child: Padding(
                          padding: const EdgeInsets.symmetric(vertical: 6),
                          child: Column(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Row(
                                children: [
                                  const Icon(Icons.chevron_left_rounded,
                                      color: AppColors.secondary, size: 28),
                                  const SizedBox(width: 10),
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment:
                                          CrossAxisAlignment.stretch,
                                      children: [
                                        Row(
                                          mainAxisAlignment:
                                              MainAxisAlignment.end,
                                          children: [
                                            Flexible(
                                              child: Text(
                                                  '${branch['name'] ?? 'منشأة'}',
                                                  textAlign: TextAlign.right,
                                                  style: AppTextStyles.h3),
                                            ),
                                            if (branch['review_status'] ==
                                                'approved') ...[
                                              const SizedBox(width: 5),
                                              const Icon(Icons.verified,
                                                  size: 17,
                                                  color: AppColors.brand),
                                            ],
                                          ],
                                        ),
                                        const SizedBox(height: 4),
                                        Text(
                                          '${branch['city'] ?? ''}${(branch['address'] ?? '').toString().isEmpty ? '' : ' • ${branch['address']}'}',
                                          textAlign: TextAlign.right,
                                          maxLines: 2,
                                          overflow: TextOverflow.ellipsis,
                                          style: AppTextStyles.caption,
                                        ),
                                      ],
                                    ),
                                  ),
                                  const SizedBox(width: 12),
                                  _WorkshopThumbnail(
                                    branchId: (branch['id'] as num?)?.toInt(),
                                    available:
                                        branch['image_endpoint'] != null ||
                                            branch['image_available'] == true,
                                  ),
                                ],
                              ),
                              const SizedBox(height: 4),
                              Row(
                                children: [
                                  if (branch['review_status'] != 'approved')
                                    AppStatusBadge(_statusLabel(
                                        '${branch['review_status'] ?? 'pending'}')),
                                  IconButton(
                                    tooltip: 'حذف الفرع',
                                    onPressed: () => _deleteBranch(branch),
                                    icon: const Icon(
                                        Icons.delete_outline_rounded,
                                        color: AppColors.error),
                                  ),
                                ],
                              ),
                            ],
                          ),
                        ),
                      ),
                    ),
                  ),
                const SizedBox(height: 6),
                AppButton(
                  label: 'إضافة فرع',
                  icon: Icons.add_business_outlined,
                  onPressed: _addBranch,
                ),
              ],
            ),
          );
        },
      );
}

class _WorkshopThumbnail extends StatefulWidget {
  const _WorkshopThumbnail({required this.branchId, required this.available});

  final int? branchId;
  final bool available;

  @override
  State<_WorkshopThumbnail> createState() => _WorkshopThumbnailState();
}

class _WorkshopThumbnailState extends State<_WorkshopThumbnail> {
  Future<Uint8List>? _image;

  @override
  void initState() {
    super.initState();
    _loadImage();
  }

  void _loadImage() {
    _image = widget.available && widget.branchId != null
        ? ProviderAuthService.instance.fetchBranchImage(widget.branchId!)
        : null;
  }

  @override
  void didUpdateWidget(covariant _WorkshopThumbnail oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.branchId != widget.branchId || oldWidget.available != widget.available) _loadImage();
  }

  @override
  Widget build(BuildContext context) {
    Widget fallback() => Container(
          width: 58,
          height: 58,
          decoration: BoxDecoration(
            color: AppColors.mint,
            borderRadius: BorderRadius.circular(10),
          ),
          child: const Icon(Icons.storefront_outlined,
              color: AppColors.brand, size: 28),
        );
    if (_image == null) return fallback();
    return ClipRRect(
      borderRadius: BorderRadius.circular(10),
      child: SizedBox(
        width: 58,
        height: 58,
        child: FutureBuilder<Uint8List>(
          future: _image,
          builder: (context, snapshot) {
            if (snapshot.hasError) return fallback();
            if (!snapshot.hasData) {
              return const ColoredBox(
                color: AppColors.surface,
                child: Center(
                  child: SizedBox(
                    width: 18,
                    height: 18,
                    child: CircularProgressIndicator(
                        strokeWidth: 2, color: AppColors.brand),
                  ),
                ),
              );
            }
            return Image.memory(snapshot.data!,
                fit: BoxFit.cover, errorBuilder: (_, __, ___) => fallback());
          },
        ),
      ),
    );
  }
}
