import '../../../core/api/api_client.dart';

class DealerAvailabilityService {
  DealerAvailabilityService({ApiClient? api}) : _api = api ?? ApiClient();

  final ApiClient _api;

  Future<bool?> availabilityFor(String showroomName) async {
    final response = await _api.get(
      'car-dealers/availability?showroom_name=${Uri.encodeQueryComponent(showroomName)}',
    );
    final data = response['data'];
    if (data is! Map) {
      throw const ApiException(
        code: 'invalid_dealer_availability_response',
        message: 'تعذر قراءة حالة توفر المعرض.',
      );
    }
    return data['available'] as bool?;
  }
}
