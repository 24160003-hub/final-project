import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:ev_yemen/core/theme/app_theme.dart';
import 'package:ev_yemen/core/widgets/account_profile_components.dart';
import 'package:ev_yemen/core/widgets/app_shared_components.dart';
import 'package:ev_yemen/core/widgets/platform_rating_action.dart';

void main() {
  testWidgets('RTL account menu text and back arrow render on opposite sides',
      (tester) async {
    tester.view.physicalSize = const Size(400, 800);
    tester.view.devicePixelRatio = 1;
    var tapped = false;
    await tester.pumpWidget(MaterialApp(
        theme: AppTheme.light,
        home: Scaffold(
          body: Directionality(
              textDirection: TextDirection.rtl,
              child: Material(
                child: AccountMenuCard(children: [
                  AccountMenuRow(
                      title: 'إعدادات الحساب',
                      subtitle: 'تفاصيل الحساب',
                      icon: Icons.settings_outlined,
                      onTap: () => tapped = true),
                ]),
              )),
        )));
    await tester.pumpAndSettle();
    expect(tester.takeException(), isNull);
    expect(find.text('إعدادات الحساب'), findsOneWidget);
    final title = tester.getRect(find.text('إعدادات الحساب'));
    expect(tester.getCenter(find.byIcon(Icons.settings_outlined)).dx,
        greaterThan(title.right));
    expect(tester.getCenter(find.byIcon(Icons.arrow_back_ios_new_rounded)).dx,
        lessThan(title.left));
    await tester.tap(find.text('إعدادات الحساب'));
    expect(tapped, isTrue);
    tester.view.resetPhysicalSize();
    tester.view.resetDevicePixelRatio();
  });

  testWidgets('Review action stays beneath the review content', (tester) async {
    tester.view.physicalSize = const Size(400, 800);
    tester.view.devicePixelRatio = 1;
    await tester.pumpWidget(MaterialApp(
        theme: AppTheme.light,
        home: Scaffold(
          body: Directionality(
              textDirection: TextDirection.rtl,
              child: Column(children: [
                const Expanded(
                    child: Center(
                        child: ReviewEntryCard(
                            title: 'اسم العميل',
                            stars: '5',
                            comment: 'تعليق'))),
                PlatformRatingAction(onPressed: () {}),
              ])),
        )));
    await tester.pumpAndSettle();
    expect(tester.getCenter(find.text('تقييم منصة EV Yemen')).dy,
        greaterThan(tester.getCenter(find.text('تعليق')).dy));
    expect(tester.takeException(), isNull);
    tester.view.resetPhysicalSize();
    tester.view.resetDevicePixelRatio();
  });

  testWidgets('Platform rating dialog sends the selected stars and comment',
      (tester) async {
    tester.view.physicalSize = const Size(400, 800);
    tester.view.devicePixelRatio = 1;
    int? sentStars;
    String? sentComment;
    await tester.pumpWidget(MaterialApp(
        theme: AppTheme.light,
        home: Builder(
            builder: (context) => Scaffold(
                  body: TextButton(
                      onPressed: () => showPlatformRatingDialog(context,
                              (stars, comment) async {
                            sentStars = stars;
                            sentComment = comment;
                            return true;
                          }),
                      child: const Text('فتح')),
                ))));
    await tester.tap(find.text('فتح'));
    await tester.pumpAndSettle();
    await tester.tap(find.byTooltip('3 نجوم'));
    await tester.enterText(find.byType(TextField), 'تعليق');
    await tester.tap(find.text('إرسال التقييم'));
    await tester.pumpAndSettle();
    expect(sentStars, 3);
    expect(sentComment, 'تعليق');
    tester.view.resetPhysicalSize();
    tester.view.resetDevicePixelRatio();
  });

  testWidgets('Navigation uses icon pill and keeps tab taps working',
      (tester) async {
    tester.view.physicalSize = const Size(400, 800);
    tester.view.devicePixelRatio = 1;
    var selected = -1;
    await tester.pumpWidget(MaterialApp(
        theme: AppTheme.light,
        home: Directionality(
          textDirection: TextDirection.rtl,
          child: Scaffold(
              body: const SizedBox.expand(),
              bottomNavigationBar: UnifiedBottomNavBar(
                  index: 0,
                  onTap: (value) => selected = value,
                  items: const [
                    UnifiedNavItem('الموقع', Icons.place_outlined),
                    UnifiedNavItem('التقييمات', Icons.star_outline)
                  ])),
        )));
    await tester.pumpAndSettle();
    expect(find.text('الموقع'), findsOneWidget);
    expect(find.text('التقييمات'), findsOneWidget);
    await tester.tap(find.text('التقييمات'));
    expect(selected, 1);
    expect(tester.takeException(), isNull);
    tester.view.resetPhysicalSize();
    tester.view.resetDevicePixelRatio();
  });
}
