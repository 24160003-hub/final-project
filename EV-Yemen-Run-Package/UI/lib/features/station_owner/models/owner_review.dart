class OwnerReview {
  const OwnerReview({
    required this.id,
    required this.stationId,
    required this.customerName,
    required this.title,
    required this.comment,
    required this.rating,
    required this.createdAt,
    this.ownerReply,
    this.stationName = '',
  });

  final String id;
  final String stationId;
  final String customerName;
  final String title;
  final String comment;
  final int rating;
  final DateTime createdAt;
  final String? ownerReply;
  final String stationName;

  Map<String, dynamic> toJson() => {
        'id': id,
        'stationId': stationId,
        'customerName': customerName,
        'title': title,
        'comment': comment,
        'rating': rating,
        'createdAt': createdAt.toIso8601String(),
      };

  factory OwnerReview.fromJson(Map<String, dynamic> json) => OwnerReview(
        id: json['id'] as String? ?? '',
        stationId: json['stationId'] as String? ?? '',
        customerName: json['customerName'] as String? ?? '',
        title: json['title'] as String? ?? '',
        comment: json['comment'] as String? ?? '',
        rating: json['rating'] as int? ?? 0,
        createdAt: DateTime.tryParse(json['createdAt'] as String? ?? '') ??
            DateTime.fromMillisecondsSinceEpoch(0),
        ownerReply: json['ownerReply'] as String?,
        stationName: json['stationName'] as String? ?? '',
      );

  factory OwnerReview.fromApi(Map<String, dynamic> json) {
    final customer = json['customer'] is Map ? Map<String, dynamic>.from(json['customer'] as Map) : <String, dynamic>{};
    final user = customer['user'] is Map ? Map<String, dynamic>.from(customer['user'] as Map) : <String, dynamic>{};
    final station = json['station'] is Map ? Map<String, dynamic>.from(json['station'] as Map) : <String, dynamic>{};
    return OwnerReview(
      id: '${json['rating_id'] ?? ''}', stationId: '${json['station_id'] ?? station['station_id'] ?? ''}',
      customerName: '${user['name'] ?? 'عميل'}', title: 'تقييم المحطة', comment: '${json['comment'] ?? ''}',
      rating: int.tryParse('${json['number_of_stars'] ?? 0}') ?? 0,
      createdAt: DateTime.tryParse('${json['rating_date'] ?? ''}') ?? DateTime.fromMillisecondsSinceEpoch(0),
      ownerReply: json['owner_reply']?.toString(),
      stationName: (station['station_name'] ?? station['name'] ?? '').toString(),
    );
  }
}
