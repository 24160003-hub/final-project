import 'package:flutter/material.dart';

import '../theme/app_colors.dart';
import '../theme/app_spacing.dart';
import '../theme/app_text_styles.dart';

class AppButton extends StatelessWidget {
  const AppButton({
    super.key,
    required this.label,
    required this.onPressed,
    this.outlined = false,
    this.danger = false,
    this.icon,
    this.fullWidth = true,
  });

  final String label;
  final VoidCallback? onPressed;
  final bool outlined;
  final bool danger;
  final IconData? icon;
  final bool fullWidth;

  @override
  Widget build(BuildContext context) {
    final style = ButtonStyle(
      minimumSize: const WidgetStatePropertyAll(Size(0, 40)),
      padding: const WidgetStatePropertyAll(
          EdgeInsets.symmetric(horizontal: 14, vertical: 8)),
      shape: WidgetStatePropertyAll(RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(AppSpacing.radiusMd))),
    );
    final foreground = danger ? AppColors.error : AppColors.brand;
    final content = Text(label,
        style: AppTextStyles.button
            .copyWith(color: outlined ? foreground : AppColors.white));
    final Widget button;
    if (outlined) {
      final outlinedStyle = style.copyWith(
        foregroundColor: WidgetStatePropertyAll(foreground),
        side: WidgetStatePropertyAll(BorderSide(color: foreground)),
      );
      button = icon == null
          ? OutlinedButton(
              onPressed: onPressed, style: outlinedStyle, child: content)
          : OutlinedButton.icon(
              onPressed: onPressed,
              style: outlinedStyle,
              icon: Icon(icon, size: 18),
              label: content);
    } else {
      final filledStyle =
          style.copyWith(backgroundColor: WidgetStatePropertyAll(foreground));
      button = icon == null
          ? FilledButton(
              onPressed: onPressed, style: filledStyle, child: content)
          : FilledButton.icon(
              onPressed: onPressed,
              style: filledStyle,
              icon: Icon(icon, size: 18),
              label: content);
    }
    return SizedBox(
        width: fullWidth ? double.infinity : null, height: 44, child: button);
  }
}

class AppCard extends StatelessWidget {
  const AppCard({
    super.key,
    required this.child,
    this.padding = const EdgeInsets.all(16),
  });

  final Widget child;
  final EdgeInsetsGeometry padding;

  @override
  Widget build(BuildContext context) => Container(
        width: double.infinity,
        padding: padding,
        decoration: BoxDecoration(
          color: AppColors.surface,
          borderRadius: BorderRadius.circular(AppSpacing.radiusSm),
          border: Border.all(color: AppColors.border),
        ),
        child: child,
      );
}

class AppStatusBadge extends StatelessWidget {
  const AppStatusBadge(this.label, {super.key, this.tone = AppColors.success});

  final String label;
  final Color tone;

  @override
  Widget build(BuildContext context) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
        decoration: BoxDecoration(
          color: tone.withValues(alpha: .10),
          borderRadius: BorderRadius.circular(AppSpacing.radiusPill),
        ),
        child: Text(label,
            style: TextStyle(
                fontSize: 11, color: tone, fontWeight: FontWeight.w700)),
      );
}

class UnifiedNavItem {
  const UnifiedNavItem(this.label, this.icon);
  final String label;
  final IconData icon;
}

class UnifiedBottomNavBar extends StatelessWidget {
  const UnifiedBottomNavBar({
    super.key,
    required this.index,
    required this.onTap,
    this.items,
  });

  final int index;
  final ValueChanged<int> onTap;
  final List<UnifiedNavItem>? items;

  static const defaultItems = [
    UnifiedNavItem('لوحة التحكم', Icons.home_outlined),
    UnifiedNavItem('محطاتي', Icons.bolt_outlined),
    UnifiedNavItem('التقييمات', Icons.chat_bubble_outline_rounded),
    UnifiedNavItem('حسابي', Icons.person_outline),
  ];

  @override
  Widget build(BuildContext context) {
    final entries = items ?? defaultItems;
    return SafeArea(
      top: false,
      child: Container(
        height: 76,
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
        decoration: const BoxDecoration(
          color: AppColors.white,
          border: Border(top: BorderSide(color: AppColors.border)),
        ),
        child: Row(
          children: [
            for (var i = 0; i < entries.length; i++)
              Expanded(
                child: InkWell(
                  onTap: () => onTap(i),
                  borderRadius: BorderRadius.circular(AppSpacing.radiusPill),
                  child: SizedBox(
                    height: 66,
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        AnimatedContainer(
                          duration: const Duration(milliseconds: 160),
                          curve: Curves.easeOut,
                          width: index == i ? 58 : 42,
                          height: 34,
                          alignment: Alignment.center,
                          decoration: BoxDecoration(
                            color: index == i
                                ? AppColors.mint
                                : Colors.transparent,
                            borderRadius:
                                BorderRadius.circular(AppSpacing.radiusPill),
                          ),
                          child: Icon(entries[i].icon,
                              size: 22,
                              color: index == i
                                  ? AppColors.brand
                                  : AppColors.secondary),
                        ),
                        const SizedBox(height: 2),
                        Padding(
                          padding: const EdgeInsets.symmetric(horizontal: 2),
                          child: Text(
                            entries[i].label,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            textAlign: TextAlign.center,
                            style: TextStyle(
                                fontSize: 11,
                                height: 1.2,
                                fontWeight: index == i
                                    ? FontWeight.w600
                                    : FontWeight.w400,
                                color: index == i
                                    ? AppColors.brand
                                    : AppColors.secondary),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
          ],
        ),
      ),
    );
  }
}

class ReviewEntryCard extends StatelessWidget {
  const ReviewEntryCard(
      {super.key,
      required this.title,
      required this.stars,
      this.comment,
      this.subtitle,
      this.extra,
      this.onEdit,
      this.actionLabel,
      this.actionIcon});
  final String title, stars;
  final String? comment, subtitle, extra, actionLabel;
  final VoidCallback? onEdit;
  final IconData? actionIcon;

  @override
  Widget build(BuildContext context) => Directionality(
        textDirection: TextDirection.rtl,
        child: AppCard(
            child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
              Row(
                  textDirection: TextDirection.rtl,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Expanded(
                        child: Text(title,
                            textAlign: TextAlign.right,
                            style: AppTextStyles.bodyMedium)),
                    const SizedBox(width: 8),
                    Directionality(
                        textDirection: TextDirection.ltr,
                        child: Row(mainAxisSize: MainAxisSize.min, children: [
                          Text(stars, style: AppTextStyles.caption),
                          const SizedBox(width: 3),
                          const Icon(Icons.star_rounded,
                              size: 19, color: AppColors.accent),
                        ])),
                  ]),
              if (subtitle?.trim().isNotEmpty == true)
                Text(subtitle!,
                    textAlign: TextAlign.right, style: AppTextStyles.caption),
              if (comment?.trim().isNotEmpty == true) ...[
                const SizedBox(height: 8),
                Text(comment!,
                    textAlign: TextAlign.right, style: AppTextStyles.body),
              ],
              if (extra?.trim().isNotEmpty == true) ...[
                const SizedBox(height: 6),
                Text(extra!,
                    textAlign: TextAlign.right, style: AppTextStyles.caption),
              ],
              if (onEdit != null)
                Align(
                    alignment: Alignment.centerLeft,
                    child: TextButton.icon(
                        onPressed: onEdit,
                        icon: Icon(actionIcon ?? Icons.edit_outlined, size: 18),
                        label: Text(actionLabel ?? 'تعديل التقييم'))),
            ])),
      );
}
