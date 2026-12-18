import 'package:flutter/foundation.dart';

/// Shared API root for all EV Yemen roles.
///
/// Set API_BASE_URL to the Laravel API root (for example,
/// http://127.0.0.1:8021/api). Role clients append their own route prefix.
class ApiConfig {
  ApiConfig._();

  static const _configuredBaseUrl = String.fromEnvironment('API_BASE_URL');

  static final String apiBaseUrl = _resolveApiBaseUrl();

  static String get customerBaseUrl => '$apiBaseUrl/customer/v1';

  static String get stationOwnerBaseUrl => '$apiBaseUrl/station-owner/v1';

  static String _resolveApiBaseUrl() {
    if (_configuredBaseUrl.trim().isNotEmpty) {
      final configured = Uri.parse(_configuredBaseUrl.trim());

      // A loopback address in a Flutter Web build points at the browser's
      // device. When the app itself is opened through a LAN hostname/IP,
      // reuse that host for the API instead of sending the request to the
      // browser device's own 127.0.0.1. Keep explicit remote API hosts intact.
      if (kIsWeb &&
          Uri.base.host.isNotEmpty &&
          !_isLoopback(Uri.base.host.toLowerCase()) &&
          _isLoopback(configured.host.toLowerCase())) {
        return _normalize(
          configured.replace(host: Uri.base.host).toString(),
        );
      }

      return _normalize(configured.toString());
    }

    return '${_defaultOrigin()}/api';
  }

  static String _defaultOrigin() {
    if (kIsWeb) {
      final pageHost = Uri.base.host.toLowerCase();
      final host =
          pageHost.isEmpty || _isLoopback(pageHost) || pageHost == '0.0.0.0'
              ? '127.0.0.1'
              : pageHost;
      final scheme = Uri.base.scheme == 'https' ? 'https' : 'http';
      return '$scheme://$host:8021';
    }

    if (defaultTargetPlatform == TargetPlatform.android) {
      // Android Emulator's host-machine bridge. Physical devices must use
      // API_BASE_URL with the computer's reachable LAN address.
      return 'http://10.0.2.2:8021';
    }

    return 'http://127.0.0.1:8021';
  }

  static bool _isLoopback(String host) =>
      host == 'localhost' || host == '127.0.0.1' || host == '::1';

  static String _normalize(String value) {
    final parsed = Uri.parse(value.trim());
    if (!parsed.hasScheme || parsed.host.isEmpty) {
      throw const FormatException(
        'API_BASE_URL must be an absolute URL such as http://127.0.0.1:8021/api.',
      );
    }

    var path = parsed.path.replaceFirst(
      RegExp(r'/api/(?:customer|station-owner)/v1/?$'),
      '/api',
    );
    path = path.replaceFirst(RegExp(r'/+$'), '');
    if (!path.endsWith('/api')) {
      path = path.isEmpty ? '/api' : '$path/api';
    }

    return Uri(
      scheme: parsed.scheme,
      host: parsed.host,
      port: parsed.hasPort ? parsed.port : null,
      path: path,
    ).toString();
  }
}
