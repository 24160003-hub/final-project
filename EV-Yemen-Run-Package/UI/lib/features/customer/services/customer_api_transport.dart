import 'customer_api_transport_stub.dart'
    if (dart.library.io) 'customer_api_transport_io.dart'
    if (dart.library.html) 'customer_api_transport_web.dart' as transport;
import 'customer_api_transport_types.dart';
export 'customer_api_transport_types.dart';

typedef CustomerApiTransportOverride = Future<ApiTransportResponse> Function({
  required String method,
  required Uri uri,
  required Map<String, String> headers,
  String? body,
});

CustomerApiTransportOverride? customerApiTransportOverride;

Future<ApiTransportResponse> sendCustomerApiRequest({
  required String method,
  required Uri uri,
  required Map<String, String> headers,
  String? body,
}) {
  final override = customerApiTransportOverride;
  if (override != null) {
    return override(method: method, uri: uri, headers: headers, body: body);
  }
  return transport.sendCustomerApiRequest(
      method: method,
      uri: uri,
      headers: headers,
      body: body,
    );
}
