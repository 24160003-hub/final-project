import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:ev_yemen/core/theme/app_colors.dart';
import 'package:ev_yemen/core/theme/app_theme.dart';
import 'package:ev_yemen/core/widgets/account_profile_components.dart';
import 'package:ev_yemen/core/widgets/dashboard_summary_card.dart';
import 'package:ev_yemen/core/widgets/app_shared_components.dart';

void main() {
  testWidgets(
      'RTL account rows retain their actions at phone and desktop widths',
      (tester) async {
    var opened = false;
    for (final width in [360.0, 900.0]) {
      tester.view.physicalSize = Size(width, 800);
      tester.view.devicePixelRatio = 1;
      await tester.pumpWidget(MaterialApp(
        theme: AppTheme.light,
        home: Directionality(
            textDirection: TextDirection.rtl,
            child: Scaffold(
              body: ListView(padding: const EdgeInsets.all(16), children: [
                const AccountProfileHeader(name: 'حساب'),
                const SizedBox(height: 14),
                AccountMenuCard(children: [
                  AccountMenuRow(
                      title: 'إعدادات الحساب',
                      icon: Icons.settings_outlined,
                      onTap: () => opened = true),
                  AccountMenuRow(
                      title: 'تسجيل الخروج',
                      icon: Icons.logout,
                      danger: true,
                      onTap: () {}),
                ]),
              ]),
            )),
      ));
      await tester.pumpAndSettle();
      expect(find.byIcon(Icons.arrow_back_ios_new_rounded), findsNWidgets(2));
      await tester.tap(find.text('إعدادات الحساب'));
      await tester.pumpAndSettle();
      expect(opened, isTrue);
      expect(tester.takeException(), isNull);
      opened = false;
    }
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
  });

  testWidgets('Dashboard cards and compact action render and respond',
      (tester) async {
    var pressed = false;
    await tester.pumpWidget(MaterialApp(
        theme: AppTheme.light,
        home: Directionality(
            textDirection: TextDirection.rtl,
            child: Scaffold(
              body: ListView(padding: const EdgeInsets.all(16), children: [
                const DashboardSummaryCard(
                    title: 'السيارات',
                    icon: Icons.directions_car,
                    primaryLabel: 'الإجمالي',
                    primaryValue: '2',
                    segments: [
                      DashboardSegment(2, AppColors.success)
                    ],
                    statRows: [
                      [
                        DashboardStat('متاحة', 2, AppColors.success,
                            DashboardTones.successSurface)
                      ]
                    ]),
                AppButton(
                    label: 'حفظ',
                    fullWidth: false,
                    onPressed: () => pressed = true),
              ]),
            ))));
    await tester.pumpAndSettle();
    expect(find.text('السيارات'), findsOneWidget);
    await tester.tap(find.text('حفظ'));
    await tester.pumpAndSettle();
    expect(pressed, isTrue);
    expect(tester.takeException(), isNull);
  });
}
