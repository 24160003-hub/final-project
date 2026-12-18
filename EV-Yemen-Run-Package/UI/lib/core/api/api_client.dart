import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'dart:typed_data';

import 'package:http/http.dart' as http;

import '../config/api_config.dart';

class ApiException implements Exception {
  const ApiException({
    required this.message,
    this.statusCode,
    this.code,
    this.validationErrors = const {},
  });

  final String message;
  final int? statusCode;
  final String? code;
  final Map<String, String> validationErrors;

  @override
  String toString() => message;
}

class ApiClient {
  ApiClient({http.Client? client, String? baseUrl})
      : _client = client ?? http.Client(),
        _baseUrl = (baseUrl ?? ApiConfig.apiBaseUrl).trim();

  final http.Client _client;
  final String _baseUrl;
  static const _timeout = Duration(seconds: 30);

  Future<Map<String, dynamic>> get(
    String path, {
    String? bearerToken,
  }) =>
      _send('GET', path, bearerToken: bearerToken);

  Future<Map<String, dynamic>> post(
    String path, {
    Map<String, dynamic>? body,
    String? bearerToken,
  }) =>
      _send('POST', path, body: body, bearerToken: bearerToken);

  Future<Map<String, dynamic>> patch(
    String path, {
    required Map<String, dynamic> body,
    String? bearerToken,
  }) =>
      _send('PATCH', path, body: body, bearerToken: bearerToken);

  Future<Map<String, dynamic>> delete(
    String path, {
    String? bearerToken,
  }) =>
      _send('DELETE', path, bearerToken: bearerToken);

  Future<Map<String, dynamic>> postMultipart(
    String path, {
    required Map<String, String> fields,
    required Map<String, String> filePaths,
    String? bearerToken,
  }) =>
      sendMultipart('POST', path,
          fields: fields, filePaths: filePaths, bearerToken: bearerToken);

  Future<Map<String, dynamic>> patchMultipart(
    String path, {
    required Map<String, String> fields,
    required Map<String, String> filePaths,
    String? bearerToken,
  }) =>
      sendMultipart('PATCH', path,
          fields: fields, filePaths: filePaths, bearerToken: bearerToken);

  Future<Map<String, dynamic>> sendMultipart(
    String method,
    String path, {
    required Map<String, String> fields,
    required Map<String, String> filePaths,
    Map<String, ({String name, Uint8List bytes})> fileBytes = const {},
    String? bearerToken,
  }) async {
    final request = http.MultipartRequest(method, _uri(path))
      ..headers['Accept'] = 'application/json'
      ..fields.addAll(fields);
    if (bearerToken != null && bearerToken.isNotEmpty) {
      request.headers['Authorization'] = 'Bearer $bearerToken';
    }

    for (final entry in filePaths.entries) {
      request.files
          .add(await http.MultipartFile.fromPath(entry.key, entry.value));
    }

    for (final entry in fileBytes.entries) {
      request.files.add(http.MultipartFile.fromBytes(entry.key, entry.value.bytes, filename: entry.value.name));
    }

    try {
      final streamed = await _client.send(request).timeout(_timeout);
      final response =
          await http.Response.fromStream(streamed).timeout(_timeout);
      return _decodeResponse(response);
    } on ApiException {
      rethrow;
    } on TimeoutException {
      throw const ApiException(
        code: 'request_timeout',
        message: 'انتهت مهلة الاتصال بالخادم. تحقق من الشبكة وحاول مجدداً.',
      );
    } on SocketException {
      throw const ApiException(
        code: 'network_unavailable',
        message: 'تعذر الوصول إلى الخادم. تحقق من اتصال الهاتف وعنوان API.',
      );
    } on http.ClientException {
      throw const ApiException(
        code: 'network_error',
        message: 'تعذر الاتصال بالخادم. تحقق من الشبكة ثم حاول مجدداً.',
      );
    }
  }

  Future<Uint8List> getBytes(
    String path, {
    String? bearerToken,
    Set<String>? expectedContentTypes,
  }) async {
    final headers = <String, String>{'Accept': '*/*'};
    if (bearerToken != null && bearerToken.isNotEmpty) {
      headers['Authorization'] = 'Bearer $bearerToken';
    }
    try {
      final response =
          await _client.get(_uri(path), headers: headers).timeout(_timeout);
      if (response.statusCode < 200 || response.statusCode >= 300) {
        _decodeResponse(http.Response(
          utf8.decode(response.bodyBytes, allowMalformed: true),
          response.statusCode,
          headers: response.headers,
        ));
      }
      if (expectedContentTypes != null) {
        final contentType = response.headers['content-type']
            ?.split(';')
            .first
            .trim()
            .toLowerCase();
        if (contentType == null ||
            !expectedContentTypes.contains(contentType)) {
          throw const ApiException(
            code: 'invalid_file_content_type',
            message: 'لم يُرجع الخادم ملف صورة صالحاً.',
          );
        }
      }
      return response.bodyBytes;
    } on ApiException {
      rethrow;
    } on TimeoutException {
      throw const ApiException(
        code: 'request_timeout',
        message: 'انتهت مهلة الاتصال بالخادم. تحقق من الشبكة وحاول مجدداً.',
      );
    } on SocketException {
      throw const ApiException(
        code: 'network_unavailable',
        message: 'تعذر الوصول إلى الخادم. تحقق من اتصال الهاتف وعنوان API.',
      );
    } on http.ClientException {
      throw const ApiException(
        code: 'network_error',
        message: 'تعذر الاتصال بالخادم. تحقق من الشبكة ثم حاول مجدداً.',
      );
    }
  }

