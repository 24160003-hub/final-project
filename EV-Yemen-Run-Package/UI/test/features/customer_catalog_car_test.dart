import 'package:flutter_test/flutter_test.dart';
import 'package:flutter/material.dart';
import 'package:ev_yemen/features/customer/models/customer_catalog_car.dart';
import 'package:ev_yemen/features/customer/models/customer_vehicle_selection.dart';
import 'package:ev_yemen/core/widgets/branch_management_card.dart';

void main() {
  test('route selection uses the saved current vehicle among several cars', () {
    expect(
      selectedCustomerVehicleModelId(
        vehicles: [
          {'model_id': 3},
          {'model_id': 9},
        ],
        currentModelId: 9,
      ),
      9,
    );
  });

  test(
      'route selection asks for a choice only when multiple cars have no current',
      () {
    expect(
      selectedCustomerVehicleModelId(
        vehicles: [
          {'model_id': 3},
          {'model_id': 9},
        ],
      ),
      isNull,
    );
  });

  test('route selection uses the only saved vehicle', () {
    expect(
      selectedCustomerVehicleModelId(
        vehicles: [
          {'model_id': '3'},
        ],
      ),
      3,
    );
  });

  test('maps persisted car condition and approved branch verification', () {
    final car = CustomerCatalogCar.fromApi({
      'car_id': 7,
      'condition': 'new',
      'mileage_km': 0,
      'showroom_review_status': 'approved',
      'images': [
        {'url': '/car/1'},
        {'url': '/car/2'},
        {'url': '/car/3'},
        {'url': '/car/4'},
      ],
    });

    expect(car.condition, 'new');
    expect(car.mileageKm, 0);
    expect(car.showroomVerified, isTrue);
    expect(car.imageUrls, ['/car/1', '/car/2', '/car/3', '/car/4']);
  });

  test('does not show branch verification for a pending branch', () {
    final car = CustomerCatalogCar.fromApi({
      'car_id': 8,
      'condition': 'used',
      'mileage_km': 48120,
      'car_status': 'unavailable',
      'is_available': false,
      'showroom_review_status': 'pending',
    });

    expect(car.condition, 'used');
    expect(car.mileageKm, 48120);
    expect(car.isAvailable, isFalse);
    expect(car.showroomVerified, isFalse);
  });

  testWidgets('approved dealer branch shows icon only', (tester) async {
    await tester.pumpWidget(MaterialApp(
      home: Scaffold(
        body: BranchManagementCard(
          name: 'فرع الاختبار',
          status: 'approved',
          details: const [],
          showApprovalText: false,
          showVerifiedIcon: true,
        ),
      ),
    ));

    expect(find.byIcon(Icons.verified), findsOneWidget);
    expect(find.text('معتمد'), findsNothing);
  });

  testWidgets('pending dealer branch has no verification icon', (tester) async {
    await tester.pumpWidget(MaterialApp(
      home: Scaffold(
        body: BranchManagementCard(
          name: 'فرع الاختبار',
          status: 'pending',
          details: const [],
          showApprovalText: false,
          showVerifiedIcon: true,
        ),
      ),
    ));

    expect(find.byIcon(Icons.verified), findsNothing);
    expect(find.text('معتمد'), findsNothing);
  });
}
