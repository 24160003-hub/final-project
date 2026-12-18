import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'customer_api_transport_types.dart';

final HttpClient _http = HttpClient()
  ..connectionTimeout = const Duration(seconds: 15);

Future<ApiTransportResponse> sendCustomerApiRequest({
  required String method,
  required Uri uri,
  required Map<String, String> headers,
  String? body,
}) async {
  try {
    final request = await _http.openUrl(method, uri).timeout(
          const Duration(seconds: 20),
        );
    headers.forEach(request.headers.set);
    if (body != null) request.write(body);

    final response = await request.close().timeout(
          const Duration(seconds: 20),
        );
    final responseBody = await utf8.decoder.bind(response).join().timeout(
          const Duration(seconds: 20),
        );
    return ApiTransportResponse(
      statusCode: response.statusCode,
      body: responseBody,
    );
  } on SocketException catch (error) {
    throw ApiTransportException(error.toString());
  } on HttpException catch (error) {
    throw ApiTransportException(error.toString());
  }
}
