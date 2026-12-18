import 'package:flutter/material.dart';

import '../theme/app_colors.dart';
import '../theme/app_text_styles.dart';
import 'app_shared_components.dart';

class DashboardStat {
  const DashboardStat(this.label, this.value, this.color, this.background);
  final String label;
  final Object value;
  final Color color, background;
}

class DashboardSegment {
  const DashboardSegment(this.value, this.color);
  final int value;
  final Color color;
}

abstract final class DashboardTones {
  static const successSurface = Color(0xFFE8F5E9);
  static const warningSurface = Color(0xFFFFF3E0);
  static const errorSurface = Color(0xFFFDECEA);
  static const infoSurface = Color(0xFFEAF2FB);
  static const neutral = Color(0xFF7B8580);
  static const neutralSurface = Color(0xFFF0F2F1);
}

class DashboardSummaryCard extends StatelessWidget {
  const DashboardSummaryCard(
      {super.key,
      required this.title,
      required this.icon,
      required this.primaryLabel,
      required this.primaryValue,
      required this.segments,
      required this.statRows,
      this.primaryColor = AppColors.ink});
  final String title, primaryLabel, primaryValue;
  final IconData icon;
  final List<DashboardSegment> segments;
  final List<List<DashboardStat>> statRows;
  final Color primaryColor;

  @override
  Widget build(BuildContext context) {
    final visible = segments.where((segment) => segment.value > 0).toList();
    return AppCard(
      padding: const EdgeInsets.all(16),
      child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        Row(children: [
          Icon(icon, color: AppColors.primary),
          const SizedBox(width: 8),
          Expanded(
              child: Text(title,
                  textAlign: TextAlign.right, style: AppTextStyles.h3)),
        ]),
        const SizedBox(height: 10),
        Text(primaryLabel,
            textAlign: TextAlign.right, style: AppTextStyles.caption),
        Text(primaryValue,
            textAlign: TextAlign.right,
            style: TextStyle(
                fontFamily: AppTextStyles.family,
                fontSize: 26,
                fontWeight: FontWeight.w800,
                color: primaryColor,
                height: 1.25)),
        const SizedBox(height: 12),
        ClipRRect(
            borderRadius: BorderRadius.circular(8),
            child: SizedBox(
              height: 8,
              child: visible.isEmpty
                  ? const ColoredBox(color: DashboardTones.neutralSurface)
                  : Row(children: [
                      for (final segment in visible)
                        Expanded(
                            flex: segment.value,
                            child: ColoredBox(color: segment.color)),
                    ]),
            )),
        const SizedBox(height: 14),
        for (var index = 0; index < statRows.length; index++) ...[
          if (index > 0) const SizedBox(height: 8),
          Row(children: [
            for (var tile = 0; tile < statRows[index].length; tile++) ...[
              if (tile > 0) const SizedBox(width: 8),
              Expanded(child: _DashboardStatTile(statRows[index][tile])),
            ],
          ]),
        ],
      ]),
    );
  }
}

class _DashboardStatTile extends StatelessWidget {
  const _DashboardStatTile(this.stat);
  final DashboardStat stat;
  @override
  Widget build(BuildContext context) => Container(
        width: double.infinity,
        constraints: const BoxConstraints(minHeight: 60),
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
        decoration: BoxDecoration(
            color: stat.background, borderRadius: BorderRadius.circular(11)),
        child: Column(crossAxisAlignment: CrossAxisAlignment.end, children: [
          Text(stat.value.toString(),
              textAlign: TextAlign.right,
              style: TextStyle(
                  fontFamily: AppTextStyles.family,
                  fontSize: 18,
                  fontWeight: FontWeight.w700,
                  color: stat.color,
                  height: 1.2)),
          const SizedBox(height: 4),
          Text(stat.label,
              textAlign: TextAlign.right,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              style: AppTextStyles.caption),
        ]),
      );
}
