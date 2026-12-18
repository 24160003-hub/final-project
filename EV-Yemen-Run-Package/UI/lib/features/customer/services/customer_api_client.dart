import 'dart:async';
import 'dart:convert';
import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../../../core/config/api_config.dart';
import 'customer_api_transport.dart';

/// Central HTTP client for the customer API. Override the host for a device or
/// deployment with --dart-define=API_BASE_URL=https://example/api.
class CustomerApiClient {
  CustomerApiClient._();

  static final CustomerApiClient instance = CustomerApiClient._();
  static const _tokenKey = 'ev_yemen.customer.sanctum_token.v1';

  static String get baseUrl => ApiConfig.customerBaseUrl;

  Future<String?> get token async =>
      (await SharedPreferences.getInstance()).getString(_tokenKey);

  Future<bool> get hasCustomerSession async {
    final value = await token;
    return value != null && value.isNotEmpty;
  }

  Future<void> saveToken(String value) async {
    final preferences = await SharedPreferences.getInstance();
    await preferences.setString(_tokenKey, value);
  }

  Future<void> clearToken() async {
    final preferences = await SharedPreferences.getInstance();
    await preferences.remove(_tokenKey);
  }

  Future<Map<String, dynamic>> get(
    String path, {
    Map<String, String>? query,
    bool requiresAuth = true,
  }) =>
      request('GET', path, query: query, requiresAuth: requiresAuth);

  Future<Map<String, dynamic>> post(
    String path, {
    Map<String, dynamic>? body,
    bool requiresAuth = true,
  }) =>
      request('POST', path, body: body, requiresAuth: requiresAuth);

  Future<Map<String, dynamic>> patch(
    String path, {
    Map<String, dynamic>? body,
    bool requiresAuth = true,
  }) =>
      request('PATCH', path, body: body, requiresAuth: requiresAuth);

  Future<Map<String, dynamic>> put(
    String path, {
    Map<String, dynamic>? body,
    bool requiresAuth = true,
  }) =>
      request('PUT', path, body: body, requiresAuth: requiresAuth);

  Future<Map<String, dynamic>> request(
    String method,
    String path, {
    Map<String, String>? query,
    Map<String, dynamic>? body,
    bool requiresAuth = true,
  }) async {
    Uri? requestUri;
    try {
      final normalizedPath = path.startsWith('/') ? path.substring(1) : path;
      final apiBase = Uri.parse(baseUrl.replaceFirst(RegExp(r'/+$'), ''));
      var uri = path.startsWith('/api/')
          ? apiBase.resolve(path)
          : Uri.parse('${apiBase.toString()}/$normalizedPath');
      if (query != null && query.isNotEmpty) {
        uri = uri.replace(queryParameters: query);
      }
      requestUri = uri;

      final headers = <String, String>{
        'Accept': 'application/json',
        'Content-Type': 'application/json; charset=utf-8',
      };

      if (requiresAuth) {
        final accessToken = await token;
        if (accessToken == null || accessToken.isEmpty) {
          throw const CustomerApiException(
            'انتهت جلسة العميل. سجّل الدخول مجدداً للمتابعة.',
            authenticationFailure: true,
          );
        }
        headers['Authorization'] = 'Bearer $accessToken';
      }

      final response = await sendCustomerApiRequest(
        method: method,
        uri: uri,
        headers: headers,
        body: body == null ? null : jsonEncode(body),
      );
      final responseText = response.body;
      dynamic decoded = <String, dynamic>{};
      if (responseText.isNotEmpty) {
        try {
          decoded = jsonDecode(responseText);
        } on FormatException {
          if (response.statusCode < 200 || response.statusCode >= 300) {
            final rawMessage = responseText.trim();
            throw CustomerApiException(rawMessage.length > 500
                ? '${rawMessage.substring(0, 500)}…'
                : rawMessage.isEmpty
                    ? 'تعذر إكمال الطلب (${response.statusCode}).'
                    : rawMessage);
          }
          rethrow;
        }
      }
      final responseBody =
          decoded is Map<String, dynamic> ? decoded : <String, dynamic>{};

      if (response.statusCode < 200 || response.statusCode >= 300) {
        if (response.statusCode == 401 && requiresAuth) {
          // A token left in browser storage may have been revoked server-side.
          // Remove only that unusable customer token; never weaken API auth.
          await clearToken();
          throw const CustomerApiException(
            'انتهت جلسة العميل. سجّل الدخول مجدداً للمتابعة.',
            authenticationFailure: true,
          );
        }
        final responseMessage = response.statusCode == 422
            ? _validationMessageFrom(responseBody) ??
                _messageFrom(responseBody) ??
                responseText.trim()
            : _messageFrom(responseBody) ?? responseText.trim();
        throw CustomerApiException(responseMessage.isNotEmpty
            ? responseMessage
            : 'تعذر إكمال الطلب (${response.statusCode}).');
      }
      return responseBody;
    } on CustomerApiException {
      rethrow;
    } on ApiTransportException catch (error) {
      debugPrint(
          'Customer API $method ${requestUri ?? path} failed: ${error.message}');
      throw CustomerApiException(
          'تعذر الاتصال بالخادم. تحقق من تشغيل الباك إند وعنوان الاتصال. (${error.message})');
    } on TimeoutException catch (error) {
      debugPrint(
          'Customer API $method ${requestUri ?? path} timed out: $error');
      throw CustomerApiException('انتهت مهلة الاتصال بالخادم. ($error)');
    } on FormatException {
      throw const CustomerApiException('أعاد الخادم استجابة غير مفهومة.');
    }
  }

