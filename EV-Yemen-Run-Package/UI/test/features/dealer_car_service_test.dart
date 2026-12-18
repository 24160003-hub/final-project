import 'dart:convert';
import 'dart:io';

import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

import 'package:ev_yemen/core/api/api_client.dart';
import 'package:ev_yemen/core/services/provider_auth_service.dart';
import 'package:ev_yemen/features/car_dealer/dealer_auth_service.dart';
import 'package:ev_yemen/features/car_dealer/dealer_car_service.dart';

void main() {
  test(
      'dealer cars are fetched from authenticated API and mapped from server data',
      () async {
    final client = MockClient((request) async {
      expect(request.method, 'GET');
      expect(request.url.path, '/api/auth/car-dealer/cars');
      expect(request.headers['authorization'], 'Bearer dealer-token');
      return http.Response(
          jsonEncode({
            'data': [
              {
                'id': 55,
                'manufacturer': 'Nissan',
                'model': 'Leaf',
                'year': 2022,
                'battery_kwh': 40,
                'range_km': 270,
                'connector': 'CHAdeMO',
                'price': 15000000,
                'status': 'available',
                'review_status': 'approved',
                'condition': 'used',
                'mileage_km': 48120,
                'images': [
                  {
                    'id': 4,
                    'url':
                        'https://ev-yemen.test/api/auth/car-dealer/cars/55/images/4'
                  }
                ],
              }
            ],
          }),
          200,
          headers: {'content-type': 'application/json'});
    });
    final service = _service(client);

    final cars = await service.list();

    expect(cars, hasLength(1));
    expect(cars.single.displayName, 'Nissan Leaf · 2022');
    expect(cars.single.rangeKm, '270');
    expect(cars.single.draft, isFalse);
    expect(cars.single.condition, 'used');
    expect(cars.single.mileageKm, '48120');
    expect(cars.single.primaryImagePath, contains('/images/4'));
  });

  test('adding a car uploads multipart images to Laravel with Sanctum token',
      () async {
    final directory = await Directory.systemTemp.createTemp('dealer-car-test-');
    final photo = File('${directory.path}/car.png')
      ..writeAsBytesSync([1, 2, 3]);
    final client = MockClient((request) async {
      expect(request.method, 'POST');
      expect(request.url.path, '/api/auth/car-dealer/cars');
      expect(request.headers['authorization'], 'Bearer dealer-token');
      expect(
          request.headers['content-type'], startsWith('multipart/form-data;'));
      final body = request.body;
      expect(body, contains('manufacturer'));
      expect(body, contains('images[0]'));
      expect(body, contains('car.png'));
      return http.Response(
          jsonEncode({
            'data': {
              'id': 89,
              'manufacturer': 'BYD',
              'model': 'Dolphin',
              'year': 2024,
              'battery_kwh': 44,
              'range_km': 400,
              'connector': 'GB/T',
              'price': 22000000,
              'status': 'available',
              'review_status': 'pending',
              'condition': 'new',
              'mileage_km': 0,
              'images': [],
            },
          }),
          201,
          headers: {'content-type': 'application/json'});
    });

    final saved = await _service(client).save(
      fields: {
        'manufacturer': 'BYD',
        'model': 'Dolphin',
        'year': '2024',
        'battery_kwh': '44',
        'range_km': '400',
        'condition': 'new',
        'mileage_km': '0',
        'connector': 'GB/T',
        'price': '22000000',
      },
      imagePaths: [photo.path],
    );

    expect(saved.id, '89');
    expect(saved.draft, isFalse);
    expect(saved.condition, 'new');
    expect(saved.mileageKm, '0');
    await directory.delete(recursive: true);
  });
}

DealerCarService _service(http.Client client) {
  return DealerCarService(
    api: ApiClient(client: client, baseUrl: 'https://ev-yemen.test/api/'),
    auth: DealerAuthService(
      api: ApiClient(client: client, baseUrl: 'https://ev-yemen.test/api/'),
      tokenStore: _MemoryTokenStore()..token = 'dealer-token',
    ),
  );
}

class _MemoryTokenStore implements ProviderTokenStore {
  String? token;
  @override
  Future<void> delete() async => token = null;
  @override
  Future<String?> read() async => token;
  @override
  Future<void> write(String value) async => token = value;
}
