import '../../core/widgets/platform_rating_action.dart';
import 'package:flutter/material.dart';

import '../../core/api/api_client.dart';
import '../../core/theme/app_colors.dart';
import '../../core/theme/app_text_styles.dart';
import '../../core/widgets/app_shared_components.dart';
import 'dealer_account_service.dart';

class DealerRatingsScreen extends StatefulWidget {
  const DealerRatingsScreen({super.key, this.showroomId});
  final int? showroomId;

  @override
  State<DealerRatingsScreen> createState() => _DealerRatingsScreenState();
}

class _DealerRatingsScreenState extends State<DealerRatingsScreen> {
  final _service = DealerAccountService();
  List<Map<String, dynamic>> _ratings = [];
  double _average = 0;
  int _count = 0;
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final data = await _service.ratings(showroomId: widget.showroomId);
      final rows = data['ratings'];
      if (!mounted) return;
      setState(() {
        _ratings = rows is List
            ? rows.whereType<Map>().map(Map<String, dynamic>.from).toList()
            : [];
        _average = (data['average'] as num?)?.toDouble() ?? 0;
        _count = (data['count'] as num?)?.toInt() ?? _ratings.length;
        _loading = false;
      });
    } on ApiException catch (error) {
      if (!mounted) return;
      setState(() {
        _loading = false;
        _error = error.message;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _loading = false;
        _error = 'تعذر تحميل تقييمات المعرض.';
      });
    }
  }

  Future<bool> _submit(int stars, String comment) async {
    try {
      await _service.submitPlatformRating(stars: stars, comment: comment);
      if (!mounted) return false;
      ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('شكرًا لك، تم إرسال تقييم المنصة.')));
      return true;
    } on ApiException catch (error) {
      if (mounted)
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.message)));
    } catch (_) {
      if (mounted)
        ScaffoldMessenger.of(context)
            .showSnackBar(const SnackBar(content: Text('تعذر إرسال التقييم.')));
    }
    return false;
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: const Text('التقييمات'), centerTitle: true),
        bottomNavigationBar: SafeArea(
            top: false,
            child: PlatformRatingAction(
                onPressed: () => showPlatformRatingDialog(context, _submit))),
        body: RefreshIndicator(
            onRefresh: _load,
            child: ListView(
              physics: const AlwaysScrollableScrollPhysics(),
              padding: const EdgeInsets.all(16),
              children: [
                const Text('تقييمات العملاء لمعرضك',
                    textAlign: TextAlign.right, style: AppTextStyles.h2),
                const SizedBox(height: 10),
                _customerRatings(),
              ],
            )),
      );

  Widget _customerRatings() {
    if (_loading && _ratings.isEmpty) {
      return const AppCard(
        child: SizedBox(
          height: 150,
          child: Column(mainAxisAlignment: MainAxisAlignment.center, children: [
            CircularProgressIndicator(color: AppColors.brand),
            SizedBox(height: 12),
            Text('جارٍ تحميل التقييمات...',
                textAlign: TextAlign.center, style: AppTextStyles.body),
          ]),
        ),
      );
    }
    if (_error != null) {
      return AppCard(
        child: Column(mainAxisSize: MainAxisSize.min, children: [
          const Icon(Icons.error_outline, color: AppColors.error, size: 32),
          const SizedBox(height: 8),
          Text(_error!, textAlign: TextAlign.center, style: AppTextStyles.body),
          TextButton.icon(
              onPressed: _load,
              icon: const Icon(Icons.refresh),
              label: const Text('إعادة تحميل التقييمات')),
        ]),
      );
    }
    if (_ratings.isEmpty) {
      return const AppCard(
        child: SizedBox(
          height: 150,
          child: Column(mainAxisAlignment: MainAxisAlignment.center, children: [
            Icon(Icons.rate_review_outlined, color: AppColors.brand, size: 36),
            SizedBox(height: 8),
            Text('لا توجد تقييمات للعملاء حتى الآن.',
                textAlign: TextAlign.center, style: AppTextStyles.bodyMedium),
          ]),
        ),
      );
    }
    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      Text('${_average.toStringAsFixed(1)} / 5 · $_count تقييم',
          textAlign: TextAlign.right, style: AppTextStyles.bodyMedium),
      const SizedBox(height: 10),
      for (final rating in _ratings) ...[
        ReviewEntryCard(
          title: rating['name']?.toString() ?? 'عميل',
          stars: '${rating['stars'] ?? 0}',
          subtitle: [
            if ((rating['vehicle'] as String? ?? '').isNotEmpty)
              'السيارة: ${rating['vehicle']}',
            if (rating['date'] != null) '${rating['date']}',
          ].join(' · '),
          comment: rating['comment']?.toString() ?? 'لا يوجد تعليق',
        ),
        const SizedBox(height: 10),
      ],
    ]);
  }
}
