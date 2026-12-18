import 'dart:convert';
import 'dart:typed_data';

import 'package:flutter/foundation.dart';

import '../../../core/models/business_document.dart';
import '../../../core/services/auth_validators.dart';
import '../models/owner_account.dart';
import '../models/owner_notification_settings.dart';
import '../models/owner_profile.dart';
import '../models/owner_review.dart';
import '../models/owner_station.dart';
import '../models/station_charger.dart';
import 'station_owner_api_client.dart';
export 'station_owner_api_client.dart';

String encodeOwnerUpload(String name, Uint8List bytes) =>
    'owner-upload:${base64Encode(utf8.encode(jsonEncode({
          'name': name,
          'bytes': base64Encode(bytes)
        })))}';

OwnerUpload? decodeOwnerUpload(String? value) {
  if (value == null || !value.startsWith('owner-upload:')) return null;
  try {
    final map =
        jsonDecode(utf8.decode(base64Decode(value.substring(13)))) as Map;
    return OwnerUpload(
        name: map['name'] as String,
        bytes: base64Decode(map['bytes'] as String));
  } catch (_) {
    return null;
  }
}

class StationOwnerApiService extends ChangeNotifier {
  StationOwnerApiService._();
  static final instance = StationOwnerApiService._();
  final api = StationOwnerApiClient.instance;

  OwnerAccount? currentAccount;
  List<OwnerStation> stations = [];
  List<OwnerReview> reviews = [];
  List<Map<String, dynamic>> notifications = [];
  int unreadCount = 0;
  List<Map<String, dynamic>> branches = [];
  Map<String, dynamic> dashboard = {};
  OwnerNotificationSettings notificationSettings =
      const OwnerNotificationSettings();
  String language = 'العربية';
  String applicationStatus = 'pending';
  String? rejectionReason;
  String? applicationReference;
  String? registrationMessage;
  bool isLoading = false;
  bool get isAuthenticated => currentAccount != null;

  Future<void> initialize() async {
    if ((await api.token) == null) return;
    try {
      await refresh();
    } on StationOwnerApiException {
      await api.clearToken();
      currentAccount = null;
    }
    notifyListeners();
  }

  Future<void> refresh() async {
    isLoading = true;
    notifyListeners();
    try {
      final responses = await Future.wait([
        api.get('/profile'),
        api.get('/dashboard'),
        api.get('/stations'),
        api.get('/reviews'),
        api.get('/notifications'),
        api.get('/branches'),
      ]);
      final profile = _map(responses[0]['data']);
      currentAccount = _account(profile);
      applicationStatus = '${profile['application_status'] ?? 'pending'}';
      rejectionReason = profile['rejection_reason']?.toString();
      applicationReference = profile['application_reference']?.toString();
      dashboard = _map(responses[1]['data']);
      final dashboardStations = dashboard['stations'] as List?;
      stations = (dashboardStations == null || dashboardStations.isEmpty
              ? _items(responses[2])
              : dashboardStations
                  .whereType<Map>()
                  .map((row) => Map<String, dynamic>.from(row)))
          .map(OwnerStation.fromApi)
          .toList();
      reviews = _items(responses[3]).map(OwnerReview.fromApi).toList();
      notifications = _items(responses[4]);
      unreadCount = _int(
        responses[4]['unread_count'],
        notifications.where((item) => item['is_read'] != true).length,
      );
      branches = _items(responses[5]);
      final preferences =
          _map(_map(profile['facility'])['notification_preferences']);
      notificationSettings = OwnerNotificationSettings.fromJson(preferences);
      language = '${preferences['language'] ?? 'العربية'}';
    } finally {
      isLoading = false;
      notifyListeners();
    }
  }

