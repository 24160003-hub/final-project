import 'package:flutter/material.dart';

import '../theme/app_colors.dart';
import '../theme/app_text_styles.dart';
import 'app_shared_components.dart';

class AccountProfileHeader extends StatelessWidget {
  const AccountProfileHeader(
      {super.key, required this.name, this.avatar, this.subtitle, this.detail});
  final String name;
  final Widget? avatar;
  final String? subtitle;
  final Widget? detail;

  @override
  Widget build(BuildContext context) => Column(
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          SizedBox.square(
              dimension: 72,
              child: avatar ??
                  const CircleAvatar(
                    backgroundColor: AppColors.mint,
                    child: Icon(Icons.person, size: 38, color: AppColors.brand),
                  )),
          const SizedBox(height: 8),
          Text(name, textAlign: TextAlign.center, style: AppTextStyles.heading),
          if (subtitle != null && subtitle!.isNotEmpty)
            Text(subtitle!,
                textAlign: TextAlign.center, style: AppTextStyles.caption),
          if (detail != null) ...[const SizedBox(height: 4), detail!],
        ],
      );
}

class AccountMenuCard extends StatelessWidget {
  const AccountMenuCard({super.key, required this.children});
  final List<Widget> children;

  @override
  Widget build(BuildContext context) => Directionality(
      textDirection: TextDirection.rtl,
      child: AppCard(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 4),
        child:
            Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          for (var i = 0; i < children.length; i++) ...[
            if (i > 0) const Divider(height: 1, color: AppColors.border),
            children[i],
          ],
        ]),
      ));
}

class AccountMenuRow extends StatelessWidget {
  const AccountMenuRow(
      {super.key,
      required this.title,
      required this.icon,
      required this.onTap,
      this.subtitle,
      this.danger = false});
  final String title;
  final IconData icon;
  final VoidCallback onTap;
  final String? subtitle;
  final bool danger;

  @override
  Widget build(BuildContext context) {
    final color = danger ? AppColors.error : AppColors.brand;
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(8),
      child: ConstrainedBox(
        constraints: const BoxConstraints(minHeight: 56),
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 7),
          child: Directionality(
              textDirection: TextDirection.rtl,
              child: Row(textDirection: TextDirection.rtl, children: [
                Icon(icon, size: 24, color: color),
                const SizedBox(width: 14),
                Expanded(
                    child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(title,
                        textAlign: TextAlign.right,
                        style: AppTextStyles.body
                            .copyWith(color: danger ? color : AppColors.ink)),
                    if (subtitle != null)
                      Text(subtitle!,
                          textAlign: TextAlign.right,
                          style: AppTextStyles.caption),
                  ],
                )),
                const SizedBox(width: 8),
                Icon(Icons.arrow_back_ios_new_rounded,
                    textDirection: TextDirection.ltr,
                    size: 23,
                    color: danger ? color : AppColors.secondary),
              ])),
        ),
      ),
    );
  }
}

class AccountMenuExpandable extends StatelessWidget {
  const AccountMenuExpandable(
      {super.key,
      required this.title,
      required this.icon,
      required this.child});
  final String title;
  final IconData icon;
  final Widget child;
  @override
  Widget build(BuildContext context) => ExpansionTile(
        tilePadding: const EdgeInsets.symmetric(horizontal: 4),
        childrenPadding: const EdgeInsets.only(bottom: 8),
        leading: Icon(icon, color: AppColors.brand, size: 24),
        title:
            Text(title, textAlign: TextAlign.right, style: AppTextStyles.body),
        children: [child],
      );
}
