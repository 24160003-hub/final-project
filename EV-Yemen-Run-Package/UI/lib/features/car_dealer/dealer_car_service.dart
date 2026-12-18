import '../../core/api/api_client.dart';
import 'dealer_auth_service.dart';
import 'dealer_local_store.dart';

class DealerCarService {
  DealerCarService({ApiClient? api, DealerAuthService? auth})
      : _api = api ?? ApiClient(),
        _auth = auth ?? DealerAuthService.instance;

  final ApiClient _api;
  final DealerAuthService _auth;

  Future<String> _token() async {
    final token = await _auth.readToken();
    if (token == null || token.isEmpty) {
      throw const ApiException(
          code: 'unauthenticated',
          message: 'انتهت الجلسة، سجّل الدخول مجددًا.');
    }
    return token;
  }

  Future<List<DealerVehicle>> list({int? showroomId}) async {
    final token = await _token();
    final path = showroomId == null
        ? 'auth/car-dealer/cars'
        : 'auth/car-dealer/cars?showroom_id=$showroomId';
    final response = await _api.get(path, bearerToken: token);
    final data = response['data'];
    if (data is! List) {
      throw const ApiException(
          code: 'invalid_response',
          message: 'تعذر قراءة سيارات المعرض من الخادم.');
    }
    return data
        .whereType<Map>()
        .map((row) => _vehicle(Map<String, dynamic>.from(row)))
        .toList();
  }

  Future<DealerVehicle> save(
      {DealerVehicle? old,
      required Map<String, String> fields,
      required List<String> imagePaths}) async {
    final token = await _token();
    final files = <String, String>{};
    for (var i = 0; i < imagePaths.length; i++) {
      files['images[$i]'] = imagePaths[i];
    }
    final response = old == null
        ? await _api.postMultipart('auth/car-dealer/cars',
            fields: fields, filePaths: files, bearerToken: token)
        : await _api.sendMultipart('POST', 'auth/car-dealer/cars/${old.id}',
            fields: fields, filePaths: files, bearerToken: token);
    final data = response['data'];
    if (data is! Map) {
      throw const ApiException(
          code: 'invalid_response', message: 'لم يؤكد الخادم حفظ السيارة.');
    }
    return _vehicle(Map<String, dynamic>.from(data));
  }

  Future<void> delete(String id) async {
    final token = await _token();
    await _api.delete('auth/car-dealer/cars/$id', bearerToken: token);
  }

  Future<void> setAvailability(DealerVehicle car, bool available) async {
    final token = await _token();
    await _api.patch('auth/car-dealer/cars/${car.id}/availability',
        body: {'car_status': available ? 'available' : 'unavailable'},
        bearerToken: token);
  }

  DealerVehicle _vehicle(Map<String, dynamic> data) {
    final images = data['images'] is List ? data['images'] as List : const [];
    final urls = images
        .whereType<Map>()
        .map((image) => '${image['url'] ?? ''}')
        .where((url) => url.isNotEmpty)
        .toList();
    final status = '${data['status'] ?? 'unavailable'}';
    return DealerVehicle(
      id: '${data['id']}',
      showroomId: (data['showroom_id'] as num?)?.toInt(),
      showroomName: data['showroom_name']?.toString(),
      make: '${data['manufacturer'] ?? ''}',
      model: '${data['model'] ?? ''}',
      year: '${data['year'] ?? ''}',
      batteryKwh: '${data['battery_kwh'] ?? ''}',
      rangeKm: '${data['range_km'] ?? ''}',
      condition: '${data['condition'] ?? ''}',
      mileageKm: '${data['mileage_km'] ?? ''}',
      connector: '${data['connector'] ?? ''}',
      priceYer: (num.tryParse('${data['price'] ?? 0}') ?? 0).toDouble(),
      priceCurrency: '${data['price_currency'] ?? 'YER'}',
      imageAsset: '',
      photoPaths: urls,
      available: status == 'available',
      draft: false,
      inquiries: 0,
    );
  }
}