  Future<bool> register(
      {required OwnerProfile profile,
      required String password,
      required Map<String, BusinessDocument> documents}) async {
    if (!isValidYemenPhone(profile.phone) || !isValidPassword(password))
      return false;
    final files = <String, OwnerUpload>{};
    final facilityImage = decodeOwnerUpload(profile.storeImagePath);
    if (facilityImage == null)
      throw const StationOwnerApiException('اختر صورة المنشأة من الجهاز.');
    files['facility_image'] = facilityImage;
    for (final entry in documents.entries) {
      final upload = decodeOwnerUpload(entry.value.path);
      if (upload == null)
        throw StationOwnerApiException(
            'تعذر قراءة ملف ${entry.value.name}. أعد اختياره.');
      files['documents[${entry.key}]'] = upload;
    }
    final fields = <String, String>{
      'name': profile.fullName,
      'email': profile.email,
      'phone': profile.phone,
      'password': password,
      'password_confirmation': password,
      'facility_name': profile.establishment,
      'facility_type': 'محطة شحن سيارات كهربائية',
      'city': profile.city,
      'address': profile.address,
      'commercial_register': profile.registrationNumber,
      'latitude': (profile.latitude ?? 0).toString(),
      'longitude': (profile.longitude ?? 0).toString(),
      'opening_time': profile.openingTime,
      'closing_time': profile.closingTime,
    };
    final response = await api.multipart('POST', '/auth/register',
        fields: fields, files: files, auth: false);
    registrationMessage = response['message']?.toString();
    return true;
  }

  Future<bool> login(String identifier, String password) async {
    final response = await api.post('/auth/login',
        auth: false,
        body: {'identifier': identifier.trim(), 'password': password});
    await _saveAuth(response);
    final status = _map(_map(response['data'])['application_status'])['status'];
    applicationStatus = '${status ?? 'pending'}';
    rejectionReason =
        _map(_map(response['data'])['application_status'])['rejection_reason']
            ?.toString();
    applicationReference = _map(_map(response['data'])['application_status'])[
            'application_reference']
        ?.toString();
    currentAccount = currentAccount?.copyWith(approved: status == 'approved');
    if (status == 'approved') await refresh();
    notifyListeners();
    return true;
  }

  Future<void> resendVerification(String email) async {
    await api.post('/auth/email/resend',
        auth: false, body: {'email': email.trim()});
  }

  Future<Map<String, dynamic>> fetchApplicationStatus() async {
    final data = _map((await api.get('/application-status'))['data']);
    applicationStatus = '${data['status'] ?? 'pending'}';
    rejectionReason = data['rejection_reason']?.toString();
    applicationReference = data['application_reference']?.toString();
    notifyListeners();
    return data;
  }

  Future<void> uploadDocuments(Map<String, BusinessDocument> documents) async {
    final files = <String, OwnerUpload>{};
    for (final entry in documents.entries) {
      final upload = decodeOwnerUpload(entry.value.path);
      if (upload != null) files['documents[${entry.key}]'] = upload;
    }
    if (files.isEmpty)
      throw const StationOwnerApiException('اختر وثيقة واحدة على الأقل.');
    await api.multipart('POST', '/documents', fields: const {}, files: files);
    await refresh();
  }

  Future<OwnerStation> saveStation(OwnerStation station,
      {Map<String, OwnerUpload> documents = const {}}) async {
    final existing = int.tryParse(station.id);
    final prior = existing == null
        ? <OwnerStation>[]
        : stations.where((s) => s.id == station.id).toList();
    final fields = <String, String>{
      'station_name': station.name,
      'address': station.address,
      'city': station.city,
      'contact_number':
          station.phone.isEmpty ? (currentAccount?.phone ?? '') : station.phone,
      'opening_time': station.openingTime,
      'closing_time': station.closingTime,
      'station_status': station.active ? 'open' : 'closed',
    };
    final lat = station.latitude ?? currentAccount?.profile.latitude;
    final lng = station.longitude ?? currentAccount?.profile.longitude;
    if (lat != null) fields['latitude'] = '$lat';
    if (lng != null) fields['longitude'] = '$lng';
    final image = decodeOwnerUpload(station.imagePath);
    final files = <String, OwnerUpload>{
      for (final entry in documents.entries)
        'station_documents[' + entry.key + ']': entry.value,
    };
    if (image != null) files['station_image'] = image;
    Map<String, dynamic> response;
    if (files.isNotEmpty) {
      response = await api.multipart(existing == null ? 'POST' : 'PUT',
          existing == null ? '/stations' : '/stations/$existing',
          fields: fields, files: files);
    } else if (existing == null) {
      response = await api.post('/stations', body: fields);
    } else {
      response = await api.put('/stations/$existing', body: fields);
    }
    final saved = OwnerStation.fromApi(_map(response['data']));
    for (final charger in station.chargers) {
      final chargerFields = <String, dynamic>{
        'charger_code': charger.id,
        'charger_type': charger.connector,
        'charger_capacity': double.tryParse(charger.powerKw) ?? 0,
        'price_per_kwh': double.tryParse(charger.tariff) ?? 0,
        'tariff_currency': charger.tariffCurrency,
        'charger_status': charger.available ? 'available' : 'unavailable',
      };
      if (charger.serverId == null) {
        await api.post('/stations/${saved.id}/chargers', body: chargerFields);
      } else {
        await api.put('/stations/${saved.id}/chargers/${charger.serverId}',
            body: chargerFields);
      }
    }
    for (final old in prior.isEmpty ? const <OwnerStation>[] : prior) {
      for (final charger in old.chargers.where((c) => !station.chargers
          .any((n) => n.serverId == c.serverId && c.serverId != null))) {
        if (charger.serverId != null)
          await api
              .delete('/stations/${saved.id}/chargers/${charger.serverId}');
      }
    }
    await refresh();
    return stations.firstWhere((item) => item.id == saved.id);
  }

