import '../../../../core/widgets/dashboard_summary_card.dart';
import 'package:flutter/material.dart';

import '../../../../core/theme/app_colors.dart';
import '../../../../core/theme/app_text_styles.dart';
import '../../models/owner_station.dart';
import '../../services/station_owner_api_service.dart';
import '../../widgets/owner_widgets.dart';
import '../stations/station_details_screen.dart';
import '../stations/station_form_screen.dart';

class DashboardScreen extends StatelessWidget {
  const DashboardScreen({
    super.key,
    required this.store,
    required this.onAdd,
  });

  final StationOwnerApiService store;
  final VoidCallback onAdd;

  @override
  Widget build(BuildContext context) {
    final stations = store.stations;
    final chargers = stations.expand((station) => station.chargers).toList();
    final stationTotal = stations.length;
    final approvedCount =
        stations.where((station) => station.reviewStatus == 'approved').length;
    final pendingCount =
        stations.where((station) => station.reviewStatus == 'pending').length;
    final notSubmittedCount = stations
        .where((station) => station.reviewStatus == 'not_submitted')
        .length;
    final rejectedStations = stations
        .where((station) => station.reviewStatus == 'rejected')
        .toList();
    final availableCount = chargers
        .where((charger) => charger.effectiveStatus == 'available')
        .length;
    final busyCount = chargers
        .where((charger) => charger.effectiveStatus == 'occupied')
        .length;
    final maintenanceCount = chargers
        .where((charger) => charger.effectiveStatus == 'maintenance')
        .length;
    final unavailableCount = chargers
        .where((charger) => charger.effectiveStatus == 'unavailable')
        .length;
    final dashboardRating =
        double.tryParse('${store.dashboard['average_rating'] ?? ''}') ??
            _averageRating;
    final dashboardReviewCount =
        int.tryParse('${store.dashboard['total_ratings_count'] ?? ''}') ??
            store.reviews.length;
    final highestRated = store.dashboard['highest_rated_station'] is Map
        ? Map<String, dynamic>.from(
            store.dashboard['highest_rated_station'] as Map)
        : <String, dynamic>{};
    final actionStations = stations
        .where((station) =>
            station.reviewStatus == 'not_submitted' ||
            station.reviewStatus == 'rejected')
        .toList();
    final profile = store.currentAccount?.profile;

    return SafeArea(
      top: true,
      bottom: false,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(24, 20, 24, 24),
        children: [
          Text(
            'صباح الخير، ' + (profile?.fullName ?? ''),
            textAlign: TextAlign.right,
            style: AppTextStyles.h1,
          ),
          const SizedBox(height: 10),
          Text(
            stations.isEmpty
                ? 'ابدأ بإضافة محطتك الأولى لإدارة نقاط الشحن.'
                : 'نظرة عامة على جميع محطاتك في ' + (profile?.city ?? ''),
            textAlign: TextAlign.right,
            style: AppTextStyles.body,
          ),
          const SizedBox(height: 14),
          if (actionStations.isNotEmpty) ...[
            OwnerCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Text('تحتاج هذه المحطات إلى وثائق أو إعادة إرسال',
                      textAlign: TextAlign.right, style: AppTextStyles.h3),
                  const SizedBox(height: 6),
                  const Text('ارفع الوثائق لإرسال المحطة للمراجعة.',
                      textAlign: TextAlign.right, style: AppTextStyles.body),
                  const SizedBox(height: 8),
                  for (final station in actionStations)
                    Align(
                      alignment: Alignment.centerRight,
                      child: TextButton.icon(
                        onPressed: () => Navigator.push(
                          context,
                          MaterialPageRoute(
                              builder: (_) => StationDetailsScreen(
                                  station: station,
                                  store: store,
                                  initialTab: 2)),
                        ),
                        icon: const Icon(Icons.upload_file_outlined),
                        label: Text(
                            station.name + ' · ' + station.reviewStatusLabel),
                      ),
                    ),
                ],
              ),
            ),
            const SizedBox(height: 12),
          ],
          LayoutBuilder(
            builder: (context, constraints) {
              final cards = [
                _summaryCard(
                  title: 'الفروع والمحطات',
                  icon: Icons.location_city_outlined,
                  primaryLabel: 'إجمالي المحطات',
                  primaryValue: stationTotal.toString(),
                  segments: [
                    DashboardSegment(approvedCount, AppColors.success),
                    DashboardSegment(pendingCount, AppColors.warning),
                    DashboardSegment(rejectedStations.length, AppColors.error),
                    DashboardSegment(notSubmittedCount, DashboardTones.neutral),
                  ],
                  statRows: [
                    [
                      DashboardStat('معتمدة', approvedCount, AppColors.success,
                          DashboardTones.successSurface),
                      DashboardStat('قيد المراجعة', pendingCount,
                          AppColors.warning, DashboardTones.warningSurface),
                    ],
                    [
                      DashboardStat(
                          'غير مرسلة',
                          notSubmittedCount,
                          DashboardTones.neutral,
                          DashboardTones.neutralSurface),
                      DashboardStat('مرفوضة', rejectedStations.length,
                          AppColors.error, DashboardTones.errorSurface),
                    ],
                  ],
                ),
                _summaryCard(
                  title: 'حالة الشواحن',
                  icon: Icons.ev_station,
                  primaryLabel: 'إجمالي الشواحن',
                  primaryValue: chargers.length.toString(),
                  segments: [
                    DashboardSegment(availableCount, AppColors.success),
                    DashboardSegment(busyCount, AppColors.warning),
                    DashboardSegment(maintenanceCount, AppColors.error),
                    DashboardSegment(unavailableCount, DashboardTones.neutral),
                  ],
                  statRows: [
                    [
                      DashboardStat('متاح', availableCount, AppColors.success,
                          DashboardTones.successSurface),
                      DashboardStat('مشغول', busyCount, AppColors.warning,
                          DashboardTones.warningSurface),
                    ],
                    [
                      DashboardStat('صيانة', maintenanceCount, AppColors.error,
                          DashboardTones.errorSurface),
                      DashboardStat(
                          'غير متاح',
                          unavailableCount,
                          DashboardTones.neutral,
                          DashboardTones.neutralSurface),
                    ],
                  ],
                ),
                _summaryCard(
                  title: 'التقييمات والرضا العام',
                  icon: Icons.star_border,
                  primaryLabel: 'المتوسط العام',
                  primaryValue: '${dashboardRating.toStringAsFixed(1)} / 5',
                  primaryColor: AppColors.accent,
                  segments: _ratingSegments(dashboardRating),
                  statRows: [
                    [
                      DashboardStat('عدد التقييمات', dashboardReviewCount,
                          AppColors.info, DashboardTones.infoSurface),
                      DashboardStat(
                          'أعلى فرع تقييماً',
                          '${highestRated['station_name'] ?? 'لا توجد تقييمات'}',
                          AppColors.accent,
                          DashboardTones.warningSurface),
                    ],
                  ],
                ),
              ];

              if (constraints.maxWidth >= 800 ||
                  MediaQuery.sizeOf(context).width >= 800) {
                return IntrinsicHeight(
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Expanded(child: cards[0]),
                      const SizedBox(width: 12),
                      Expanded(child: cards[1]),
                      const SizedBox(width: 12),
                      Expanded(child: cards[2]),
                    ],
                  ),
                );
              }

