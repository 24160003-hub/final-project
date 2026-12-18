import '../../core/api/api_client.dart';
import 'dealer_auth_service.dart';
import 'dart:typed_data';

class DealerAccountService {
  DealerAccountService({ApiClient? api, DealerAuthService? auth})
      : _api = api ?? ApiClient(),
        _auth = auth ?? DealerAuthService.instance;

  final ApiClient _api;
  final DealerAuthService _auth;

  Future<Map<String, dynamic>> profile() async {
    final response = await _api.get('auth/car-dealer/profile',
        bearerToken: await _requiredToken());
    final data = response['data'];
    if (data is! Map) throw _invalidResponse();
    return Map<String, dynamic>.from(data);
  }

  Future<Map<String, dynamic>> updateProfile(Map<String, dynamic> fields,
      {Map<String, String> filePaths = const {}}) async {
    final token = await _requiredToken();
    final response = filePaths.isEmpty
        ? await _api.patch('auth/car-dealer/profile',
            body: fields, bearerToken: token)
        : await _api.sendMultipart('POST', 'auth/car-dealer/profile',
            fields: fields.map((key, value) => MapEntry(key, '$value')),
            filePaths: filePaths,
            bearerToken: token);
    final data = response['data'];
    if (data is! Map) throw _invalidResponse();
    return Map<String, dynamic>.from(data);
  }

  Future<List<Map<String, dynamic>>> showrooms() async {
    final response = await _api.get('auth/car-dealer/showrooms',
        bearerToken: await _requiredToken());
    final data = response['data'];
    final rows = data is Map ? data['showrooms'] : null;
    if (rows is! List) throw _invalidResponse();
    return rows.whereType<Map>().map(Map<String, dynamic>.from).toList();
  }

  Future<Uint8List> showroomImage(int showroomId) async => _api.getBytes(
        'auth/car-dealer/showrooms/$showroomId/image',
        bearerToken: await _requiredToken(),
        expectedContentTypes: const {
          'image/jpeg',
          'image/png',
          'image/webp',
          'image/gif',
          'image/bmp',
          'image/x-ms-bmp',
        },
      );

  Future<Map<String, dynamic>> createShowroom(Map<String, dynamic> fields,
      {Map<String, String> filePaths = const {}}) async {
    final token = await _requiredToken();
    final response = filePaths.isEmpty
        ? await _api.post('auth/car-dealer/showrooms',
            body: fields, bearerToken: token)
        : await _api.postMultipart('auth/car-dealer/showrooms',
            fields: fields.map((key, value) => MapEntry(key, '$value')),
            filePaths: filePaths,
            bearerToken: token);
    final data = response['data'];
    if (data is! Map) throw _invalidResponse();
    return Map<String, dynamic>.from(data);
  }

  Future<Map<String, dynamic>> updateShowroom(
      int id, Map<String, dynamic> fields,
      {Map<String, String> filePaths = const {}}) async {
    final token = await _requiredToken();
    final response = filePaths.isEmpty
        ? await _api.patch('auth/car-dealer/showrooms/$id',
            body: fields, bearerToken: token)
        : await _api.sendMultipart('POST', 'auth/car-dealer/showrooms/$id',
            fields: fields.map((key, value) => MapEntry(key, '$value')),
            filePaths: filePaths,
            bearerToken: token);
    final data = response['data'];
    if (data is! Map) throw _invalidResponse();
    return Map<String, dynamic>.from(data);
  }

  Future<void> deleteShowroom(int id) async =>
      _api.delete('auth/car-dealer/showrooms/$id',
          bearerToken: await _requiredToken());

  Future<List<Map<String, dynamic>>> notifications() async {
    final response = await _api.get('auth/car-dealer/notifications',
        bearerToken: await _requiredToken());
    final data = response['data'];
    final rows = data is Map ? data['notifications'] : null;
    if (rows is! List) throw _invalidResponse();
    return rows.whereType<Map>().map(Map<String, dynamic>.from).toList();
  }

