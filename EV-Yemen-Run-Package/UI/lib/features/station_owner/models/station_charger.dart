class StationCharger {
  const StationCharger({
    required this.id,
    required this.connector,
    required this.powerKw,
    required this.tariff,
    this.tariffCurrency = 'YER',
    required this.available,
    this.serverId,
    this.status,
  });

  final String id;
  final String connector;
  final String powerKw;
  final String tariff;
  final String tariffCurrency;
  final bool available;
  final int? serverId;
  final String? status;

  String get effectiveStatus =>
      status ?? (available ? 'available' : 'unavailable');

  StationCharger copyWith({
    String? id,
    String? connector,
    String? powerKw,
    String? tariff,
    String? tariffCurrency,
    bool? available,
    int? serverId,
    String? status,
  }) =>
      StationCharger(
        id: id ?? this.id,
        connector: connector ?? this.connector,
        powerKw: powerKw ?? this.powerKw,
        tariff: tariff ?? this.tariff,
        tariffCurrency: tariffCurrency ?? this.tariffCurrency,
        available: available ?? this.available,
        serverId: serverId ?? this.serverId,
        status: status ?? this.status,
      );

  Map<String, dynamic> toJson() => {
        'id': id,
        'connector': connector,
        'powerKw': powerKw,
        'tariff': tariff,
        'tariffCurrency': tariffCurrency,
        'available': available,
        'serverId': serverId,
        'status': status,
      };

  factory StationCharger.fromJson(Map<String, dynamic> json) => StationCharger(
        id: json['id'] as String? ?? '',
        connector: json['connector'] as String? ?? '',
        powerKw: json['powerKw'] as String? ?? '',
        tariff: json['tariff'] as String? ?? '',
        tariffCurrency: json['tariffCurrency'] as String? ?? 'YER',
        available: json['available'] as bool? ?? true,
        serverId: json['serverId'] as int?,
        status: json['status'] as String?,
      );

  factory StationCharger.fromApi(Map<String, dynamic> json) {
    final status = '${json['charger_status'] ?? 'available'}';
    return StationCharger(
      id: '${json['charger_code'] ?? json['charger_id'] ?? ''}',
      connector: '${json['charger_type'] ?? ''}',
      powerKw: '${json['charger_capacity'] ?? ''}',
      tariff: '${json['price_per_kwh'] ?? 0}',
      tariffCurrency: '${json['tariff_currency'] ?? 'YER'}',
      available: status == 'available',
      serverId: int.tryParse('${json['charger_id'] ?? ''}'),
      status: status,
    );
  }
}
