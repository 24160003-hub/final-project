import 'package:ev_yemen/core/services/active_role_session.dart';
import 'package:ev_yemen/features/account_selection/account_type_selection_screen.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  setUp(() => SharedPreferences.setMockInitialValues({}));

  Future<void> openProviderLogin(WidgetTester tester) async {
    await tester.binding.setSurfaceSize(const Size(800, 1000));
    await tester.pumpWidget(const MaterialApp(
      home: AccountTypeSelectionScreen(),
    ));

    await tester.tap(find.text('مزود خدمة'));
    await tester.tap(find.text('متابعة'));
    await tester.pumpAndSettle();

    expect(find.text('تسجيل الدخول'), findsWidgets);
    expect((await ActiveRoleSessionStore.instance.load())?.role,
        ActiveUserRole.serviceProvider);
  }

  testWidgets('screen back arrow returns to account type selection',
      (tester) async {
    await openProviderLogin(tester);

    await tester.tap(find.byTooltip('رجوع'));
    await tester.pumpAndSettle();

    expect(find.text('اختر نوع الحساب المناسب'), findsOneWidget);
    expect(tester.takeException(), isNull);
    await tester.binding.setSurfaceSize(null);
  });

  testWidgets('Android system back returns to account type selection',
      (tester) async {
    await openProviderLogin(tester);

    await tester.binding.handlePopRoute();
    await tester.pumpAndSettle();

    expect(find.text('اختر نوع الحساب المناسب'), findsOneWidget);
    expect(tester.takeException(), isNull);
    await tester.binding.setSurfaceSize(null);
  });

  testWidgets('provider signup back returns through login to selection',
      (tester) async {
    await openProviderLogin(tester);
    await tester.tap(find.text('ليس لديك حساب؟ إنشاء حساب جديد'));
    await tester.pumpAndSettle();
    expect(find.text('إنشاء حساب مزود خدمة'), findsOneWidget);

    await tester.tap(find.byTooltip('رجوع'));
    await tester.pumpAndSettle();
    expect(find.text('تسجيل الدخول'), findsWidgets);

    await tester.binding.handlePopRoute();
    await tester.pumpAndSettle();
    expect(find.text('اختر نوع الحساب المناسب'), findsOneWidget);
    await tester.binding.setSurfaceSize(null);
  });
}
