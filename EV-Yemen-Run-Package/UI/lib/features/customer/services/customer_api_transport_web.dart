import 'dart:async';
import 'dart:html' as html;

import 'customer_api_transport_types.dart';

Future<ApiTransportResponse> sendCustomerApiRequest({
  required String method,
  required Uri uri,
  required Map<String, String> headers,
  String? body,
}) async {
  final request = html.HttpRequest();
  final completer = Completer<ApiTransportResponse>();

  void finishError(String message) {
    if (!completer.isCompleted) {
      completer.completeError(ApiTransportException(message));
    }
  }

  request
    ..open(method, uri.toString())
    ..responseType = 'text'
    ..timeout = 20000;
  headers.forEach(request.setRequestHeader);

  // Listen for load (rather than relying on HttpRequest.request's success
  // future) so HTTP 4xx/5xx responses remain available to the API client.
  request.onLoad.listen((_) {
    if (!completer.isCompleted) {
      completer.complete(ApiTransportResponse(
        statusCode: request.status ?? 0,
        body: request.responseText ?? '',
      ));
    }
  });
  request.onError.listen((_) => finishError(
      'تعذر الوصول إلى ${uri.origin}. تحقق من عنوان API والسماح بالاتصال من المتصفح (CORS).'));
  request.onTimeout.listen((_) => finishError('انتهت مهلة الاتصال بـ ${uri.origin}.'));

  try {
    request.send(body);
  } catch (_) {
    finishError(
        'تعذر الوصول إلى ${uri.origin}. تحقق من عنوان API والسماح بالاتصال من المتصفح (CORS).');
  }
  return completer.future.timeout(const Duration(seconds: 20));
}
