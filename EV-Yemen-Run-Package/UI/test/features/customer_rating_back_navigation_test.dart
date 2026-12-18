import 'package:ev_yemen/features/customer/customer_screens.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:ev_yemen/features/customer/services/customer_api_transport.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  setUp(() {
    SharedPreferences.setMockInitialValues({});
    customerApiTransportOverride = null;
  });

  tearDown(() {
    customerApiTransportOverride = null;
  });

  testWidgets('system back closes the rating dialog safely', (tester) async {
    customerApiTransportOverride = ({
      required method,
      required uri,
      required headers,
      body,
    }) async {
      return const ApiTransportResponse(
        statusCode: 200,
        body: '{"data":{"station_id":1,"station_name":"محطة اختبار"}}',
      );
    };
    await tester.pumpWidget(const MaterialApp(
      home: CustomerPlaceDetailScreen(
        title: 'محطة اختبار',
        kind: 'محطة',
        stationId: 1,
        isGuest: true,
      ),
    ));
    await tester.pumpAndSettle();
    await tester.pump(const Duration(seconds: 1));
    await tester.pumpAndSettle();
    expect(
      tester.widget<CustomerPlaceDetailScreen>(
        find.byType(CustomerPlaceDetailScreen),
      ).stationId,
      1,
    );
    final addRating = find.text('أضف تقييماً');
    await tester.scrollUntilVisible(
      addRating,
      400,
      scrollable: find.byType(Scrollable).first,
    );
    await tester.tap(addRating);
    await tester.pumpAndSettle();
    expect(find.byType(AlertDialog), findsOneWidget);

    await tester.binding.handlePopRoute();
    await tester.pumpAndSettle();
    expect(find.byType(AlertDialog), findsNothing);
  });
}