  Future<void> deleteStation(String id) async {
    await api.delete('/stations/$id');
    await refresh();
  }

  Future<void> submitStationForReview(String id) async {
    await api.post('/stations/$id/submit-for-review');
    await refresh();
  }

  Future<void> saveCharger(String stationId, StationCharger charger) async {
    final body = {
      'charger_code': charger.id,
      'charger_type': charger.connector,
      'charger_capacity': double.tryParse(charger.powerKw) ?? 0,
      'price_per_kwh': double.tryParse(charger.tariff) ?? 0,
      'tariff_currency': charger.tariffCurrency,
      'charger_status': charger.available ? 'available' : 'unavailable',
    };
    if (charger.serverId == null) {
      await api.post('/stations/' + stationId + '/chargers', body: body);
    } else {
      await api.put(
          '/stations/' + stationId + '/chargers/' + charger.serverId.toString(),
          body: body);
    }
    await refresh();
  }

  Future<void> deleteCharger(String stationId, int chargerId) async {
    await api
        .delete('/stations/' + stationId + '/chargers/' + chargerId.toString());
    await refresh();
  }

  Future<void> setChargerStatus(
      String stationId, int chargerId, bool available) async {
    await api.patch(
        '/stations/' +
            stationId +
            '/chargers/' +
            chargerId.toString() +
            '/status',
        body: {'charger_status': available ? 'available' : 'unavailable'});
    await refresh();
  }

  Future<void> saveBranch(Map<String, dynamic> data, {int? id}) async {
    if (id == null) {
      await api.post('/branches', body: data);
    } else {
      await api.put('/branches/$id', body: data);
    }
    await refresh();
  }

  Future<void> deleteBranch(int id) async {
    await api.delete('/branches/$id');
    await refresh();
  }

  Future<void> replyToReview(String id, String reply) async {
    await api.post('/reviews/$id/reply', body: {'owner_reply': reply});
    await refresh();
  }

  Future<void> markNotificationRead(int id) async {
    final response = await api.patch('/notifications/$id/read');
    final wasUnread = notifications.any((item) =>
        int.tryParse('${item['notification_id']}') == id &&
        item['is_read'] != true);
    unreadCount =
        _int(response['unread_count'], unreadCount - (wasUnread ? 1 : 0));
    notifications = notifications.map((item) {
      if (int.tryParse('${item['notification_id']}') != id) return item;
      return {
        ...item,
        'is_read': true,
        'read_at': DateTime.now().toIso8601String()
      };
    }).toList();
    notifyListeners();
    await refreshNotifications();
  }

  Future<void> markAllNotificationsRead() async {
    final response = await api.patch('/notifications/read-all');
    unreadCount = _int(response['unread_count'], 0);
    notifications =
        notifications.map((item) => {...item, 'is_read': true}).toList();
    notifyListeners();
    await refreshNotifications();
  }

  Future<void> refreshNotifications() async {
    final response = await api.get('/notifications');
    notifications = _items(response);
    unreadCount = _int(
      response['unread_count'],
      notifications.where((item) => item['is_read'] != true).length,
    );
    notifyListeners();
  }

  Future<void> saveNotificationSettings(
      OwnerNotificationSettings settings) async {
    await api.put('/notification-preferences', body: settings.toJson());
    notificationSettings = settings;
    notifyListeners();
  }

