class ApiTransportResponse {
  const ApiTransportResponse({required this.statusCode, required this.body});

  final int statusCode;
  final String body;
}

class ApiTransportException implements Exception {
  const ApiTransportException([this.message = 'Unknown transport error']);

  final String message;

  @override
  String toString() => message;
}
