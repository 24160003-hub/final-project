import '../../../core/services/currency_display.dart';

typedef JsonMap = Map<String, dynamic>;

class CustomerCatalogCar {
  const CustomerCatalogCar({
    required this.id,
    required this.modelId,
    required this.dealerId,
    required this.model,
    required this.manufacturer,
    required this.dealer,
    required this.priceValue,
    required this.year,
    required this.batteryCapacity,
    required this.connector,
    required this.description,
    required this.status,
    required this.isAvailable,
    required this.raw,
    this.showroomId,
    this.showroomName = '',
    this.showroomLocation = '',
    this.showroomAddress = '',
    this.imageUrl = '',
    this.imageUrls = const [],
    this.condition = '',
    this.mileageKm,
    this.showroomVerified = false,
    this.depositAmount = 0,
  });

  final int id;
  final int modelId;
  final int dealerId;
  final int? showroomId;
  final String model;
  final String manufacturer;
  final String dealer;
  final String showroomName;
  final String showroomLocation;
  final String showroomAddress;
  final String imageUrl;
  final List<String> imageUrls;
  final String condition;
  final int? mileageKm;
  final bool showroomVerified;
  final double depositAmount;
  final double priceValue;
  final String year;
  final String batteryCapacity;
  final String connector;
  final String description;
  final String status;
  final bool isAvailable;
  final JsonMap raw;

  String get favoriteId => id.toString();
  String get price => CurrencyDisplay.instance.format(priceValue, from: 'USD');

  factory CustomerCatalogCar.fromApi(JsonMap value) {
    final modelData = _asMap(value['car_model'] ?? value['carModel']);
    final manufacturerData =
        _asMap(modelData['manufacturer'] ?? modelData['manufacturer_data']);
    final dealerData = _asMap(value['car_dealer'] ?? value['carDealer']);
    final verifiedData =
        _asMap(dealerData['verified_user'] ?? dealerData['verifiedUser']);
    final dealerUser = _asMap(verifiedData['user']);
    final showroomValues = dealerData['showrooms'];
    final showroomData = showroomValues is List && showroomValues.isNotEmpty
        ? _asMap(showroomValues.first)
        : <String, dynamic>{};

    final price = _asDouble(value['price_usd'] ?? value['price']);
    final battery = modelData['battery_capacity'];
    final batteryText = battery == null || battery.toString().isEmpty
        ? 'غير محددة'
        : '${_formatNumber(_asDouble(battery))} kWh';
    final modelName = (modelData['model_name'] ?? 'سيارة كهربائية').toString();
    final manufacturerName =
        (manufacturerData['manufacturer_name'] ?? '').toString();
    final dealerName =
        (dealerUser['name'] ?? showroomData['showroom_name'])?.toString();
    final carStatus = (value['car_status'] ?? '').toString();
    final images = value['images'];
    final imageUrls = images is List
        ? images
            .whereType<Map>()
            .map((image) => '${image['url'] ?? ''}')
            .where((url) => url.trim().isNotEmpty)
            .toList(growable: false)
        : const <String>[];

    return CustomerCatalogCar(
      id: _asInt(value['car_id'] ?? value['id']),
      modelId: _asInt(value['model_id'] ?? modelData['model_id']),
      dealerId: _asInt(value['dealer_id'] ?? dealerData['user_id']),
      showroomId: _nullableInt(showroomData['showroom_id']),
      model: [manufacturerName, modelName]
          .where((part) => part.trim().isNotEmpty)
          .join(' '),
      manufacturer: manufacturerName,
      dealer: dealerName?.trim().isNotEmpty == true
          ? dealerName!.trim()
          : 'وكيل سيارات',
      showroomName: (showroomData['showroom_name'] ?? '').toString(),
      showroomLocation: (showroomData['showroom_location'] ?? '').toString(),
      showroomAddress: (showroomData['showroom_address'] ?? '').toString(),
      imageUrl: imageUrls.isNotEmpty ? imageUrls.first : '',
      imageUrls: imageUrls,
      condition: (value['condition'] ?? '').toString(),
      mileageKm: _nullableInt(value['mileage_km']),
      showroomVerified: (value['showroom_review_status'] ??
              _asMap(value['showroom'])['review_status']) ==
          'approved',
      priceValue: price,
      depositAmount: _asDouble(value['deposit_amount']),
      year: (modelData['manufacturing_year'] ?? '').toString(),
      batteryCapacity: batteryText,
      connector: (modelData['charger_type'] ?? 'غير محدد').toString(),
      description: (value['description'] ?? '').toString(),
      status: carStatus,
      isAvailable: value['is_available'] as bool? ??
          carStatus.trim().toLowerCase() == 'available',
      raw: Map<String, dynamic>.from(value),
    );
  }
}

JsonMap _asMap(dynamic value) =>
    value is Map ? Map<String, dynamic>.from(value) : <String, dynamic>{};

int _asInt(dynamic value) =>
    value is int ? value : int.tryParse(value?.toString() ?? '') ?? 0;

int? _nullableInt(dynamic value) =>
    value == null ? null : int.tryParse(value.toString());

double _asDouble(dynamic value) => value is num
    ? value.toDouble()
    : double.tryParse(value?.toString() ?? '') ?? 0;

String _formatNumber(double value) => value == value.roundToDouble()
    ? value.toStringAsFixed(0)
    : value.toStringAsFixed(2);