  String? _messageFrom(Map<String, dynamic> body) {
    final errors = body['errors'];
    if (errors is Map) {
      for (final value in errors.values) {
        if (value is List && value.isNotEmpty) return value.first.toString();
        if (value is String && value.isNotEmpty) return value;
      }
    }
    final message = body['message'];
    if (message is String && message.trim().isNotEmpty) return message;
    return null;
  }

  String? _validationMessageFrom(Map<String, dynamic> body) {
    final errors = body['errors'];
    if (errors is! Map || errors.isEmpty) return null;
    const labels = {
      'car_id': 'السيارة',
      'request_key': 'رقم الطلب',
      'code': 'رمز التحقق',
      'amount': 'المبلغ',
    };
    final messages = <String>[];
    errors.forEach((key, value) {
      final details = value is List
          ? value.map((item) => item.toString()).join('، ')
          : value.toString();
      messages.add('${labels[key.toString()] ?? key}: $details');
    });
    return messages.join('\n');
  }
}

class CustomerApiService extends ChangeNotifier {
  CustomerApiService._();

  static final CustomerApiService instance = CustomerApiService._();
  final CustomerApiClient _client = CustomerApiClient.instance;
  Future<bool> get hasCustomerSession => _client.hasCustomerSession;
  final Set<String> _favoriteKeys = {};
  final Map<String, int> _favoriteIds = {};
  bool _favoritesLoaded = false;

  String _favoriteKey(String type, int id) => '$type:$id';

  bool isFavorite(String type, int id) =>
      _favoriteKeys.contains(_favoriteKey(type, id));

  Future<List<Map<String, dynamic>>> refreshFavorites() async {
    final records = await favorites();
    _favoriteKeys.clear();
    _favoriteIds.clear();
    for (final favorite in records) {
      final car = _map(favorite['car']);
      final station = _map(favorite['station']);
      final type = car.isNotEmpty ? 'car' : 'station';
      final target = car.isNotEmpty ? car : station;
      final targetId = _int(target[type == 'car' ? 'car_id' : 'station_id']);
      final favoriteId = _int(favorite['favorite_id']);
      if (targetId > 0 && favoriteId > 0) {
        final key = _favoriteKey(type, targetId);
        _favoriteKeys.add(key);
        _favoriteIds[key] = favoriteId;
      }
    }
    _favoritesLoaded = true;
    notifyListeners();
    return records;
  }

  Future<bool> toggleFavorite(String type, int targetId) async {
    if (!_favoritesLoaded) await refreshFavorites();
    final key = _favoriteKey(type, targetId);
    if (_favoriteKeys.contains(key)) {
      final favoriteId = _favoriteIds[key];
      if (favoriteId == null) {
        await refreshFavorites();
        return toggleFavorite(type, targetId);
      }
      await removeFavorite(favoriteId);
      _favoriteKeys.remove(key);
      _favoriteIds.remove(key);
      notifyListeners();
      return false;
    }
    final data = await addFavorite(targetType: type, targetId: targetId);
    final favoriteId = _int(data['favorite_id']);
    if (favoriteId > 0) {
      _favoriteKeys.add(key);
      _favoriteIds[key] = favoriteId;
      notifyListeners();
    } else {
      await refreshFavorites();
    }
    return true;
  }

  Map<String, dynamic> _map(dynamic value) =>
      value is Map ? Map<String, dynamic>.from(value) : <String, dynamic>{};

  int _int(dynamic value) =>
      value is int ? value : int.tryParse(value?.toString() ?? '') ?? 0;

