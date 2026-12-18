import 'package:ev_yemen/core/services/business_approval_store.dart';
import 'package:ev_yemen/core/widgets/business_approval_screen.dart';
import 'package:ev_yemen/features/account_selection/account_type_selection_screen.dart';
import 'package:flutter/material.dart';

import 'package:flutter_test/flutter_test.dart';

void main() {
  testWidgets('Car Dealer login requests email instead of phone',
      (tester) async {
    await tester.pumpWidget(
      const MaterialApp(
        home: AccountLoginScreen(accountType: AccountType.carDealer),
      ),
    );

    expect(find.text('البريد الإلكتروني'), findsOneWidget);
    expect(find.text('name@example.com'), findsOneWidget);
    expect(find.text('رقم الهاتف'), findsNothing);
    expect(
      tester.widget<TextField>(find.byType(TextField).first).keyboardType,
      TextInputType.emailAddress,
    );

    await tester.tap(find.text('تسجيل الدخول').last);
    await tester.pumpAndSettle();

    expect(find.text('أدخل بريدًا إلكترونيًا صالحًا.'), findsOneWidget);
  });

  testWidgets('dealer pending screen explains email confirmation and review',
      (tester) async {
    await tester.pumpWidget(
      const MaterialApp(
        home: BusinessApprovalScreen(
          businessKey: 'car_dealer',
          businessTitle: 'وكيل السيارات',
          statusOverride: BusinessApprovalStatus.pending,
          email: 'dealer@example.com',
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('قيد مراجعة الأدمن'), findsOneWidget);
    expect(find.text('أكد بريدك الإلكتروني'), findsOneWidget);
    expect(find.text('إعادة إرسال رابط التأكيد'), findsOneWidget);
    expect(find.textContaining('dealer@example.com'), findsOneWidget);
  });
}
