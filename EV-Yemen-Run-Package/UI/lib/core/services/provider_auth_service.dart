import 'dart:typed_data';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';

import '../api/api_client.dart';

abstract interface class ProviderTokenStore {
  Future<String?> read();
  Future<void> write(String token);
  Future<void> delete();
}

class SecureProviderTokenStore implements ProviderTokenStore {
  SecureProviderTokenStore(
      {FlutterSecureStorage? storage, String key = _providerKey})
      : _storage = storage ?? const FlutterSecureStorage(),
        _key = key;

  final FlutterSecureStorage _storage;
  static const _providerKey = 'ev_yemen.service_provider.sanctum_token';
  final String _key;

  @override
  Future<String?> read() => _storage.read(key: _key);

  @override
  Future<void> write(String token) => _storage.write(key: _key, value: token);

  @override
  Future<void> delete() => _storage.delete(key: _key);
}

class ProviderAuthService {
  ProviderAuthService({
    ApiClient? api,
    ProviderTokenStore? tokenStore,
  })  : _api = api ?? ApiClient(),
        _tokenStore = tokenStore ?? SecureProviderTokenStore();

  static final ProviderAuthService instance = ProviderAuthService();

  final ApiClient _api;
  final ProviderTokenStore _tokenStore;

  Future<Map<String, dynamic>> login({
    required String identifier,
    required String password,
  }) async {
    // Do not let an earlier provider session survive a failed account switch.
    await _tokenStore.delete();
    final response = await _api.post(
      'auth/login',
      body: {'identifier': identifier.trim(), 'password': password},
    );
    final data = response['data'];
    if (data is! Map) {
      throw const ApiException(
        code: 'invalid_response',
        message: 'استجابة تسجيل الدخول من الخادم غير مكتملة.',
      );
    }
    final values = Map<String, dynamic>.from(data);
    final user = values['user'];
    final token = values['token'];
    if (user is! Map || token is! String || token.isEmpty) {
      throw const ApiException(
        code: 'invalid_response',
        message: 'استجابة تسجيل الدخول من الخادم غير مكتملة.',
      );
    }
    final userData = Map<String, dynamic>.from(user);
    if (userData['role'] != 'service_provider') {
      throw const ApiException(
        statusCode: 403,
        code: 'wrong_role',
        message: 'هذا الحساب ليس حساب مزود خدمة.',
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
      'service-providers',
      fields: fields,
      filePaths: filePaths,
    );
    final data = response['data'];
    if (data is! Map) {
      throw const ApiException(
        code: 'invalid_registration_response',
        message: 'استجابة التسجيل غير مكتملة؛ لم يتم اعتماد إنشاء الحساب.',
      );
    }
    final user = data['user'];
    if (user is! Map ||
        data['verification_status'] != 'pending' ||
        data['service_provider_status'] != 'pending') {
      throw const ApiException(
        code: 'invalid_registration_response',
        message: 'استجابة التسجيل غير مكتملة؛ لم يتم اعتماد إنشاء الحساب.',
      );
    }
    return Map<String, dynamic>.from(user);
  }

  Future<Map<String, dynamic>?> currentUser() async {
    final token = await _tokenStore.read();
    if (token == null || token.isEmpty) return null;

    try {
      final response = await _api.get('auth/me', bearerToken: token);
      final data = response['data'];
      final user = data is Map ? data['user'] : null;
      if (user is! Map || user['role'] != 'service_provider') {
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

  Future<Map<String, dynamic>> fetchProviderRatings() async {
    final token = await _requiredToken();
    try {
      final response = await _api.get(
        'auth/service-provider/ratings',
        bearerToken: token,
      );
      final data = response['data'];
      if (data is! Map) {
        throw const ApiException(
          code: 'invalid_ratings_response',
          message: 'استجابة التقييمات من الخادم غير مكتملة.',
        );
      }
      return Map<String, dynamic>.from(data);
    } on ApiException catch (error) {
      await _clearRejectedToken(error);
      rethrow;
    }
  }

  Future<void> submitPlatformRating({
    required int stars,
    String? comment,
  }) async {
    final token = await _requiredToken();
    try {
      await _api.post(
        'auth/service-provider/ratings/platform',
        body: {
          'number_of_stars': stars,
          if (comment != null && comment.trim().isNotEmpty)
            'comment': comment.trim(),
        },
        bearerToken: token,
      );
    } on ApiException catch (error) {
      await _clearRejectedToken(error);
      rethrow;
    }
  }

  Future<Uint8List> fetchProfileImage() async {
    final token = await _requiredToken();
    return _api.getBytes('auth/service-provider/profile/image', bearerToken: token,
      expectedContentTypes: const {'image/jpeg', 'image/png', 'image/webp'});
  }

  Future<Map<String, dynamic>> fetchProfile() async {
    final token = await _requiredToken();
    try {
      final response = await _api.get(
        'auth/service-provider/profile',
        bearerToken: token,
      );
      return _profileFromResponse(response);
    } on ApiException catch (error) {
      await _clearRejectedToken(error);
      rethrow;
    }
  }

  Future<Map<String, dynamic>> updateProfile(
    Map<String, dynamic> fields, {String? imageName, Uint8List? imageBytes}
  ) async {
    final token = await _requiredToken();
    try {
      final response = imageBytes != null && imageName != null
          ? await _api.sendMultipart('POST', 'auth/service-provider/profile',
              fields: {'_method': 'PATCH', for (final entry in fields.entries) entry.key: '${entry.value}'},
              filePaths: const {},
              fileBytes: {'profile_image': (name: imageName, bytes: imageBytes)},
              bearerToken: token)
          : await _api.patch('auth/service-provider/profile', body: fields, bearerToken: token);
      return _profileFromResponse(response);
    } on ApiException catch (error) {
      await _clearRejectedToken(error);
      rethrow;
    }
  }

  Future<Map<String, dynamic>> fetchProviderSettings() async {
    final token = await _requiredToken();
    try {
      final response = await _api.get(
        'auth/service-provider/settings',
        bearerToken: token,
      );
      final data = response['data'];
      if (data is! Map) {
        throw const ApiException(
          code: 'invalid_provider_settings_response',
          message: 'استجابة إعدادات مزود الخدمة غير مكتملة.',
        );
      }
      return Map<String, dynamic>.from(data);
    } on ApiException catch (error) {
      await _clearRejectedToken(error);
      rethrow;
    }
  }

  Future<Map<String, dynamic>> updateProviderSettings({
    bool? isAvailable,
    Map<String, bool>? notificationPreferences,
  }) async {
    final token = await _requiredToken();
    try {
      final response = await _api.patch(
        'auth/service-provider/settings',
        body: {
          if (isAvailable != null) 'is_available': isAvailable,
          if (notificationPreferences != null)
            'notification_preferences': notificationPreferences,
        },
        bearerToken: token,
      );
      final data = response['data'];
      if (data is! Map) {
        throw const ApiException(
          code: 'invalid_provider_settings_response',
          message: 'استجابة إعدادات مزود الخدمة غير مكتملة.',
        );
      }
      return Map<String, dynamic>.from(data);
    } on ApiException catch (error) {
      await _clearRejectedToken(error);
      rethrow;
    }
  }

  Future<Map<String, dynamic>> fetchVerificationDocuments() async {
    final token = await _requiredToken();
    try {
      final response = await _api.get(
        'auth/service-provider/verification-documents',
        bearerToken: token,
      );
      final data = response['data'];
      if (data is! Map) {
        throw const ApiException(
          code: 'invalid_provider_documents_response',
          message: 'استجابة وثائق التحقق غير مكتملة.',
        );
      }
      return Map<String, dynamic>.from(data);
    } on ApiException catch (error) {
      await _clearRejectedToken(error);
      rethrow;
    }
  }

  Future<Map<String, dynamic>> replaceVerificationDocuments(
    Map<String, String> filePaths,
  ) async {
    final token = await _requiredToken();
    try {
      final response = await _api.postMultipart(
        'auth/service-provider/verification-documents',
        filePaths: filePaths,
        fields: const {},
        bearerToken: token,
      );
      final data = response['data'];
      if (data is! Map) {
        throw const ApiException(
          code: 'invalid_provider_documents_response',
          message: 'استجابة تحديث الوثائق غير مكتملة.',
        );
      }
      return Map<String, dynamic>.from(data);
    } on ApiException catch (error) {
      await _clearRejectedToken(error);
      rethrow;
    }
  }

  Future<Uint8List> downloadVerificationDocument(int documentId) async {
    final token = await _requiredToken();
    try {
      return await _api.getBytes(
        'auth/service-provider/verification-documents/$documentId/file',
        bearerToken: token,
        expectedContentTypes: const {
          'application/pdf',
          'image/jpeg',
          'image/png',
        },
      );
    } on ApiException catch (error) {
      await _clearRejectedToken(error);
      rethrow;
    }
  }

  Future<List<Map<String, dynamic>>> fetchBranches() async {
    final token = await _requiredToken();
    try {
      final response = await _api.get(
        'auth/service-provider/facilities/',
        bearerToken: token,
      );
      final branches = (response['data'] as Map?)?['branches'];
      if (branches is! List) {
        throw const ApiException(
          code: 'invalid_branches_response',
          message: 'استجابة قائمة الفروع من الخادم غير مكتملة.',
        );
      }
      return branches
          .whereType<Map>()
          .map((item) => Map<String, dynamic>.from(item))
          .toList();
    } on ApiException catch (error) {
      await _clearRejectedToken(error);
      rethrow;
    }
  }

  Future<List<Map<String, dynamic>>> fetchNotifications() async {
    final token = await _requiredToken();
    try {
      final response = await _api.get(
        'auth/service-provider/notifications',
        bearerToken: token,
      );
      final notifications = (response['data'] as Map?)?['notifications'];
      if (notifications is! List) {
        throw const ApiException(
          code: 'invalid_notifications_response',
          message: 'استجابة الإشعارات من الخادم غير مكتملة.',
        );
      }
      return notifications
          .whereType<Map>()
          .map((item) => Map<String, dynamic>.from(item))
          .toList();
    } on ApiException catch (error) {
      await _clearRejectedToken(error);
      rethrow;
    }
  }

  Future<Map<String, dynamic>> createBranch({
    required Map<String, String> fields,
    required Map<String, String> filePaths,
  }) async {
    final token = await _requiredToken();
    try {
      final response = await _api.postMultipart(
        'auth/service-provider/facilities/',
        fields: fields,
        filePaths: filePaths,
        bearerToken: token,
      );
      return _branchFromResponse(response);
    } on ApiException catch (error) {
      await _clearRejectedToken(error);
      rethrow;
    }
  }

  Future<Map<String, dynamic>> updateBranch({
    required int id,
    required Map<String, String> fields,
    required Map<String, String> filePaths,
  }) async {
    final token = await _requiredToken();
    try {
      final response = await _api.postMultipart(
        'auth/service-provider/facilities/$id',
        fields: {...fields, '_method': 'PATCH'},
        filePaths: filePaths,
        bearerToken: token,
      );
      return _branchFromResponse(response);
    } on ApiException catch (error) {
      await _clearRejectedToken(error);
      rethrow;
    }
  }

  Future<void> deleteBranch(int id) async {
    final token = await _requiredToken();
    try {
      await _api.delete(
        'auth/service-provider/facilities/$id',
        bearerToken: token,
      );
    } on ApiException catch (error) {
      await _clearRejectedToken(error);
      rethrow;
    }
  }

  Future<bool> updateFacilityAvailability({
    required int id,
    required bool isAvailable,
  }) async {
    final token = await _requiredToken();
    try {
      final response = await _api.patch(
        'auth/service-provider/facilities/$id/availability',
        body: {'is_available': isAvailable},
        bearerToken: token,
      );
      final available = (response['data'] as Map?)?['is_available'];
      if (available is! bool) {
        throw const ApiException(
          code: 'invalid_facility_availability_response',
          message: 'استجابة حالة توفر الفرع غير مكتملة.',
        );
      }
      return available;
    } on ApiException catch (error) {
      await _clearRejectedToken(error);
      rethrow;
    }
  }

  Future<Uint8List> fetchBranchImage(int id) async {
    final token = await _requiredToken();
    try {
      return await _api.getBytes(
        'auth/service-provider/facilities/$id/image',
        bearerToken: token,
        expectedContentTypes: const {
          'image/jpeg',
          'image/png',
          'image/gif',
          'image/webp',
          'image/bmp',
          'image/x-ms-bmp',
        },
      );
    } on ApiException catch (error) {
      await _clearRejectedToken(error);
      rethrow;
    }
  }

  Future<Uint8List> fetchBranchDocument(int branchId, int documentId) async {
    final token = await _requiredToken();
    try {
      return await _api.getBytes(
        'auth/service-provider/facilities/$branchId/documents/$documentId',
        bearerToken: token,
        expectedContentTypes: const {
          'application/pdf',
          'image/jpeg',
          'image/png',
          'image/gif',
          'image/webp',
          'image/bmp',
          'image/x-ms-bmp',
        },
      );
    } on ApiException catch (error) {
      await _clearRejectedToken(error);
      rethrow;
    }
  }

  Map<String, dynamic> _branchFromResponse(Map<String, dynamic> response) {
    final branch = (response['data'] as Map?)?['branch'];
    if (branch is! Map) {
      throw const ApiException(
        code: 'invalid_branch_response',
        message: 'استجابة بيانات الفرع من الخادم غير مكتملة.',
      );
    }
    return Map<String, dynamic>.from(branch);
  }

  Future<String> _requiredToken() async {
    final token = await _tokenStore.read();
    if (token == null || token.isEmpty) {
      throw const ApiException(
        statusCode: 401,
        code: 'unauthenticated',
        message: 'انتهت جلسة الدخول. سجّل الدخول مجدداً.',
      );
    }
    return token;
  }

  Future<void> _clearRejectedToken(ApiException error) async {
    if (error.statusCode == 401 || error.statusCode == 403) {
      await _tokenStore.delete();
    }
  }

  Map<String, dynamic> _profileFromResponse(Map<String, dynamic> response) {
    final data = response['data'];
    final profile = data is Map ? data['profile'] : null;
    if (profile is! Map || profile['user'] is! Map) {
      throw const ApiException(
        code: 'invalid_profile_response',
        message: 'استجابة الملف الشخصي من الخادم غير مكتملة.',
      );
    }
    return Map<String, dynamic>.from(profile);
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
}
