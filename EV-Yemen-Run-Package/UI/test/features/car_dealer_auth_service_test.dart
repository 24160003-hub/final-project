import 'dart:convert';
import 'dart:io';

import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

import 'package:ev_yemen/core/api/api_client.dart';
import 'package:ev_yemen/core/services/provider_auth_service.dart';
import 'package:ev_yemen/features/car_dealer/dealer_auth_service.dart';

void main() {
  test('dealer login uses shared API client and stores only dealer token',
      () async {
    final tokenStore = _MemoryTokenStore();
    final client = MockClient((request) async {
      expect(request.url.path, '/api/auth/login');
      final body = jsonDecode(request.body) as Map<String, dynamic>;
      expect(body['identifier'], 'dealer@example.com');
      expect(body['password'], 'Dealer@123');
      return http.Response(
        jsonEncode({
          'data': {
            'token': 'sanctum-dealer-token',
            'user': {
              'id': 12,
              'role': 'car_dealer',
              'verification_status': 'approved'
            },
          },
        }),
        200,
        headers: {'content-type': 'application/json'},
      );
    });
    final auth = DealerAuthService(
      api: ApiClient(client: client, baseUrl: 'https://ev-yemen.test/api/'),
      tokenStore: tokenStore,
    );

    final user = await auth.login(
      identifier: ' dealer@example.com ',
      password: 'Dealer@123',
    );

    expect(user['role'], 'car_dealer');
    expect(tokenStore.token, 'sanctum-dealer-token');
  });

  test('dealer verification resend uses the public API without a token',
      () async {
    final client = MockClient((request) async {
      expect(request.method, 'POST');
      expect(request.url.path, '/api/car-dealers/email/resend');
      expect(request.headers.containsKey('authorization'), isFalse);
      expect(jsonDecode(request.body), {'email': 'dealer@example.com'});
      return http.Response.bytes(
        utf8.encode(jsonEncode({
          'message': 'إذا كان البريد مرتبطًا بحساب غير مؤكد، فستصلك رسالة.'
        })),
        202,
        headers: {'content-type': 'application/json'},
      );
    });
    final auth = DealerAuthService(
      api: ApiClient(client: client, baseUrl: 'https://ev-yemen.test/api/'),
      tokenStore: _MemoryTokenStore(),
    );

    await auth.resendVerification(' dealer@example.com ');
  });
  test('dealer registration posts to API and confirms pending role', () async {
    final tempDirectory =
        await Directory.systemTemp.createTemp('dealer-auth-test-');
    final storeImage = File('${tempDirectory.path}/store.jpg');
    final identity = File('${tempDirectory.path}/identity.jpg');
    await storeImage.writeAsBytes([1, 2, 3]);
    await identity.writeAsBytes([4, 5, 6]);
    final client = MockClient((request) async {
      expect(request.url.path, '/api/car-dealers');
      expect(
        request.headers['content-type'],
        startsWith('multipart/form-data;'),
      );
      final body = request.body;
      expect(body, contains('معرض الاختبار'));
      expect(body, contains('dealer@example.com'));
      expect(body, contains('store_image'));
      expect(body, contains('documents[identity]'));
      return http.Response.bytes(
        utf8.encode(jsonEncode({
          'data': {
            'verification_status': 'pending',
            'user': {'id': 12, 'role': 'car_dealer'},
          },
        })),
        201,
        headers: {'content-type': 'application/json'},
      );
    });
    final auth = DealerAuthService(
      api: ApiClient(client: client, baseUrl: 'https://ev-yemen.test/api/'),
      tokenStore: _MemoryTokenStore(),
    );

    final user = await auth.register(
      fields: {'name': 'معرض الاختبار', 'email': 'dealer@example.com'},
      filePaths: {
        'store_image': storeImage.path,
        'documents[identity]': identity.path,
      },
    );

    expect(user['role'], 'car_dealer');
    await tempDirectory.delete(recursive: true);
  });

  test('pending login surfaces Laravel approval response without saving token',
      () async {
    final tokenStore = _MemoryTokenStore();
    final client = MockClient((_) async => http.Response.bytes(
          utf8.encode(jsonEncode({
            'code': 'dealer_pending',
            'message': 'طلبك قيد المراجعة',
          })),
          403,
          headers: {'content-type': 'application/json'},
        ));
    final auth = DealerAuthService(
      api: ApiClient(client: client, baseUrl: 'https://ev-yemen.test/api/'),
      tokenStore: tokenStore,
    );

    await expectLater(
      auth.login(identifier: 'dealer@example.com', password: 'Dealer@123'),
      throwsA(isA<ApiException>()
          .having((error) => error.code, 'code', 'dealer_pending')),
    );
    expect(tokenStore.token, isNull);
  });

  test('dealer session restoration validates me and logout revokes token',
      () async {
    final tokenStore = _MemoryTokenStore()..token = 'saved-dealer-token';
    final client = MockClient((request) async {
      expect(request.headers['authorization'], 'Bearer saved-dealer-token');
      if (request.method == 'GET') {
        expect(request.url.path, '/api/auth/car-dealer/me');
        return http.Response(
          jsonEncode({
            'data': {
              'user': {'id': 12, 'role': 'car_dealer'},
            },
          }),
          200,
          headers: {'content-type': 'application/json'},
        );
      }
      expect(request.method, 'POST');
      expect(request.url.path, '/api/auth/logout');
      return http.Response.bytes(
        utf8.encode(jsonEncode({'message': 'تم تسجيل الخروج'})),
        200,
        headers: {'content-type': 'application/json'},
      );
    });
    final auth = DealerAuthService(
      api: ApiClient(client: client, baseUrl: 'https://ev-yemen.test/api/'),
      tokenStore: tokenStore,
    );

    expect((await auth.currentUser())?['role'], 'car_dealer');
    await auth.logout();
    expect(tokenStore.token, isNull);
  });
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
