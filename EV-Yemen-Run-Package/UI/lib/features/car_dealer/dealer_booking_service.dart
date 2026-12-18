import '../../core/api/api_client.dart';
import '../../core/services/currency_display.dart';
import 'dealer_auth_service.dart';
import 'dealer_local_store.dart';

class DealerBookingService {
  DealerBookingService({ApiClient? api, DealerAuthService? auth})
      : _api = api ?? ApiClient(),
        _auth = auth ?? DealerAuthService.instance;

  final ApiClient _api;
  final DealerAuthService _auth;

  Future<List<DealerOrder>> list({int? showroomId}) async {
    final path = showroomId == null
        ? 'auth/car-dealer/bookings'
        : 'auth/car-dealer/bookings?showroom_id=$showroomId';
    final response = await _api.get(
      path,
      bearerToken: await _token(),
    );
    final data = response['data'];
    if (data is! List) {
      throw const ApiException(
        code: 'invalid_response',
        message: 'تعذر قراءة الحجوزات من الخادم.',
      );
    }
    return data
        .whereType<Map>()
        .map((row) => _booking(Map<String, dynamic>.from(row)))
        .toList();
  }

  Future<DealerOrder> show(String id, {int? showroomId}) async {
    final path = showroomId == null
        ? 'auth/car-dealer/bookings/$id'
        : 'auth/car-dealer/bookings/$id?showroom_id=$showroomId';
    final response = await _api.get(
      path,
      bearerToken: await _token(),
    );
    final data = response['data'];
    if (data is! Map) {
      throw const ApiException(
        code: 'invalid_response',
        message: 'تعذر قراءة تفاصيل الحجز من الخادم.',
      );
    }
    return _booking(Map<String, dynamic>.from(data));
  }

  Future<DealerOrder> updateStatus(String id, String status,
      {int? showroomId}) async {
    final path = showroomId == null
        ? 'auth/car-dealer/bookings/$id/status'
        : 'auth/car-dealer/bookings/$id/status?showroom_id=$showroomId';
    final response = await _api.patch(
      path,
      body: {'status': status},
      bearerToken: await _token(),
    );
    final data = response['data'];
    if (data is! Map) {
      throw const ApiException(
        code: 'invalid_response',
        message: 'لم يؤكد الخادم تحديث حالة الحجز.',
      );
    }
    return _booking(Map<String, dynamic>.from(data));
  }

  Future<String> _token() async {
    final token = await _auth.readToken();
    if (token == null || token.isEmpty) {
      throw const ApiException(
        code: 'unauthenticated',
        message: 'انتهت الجلسة، سجّل الدخول مجددًا.',
      );
    }
    return token;
  }

  DealerOrder _booking(Map<String, dynamic> data) {
    final customer = data['customer'] is Map
        ? Map<String, dynamic>.from(data['customer'] as Map)
        : const <String, dynamic>{};
    final car = data['car'] is Map
        ? Map<String, dynamic>.from(data['car'] as Map)
        : const <String, dynamic>{};
    final payment = data['payment'] is Map
        ? Map<String, dynamic>.from(data['payment'] as Map)
        : null;
    final images = car['images'] is List ? car['images'] as List : const [];
    final photoPaths = images
        .whereType<Map>()
        .map((image) => '${image['url'] ?? ''}')
        .where((url) => url.isNotEmpty)
        .toList();
    final make = '${car['manufacturer'] ?? ''}'.trim();
    final model = '${car['model'] ?? ''}'.trim();
    final year = '${car['year'] ?? ''}'.trim();
    final vehicleName =
        [make, model, year].where((part) => part.isNotEmpty).join(' ');
    final statusCode = '${data['status'] ?? 'pending'}';
    final paymentText = payment == null
        ? 'لا توجد بيانات دفع مرتبطة'
        : [
            '${payment['method'] ?? ''}',
            _paymentStatus('${payment['status'] ?? ''}'),
            if (payment['amount'] != null)
              _money(payment['amount'], '${payment['currency'] ?? 'USD'}'),
            if (payment['commission'] != null)
              'عمولة ${_money(payment['commission'], payment['currency']?.toString() ?? 'USD')} · تجريبية/غير محصلة',
            if (payment['reference'] != null)
              'مرجع ${payment['reference']}',
          ].where((part) => part.trim().isNotEmpty).join(' • ');

    return DealerOrder(
      id: '${data['id'] ?? ''}',
      carId: '${car['id'] ?? ''}',
      customer: '${customer['name'] ?? 'عميل'}',
      phone: '${customer['phone'] ?? ''}',
      city: '',
      requestType: 'حجز سيارة',
      vehicleName: vehicleName.isEmpty ? 'سيارة' : vehicleName,
      connector: [
        if ('${car['connector'] ?? ''}'.isNotEmpty) '${car['connector']}',
        if ('${car['range_km'] ?? ''}'.isNotEmpty) '${car['range_km']} كم',
        if ('${car['battery_kwh'] ?? ''}'.isNotEmpty)
          '${car['battery_kwh']} kWh',
      ].join(' • '),
      priceYer: (num.tryParse('${car['price'] ?? 0}') ?? 0).toDouble(),
      priceCurrency: '${car['price_currency'] ?? 'YER'}',
      date: '${data['booking_date'] ?? ''}',
      status: _statusLabel(statusCode),
      statusCode: statusCode,
      payment: paymentText,
      photoPaths: photoPaths,
    );
  }

  String _statusLabel(String status) => switch (status) {
        'pending_deposit' => 'بانتظار دفع العربون',
        'confirmed' => 'قيد التنفيذ',
        'completed' => 'مكتمل',
        'cancelled' => 'ملغي',
        _ => 'جديد',
      };

  String _paymentStatus(String status) => switch (status) {
        'pending_verification' => 'بانتظار التحقق · تجريبي',
        'paid_simulated' => 'مدفوع تجريبياً',
        'refunded_simulated' => 'مردود تجريبياً',
        'failed' => 'فشل تجريبي',
        'expired' => 'منتهي تجريبياً',
        'cancelled' => 'ملغي تجريبياً',
        _ => status,
      };

  String _money(dynamic value, String currency) => CurrencyDisplay.instance
      .format((num.tryParse('$value') ?? 0).toDouble(), from: currency);
}
