import 'dart:convert';
import 'dart:io';

import 'package:ev_yemen/core/api/api_client.dart';
import 'package:ev_yemen/core/services/provider_auth_service.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

class MemoryTokenStore implements ProviderTokenStore {
  String? token;

  @override
  Future<String?> read() async => token;

  @override
  Future<void> write(String value) async => token = value;

  @override
  Future<void> delete() async => token = null;
}

void main() {
  group('ProviderAuthService', () {
    test('branch image requests reject successful non-image responses',
        () async {
      late http.Request captured;
      final tokenStore = MemoryTokenStore()..token = 'sanctum-token';
      final service = ProviderAuthService(
        api: ApiClient(
          baseUrl: 'http://192.168.1.20:8000/api',
          client: MockClient((request) async {
            captured = request;
            return http.Response(
              '<html>not an image</html>',
              200,
              headers: {'content-type': 'text/html; charset=UTF-8'},
            );
          }),
        ),
        tokenStore: tokenStore,
      );

      await expectLater(
        service.fetchBranchImage(21),
        throwsA(isA<ApiException>().having(
          (error) => error.code,
          'code',
          'invalid_file_content_type',
        )),
      );
      expect(captured.url.host, '192.168.1.20');
      expect(
          captured.url.path, '/api/auth/service-provider/facilities/21/image');
      expect(captured.headers['authorization'], 'Bearer sanctum-token');
    });

    test('branch image requests accept image content types', () async {
      final tokenStore = MemoryTokenStore()..token = 'sanctum-token';
      final bytes = [137, 80, 78, 71, 13, 10, 26, 10];
      final service = ProviderAuthService(
        api: ApiClient(
          baseUrl: 'http://192.168.1.20:8000/api',
          client: MockClient((_) async => http.Response.bytes(
                bytes,
                200,
                headers: {'content-type': 'image/png'},
              )),
        ),
        tokenStore: tokenStore,
      );

      expect(await service.fetchBranchImage(21), bytes);
    });

    test('branch documents use the authenticated binary API endpoint',
        () async {
      late http.Request captured;
      final tokenStore = MemoryTokenStore()..token = 'sanctum-token';
      final pdfBytes = '%PDF-1.4\nfixture\n'.codeUnits;
      final service = ProviderAuthService(
        api: ApiClient(
          baseUrl: 'http://192.168.1.20:8000/api',
          client: MockClient((request) async {
            captured = request;
            return http.Response.bytes(
              pdfBytes,
              200,
              headers: {'content-type': 'application/pdf'},
            );
          }),
        ),
        tokenStore: tokenStore,
      );

      expect(await service.fetchBranchDocument(31, 41), pdfBytes);
      expect(captured.url.path,
          '/api/auth/service-provider/facilities/31/documents/41');
      expect(captured.headers['authorization'], 'Bearer sanctum-token');
    });

    test('registration sends form fields and files without creating a session',
        () async {
      final directory = await Directory.systemTemp.createTemp('ev-provider-');
      try {
        final image = await File('${directory.path}/image.png')
            .writeAsString('image-bytes');
        final identity = await File('${directory.path}/identity.pdf')
            .writeAsString('identity-bytes');
        late http.Request captured;
        final tokens = MemoryTokenStore();
        final api = ApiClient(
          baseUrl: 'http://127.0.0.1:8000/api',
          client: MockClient((request) async {
            captured = request;
            return http.Response(
              jsonEncode({
                'data': {
                  'user': {'id': 12, 'role': 'service_provider'},
                  'verification_status': 'pending',
                  'service_provider_status': 'pending',
                },
              }),
              201,
            );
          }),
        );
        final service = ProviderAuthService(api: api, tokenStore: tokens);

        final user = await service.register(
          fields: {
            'name': 'Provider',
            'provider_subtype': 'workshop_owner',
          },
          filePaths: {
            'store_image': image.path,
            'documents[identity]': identity.path,
          },
        );

        expect(captured.url.path, '/api/service-providers');
        expect(
            captured.headers['content-type'], contains('multipart/form-data'));
        expect(captured.body, contains('name'));
        expect(captured.body, contains('Provider'));
        expect(captured.body, contains('documents[identity]'));
        expect(captured.body, contains('identity-bytes'));
        expect(user['role'], 'service_provider');
        expect(tokens.token, isNull);
      } finally {
        await directory.delete(recursive: true);
      }
    });

    test('surfaces Laravel field errors for registration', () async {
      final directory = await Directory.systemTemp.createTemp('ev-provider-');
      try {
        final file =
            await File('${directory.path}/file.pdf').writeAsString('content');
        final service = ProviderAuthService(
          api: ApiClient(
            baseUrl: 'http://127.0.0.1:8000/api',
            client: MockClient((_) async => http.Response(
                  jsonEncode({
                    'message': 'البيانات غير صحيحة.',
                    'errors': {
                      'email': ['البريد الإلكتروني مستخدم.'],
                      'documents.identity': ['هذا المستند مطلوب.'],
                    },
                  }),
                  422,
                  headers: {
                    'content-type': 'application/json; charset=utf-8',
                  },
                )),
          ),
          tokenStore: MemoryTokenStore(),
        );

        await expectLater(
          service.register(
            fields: {'name': 'Provider'},
            filePaths: {'store_image': file.path},
          ),
          throwsA(
            isA<ApiException>()
                .having((error) => error.statusCode, 'statusCode', 422)
                .having(
                  (error) => error.validationErrors['email'],
                  'email error',
                  'البريد الإلكتروني مستخدم.',
                )
                .having(
                  (error) => error.validationErrors['documents.identity'],
                  'document error',
                  'هذا المستند مطلوب.',
                ),
          ),
        );
      } finally {
        await directory.delete(recursive: true);
      }
    });

    test('posts identifier/password and saves provider token', () async {
      late http.Request captured;
      final tokens = MemoryTokenStore();
      final api = ApiClient(
        baseUrl: 'http://127.0.0.1:8000/api',
        client: MockClient((request) async {
          captured = request;
          return http.Response(
            jsonEncode({
              'data': {
                'token': 'sanctum-token',
                'user': {'id': 7, 'role': 'service_provider'},
              }
            }),
            200,
          );
        }),
      );
      final service = ProviderAuthService(api: api, tokenStore: tokens);

      final user = await service.login(
        identifier: 'owner@example.com',
        password: 'secret123',
      );

      expect(captured.method, 'POST');
      expect(captured.url.path, '/api/auth/login');
      expect(jsonDecode(captured.body), {
        'identifier': 'owner@example.com',
        'password': 'secret123',
      });
      expect(user['role'], 'service_provider');
      expect(tokens.token, 'sanctum-token');
    });

    test('checks current user with bearer token and clears revoked token',
        () async {
      final tokens = MemoryTokenStore()..token = 'expired-token';
      late http.Request captured;
      final api = ApiClient(
        baseUrl: 'http://127.0.0.1:8000/api',
        client: MockClient((request) async {
          captured = request;
          return http.Response(
              jsonEncode({'message': 'Unauthenticated.'}), 401);
        }),
      );
      final service = ProviderAuthService(api: api, tokenStore: tokens);

      expect(await service.currentUser(), isNull);
      expect(captured.url.path, '/api/auth/me');
      expect(captured.headers['authorization'], 'Bearer expired-token');
      expect(tokens.token, isNull);
    });

    test('loads provider profile using the Sanctum bearer token', () async {
      final tokens = MemoryTokenStore()..token = 'profile-token';
      late http.Request captured;
      final service = ProviderAuthService(
        api: ApiClient(
          baseUrl: 'http://127.0.0.1:8000/api',
          client: MockClient((request) async {
            captured = request;
            return http.Response(
              jsonEncode({
                'data': {
                  'profile': {
                    'user': {'id': 3, 'role': 'service_provider'},
                    'service_type': 'facility',
                    'facility': {'name': 'Workshop'},
                  },
                },
              }),
              200,
            );
          }),
        ),
        tokenStore: tokens,
      );

      final profile = await service.fetchProfile();

      expect(captured.method, 'GET');
      expect(captured.url.path, '/api/auth/service-provider/profile');
      expect(captured.headers['authorization'], 'Bearer profile-token');
      expect(profile['service_type'], 'facility');
      expect((profile['facility'] as Map)['name'], 'Workshop');
    });

    test('updates provider profile through Laravel with bearer token',
        () async {
      final tokens = MemoryTokenStore()..token = 'profile-token';
      late http.Request captured;
      final service = ProviderAuthService(
        api: ApiClient(
          baseUrl: 'http://127.0.0.1:8000/api',
          client: MockClient((request) async {
            captured = request;
            return http.Response(
              jsonEncode({
                'data': {
                  'profile': {
                    'user': {'id': 3, 'role': 'service_provider'},
                    'facility': {'name': 'Updated Workshop'},
                  },
                },
              }),
              200,
            );
          }),
        ),
        tokenStore: tokens,
      );

      final updated =
          await service.updateProfile({'business_name': 'Updated Workshop'});

      expect(captured.method, 'PATCH');
      expect(captured.url.path, '/api/auth/service-provider/profile');
      expect(captured.headers['authorization'], 'Bearer profile-token');
      expect(jsonDecode(captured.body), {'business_name': 'Updated Workshop'});
      expect((updated['facility'] as Map)['name'], 'Updated Workshop');
    });

    test('updates availability and notification preferences in Laravel', () async {
      final tokens = MemoryTokenStore()..token = 'settings-token';
      late http.Request captured;
      final service = ProviderAuthService(
        api: ApiClient(
          baseUrl: 'http://192.168.1.20:8000/api',
          client: MockClient((request) async {
            captured = request;
            return http.Response(
              jsonEncode({
                'data': {
                  'is_available': false,
                  'notification_preferences': {
                    'reviews': false,
                    'account': true,
                    'offers': true,
                  },
                  'settings_initialized': true,
                },
              }),
              200,
            );
          }),
        ),
        tokenStore: tokens,
      );

      final result = await service.updateProviderSettings(
        isAvailable: false,
        notificationPreferences: const {
          'reviews': false,
          'account': true,
          'offers': true,
        },
      );

      expect(captured.method, 'PATCH');
      expect(captured.url.path, '/api/auth/service-provider/settings');
      expect(captured.headers['authorization'], 'Bearer settings-token');
      expect(jsonDecode(captured.body), {
        'is_available': false,
        'notification_preferences': {
          'reviews': false,
          'account': true,
          'offers': true,
        },
      });
      expect(result['is_available'], false);
      expect(result['settings_initialized'], true);
    });

    test('verification documents are fetched from authenticated API', () async {
      final tokens = MemoryTokenStore()..token = 'documents-token';
      late http.Request captured;
      final service = ProviderAuthService(
        api: ApiClient(
          baseUrl: 'http://192.168.1.20:8000/api',
          client: MockClient((request) async {
            captured = request;
            return http.Response(
              jsonEncode({
                'data': {
                  'email_verified': true,
                  'request_status': 'approved',
                  'documents': [
                    {
                      'id': 11,
                      'type': 'identity',
                      'name': 'identity.pdf',
                      'available': true,
                    },
                  ],
                },
              }),
              200,
            );
          }),
        ),
        tokenStore: tokens,
      );

      final documents = await service.fetchVerificationDocuments();

      expect(captured.url.path,
          '/api/auth/service-provider/verification-documents');
      expect(captured.headers['authorization'], 'Bearer documents-token');
      expect(documents['request_status'], 'approved');
      expect((documents['documents'] as List).single['name'], 'identity.pdf');
    });

    test('logout calls Laravel and clears the local token', () async {
      final tokens = MemoryTokenStore()..token = 'active-token';
      late http.Request captured;
      final api = ApiClient(
        baseUrl: 'http://127.0.0.1:8000/api',
        client: MockClient((request) async {
          captured = request;
          return http.Response(jsonEncode({'message': 'ok'}), 200);
        }),
      );
      final service = ProviderAuthService(api: api, tokenStore: tokens);

      await service.logout();

      expect(captured.method, 'POST');
      expect(captured.url.path, '/api/auth/logout');
      expect(captured.headers['authorization'], 'Bearer active-token');
      expect(tokens.token, isNull);
    });

    test('maps login errors and never saves a token', () async {
      final tokens = MemoryTokenStore();
      final api = ApiClient(
        baseUrl: 'http://127.0.0.1:8000/api',
        client: MockClient((_) async => http.Response(
              jsonEncode({
                'message': 'بيانات الدخول غير صحيحة.',
                'code': 'invalid_credentials'
              }),
              401,
              headers: {'content-type': 'application/json; charset=utf-8'},
            )),
      );
      final service = ProviderAuthService(api: api, tokenStore: tokens);

      await expectLater(
        service.login(identifier: 'owner@example.com', password: 'wrongpass'),
        throwsA(isA<ApiException>()
            .having((error) => error.statusCode, 'statusCode', 401)),
      );
      expect(tokens.token, isNull);
    });
  });
}
