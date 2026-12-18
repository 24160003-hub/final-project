import 'package:ev_yemen/features/account_selection/account_type_selection_screen.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  setUp(() => SharedPreferences.setMockInitialValues({}));

  Future<void> selectAccount(WidgetTester tester, String label) async {
    await tester.binding.setSurfaceSize(const Size(800, 1000));
    await tester.pumpWidget(const MaterialApp(
      home: AccountTypeSelectionScreen(),
    ));
    await tester.tap(find.text(label).first);
    await tester.tap(find.text('متابعة'));
    await tester.pumpAndSettle();
  }

  testWidgets('customer signup returns to welcome then account selection',
      (tester) async {
    await selectAccount(tester, 'عميل');
    await tester.tap(find.text('إنشاء حساب'));
    await tester.pumpAndSettle();
    await tester.binding.handlePopRoute();
    await tester.pumpAndSettle();
    expect(find.text('مرحباً بك في EV Yemen'), findsOneWidget);

    await tester.binding.handlePopRoute();
    await tester.pumpAndSettle();
    expect(find.text('اختر نوع الحساب المناسب'), findsOneWidget);
    await tester.binding.setSurfaceSize(null);
  });

  testWidgets('dealer signup back arrow returns through login to selection',
      (tester) async {
    await selectAccount(tester, 'وكيل سيارات');
    await tester.tap(find.text('ليس لديك حساب؟ إنشاء حساب جديد'));
    await tester.pumpAndSettle();
    expect(find.text('إنشاء حساب وكيل سيارات'), findsOneWidget);

    await tester.tap(find.byTooltip('رجوع'));
    await tester.pumpAndSettle();
    expect(find.text('تسجيل الدخول'), findsWidgets);

    await tester.tap(find.byTooltip('رجوع'));
    await tester.pumpAndSettle();
    expect(find.text('اختر نوع الحساب المناسب'), findsOneWidget);
    await tester.binding.setSurfaceSize(null);
  });

  testWidgets('station owner registration back returns to login and selection',
      (tester) async {
    await selectAccount(tester, 'صاحب محطة');
    await tester.tap(find.text('إنشاء حساب جديد'));
    await tester.pumpAndSettle();
    await tester.tap(find.byTooltip('رجوع'));
    await tester.pumpAndSettle();
    expect(find.text('أدخل بيانات حساب صاحب المحطة للمتابعة.'), findsOneWidget);

    await tester.binding.handlePopRoute();
    await tester.pumpAndSettle();
    expect(find.text('اختر نوع الحساب المناسب'), findsOneWidget);
    await tester.binding.setSurfaceSize(null);
  });
}
