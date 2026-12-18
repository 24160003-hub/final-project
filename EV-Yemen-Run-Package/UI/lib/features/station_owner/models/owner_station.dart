import 'station_charger.dart';

class OwnerStation {
  const OwnerStation({
    required this.id,
    required this.name,
    required this.address,
    required this.phone,
    required this.active,
    required this.chargers,
    this.city = '',
    this.reviewStatus = 'approved',
    this.imagePath,
    this.latitude,
    this.longitude,
    this.openingTime = '08:00',
    this.closingTime = '22:00',
    this.documents = const [],
  });

  final String id;
  final String name;
  final String address;
  final String phone;
  final bool active;
  final List<StationCharger> chargers;
  final String city;
  final String reviewStatus;
  final String? imagePath;
  final double? latitude;
  final double? longitude;
  final String openingTime;
  final String closingTime;
  final List<OwnerStationDocument> documents;

  String get displayStatus => switch (reviewStatus) {
        'not_submitted' => 'غير مرسلة للأدمن',
        'pending' => 'قيد المراجعة',
        'rejected' => 'مرفوضة',
        'approved' => active ? 'نشطة' : 'غير متاحة',
        _ => 'غير محددة',
      };

  String get reviewStatusLabel => switch (reviewStatus) {
        'not_submitted' => 'غير مرسلة للأدمن',
        'pending' => 'قيد المراجعة',
        'rejected' => 'مرفوضة',
        'approved' => 'معتمدة',
        _ => 'غير محددة',
      };

  String get displayAddress =>
      [city, address].where((part) => part.trim().isNotEmpty).join('، ');

  OwnerStation copyWith({
    String? id,
    String? name,
    String? address,
    String? phone,
    bool? active,
    List<StationCharger>? chargers,
    String? city,
    String? reviewStatus,
    String? imagePath,
    double? latitude,
    double? longitude,
    String? openingTime,
    String? closingTime,
    List<OwnerStationDocument>? documents,
  }) =>
      OwnerStation(
        id: id ?? this.id,
        name: name ?? this.name,
        address: address ?? this.address,
        phone: phone ?? this.phone,
        active: active ?? this.active,
        chargers: chargers ?? this.chargers,
        city: city ?? this.city,
        reviewStatus: reviewStatus ?? this.reviewStatus,
        imagePath: imagePath ?? this.imagePath,
        latitude: latitude ?? this.latitude,
        longitude: longitude ?? this.longitude,
        openingTime: openingTime ?? this.openingTime,
        closingTime: closingTime ?? this.closingTime,
        documents: documents ?? this.documents,
      );

  Map<String, dynamic> toJson() => {
        'id': id,
        'name': name,
        'address': address,
        'phone': phone,
        'active': active,
        'chargers': chargers.map((charger) => charger.toJson()).toList(),
        'city': city,
        'reviewStatus': reviewStatus,
        'imagePath': imagePath,
        'latitude': latitude,
        'longitude': longitude,
        'openingTime': openingTime,
        'closingTime': closingTime,
        'documents': documents.map((document) => document.toJson()).toList(),
      };

  factory OwnerStation.fromJson(Map<String, dynamic> json) => OwnerStation(
        id: json['id'] as String? ?? '',
        name: json['name'] as String? ?? '',
        address: json['address'] as String? ?? '',
        phone: json['phone'] as String? ?? '',
        active: json['active'] as bool? ?? true,
        chargers: (json['chargers'] as List<dynamic>? ?? [])
            .whereType<Map<String, dynamic>>()
            .map(StationCharger.fromJson)
            .toList(),
        city: json['city'] as String? ?? '',
        reviewStatus: json['reviewStatus'] as String? ?? 'approved',
        imagePath: json['imagePath'] as String?,
        latitude: (json['latitude'] as num?)?.toDouble(),
        longitude: (json['longitude'] as num?)?.toDouble(),
        openingTime: json['openingTime'] as String? ?? '08:00',
        closingTime: json['closingTime'] as String? ?? '22:00',
        documents: (json['documents'] as List<dynamic>? ?? [])
            .whereType<Map<String, dynamic>>()
            .map(OwnerStationDocument.fromJson)
            .toList(),
      );

  factory OwnerStation.fromApi(Map<String, dynamic> json) {
    String time(String? value, String fallback) =>
        value == null || value.length < 5 ? fallback : value.substring(0, 5);
    final rawChargers = json['chargers'] as List? ?? const [];
    return OwnerStation(
      id: '${json['station_id'] ?? json['id'] ?? ''}',
      name: '${json['station_name'] ?? ''}',
      address: '${json['address'] ?? ''}',
      city: '${json['city'] ?? ''}',
      reviewStatus: '${json['review_status'] ?? 'not_submitted'}',
      phone: '${json['contact_number'] ?? ''}',
      active: (json['station_status'] ?? 'closed') == 'open' ||
          json['station_status'] == 'active',
      imagePath:
          (json['station_image_url'] ?? json['station_image'])?.toString(),
      latitude: double.tryParse('${json['latitude'] ?? ''}'),
      longitude: double.tryParse('${json['longitude'] ?? ''}'),
      openingTime: time(json['opening_time']?.toString(), '08:00'),
      closingTime: time(json['closing_time']?.toString(), '22:00'),
      chargers: rawChargers
          .whereType<Map>()
          .map((dynamic row) =>
              StationCharger.fromApi(Map<String, dynamic>.from(row)))
          .toList(),
      documents: (json['documents'] as List? ??
              json['station_documents'] as List? ??
              const [])
          .whereType<Map>()
          .map((dynamic row) =>
              OwnerStationDocument.fromApi(Map<String, dynamic>.from(row)))
          .toList(),
    );
  }
}

class OwnerStationDocument {
  const OwnerStationDocument({
    required this.type,
    required this.name,
    required this.url,
    required this.reviewStatus,
  });

  final String type;
  final String name;
  final String url;
  final String reviewStatus;

  Map<String, dynamic> toJson() => {
        'type': type,
        'name': name,
        'url': url,
        'reviewStatus': reviewStatus,
      };

  factory OwnerStationDocument.fromJson(Map<String, dynamic> json) =>
      OwnerStationDocument(
        type: json['type'] as String? ?? '',
        name: json['name'] as String? ?? '',
        url: json['url'] as String? ?? '',
        reviewStatus: json['reviewStatus'] as String? ?? 'pending',
      );

  factory OwnerStationDocument.fromApi(Map<String, dynamic> json) =>
      OwnerStationDocument(
        type: (json['document_type'] ?? '').toString(),
        name: (json['document_name'] ?? json['document_link'] ?? '').toString(),
        url: (json['document_url'] ?? '').toString(),
        reviewStatus: (json['review_status'] ?? 'pending').toString(),
      );
}