              return Column(
                children: [
                  cards[0],
                  const SizedBox(height: 12),
                  cards[1],
                  const SizedBox(height: 12),
                  cards[2],
                ],
              );
            },
          ),
          const SizedBox(height: 14),
          const Text('أحدث التقييمات',
              textAlign: TextAlign.right, style: AppTextStyles.h2),
          const SizedBox(height: 8),
          if (store.reviews.isEmpty)
            const OwnerCard(
              child: Text('لا توجد تقييمات جديدة حتى الآن.',
                  textAlign: TextAlign.right, style: AppTextStyles.body),
            ),
          for (final review in store.reviews.take(3)) ...[
            OwnerCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Align(
                    alignment: Alignment.centerRight,
                    child: Chip(
                      avatar: const Icon(Icons.ev_station, size: 18),
                      label: Text(
                          _stationName(review.stationId, review.stationName)),
                    ),
                  ),
                  Text(
                    review.customerName +
                        ' · ' +
                        review.rating.toString() +
                        ' / ٥',
                    textAlign: TextAlign.right,
                    style: AppTextStyles.bodyMedium,
                  ),
                  const SizedBox(height: 4),
                  Text(review.comment,
                      textAlign: TextAlign.right, style: AppTextStyles.body),
                ],
              ),
            ),
            const SizedBox(height: 8),
          ],
          const SizedBox(height: 8),
          const Text('إجراءات سريعة',
              textAlign: TextAlign.right, style: AppTextStyles.h2),
          const SizedBox(height: 12),
          OwnerButton(label: 'إضافة محطة جديدة', onPressed: onAdd),
          const SizedBox(height: 16),
          const Text('محطاتي',
              textAlign: TextAlign.right, style: AppTextStyles.h2),
          const SizedBox(height: 12),
          if (stations.isEmpty)
            const OwnerCard(
              child: Text('لم تضف أي محطة بعد. أضف محطتك الأولى للبدء.',
                  textAlign: TextAlign.right, style: AppTextStyles.body),
            ),
          for (final station in stations) ...[
            OwnerStationCard(
              name: station.name,
              address: station.displayAddress,
              imagePath: station.imagePath,
              status: station.reviewStatusLabel,
              chargerCount: station.chargers.length.toString() +
                  ' شواحن · ' +
                  station.chargers
                      .where((charger) => charger.available)
                      .length
                      .toString() +
                  ' متاح',
              ratingSummary: 'متوسط ' +
                  _stationAverage(station.id).toStringAsFixed(1) +
                  ' / ٥ · ' +
                  _stationReviews(station.id).toString() +
                  ' تقييماً',
              workingHours: 'ساعات العمل: ' +
                  station.openingTime +
                  ' – ' +
                  station.closingTime,
              onTap: () => Navigator.push(
                context,
                MaterialPageRoute(
                  builder: (_) => StationDetailsScreen(
                    station: station,
                    store: store,
                  ),
                ),
              ),
              onEdit: () => _editStation(context, station),
            ),
            const SizedBox(height: 12),
          ],
        ],
      ),
    );
  }

  Widget _summaryCard({
    required String title,
    required IconData icon,
    required String primaryLabel,
    required String primaryValue,
    required List<DashboardSegment> segments,
    required List<List<DashboardStat>> statRows,
    Color primaryColor = AppColors.ink,
  }) =>
      DashboardSummaryCard(
          title: title,
          icon: icon,
          primaryLabel: primaryLabel,
          primaryValue: primaryValue,
          segments: segments,
          statRows: statRows,
          primaryColor: primaryColor);

  List<DashboardSegment> _ratingSegments(double rating) => [
        for (var index = 0; index < 5; index++)
          DashboardSegment(
            1,
            rating >= index + 0.5
                ? AppColors.accent
                : DashboardTones.neutralSurface,
          ),
      ];

  double get _averageRating {
    if (store.reviews.isEmpty) return 0;
    return store.reviews.fold<int>(0, (sum, review) => sum + review.rating) /
        store.reviews.length;
  }

  int _stationReviews(String stationId) =>
      store.reviews.where((review) => review.stationId == stationId).length;

  double _stationAverage(String stationId) {
    final reviews =
        store.reviews.where((review) => review.stationId == stationId);
    if (reviews.isEmpty) return 0;
    return reviews.fold<int>(0, (sum, review) => sum + review.rating) /
        reviews.length;
  }

  String _stationName(String stationId, String fallback) {
    if (fallback.isNotEmpty) return fallback;
    for (final station in store.stations) {
      if (station.id == stationId) return station.name;
    }
    return 'محطة';
  }

  Future<void> _editStation(BuildContext context, OwnerStation station) async {
    final result = await Navigator.push<StationFormResult>(
      context,
      MaterialPageRoute(
        builder: (_) => StationFormScreen(edit: true, station: station),
      ),
    );
    if (result != null) {
      await store.saveStation(result.station, documents: result.documents);
    }
  }
}
