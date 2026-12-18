import 'package:ev_yemen/features/service_provider/auth/provider_signup_screen.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  testWidgets('provider signup validates required fields before API submission',
      (tester) async {
    await tester.pumpWidget(
      const MaterialApp(
        home: ProviderSignupScreen(subtype: 'مزود خدمة'),
      ),
    );

    await tester.tap(find.text('إنشاء حساب').last);
    await tester.pumpAndSettle();

    expect(find.text('أدخل رقم هاتف يمني صالحاً'), findsOneWidget);
    expect(find.text('أدخل بريداً إلكترونياً صالحاً'), findsOneWidget);
    expect(
      find.text('يرجى إكمال البيانات المطلوبة ورفع الوثائق وتحديد الموقع.'),
      findsOneWidget,
    );
  });
}
