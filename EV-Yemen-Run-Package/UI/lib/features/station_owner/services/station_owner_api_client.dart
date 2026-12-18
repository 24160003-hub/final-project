import 'dart:async';
import 'dart:convert';
import 'dart:typed_data';

import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

import '../../../core/config/api_config.dart';

class StationOwnerApiException implements Exception {
  const StationOwnerApiException(this.message, {this.code, this.statusCode});
  final String message;
  final String? code;
  final int? statusCode;
  @override
  String toString() => message;
}

class OwnerUpload {
  const OwnerUpload({required this.name, required this.bytes});
  final String name;
  final Uint8List bytes;
}

class StationOwnerApiClient {
  StationOwnerApiClient._();
  static final instance = StationOwnerApiClient._();
  static const _tokenKey = 'ev_yemen.station_owner.sanctum_token.v1';
  final http.Client _http = http.Client();

  static String get baseUrl => ApiConfig.stationOwnerBaseUrl;

  Future<String?> get token async =>
      (await SharedPreferences.getInstance()).getString(_tokenKey);
  Future<void> saveToken(String value) async =>
      (await SharedPreferences.getInstance()).setString(_tokenKey, value);
  Future<void> clearToken() async =>
      (await SharedPreferences.getInstance()).remove(_tokenKey);

  Future<Map<String, dynamic>> get(String path,
          {Map<String, String>? query, bool auth = true}) =>
      request('GET', path, query: query, auth: auth);
  Future<Map<String, dynamic>> post(String path,
          {Map<String, dynamic>? body, bool auth = true}) =>
      request('POST', path, body: body, auth: auth);
  Future<Map<String, dynamic>> put(String path, {Map<String, dynamic>? body}) =>
      request('PUT', path, body: body);
  Future<Map<String, dynamic>> patch(String path,
          {Map<String, dynamic>? body}) =>
      request('PATCH', path, body: body);
  Future<Map<String, dynamic>> delete(String path) => request('DELETE', path);

  Future<Map<String, dynamic>> request(String method, String path,
      {Map<String, String>? query,
      Map<String, dynamic>? body,
      bool auth = true}) async {
    final uri = Uri.parse('$baseUrl/${path.replaceFirst(RegExp(r'^/+'), '')}')
        .replace(queryParameters: query);
    final headers = <String, String>{'Accept': 'application/json'};
    if (auth) {
      final accessToken = await token;
      if (accessToken == null || accessToken.isEmpty)
        throw const StationOwnerApiException('يرجى تسجيل الدخول أولاً.');
      headers['Authorization'] = 'Bearer $accessToken';
    }
    http.Response response;
    try {
      final request = http.Request(method, uri)..headers.addAll(headers);
      final methodSupportsJsonBody = const {'POST', 'PUT', 'PATCH', 'DELETE'}
          .contains(method.toUpperCase());
      if (body != null && methodSupportsJsonBody) {
        request.headers['Content-Type'] = 'application/json; charset=utf-8';
        request.body = jsonEncode(body);
      }
      response = await _http
          .send(request)
          .then(http.Response.fromStream)
          .timeout(const Duration(seconds: 25));
    } on TimeoutException {
      throw const StationOwnerApiException('انتهت مهلة الاتصال بالخادم.');
    } catch (error) {
      if (error is StationOwnerApiException) rethrow;
      throw StationOwnerApiException(
          'تعذر الاتصال بالخادم. تحقق من عنوان API. ($error)');
    }
    return _decode(response);
  }

  Future<Map<String, dynamic>> multipart(String method, String path,
      {required Map<String, String> fields,
      Map<String, OwnerUpload> files = const {},
      bool auth = true}) async {
    final uri = Uri.parse('$baseUrl/${path.replaceFirst(RegExp(r'^/+'), '')}');
    final effectiveMethod =
        (method == 'PUT' || method == 'PATCH') ? 'POST' : method;
    final request = http.MultipartRequest(effectiveMethod, uri)
      ..headers['Accept'] = 'application/json'
      ..fields.addAll(fields);
    if (effectiveMethod != method) request.fields['_method'] = method;
    if (auth) {
      final accessToken = await token;
      if (accessToken == null || accessToken.isEmpty)
        throw const StationOwnerApiException('يرجى تسجيل الدخول أولاً.');
      request.headers['Authorization'] = 'Bearer $accessToken';
    }
    for (final entry in files.entries) {
      request.files.add(http.MultipartFile.fromBytes(
          entry.key, entry.value.bytes,
          filename: entry.value.name));
    }
    try {
      return _decode(await http.Response.fromStream(
          await _http.send(request).timeout(const Duration(seconds: 45))));
    } on TimeoutException {
      throw const StationOwnerApiException('انتهت مهلة رفع الملف.');
    } catch (error) {
      if (error is StationOwnerApiException) rethrow;
      throw StationOwnerApiException('تعذر رفع الملفات إلى الخادم. ($error)');
    }
  }

  Map<String, dynamic> _decode(http.Response response) {
    Map<String, dynamic> data = {};
    try {
      final decoded = response.body.isEmpty ? {} : jsonDecode(response.body);
      if (decoded is Map) data = Map<String, dynamic>.from(decoded);
    } on FormatException {
      throw const StationOwnerApiException('أعاد الخادم استجابة غير مفهومة.');
    }
    if (response.statusCode < 200 || response.statusCode >= 300) {
      final message = data['message']?.toString();
      final errors = data['errors'];
      final validation =
          errors is Map && errors.isNotEmpty ? errors.values.first : null;
      throw StationOwnerApiException(message?.isNotEmpty == true
          ? message!
          : validation is List && validation.isNotEmpty
              ? validation.first.toString()
              : 'تعذر إكمال الطلب (${response.statusCode}).',
          code: data['code']?.toString(), statusCode: response.statusCode);
    }
    return data;
  }
}
