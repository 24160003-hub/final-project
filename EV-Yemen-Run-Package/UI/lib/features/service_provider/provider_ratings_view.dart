import '../../core/widgets/platform_rating_action.dart';
import '../../core/widgets/app_shared_components.dart' show ReviewEntryCard;
import 'package:flutter/material.dart';

import '../../core/api/api_client.dart';
import '../../core/services/provider_auth_service.dart';
import '../../core/theme/app_text_styles.dart';

class ProviderRatingsView extends StatefulWidget {
  const ProviderRatingsView({super.key});

  @override
  State<ProviderRatingsView> createState() => _ProviderRatingsViewState();
}

class _ProviderRatingsViewState extends State<ProviderRatingsView> {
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
      final data = await ProviderAuthService.instance.fetchProviderRatings();
      final rows = data['ratings'];
      if (!mounted) return;
      setState(() {
        _ratings = rows is List
            ? rows
                .whereType<Map>()
                .map((row) => Map<String, dynamic>.from(row))
                .toList()
            : [];
        _average = (data['average'] as num?)?.toDouble() ?? 0;
        _count = (data['count'] as num?)?.toInt() ?? _ratings.length;
        _loading = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _loading = false;
        _error = 'تعذر تحميل تقييمات منشأتك.';
      });
    }
  }

  Future<bool> _submit(int stars, String comment) async {
    try {
      await ProviderAuthService.instance
          .submitPlatformRating(stars: stars, comment: comment);
      if (!mounted) return false;
      ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('شكرًا لك، تم إرسال تقييم المنصة.')));
      await _load();
      return mounted;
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
  Widget build(BuildContext context) => Column(children: [
        Expanded(
          child: RefreshIndicator(
            onRefresh: _load,
            child: ListView(
              physics: const AlwaysScrollableScrollPhysics(),
              padding: const EdgeInsets.all(16),
              children: [
                const Text('تقييمات العملاء لمنشأتك',
                    textAlign: TextAlign.right, style: AppTextStyles.h2),
                const SizedBox(height: 10),
                _buildProviderRatings(),
              ],
            ),
          ),
        ),
        SafeArea(
          top: false,
          child: PlatformRatingAction(
            onPressed: () => showPlatformRatingDialog(context, _submit),
          ),
        ),
      ]);

  Widget _buildProviderRatings() {
    if (_loading && _ratings.isEmpty) {
      return const Center(
        child: Padding(
          padding: EdgeInsets.all(12),
          child: CircularProgressIndicator(),
        ),
      );
    }
    if (_error != null) {
      return Column(
        crossAxisAlignment: CrossAxisAlignment.end,
        children: [
          Text(_error!, textAlign: TextAlign.right),
          TextButton(
            onPressed: _load,
            child: const Text('إعادة تحميل تقييمات المنشأة'),
          ),
        ],
      );
    }
    if (_ratings.isEmpty) {
      return const Text(
        'لا توجد تقييمات حتى الآن.',
        textAlign: TextAlign.right,
      );
    }
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Text(
          '${_average.toStringAsFixed(1)} / 5 · $_count تقييم',
          textAlign: TextAlign.right,
          style: AppTextStyles.body,
        ),
        const SizedBox(height: 10),
        for (final rating in _ratings) ...[
          ReviewEntryCard(
            title: rating['name']?.toString() ?? 'عميل',
            stars: '${rating['stars'] ?? 0}',
            comment: rating['comment']?.toString() ?? 'لا يوجد تعليق',
            subtitle: rating['date']?.toString(),
          ),
          const SizedBox(height: 10),
        ],
      ],
    );
  }
}
