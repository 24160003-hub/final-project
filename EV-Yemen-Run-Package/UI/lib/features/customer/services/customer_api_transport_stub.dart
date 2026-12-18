import 'customer_api_transport_types.dart';

Future<ApiTransportResponse> sendCustomerApiRequest({
  required String method,
  required Uri uri,
  required Map<String, String> headers,
  String? body,
}) async =>
    throw const ApiTransportException();
