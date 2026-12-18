import 'dart:convert';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:http/http.dart' as http;

import '../config/api_config.dart';

class ApiClient {
  ApiClient._({http.Client? client}) : _client = client ?? http.Client();

  static final ApiClient instance = ApiClient._();

  static final String baseUrl = ApiConfig.apiBaseUrl;
  static const _tokenKey = 'ev_yemen.api_token.v1';
  static const _secureStorage = FlutterSecureStorage();

  final http.Client _client;

  Future<String?> readToken() => _secureStorage.read(key: _tokenKey);

  Future<void> saveToken(String token) =>
      _secureStorage.write(key: _tokenKey, value: token);

  Future<void> clearToken() => _secureStorage.delete(key: _tokenKey);

  Future<Map<String, dynamic>> get(
    String path, {
    bool authenticated = true,
  }) =>
      _send('GET', path, authenticated: authenticated);

  Future<Map<String, dynamic>> post(
    String path, {
    Map<String, dynamic>? body,
    bool authenticated = true,
  }) =>
      _send('POST', path, body: body, authenticated: authenticated);

  Future<Map<String, dynamic>> postMultipart(
    String path, {
    required Map<String, String> fields,
    required Map<String, String> files,
  }) async {
    final base = Uri.parse(baseUrl.endsWith('/') ? baseUrl : '$baseUrl/');
    final request = http.MultipartRequest('POST', base.resolve(path))
      ..headers['Accept'] = 'application/json'
      ..fields.addAll(fields);
    for (final entry in files.entries) {
      request.files
          .add(await http.MultipartFile.fromPath(entry.key, entry.value));
    }
    final streamed =
        await _client.send(request).timeout(const Duration(seconds: 60));
    final response = await http.Response.fromStream(streamed)
        .timeout(const Duration(seconds: 30));
    final decoded = _decode(response);
    if (response.statusCode < 200 || response.statusCode >= 300) {
      throw ApiException(
          statusCode: response.statusCode,
          code: decoded['code'] as String?,
          message: _message(decoded));
    }
    return decoded;
  }

  Future<Map<String, dynamic>> _send(
    String method,
    String path, {
    Map<String, dynamic>? body,
    required bool authenticated,
  }) async {
    final headers = <String, String>{
      'Accept': 'application/json',
      'Content-Type': 'application/json',
    };
    if (authenticated) {
      final token = await readToken();
      if (token == null || token.isEmpty) {
        throw const ApiException(
          statusCode: 401,
          code: 'unauthenticated',
          message: 'يرجى تسجيل الدخول للمتابعة.',
        );
      }
      headers['Authorization'] = 'Bearer $token';
    }

    final base = Uri.parse(baseUrl.endsWith('/') ? baseUrl : '$baseUrl/');
    final uri = base.resolve(path);
    final request = http.Request(method, uri)..headers.addAll(headers);
    if (body != null) request.body = jsonEncode(body);

    final streamed = await _client.send(request).timeout(
          const Duration(seconds: 20),
        );
    final response = await http.Response.fromStream(streamed).timeout(
      const Duration(seconds: 20),
    );
    final decoded = _decode(response);

    if (response.statusCode == 401 && authenticated) {
      await clearToken();
    }
    if (response.statusCode < 200 || response.statusCode >= 300) {
      throw ApiException(
        statusCode: response.statusCode,
        code: decoded['code'] as String?,
        message: _message(decoded),
      );
    }
    return decoded;
  }

  Map<String, dynamic> _decode(http.Response response) {
    try {
      final body = jsonDecode(utf8.decode(response.bodyBytes));
      if (body is Map<String, dynamic>) return body;
    } on FormatException {
      // Convert non-JSON responses into the normal API error shape below.
    }
    return <String, dynamic>{};
  }

  String _message(Map<String, dynamic> response) {
    final message = response['message'];
    if (message is String && message.isNotEmpty) return message;

    final errors = response['errors'];
    if (errors is Map) {
      for (final value in errors.values) {
        if (value is List && value.isNotEmpty && value.first is String) {
          return value.first as String;
        }
      }
    }
    return 'تعذر إكمال الطلب. حاول مرة أخرى.';
  }
}

class ApiException implements Exception {
  const ApiException({
    required this.statusCode,
    required this.message,
    this.code,
  });

  final int statusCode;
  final String message;
  final String? code;

  @override
  String toString() => 'ApiException($statusCode, $code): $message';
}