  Future<Map<String, dynamic>> register({
    required String name,
    required String email,
    required String phone,
    required String password,
    required String passwordConfirmation,
  }) async {
    final response =
        await _client.post('/register', requiresAuth: false, body: {
      'name': name,
      'email': email,
      'phone': phone,
      'password': password,
      'password_confirmation': passwordConfirmation,
    });
    final user = await _persistAuthentication(response);
    user['_otp_sent'] = _data(response)['otp_sent'] == true;
    return user;
  }

  Future<Map<String, dynamic>> login({
    required String identifier,
    required String password,
  }) async {
    final response = await _client.post('/login', requiresAuth: false, body: {
      'identifier': identifier,
      'password': password,
    });
    return _persistAuthentication(response);
  }

  Future<void> verifyRegistrationOtp(String code) async {
    await _client.post('/register/verify-otp', body: {'code': code});
  }

  Future<Map<String, dynamic>> resendRegistrationOtp() async =>
      _client.post('/register/resend-otp');

  Future<String> askAssistant({
    required String message,
    required List<Map<String, String>> history,
    required String vehicleModel,
  }) async {
    final response = await _client
        .post('/api/ai-assistant/chat', requiresAuth: false, body: {
      'message': message,
      'messages': history,
      'vehicle_model': vehicleModel,
    });
    final reply = response['reply'];
    if (reply is! String || reply.trim().isEmpty) {
      throw const CustomerApiException('لم تصل إجابة من المساعد. حاول مجدداً.');
    }
    return reply;
  }

  Future<Map<String, dynamic>> _persistAuthentication(
      Map<String, dynamic> response) async {
    final data = _data(response);
    final accessToken = data['token'];
    if (accessToken is! String || accessToken.isEmpty) {
      throw const CustomerApiException('لم يرسل الخادم رمز الدخول.');
    }
    // Persist immediately so subsequent authenticated requests can use it.
    await _client.saveToken(accessToken);
    final user = data['user'];
    if (user is! Map<String, dynamic>) {
      throw const CustomerApiException('بيانات حساب العميل غير مكتملة.');
    }
    return user;
  }

  Future<Map<String, dynamic>> profile() async =>
      _data(await _client.get('/me'));

  Future<Map<String, dynamic>> updateProfile({
    required String name,
    required String email,
    required String phone,
  }) async =>
      _data(await _client.patch('/me', body: {
        'name': name,
        'email': email,
        'phone': phone,
      }));

  Future<void> changePassword({
    required String currentPassword,
    required String password,
    required String passwordConfirmation,
  }) async {
    await _client.put('/me/password', body: {
      'current_password': currentPassword,
      'password': password,
      'password_confirmation': passwordConfirmation,
    });
  }

  Future<void> logout() async {
    try {
      await _client.post('/logout');
    } finally {
      await _client.clearToken();
    }
  }

  Future<List<Map<String, dynamic>>> manufacturers() async =>
      _list(await _client.get('/manufacturers', requiresAuth: false));

  Future<List<Map<String, dynamic>>> models({int? manufacturerId}) async {
    final query = <String, String>{};
    if (manufacturerId != null) {
      query['manufacturer_id'] = manufacturerId.toString();
    }
    return _list(
        await _client.get('/models', query: query, requiresAuth: false));
  }

  Future<List<Map<String, dynamic>>> customerCars() async =>
      _list(await _client.get('/my-cars'));

  Future<Map<String, dynamic>> currentCustomerVehicle() async =>
      _data(await _client.get('/vehicles/current'));

  Future<Map<String, dynamic>> vehicleSelection() async =>
      _data(await _client.get('/vehicles'));

  Future<Map<String, dynamic>> setCurrentCustomerVehicle(int? modelId) async =>
      _data(
          await _client.put('/vehicles/current', body: {'model_id': modelId}));

  Future<Map<String, dynamic>> addCustomerCar(int modelId) async =>
      _data(await _client.post('/my-cars', body: {'model_id': modelId}));

  Future<void> removeCustomerCar(int modelId) async {
    await _client.request('DELETE', '/my-cars/$modelId');
  }

  Future<List<Map<String, dynamic>>> cars({
    String? query,
    int? manufacturerId,
    int? dealerId,
    int? showroomId,
    int? year,
    String? chargerType,
    double? minPrice,
    double? maxPrice,
    String priceCurrency = 'USD',
    String sort = 'newest',
    int perPage = 50,
  }) async {
    final filters = <String, String>{'per_page': perPage.toString()};
    void add(String key, Object? value) {
      if (value != null && value.toString().trim().isNotEmpty) {
        filters[key] = value.toString();
      }
    }

    add('q', query);
    add('manufacturer_id', manufacturerId);
    add('dealer_id', dealerId);
    add('showroom_id', showroomId);
    add('year', year);
    add('charger_type', chargerType);
    add('min_price', minPrice);
    add('max_price', maxPrice);
    add('price_currency', priceCurrency);
    add('sort', sort);
    return _list(
        await _client.get('/cars', query: filters, requiresAuth: false));
  }