  Future<Map<String, dynamic>> _send(
    String method,
    String path, {
    Map<String, dynamic>? body,
    String? bearerToken,
  }) async {
    final headers = <String, String>{
      'Accept': 'application/json',
      'Content-Type': 'application/json',
    };
    if (bearerToken != null && bearerToken.isNotEmpty) {
      headers['Authorization'] = 'Bearer $bearerToken';
    }

    try {
      final uri = _uri(path);
      final response = await (method == 'GET'
              ? _client.get(uri, headers: headers)
              : method == 'DELETE'
                  ? _client.delete(uri, headers: headers)
                  : method == 'PATCH'
                      ? _client.patch(
                          uri,
                          headers: headers,
                          body: jsonEncode(body ?? const <String, dynamic>{}),
                        )
                      : _client.post(
                          uri,
                          headers: headers,
                          body: jsonEncode(body ?? const <String, dynamic>{}),
                        ))
          .timeout(_timeout);
      return _decodeResponse(response);
    } on ApiException {
      rethrow;
    } on TimeoutException {
      throw const ApiException(
        code: 'request_timeout',
        message: 'انتهت مهلة الاتصال بالخادم. تحقق من الشبكة وحاول مجدداً.',
      );
    } on SocketException {
      throw const ApiException(
        code: 'network_unavailable',
        message: 'تعذر الوصول إلى الخادم. تحقق من اتصال الهاتف وعنوان API.',
      );
    } on http.ClientException {
      throw const ApiException(
        code: 'network_error',
        message: 'تعذر الاتصال بالخادم. تحقق من الشبكة ثم حاول مجدداً.',
      );
    }
  }

  Uri _uri(String path) {
    if (_baseUrl.isEmpty) {
      throw const ApiException(
        code: 'api_url_not_configured',
        message:
            'عنوان API غير مضبوط. شغّل التطبيق مع --dart-define=API_BASE_URL=http://<IP-الحاسوب>:8021/api',
      );
    }

    try {
      final base = Uri.parse(_baseUrl);
      if (!base.hasAuthority ||
          (base.scheme != 'http' && base.scheme != 'https')) {
        throw const FormatException();
      }
      final normalizedBase =
          base.path.endsWith('/') ? base : base.replace(path: '${base.path}/');
      return normalizedBase.resolve(path);
    } on FormatException {
      throw const ApiException(
        code: 'invalid_api_url',
        message: 'عنوان API غير صالح. تحقق من إعداد API_BASE_URL.',
      );
    }
  }

  Map<String, dynamic> _decodeResponse(http.Response response) {
    Map<String, dynamic> payload;
    try {
      final decoded = jsonDecode(response.body);
      payload = decoded is Map
          ? Map<String, dynamic>.from(decoded)
          : <String, dynamic>{};
    } on FormatException {
      payload = <String, dynamic>{};
    }

    if (response.statusCode < 200 || response.statusCode >= 300) {
      final rawErrors = payload['errors'];
      final errors = <String, String>{};
      if (rawErrors is Map) {
        for (final entry in rawErrors.entries) {
          final messages = entry.value;
          if (messages is List && messages.isNotEmpty) {
            errors['${entry.key}'] = messages.first.toString();
          } else if (messages != null) {
            errors['${entry.key}'] = messages.toString();
          }
        }
      }
      throw ApiException(
        statusCode: response.statusCode,
        code: payload['code'] as String?,
        validationErrors: errors,
        message: (errors.isNotEmpty ? errors.values.first : null) ??
            payload['message'] as String? ??
            _statusMessage(response.statusCode),
      );
    }
    return payload;
  }

  String _statusMessage(int statusCode) => switch (statusCode) {
        401 => 'بيانات الدخول غير صحيحة أو انتهت صلاحية الجلسة.',
        403 => 'الحساب غير مسموح له بالدخول حالياً.',
        404 => 'مسار الخدمة غير موجود على الخادم.',
        422 => 'تحقق من البيانات المدخلة وحاول مجدداً.',
        >= 500 => 'حدث خطأ في الخادم. حاول مجدداً لاحقاً.',
        _ => 'تعذر إكمال الطلب (HTTP $statusCode).',
      };
}
