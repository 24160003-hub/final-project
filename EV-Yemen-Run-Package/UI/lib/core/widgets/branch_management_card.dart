import 'package:flutter/material.dart';

import '../theme/app_colors.dart';
import '../theme/app_text_styles.dart';
import 'app_shared_components.dart';

class BranchCardDetail {
  const BranchCardDetail(this.label, this.value, {this.ltr = false});

  final String label;
  final String value;
  final bool ltr;
}

/// Shared branch card used by Service Providers and Car Dealers.
class BranchManagementCard extends StatelessWidget {
  const BranchManagementCard({
    super.key,
    required this.name,
    required this.status,
    required this.details,
    this.image,
    this.documentCount,
    this.documentActions,
    this.rejectionReason,
    this.selectionMode = false,
    this.showSelectAction = false,
    this.showApprovalText = true,
    this.showVerifiedIcon = false,
    this.selected = false,
    this.onSelect,
    this.onEdit,
    this.onDelete,
  });

  final String name;
  final String status;
  final List<BranchCardDetail> details;
  final Widget? image;
  final int? documentCount;
  final Widget? documentActions;
  final String? rejectionReason;
  final bool selectionMode;
  final bool showSelectAction;
  final bool showApprovalText;
  final bool showVerifiedIcon;
  final bool selected;
  final VoidCallback? onSelect;
  final VoidCallback? onEdit;
  final VoidCallback? onDelete;

  Color _statusTone() => switch (status) {
        'approved' => AppColors.success,
        'rejected' => AppColors.error,
        _ => AppColors.warning,
      };

  String _statusLabel() => switch (status) {
        'approved' => 'معتمد',
        'rejected' => 'مرفوض',
        _ => 'قيد المراجعة',
      };

  @override
  Widget build(BuildContext context) => AppCard(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              children: [
                if (showApprovalText) ...[
                  AppStatusBadge(_statusLabel(), tone: _statusTone()),
                  const SizedBox(width: 8),
                ],
                const Icon(Icons.store_mall_directory_outlined,
                    color: AppColors.brand),
                const SizedBox(width: 8),
                Expanded(
                  child: Row(
                    mainAxisAlignment: MainAxisAlignment.end,
                    children: [
                      Flexible(
                        child: Text(
                          name,
                          textAlign: TextAlign.right,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: AppTextStyles.h3,
                        ),
                      ),
                      if (showVerifiedIcon && status == 'approved') ...[
                        const SizedBox(width: 5),
                        const Icon(Icons.verified,
                            size: 17, color: AppColors.brand),
                      ],
                    ],
                  ),
                ),
              ],
            ),
            const Divider(height: 22),
            ClipRRect(
              borderRadius: BorderRadius.circular(10),
              child: SizedBox(
                height: image == null ? 0 : 158,
                child: image ?? const SizedBox.shrink(),
              ),
            ),
            if (image != null) const SizedBox(height: 12),
            for (final detail in details) _detail(detail),
            if ((rejectionReason ?? '').trim().isNotEmpty) ...[
              const SizedBox(height: 6),
              Text(
                'سبب الرفض: ${rejectionReason!.trim()}',
                textAlign: TextAlign.right,
                style: const TextStyle(color: AppColors.error),
              ),
            ],
            if (documentCount != null) ...[
              const SizedBox(height: 4),
              Text('الوثائق المرفقة: $documentCount',
                  textAlign: TextAlign.right, style: AppTextStyles.caption),
            ],
            if (documentActions != null) documentActions!,
            if (selectionMode || showSelectAction) ...[
              const SizedBox(height: 8),
              if (selected)
                const AppStatusBadge('الفرع النشط')
              else
                AppButton(
                  label: 'اختيار هذا الفرع',
                  icon: Icons.swap_horiz,
                  onPressed: onSelect,
                ),
            ] else ...[
              const Divider(height: 22),
              Row(
                children: [
                  TextButton.icon(
                    onPressed: onDelete,
                    icon: const Icon(Icons.delete_outline),
                    label: const Text('حذف'),
                  ),
                  const Spacer(),
                  OutlinedButton.icon(
                    onPressed: onEdit,
                    icon: const Icon(Icons.edit_outlined),
                    label: const Text('تعديل'),
                  ),
                ],
              ),
            ],
          ],
        ),
      );

  Widget _detail(BranchCardDetail detail) => Padding(
        padding: const EdgeInsets.only(bottom: 8),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            SizedBox(
              width: 98,
              child: Text(detail.label,
                  textAlign: TextAlign.right, style: AppTextStyles.caption),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Directionality(
                textDirection:
                    detail.ltr ? TextDirection.ltr : TextDirection.rtl,
                child: Text(
                  detail.value.trim().isEmpty ? '—' : detail.value.trim(),
                  textAlign: detail.ltr ? TextAlign.left : TextAlign.right,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: AppTextStyles.body,
                ),
              ),
            ),
          ],
        ),
      );
}