  Future<Map<String, dynamic>> carDetails(int carId) async =>
      _data(await _client.get('/cars/$carId', requiresAuth: false));

  Future<Map<String, dynamic>> demoWallet() async =>
      _data(await _client.get('/wallet'));

  Future<Map<String, dynamic>> demoWalletTopUp(double amount) async =>
      _data(await _client.post('/wallet/demo-topups', body: {'amount': amount}));

  Future<List<Map<String, dynamic>>> customerBookings() async =>
      _list(await _client.get('/bookings'));

  Future<Map<String, dynamic>> createCarBooking(int carId, String requestKey) async =>
      _data(await _client.post('/bookings', body: {'car_id': carId, 'request_key': requestKey}));

  Future<Map<String, dynamic>> verifyCarBookingPayment(int bookingId, String code) async =>
      _data(await _client.post('/bookings/$bookingId/verify-payment', body: {'code': code}));

  Future<Map<String, dynamic>> resendCarBookingOtp(int bookingId) async =>
      _data(await _client.post('/bookings/$bookingId/resend-payment-otp'));

  Future<Map<String, dynamic>> cancelCarBooking(int bookingId) async =>
      _data(await _client.post('/bookings/$bookingId/cancel'));

  Future<List<Map<String, dynamic>>> showrooms({
    String? query,
    String? location,
    int perPage = 50,
  }) async {
    final filters = <String, String>{'per_page': perPage.toString()};
    if (query != null && query.trim().isNotEmpty) filters['q'] = query.trim();
    if (location != null && location.trim().isNotEmpty) {
      filters['location'] = location.trim();
    }
    return _list(
        await _client.get('/showrooms', query: filters, requiresAuth: false));
  }

  Future<List<Map<String, dynamic>>> stations({
    String? query,
    String? location,
    String? city,
    String? chargerType,
    String? chargerStatus,
    String? stationStatus,
    bool? available,
    int perPage = 50,
  }) async {
    final filters = <String, String>{'per_page': perPage.toString()};
    void add(String key, Object? value) {
      if (value != null && value.toString().trim().isNotEmpty) {
        filters[key] = value.toString();
      }
    }

    add('q', query);
    add('location', location);
    add('city', city);
    add('charger_type', chargerType);
    add('charger_status', chargerStatus);
    add('station_status', stationStatus);
    if (available != null) filters['available'] = available ? '1' : '0';
    return _items(
        await _client.get('/stations', query: filters, requiresAuth: false));
  }

  Future<Map<String, dynamic>> stationDetails(int stationId) async =>
      _data(await _client.get('/stations/$stationId', requiresAuth: false));

  Future<Map<String, dynamic>> stationRecommendations({
    int? modelId,
    double? latitude,
    double? longitude,
    int limit = 10,
  }) async {
    final filters = <String, String>{'limit': limit.toString()};
    if (modelId != null) filters['model_id'] = modelId.toString();
    if (latitude != null && longitude != null) {
      filters['latitude'] = latitude.toString();
      filters['longitude'] = longitude.toString();
    }
    return _client.get('/stations/recommendations', query: filters);
  }

  Future<List<Map<String, dynamic>>> facilities({
    String? query,
    String? location,
    String? category,
    String? serviceType,
    int perPage = 50,
  }) async =>
      _directoryList(
          '/facilities', query, location, category, serviceType, perPage);

  Future<Map<String, dynamic>> facilityDetails(int facilityId) async =>
      _data(await _client.get('/facilities/$facilityId', requiresAuth: false));

  Future<List<Map<String, dynamic>>> serviceProviders({
    String? query,
    String? location,
    String? category,
    String? serviceType,
    int perPage = 50,
  }) async =>
      _directoryList('/service-providers', query, location, category,
          serviceType, perPage);

  Future<Map<String, dynamic>> serviceProviderDetails(int providerId) async =>
      _data(await _client.get('/service-providers/$providerId',
          requiresAuth: false));