  Future<void> updateProfile(OwnerProfile profile) async {
    final body = {
      'name': profile.fullName,
      'email': profile.email,
      'phone': profile.phone,
      'facility_name': profile.establishment,
      'city': profile.city,
      'address': profile.address,
      'commercial_register': profile.registrationNumber,
      'latitude': profile.latitude,
      'longitude': profile.longitude,
    };
    final image = decodeOwnerUpload(profile.storeImagePath);
    if (image == null) {
      await api.put('/profile', body: body);
    } else {
      await api.multipart('PUT', '/profile',
          fields: body.map((k, v) => MapEntry(k, '$v')),
          files: {'facility_image': image});
    }
    await refresh();
  }

  Future<void> saveLanguage(String value) async {
    await api.put('/notification-preferences',
        body: {...notificationSettings.toJson(), 'language': value});
    language = value;
    notifyListeners();
  }

  Future<void> logout() async {
    try {
      await api.post('/auth/logout');
    } finally {
      await api.clearToken();
      currentAccount = null;
      stations = [];
      reviews = [];
      notifications = [];
      unreadCount = 0;
      branches = [];
      dashboard = {};
      notifyListeners();
    }
  }

  Future<void> _saveAuth(Map<String, dynamic> response) async {
    final data = _map(response['data']);
    final token = data['token'];
    if (token is! String || token.isEmpty)
      throw const StationOwnerApiException('لم يرسل الخادم رمز الدخول.');
    await api.saveToken(token);
    final status = _map(data['application_status'])['status'];
    applicationStatus = '${status ?? 'pending'}';
    rejectionReason =
        _map(data['application_status'])['rejection_reason']?.toString();
    applicationReference =
        _map(data['application_status'])['application_reference']?.toString();
    final user = _map(data['user']);
    currentAccount = OwnerAccount(
      id: '${user['id'] ?? ''}',
      email: '${user['email'] ?? ''}',
      phone: '${user['phone'] ?? ''}',
      passwordSalt: '',
      passwordHash: '',
      profile: _profile(_map(user['facility']), user),
      approved: status == 'approved',
    );
  }

  OwnerAccount _account(Map<String, dynamic> payload) {
    final user = _map(payload['user']);
    final facility = _map(payload['facility']);
    final docs = <String, BusinessDocument>{};
    for (final dynamic row in (payload['documents'] as List? ?? const [])) {
      final doc = _map(row);
      docs['${doc['document_type']}'] = BusinessDocument(
          name: '${doc['name'] ?? ''}', path: '${doc['url'] ?? ''}', size: 0);
    }
    return OwnerAccount(
        id: '${user['id'] ?? ''}',
        email: '${user['email'] ?? ''}',
        phone: '${user['phone'] ?? ''}',
        passwordSalt: '',
        passwordHash: '',
        profile:
            _profile(facility, user, payload['facility_image_url']?.toString()),
        documents: docs,
        approved: payload['application_status'] == 'approved');
  }

  OwnerProfile _profile(
          Map<String, dynamic> facility, Map<String, dynamic> user,
          [String? imageUrl]) =>
      OwnerProfile(
        fullName: '${user['name'] ?? ''}',
        phone: '${user['phone'] ?? ''}',
        email: '${user['email'] ?? ''}',
        establishment: '${facility['facility_name'] ?? ''}',
        city: '${facility['city'] ?? ''}',
        address: '${facility['address'] ?? ''}',
        registrationNumber: '${facility['commercial_register'] ?? ''}',
        latitude: _double(facility['latitude']),
        longitude: _double(facility['longitude']),
        storeImagePath: imageUrl,
      );

  List<Map<String, dynamic>> _items(Map<String, dynamic> response) {
    final data = response['data'];
    if (data is List) return data.map(_map).toList();
    if (data is Map && data['data'] is List)
      return (data['data'] as List).map(_map).toList();
    return [];
  }

  Map<String, dynamic> _map(dynamic value) =>
      value is Map ? Map<String, dynamic>.from(value) : <String, dynamic>{};
  int _int(dynamic value, int fallback) =>
      value == null ? fallback : int.tryParse(value.toString()) ?? fallback;
  double? _double(dynamic value) =>
      value == null ? null : double.tryParse(value.toString());
}