  Future<Map<String, dynamic>> ratings({int? showroomId}) async {
    final path = showroomId == null
        ? 'auth/car-dealer/ratings'
        : 'auth/car-dealer/ratings?showroom_id=$showroomId';
    final response = await _api.get(path, bearerToken: await _requiredToken());
    final data = response['data'];
    if (data is! Map) throw _invalidResponse();
    return Map<String, dynamic>.from(data);
  }

  Future<Map<String, dynamic>> updateShowroomAvailability(
      int showroomId, bool isAvailable) async {
    final response = await _api.patch(
        'auth/car-dealer/showrooms/$showroomId/availability',
        body: {'is_available': isAvailable},
        bearerToken: await _requiredToken());
    final data = response['data'];
    if (data is! Map) throw _invalidResponse();
    return Map<String, dynamic>.from(data);
  }

  Future<void> submitPlatformRating({
    required int stars,
    String? comment,
  }) async {
    await _api.post('auth/car-dealer/ratings/platform',
        body: {
          'number_of_stars': stars,
          if (comment != null && comment.trim().isNotEmpty)
            'comment': comment.trim(),
        },
        bearerToken: await _requiredToken());
  }

  Future<Map<String, dynamic>> documents() async {
    final response = await _api.get('auth/car-dealer/verification-documents',
        bearerToken: await _requiredToken());
    final data = response['data'];
    if (data is! Map) throw _invalidResponse();
    return Map<String, dynamic>.from(data);
  }

  Future<Uint8List?> showroomProfileImage() async {
    final data = await documents();
    final rawDocuments = data['documents'];
    final rawImage =
        rawDocuments is Map ? rawDocuments['showroom_image'] : null;
    final imageId = rawImage is Map ? (rawImage['id'] as num?)?.toInt() : null;
    if (imageId == null) return null;
    return _api.getBytes(
      'auth/car-dealer/verification-documents/$imageId/file',
      bearerToken: await _requiredToken(),
      expectedContentTypes: const {
        'image/jpeg',
        'image/png',
        'image/webp',
      },
    );
  }

  Future<void> replaceDocuments(Map<String, String> filePaths) async {
    await _api.postMultipart('auth/car-dealer/verification-documents',
        fields: const {},
        filePaths: filePaths,
        bearerToken: await _requiredToken());
  }

  Future<Map<String, bool>> notificationSettings() async {
    final response = await _api.get('auth/car-dealer/settings',
        bearerToken: await _requiredToken());
    final data = response['data'];
    final values = data is Map ? data['notification_preferences'] : null;
    if (values is! Map) throw _invalidResponse();
    return values.map((key, value) => MapEntry('$key', value == true));
  }

  Future<Map<String, dynamic>> accountSettings() async {
    final response = await _api.get('auth/car-dealer/settings',
        bearerToken: await _requiredToken());
    final data = response['data'];
    if (data is! Map) throw _invalidResponse();
    return Map<String, dynamic>.from(data);
  }

  Future<bool> updateAvailability(bool isAvailable) async {
    final response = await _api.patch('auth/car-dealer/settings',
        body: {'is_available': isAvailable},
        bearerToken: await _requiredToken());
    final data = response['data'];
    if (data is! Map || data['is_available'] is! bool) {
      throw _invalidResponse();
    }
    return data['is_available'] as bool;
  }

  Future<Map<String, bool>> updateNotificationSettings(
      Map<String, bool> settings) async {
    final response = await _api.patch('auth/car-dealer/settings',
        body: {'notification_preferences': settings},
        bearerToken: await _requiredToken());
    final data = response['data'];
    final values = data is Map ? data['notification_preferences'] : null;
    if (values is! Map) throw _invalidResponse();
    return values.map((key, value) => MapEntry('$key', value == true));
  }

  Future<String> _requiredToken() async {
    final token = await _auth.readToken();
    if (token == null || token.isEmpty) {
      throw const ApiException(
          code: 'unauthenticated',
          message: 'انتهت الجلسة. سجّل الدخول مجددًا.');
    }
    return token;
  }

  ApiException _invalidResponse() => const ApiException(
      code: 'invalid_dealer_account_response',
      message: 'استجابة بيانات الحساب من الخادم غير مكتملة.');
}