  Future<List<Map<String, dynamic>>> _directoryList(
    String path,
    String? query,
    String? location,
    String? category,
    String? serviceType,
    int perPage,
  ) async {
    final filters = <String, String>{'per_page': perPage.toString()};
    void add(String key, String? value) {
      if (value != null && value.trim().isNotEmpty) {
        filters[key] = value.trim();
      }
    }

    add('q', query);
    add('location', location);
    add('category', category);
    add('service_type', serviceType);
    return _items(await _client.get(path, query: filters, requiresAuth: false));
  }

  Future<List<Map<String, dynamic>>> favorites() async =>
      _items(await _client.get('/favorites'));

  Future<Map<String, dynamic>> addFavorite({
    required String targetType,
    required int targetId,
  }) async =>
      _data(await _client.post('/favorites', body: {
        'target_type': targetType,
        'target_id': targetId,
      }));

  Future<void> removeFavorite(int favoriteId) async {
    await _client.request('DELETE', '/favorites/$favoriteId');
  }

  Future<Map<String, dynamic>> ratings({
    String? targetType,
    int? targetId,
  }) {
    final filters = <String, String>{};
    if (targetType != null) filters['target_type'] = targetType;
    if (targetId != null) filters['target_id'] = targetId.toString();
    return _client.get('/ratings', query: filters);
  }

  Future<Map<String, dynamic>> submitRating({
    required String targetType,
    int? targetId,
    required int stars,
    required String comment,
  }) =>
      _client.post('/ratings', body: {
        'target_type': targetType,
        if (targetId != null) 'target_id': targetId,
        'number_of_stars': stars,
        'comment': comment,
      });

  Future<Map<String, dynamic>> updateRating({
    required int ratingId,
    required int stars,
    required String comment,
  }) =>
      _client.put('/ratings/$ratingId', body: {
        'number_of_stars': stars,
        'comment': comment,
      });

  Future<List<Map<String, dynamic>>> chatRooms({String? query}) async =>
      _items(await _client.get('/chat-rooms', query: {
        if (query != null && query.trim().isNotEmpty) 'q': query.trim(),
      }));

  Future<Map<String, dynamic>> openChatRoom({
    required int dealerId,
    String? firstMessage,
  }) async =>
      _data(await _client.post('/chat-rooms', body: {
        'dealer_id': dealerId,
        if (firstMessage != null && firstMessage.trim().isNotEmpty)
          'first_message': firstMessage.trim(),
      }));

  Future<List<Map<String, dynamic>>> chatMessages(int roomId) async =>
      _items(await _client.get('/chat-rooms/$roomId/messages'));

  Future<Map<String, dynamic>> sendChatMessage(
          int roomId, String content) async =>
      _data(await _client
          .post('/chat-rooms/$roomId/messages', body: {'content': content}));

  Future<Map<String, dynamic>> notifications({
    String? notificationType,
    int perPage = 50,
  }) =>
      _client.get('/notifications', query: {
        'per_page': perPage.toString(),
        if (notificationType != null && notificationType.isNotEmpty)
          'notification_type': notificationType,
      });

  Future<int> unreadNotificationCount() async {
    final response = await _client.get('/notifications/unread-count');
    return _asInt(response['unread_count']);
  }

  Future<void> markNotificationRead(int notificationId) async {
    await _client.post('/notifications/$notificationId/read');
  }

  Future<void> markAllNotificationsRead() async {
    await _client.post('/notifications/read-all');
  }

  int _asInt(dynamic value) =>
      value is int ? value : int.tryParse(value?.toString() ?? '') ?? 0;

  List<Map<String, dynamic>> _items(Map<String, dynamic> response) {
    dynamic data = response['data'];
    if (data is Map && data['data'] is List) data = data['data'];
    if (data == null) return const [];
    if (data is List) {
      return data
          .whereType<Map>()
          .map((value) => Map<String, dynamic>.from(value))
          .toList();
    }
    throw const CustomerApiException(
        'قائمة البيانات في استجابة الخادم غير مكتملة.');
  }

  List<Map<String, dynamic>> _list(Map<String, dynamic> response) {
    final data = response['data'];
    if (data == null) return const [];
    if (data is List) {
      return data
          .whereType<Map>()
          .map((value) => Map<String, dynamic>.from(value))
          .toList();
    }
    throw const CustomerApiException(
        'قائمة البيانات في استجابة الخادم غير مكتملة.');
  }

  Map<String, dynamic> _data(Map<String, dynamic> response) {
    final data = response['data'];
    if (data is Map<String, dynamic>) return data;
    throw const CustomerApiException('بيانات الاستجابة غير مكتملة.');
  }
}

class CustomerApiException implements Exception {
  const CustomerApiException(this.message, {this.authenticationFailure = false});

  final String message;
  final bool authenticationFailure;

  @override
  String toString() => message;
}
