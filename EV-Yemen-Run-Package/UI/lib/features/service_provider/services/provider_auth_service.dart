import '../../../core/services/api_client.dart';

class ProviderAuthService {
  ProviderAuthService._();

  static final ProviderAuthService instance = ProviderAuthService._();
  final ApiClient _api = ApiClient.instance;

  Future<Map<String, dynamic>> ratings() async {
    final response = await _api.get('auth/service-provider/ratings');
    final data = response['data'];
    return data is Map ? Map<String, dynamic>.from(data) : <String, dynamic>{};
  }

  Future<void> ratePlatform({required int stars, String? comment}) async {
    await _api.post('auth/service-provider/ratings/platform', body: {
      'number_of_stars': stars,
      if (comment != null && comment.trim().isNotEmpty) 'comment': comment.trim(),
    });
  }

  Future<void> login({
    required String identifier,
    required String password,
  }) async {
    final response = await _api.post(
      'auth/login',
      authenticated: false,
      body: {'identifier': identifier.trim(), 'password': password},
    );
    final data = response['data'];
    final user = data is Map ? data['user'] : null;
    final token = data is Map ? data['token'] : null;
    if (user is! Map || token is! String || token.isEmpty) {
      throw const ApiException(
        statusCode: 500,
        code: 'invalid_response',
        message: 'استجابة تسجيل الدخول من الخادم غير مكتملة.',
      );
    }
    if (user['role'] != 'service_provider') {
      throw const ApiException(
        statusCode: 403,
        code: 'wrong_role',
        message: 'هذا الحساب ليس حساب مزود خدمة.',
      );
    }
    await _api.saveToken(token);
  }

  Future<Map<String, dynamic>> currentUser() async {
    try {
      final response = await _api.get('auth/me');
      final data = response['data'];
      final user = data is Map ? data['user'] : null;
      if (user is! Map || user['role'] != 'service_provider') {
        await _api.clearToken();
        throw const ApiException(
          statusCode: 403,
          code: 'wrong_role',
          message: 'هذا الحساب غير مصرح له باستخدام واجهة مزود الخدمة.',
        );
      }
      return Map<String, dynamic>.from(user);
    } on ApiException catch (error) {
      if (error.statusCode == 401 || error.statusCode == 403) {
        await _api.clearToken();
      }
      rethrow;
    }
  }

  Future<void> logout() async {
    try {
      await _api.post('auth/logout');
    } finally {
      await _api.clearToken();
    }
  }
}
