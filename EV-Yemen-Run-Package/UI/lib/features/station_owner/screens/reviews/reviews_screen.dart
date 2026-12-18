import '../../../../core/widgets/app_shared_components.dart'
    show ReviewEntryCard;
import 'package:flutter/material.dart';

import '../../../../core/theme/app_colors.dart';
import '../../../../core/theme/app_spacing.dart';
import '../../../../core/theme/app_text_styles.dart';
import '../../models/owner_review.dart';
import '../../models/owner_station.dart';
import '../../services/station_owner_api_service.dart';
import '../../widgets/owner_widgets.dart';
import '../stations/station_details_screen.dart';

class ReviewsScreen extends StatefulWidget {
  const ReviewsScreen({super.key, required this.store});
  final StationOwnerApiService store;

  @override
  State<ReviewsScreen> createState() => _ReviewsScreenState();
}

class _ReviewsScreenState extends State<ReviewsScreen> {
  String selectedStationId = '';

  @override
  Widget build(BuildContext context) {
    final stations = widget.store.stations;
    final reviews = widget.store.reviews
        .where((review) =>
            selectedStationId.isEmpty || review.stationId == selectedStationId)
        .toList();
    return CustomScrollView(
      slivers: [
        SliverPadding(
          padding: const EdgeInsets.fromLTRB(24, 16, 24, 24),
          sliver: SliverList(
            delegate: SliverChildListDelegate([
              const Text('التقييمات الجديدة',
                  textAlign: TextAlign.right, style: AppTextStyles.h1),
              const SizedBox(height: 8),
              const Text('تابع آراء العملاء واختر محطة لعرض تقييماتها.',
                  textAlign: TextAlign.right, style: AppTextStyles.body),
              const SizedBox(height: 12),
              if (stations.isNotEmpty) _buildFilter(stations),
              const SizedBox(height: 14),
              if (reviews.isEmpty)
                const OwnerCard(
                  child: Text('لا توجد تقييمات جديدة حتى الآن.',
                      textAlign: TextAlign.right, style: AppTextStyles.body),
                ),
              for (final review in reviews) ...[
                _ReviewCard(review: review, service: widget.store),
                const SizedBox(height: 12),
              ],
              const SizedBox(height: 4),
              const Directionality(
                textDirection: TextDirection.rtl,
                child: SectionTitle('التقييمات حسب المحطة'),
              ),
              const SizedBox(height: 8),
              if (stations.isEmpty)
                const OwnerCard(
                  child: Text('أضف محطة لتظهر تقييماتها هنا.',
                      textAlign: TextAlign.right, style: AppTextStyles.body),
                ),
              for (final station in stations) ...[
                _StationReviewLink(
                  station: station,
                  service: widget.store,
                  reviews: widget.store.reviews
                      .where((review) => review.stationId == station.id)
                      .toList(),
                ),
                const SizedBox(height: 10),
              ],
            ]),
          ),
        ),
      ],
    );
  }

  Widget _buildFilter(List<OwnerStation> stations) => SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        child: Row(
          children: [
            FilterChip(
              label: const Text('الكل'),
              selected: selectedStationId.isEmpty,
              onSelected: (_) => setState(() => selectedStationId = ''),
            ),
            for (final station in stations)
              Padding(
                padding: const EdgeInsetsDirectional.only(start: 8),
                child: FilterChip(
                  label: Text(station.name),
                  selected: selectedStationId == station.id,
                  onSelected: (_) =>
                      setState(() => selectedStationId = station.id),
                ),
              ),
          ],
        ),
      );
}

class _ReviewCard extends StatelessWidget {
  const _ReviewCard({required this.review, required this.service});
  final OwnerReview review;
  final StationOwnerApiService service;

  String get _branchName {
    if (review.stationName.isNotEmpty) return review.stationName;
    for (final station in service.stations) {
      if (station.id == review.stationId) return station.name;
    }
    return 'محطة';
  }

  @override
  Widget build(BuildContext context) => ReviewEntryCard(
        title: review.customerName,
        stars: '${review.rating}',
        subtitle:
            '$_branchName · ${review.title} · ${review.createdAt.toLocal().toString().split(' ').first}',
        comment: review.comment,
        extra: review.ownerReply?.isNotEmpty == true
            ? 'رد المحطة: ${review.ownerReply}'
            : null,
        actionLabel:
            review.ownerReply == null ? 'الرد على التقييم' : 'تعديل الرد',
        actionIcon: Icons.reply,
        onEdit: () => _reply(context),
      );

  Future<void> _reply(BuildContext context) async {
    final controller = TextEditingController(text: review.ownerReply ?? '');
    final accepted = await showDialog<bool>(
        context: context,
        builder: (dialogContext) => AlertDialog(
              title: const Text('الرد على تقييم العميل',
                  textAlign: TextAlign.right),
              content: TextField(
                  controller: controller,
                  maxLines: 4,
                  decoration:
                      const InputDecoration(hintText: 'اكتب رد المحطة')),
              actions: [
                TextButton(
                    onPressed: () => Navigator.pop(dialogContext, false),
                    child: const Text('إلغاء')),
                TextButton(
                    onPressed: () => Navigator.pop(dialogContext, true),
                    child: const Text('حفظ الرد'))
              ],
            ));
    if (accepted == true && controller.text.trim().isNotEmpty) {
      try {
        await service.replyToReview(review.id, controller.text.trim());
      } on StationOwnerApiException catch (error) {
        if (context.mounted)
          ScaffoldMessenger.of(context)
              .showSnackBar(SnackBar(content: Text(error.message)));
      }
    }
    controller.dispose();
  }
}

class _StationReviewLink extends StatelessWidget {
  const _StationReviewLink({
    required this.station,
    required this.service,
    required this.reviews,
  });
  final OwnerStation station;
  final StationOwnerApiService service;
  final List<OwnerReview> reviews;

  @override
  Widget build(BuildContext context) => Material(
        color: Colors.transparent,
        child: InkWell(
          borderRadius: BorderRadius.circular(AppSpacing.radiusSm),
          onTap: () => Navigator.push<void>(
            context,
            MaterialPageRoute(
              builder: (_) =>
                  StationDetailsScreen(station: station, store: service),
            ),
          ),
          child: OwnerCard(
            child: Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Text(station.name,
                          textAlign: TextAlign.right,
                          style: AppTextStyles.bodyMedium),
                      const SizedBox(height: 3),
                      Text('${reviews.length} تقييماً · ${station.address}',
                          textAlign: TextAlign.right,
                          style: AppTextStyles.caption),
                    ],
                  ),
                ),
                const Spacer(),
                const Icon(Icons.chevron_left_rounded,
                    color: AppColors.secondary),
              ],
            ),
          ),
        ),
      );
}
