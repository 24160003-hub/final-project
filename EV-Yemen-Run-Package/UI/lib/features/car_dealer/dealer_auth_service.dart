import 'package:flutter_secure_storage/flutter_secure_storage.dart';

import '../../core/api/api_client.dart';
import '../../core/services/provider_auth_service.dart';

/// Authentication and registration for car dealers, using the shared API
/// client and secure-token implementation with a role-specific token key.
class DealerAuthService {
  DealerAuthService({
    ApiClient? api,
    ProviderTokenStore? tokenStore,
  })  : _api = api ?? ApiClient(),
        _tokenStore = tokenStore ??
            SecureProviderTokenStore(
              storage: const FlutterSecureStorage(),
              key: _tokenKey,
            );

  static final DealerAuthService instance = DealerAuthService();
  static const _tokenKey = 'ev_yemen.car_dealer.sanctum_token';

  final ApiClient _api;
  final ProviderTokenStore _tokenStore;

  Future<Map<String, dynamic>> login({
    required String identifier,
    required String password,
  }) async {
    await _tokenStore.delete();
    final response = await _api.post(
      'auth/login',
      body: {'identifier': identifier.trim(), 'password': password},
    );
    final data = response['data'];
    final user = data is Map ? data['user'] : null;
    final token = data is Map ? data['token'] : null;
    if (user is! Map || token is! String || token.isEmpty) {
      throw const ApiException(
        code: 'invalid_response',
        message: 'استجابة تسجيل دخول وكيل السيارات غير مكتملة.',
      );
    }
    final userData = Map<String, dynamic>.from(user);
    if (userData['role'] != 'car_dealer') {
      throw const ApiException(
        statusCode: 403,
        code: 'wrong_role',
        message: 'هذا الحساب ليس حساب وكيل سيارات.',
      );
    }
    await _tokenStore.write(token);
    return userData;
  }

  Future<Map<String, dynamic>> register({
    required Map<String, String> fields,
    required Map<String, String> filePaths,
  }) async {
    final response = await _api.postMultipart(
      'car-dealers',
      fields: fields,
      filePaths: filePaths,
    );
    final data = response['data'];
    final user = data is Map ? data['user'] : null;
    if (user is! Map ||
        user['role'] != 'car_dealer' ||
        data['verification_status'] != 'pending') {
      throw const ApiException(
        code: 'invalid_registration_response',
        message: 'استجابة التسجيل غير مكتملة؛ لم يتم تأكيد إنشاء الحساب.',
      );
    }
    return Map<String, dynamic>.from(user);
  }

  Future<void> resendVerification(String email) async {
    await _api.post(
      'car-dealers/email/resend',
      body: {'email': email.trim()},
    );
  }

  Future<Map<String, dynamic>?> currentUser() async {
    final token = await _tokenStore.read();
    if (token == null || token.isEmpty) return null;
    try {
      final response = await _api.get('auth/car-dealer/me', bearerToken: token);
      final data = response['data'];
      final user = data is Map ? data['user'] : null;
      if (user is! Map || user['role'] != 'car_dealer') {
        await _tokenStore.delete();
        return null;
      }
      return Map<String, dynamic>.from(user);
    } on ApiException catch (error) {
      if (error.statusCode == 401 || error.statusCode == 403) {
        await _tokenStore.delete();
        return null;
      }
      rethrow;
    }
  }

  Future<void> logout() async {
    final token = await _tokenStore.read();
    try {
      if (token != null && token.isNotEmpty) {
        await _api.post('auth/logout', bearerToken: token);
      }
    } finally {
      await _tokenStore.delete();
    }
  }

  Future<String?> readToken() => _tokenStore.read();
}
