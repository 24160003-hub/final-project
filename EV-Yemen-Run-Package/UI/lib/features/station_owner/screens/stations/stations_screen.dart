import 'package:flutter/material.dart';

import '../../../../core/theme/app_text_styles.dart';
import '../../models/owner_station.dart';
import '../../services/station_owner_api_service.dart';
import '../../widgets/owner_widgets.dart';
import 'station_details_screen.dart';

class StationsScreen extends StatelessWidget {
  const StationsScreen({super.key, required this.store, required this.onAdd});
  final StationOwnerApiService store;
  final VoidCallback onAdd;

  @override
  Widget build(BuildContext context) => SafeArea(
        top: false,
        child: ListView(
          padding: const EdgeInsets.fromLTRB(20, 28, 20, 28),
          children: [
            Center(
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 720),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    const Text(
                      'محطاتي وفروعي',
                      textAlign: TextAlign.right,
                      style: AppTextStyles.h1,
                    ),
                    const SizedBox(height: 6),
                    Text(
                      'لديك ${store.stations.length} محطة مسجلة.',
                      textAlign: TextAlign.right,
                      style: AppTextStyles.body,
                    ),
                    const SizedBox(height: 18),
                    OwnerButton(
                      label: 'إضافة محطة جديدة',
                      icon: Icons.add_rounded,
                      onPressed: onAdd,
                    ),
                    const SizedBox(height: 16),
                    if (store.stations.isEmpty)
                      const OwnerCard(
                        child: Text(
                          'ستظهر محطاتك هنا بعد إضافة أول محطة.',
                          textAlign: TextAlign.right,
                          style: AppTextStyles.body,
                        ),
                      ),
                    for (final station in store.stations) ...[
                      _stationCard(context, station),
                      const SizedBox(height: 14),
                    ],
                  ],
                ),
              ),
            ),
          ],
        ),
      );

  Widget _stationCard(BuildContext context, OwnerStation station) =>
      OwnerStationCard(
        name: station.name,
        address: station.displayAddress,
        imagePath: station.imagePath,
        status: station.reviewStatusLabel,
        workingHours:
            'ساعات العمل: ${station.openingTime} – ${station.closingTime}',
        chargerCount: '${station.chargers.length} شواحن',
        ratingSummary:
            '${store.reviews.where((review) => review.stationId == station.id).length} تقييماً',
        onTap: () => Navigator.push<void>(
          context,
          MaterialPageRoute<void>(
            builder: (_) => StationDetailsScreen(
              station: station,
              store: store,
            ),
          ),
        ),
      );
}
