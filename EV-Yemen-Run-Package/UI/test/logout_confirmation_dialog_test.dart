import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:ev_yemen/core/widgets/logout_confirmation_dialog.dart';

void main() {
  testWidgets('logout actions are side by side and cancel keeps session',
      (tester) async {
    var logoutCount = 0;
    await tester.binding.setSurfaceSize(const Size(800, 600));
    await tester.pumpWidget(MaterialApp(
      home: Builder(
        builder: (context) => Scaffold(
          body: ElevatedButton(
            onPressed: () async {
              if (await showLogoutConfirmationDialog(context)) logoutCount++;
            },
            child: const Text('Open'),
          ),
        ),
      ),
    ));

    await tester.tap(find.text('Open'));
    await tester.pumpAndSettle();
    final cancel = tester.getRect(find.text('إلغاء'));
    final logout = tester.getRect(find.text('تسجيل الخروج').last);
    expect((cancel.center.dy - logout.center.dy).abs(), lessThan(1));
    expect(logout.center.dx, greaterThan(cancel.center.dx));

    await tester.tap(find.text('إلغاء'));
    await tester.pumpAndSettle();
    expect(logoutCount, 0);

    await tester.binding.setSurfaceSize(null);
  });

  testWidgets('confirm action returns true for logout', (tester) async {
    var logoutCount = 0;
    await tester.pumpWidget(MaterialApp(
      home: Builder(
        builder: (context) => Scaffold(
          body: ElevatedButton(
            onPressed: () async {
              if (await showLogoutConfirmationDialog(context)) logoutCount++;
            },
            child: const Text('Open'),
          ),
        ),
      ),
    ));

    await tester.tap(find.text('Open'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('تسجيل الخروج').last);
    await tester.pumpAndSettle();
    expect(logoutCount, 1);
  });
}
