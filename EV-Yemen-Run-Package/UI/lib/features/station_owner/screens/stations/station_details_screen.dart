import 'package:flutter/material.dart';
import '../../../../core/services/currency_display.dart';

import '../../../../core/theme/app_colors.dart';
import '../../../../core/theme/app_text_styles.dart';
import '../../models/owner_review.dart';
import '../../models/owner_station.dart';
import '../../models/station_charger.dart';
import '../../services/station_owner_api_service.dart';
import '../../utils/owner_feedback.dart';
import '../../widgets/owner_widgets.dart';
import 'charger_form_screen.dart';
import 'station_form_screen.dart';

class StationDetailsScreen extends StatefulWidget {
  const StationDetailsScreen(
      {super.key, required this.station, this.store, this.initialTab = 0});

  final OwnerStation station;
  final StationOwnerApiService? store;
  final int initialTab;

  @override
  State<StationDetailsScreen> createState() => _StationDetailsScreenState();
}

class _StationDetailsScreenState extends State<StationDetailsScreen> {
  late OwnerStation station = widget.station;
  bool _submitting = false;
  StationOwnerApiService get store =>
      widget.store ?? StationOwnerApiService.instance;

  @override
  void initState() {
    super.initState();
    store.addListener(_syncStation);
  }

  @override
  void dispose() {
    store.removeListener(_syncStation);
    super.dispose();
  }

  void _syncStation() {
    for (final current in store.stations) {
      if (current.id == station.id && mounted) {
        setState(() => station = current);
        return;
      }
    }
  }

  Future<void> _edit() async {
    final result = await Navigator.push<StationFormResult>(
      context,
      MaterialPageRoute(
        builder: (_) => StationFormScreen(edit: true, station: station),
      ),
    );
    if (result == null) return;
    try {
      final saved =
          await store.saveStation(result.station, documents: result.documents);
      if (mounted) setState(() => station = saved);
    } on StationOwnerApiException catch (error) {
      if (mounted) showOwnerMessage(context, error.message);
    }
  }

  Future<void> _submitForReview() async {
    if (station.documents.isEmpty) {
      showOwnerMessage(
          context, 'ارفع وثيقة واحدة على الأقل قبل إرسال المحطة للمراجعة.');
      return;
    }
    setState(() => _submitting = true);
    try {
      await store.submitStationForReview(station.id);
    } on StationOwnerApiException catch (error) {
      if (mounted) showOwnerMessage(context, error.message);
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  Future<void> _addCharger([StationCharger? charger]) async {
    final result = await Navigator.push<StationCharger>(
      context,
      MaterialPageRoute(
        builder: (_) => ChargerFormScreen(charger: charger),
      ),
    );
    if (result == null) return;
    try {
      await store.saveCharger(station.id, result);
    } on StationOwnerApiException catch (error) {
      if (mounted) showOwnerMessage(context, error.message);
    }
  }

  Future<void> _deleteCharger(StationCharger charger) async {
    final id = charger.serverId;
    if (id == null) return;
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('حذف نقطة الشحن؟', textAlign: TextAlign.right),
        content: Text('سيتم حذف نقطة الشحن ' + charger.id + '.',
            textAlign: TextAlign.right),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialogContext, false),
            child: const Text('إلغاء'),
          ),
          TextButton(
            onPressed: () => Navigator.pop(dialogContext, true),
            child: const Text('حذف'),
          ),
        ],
      ),
    );
    if (confirmed != true) return;
    try {
      await store.deleteCharger(station.id, id);
    } on StationOwnerApiException catch (error) {
      if (mounted) showOwnerMessage(context, error.message);
    }
  }

  Future<void> _toggleCharger(StationCharger charger, bool value) async {
    if (charger.serverId == null) return;
    try {
      await store.setChargerStatus(station.id, charger.serverId!, value);
    } on StationOwnerApiException catch (error) {
      if (mounted) showOwnerMessage(context, error.message);
    }
  }

  Future<void> _reply(OwnerReview review) async {
    final controller = TextEditingController(text: review.ownerReply ?? '');
    final accepted = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('الرد على تقييم العميل', textAlign: TextAlign.right),
        content: TextField(
          controller: controller,
          maxLines: 4,
          decoration: const InputDecoration(hintText: 'اكتب رد المحطة'),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialogContext, false),
            child: const Text('إلغاء'),
          ),
          TextButton(
            onPressed: () => Navigator.pop(dialogContext, true),
            child: const Text('حفظ الرد'),
          ),
        ],
      ),
    );
    if (accepted == true && controller.text.trim().isNotEmpty) {
      try {
        await store.replyToReview(review.id, controller.text.trim());
      } on StationOwnerApiException catch (error) {
        if (mounted) showOwnerMessage(context, error.message);
      }
    }
    controller.dispose();
  }

  Future<void> _deleteStation() async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('حذف المحطة؟', textAlign: TextAlign.right),
        content: const Text('سيتم حذف بيانات المحطة التابعة لهذا الحساب.',
            textAlign: TextAlign.right),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialogContext, false),
            child: const Text('إلغاء'),
          ),
          TextButton(
            onPressed: () => Navigator.pop(dialogContext, true),
            child: const Text('حذف'),
          ),
        ],
      ),
    );
    if (confirmed != true) return;
    await store.deleteStation(station.id);
    if (mounted) Navigator.pop(context);
  }

  @override
  Widget build(BuildContext context) {
    final reviews = store.reviews
        .where((review) => review.stationId == station.id)
        .toList();
    final average = reviews.isEmpty
        ? 0.0
        : reviews.fold<int>(0, (sum, review) => sum + review.rating) /
            reviews.length;
    final totalPower = station.chargers.fold<int>(
      0,
      (total, charger) => total + (int.tryParse(charger.powerKw) ?? 0),
    );

    return DefaultTabController(
      length: 3,
      initialIndex: widget.initialTab.clamp(0, 2),
      child: Scaffold(
        appBar: AppBar(
          centerTitle: true,
          title: Text(station.name),
          leading: IconButton(
            tooltip: 'رجوع',
            onPressed: () => Navigator.pop(context),
            icon: const Icon(Icons.arrow_back_rounded),
          ),
          bottom: const TabBar(
            isScrollable: true,
            tabs: [
              Tab(text: 'الشواحن'),
              Tab(text: 'التقييمات'),
              Tab(text: 'البيانات والوثائق'),
            ],
          ),
        ),
        body: TabBarView(
          children: [
            _chargerTab(totalPower),
            _reviewsTab(reviews, average),
            _informationTab(),
          ],
        ),
      ),
    );
  }

  Widget _chargerTab(int totalPower) => ListView(
        padding: const EdgeInsets.all(20),
        children: [
          OwnerCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text('إجمالي نقاط الشحن: ' + station.chargers.length.toString(),
                    textAlign: TextAlign.right, style: AppTextStyles.h3),
                Text('القدرة الإجمالية: ' + totalPower.toString() + ' كيلوواط',
                    textAlign: TextAlign.right, style: AppTextStyles.body),
                Text(
                  'متاح: ' +
                      station.chargers
                          .where((charger) => charger.available)
                          .length
                          .toString(),
                  textAlign: TextAlign.right,
                  style: AppTextStyles.caption,
                ),
              ],
            ),
          ),
          const SizedBox(height: 12),
          OwnerButton(
            label: 'إضافة نقطة شحن',
            icon: Icons.add,
            onPressed: () => _addCharger(),
          ),
          const SizedBox(height: 12),
          if (station.chargers.isEmpty)
            const OwnerCard(
              child: Text('لا توجد نقاط شحن مضافة لهذا الفرع.',
                  textAlign: TextAlign.right, style: AppTextStyles.body),
            ),
          for (final charger in station.chargers)
            Padding(
              padding: const EdgeInsets.only(bottom: 9),
              child: OwnerCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Row(
                      children: [
                        Switch(
                          value: charger.available,
                          activeColor: AppColors.primary,
                          onChanged: (value) => _toggleCharger(charger, value),
                        ),
                        IconButton(
                          tooltip: 'تعديل الشاحن',
                          onPressed: () => _addCharger(charger),
                          icon: const Icon(Icons.edit_outlined),
                        ),
                        IconButton(
                          tooltip: 'حذف الشاحن',
                          onPressed: () => _deleteCharger(charger),
                          icon: const Icon(Icons.delete_outline_rounded),
                        ),
                        const Spacer(),
                        Flexible(
                          child: Text(
                            charger.id,
                            textAlign: TextAlign.right,
                            style: AppTextStyles.bodyMedium,
                          ),
                        ),
                      ],
                    ),
                    Text(
                      '${charger.connector} · ${charger.powerKw} kW · ${CurrencyDisplay.instance.format(double.tryParse(charger.tariff) ?? 0, from: charger.tariffCurrency)} / kWh',
                      textAlign: TextAlign.right,
                      style: AppTextStyles.caption,
                    ),
                    Align(
                      alignment: Alignment.centerRight,
                      child:
                          StatusPill(charger.available ? 'متاح' : 'غير متاح'),
                    ),
                  ],
                ),
              ),
            ),
        ],
      );

  Widget _reviewsTab(List<OwnerReview> reviews, double average) => ListView(
        padding: const EdgeInsets.all(20),
        children: [
          OwnerCard(
            child: Row(
              children: [
                const Icon(Icons.star,
                    color: AppColors.accent, size: 32),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Text(average.toStringAsFixed(1) + ' من ٥',
                          textAlign: TextAlign.right, style: AppTextStyles.h2),
                      Text(reviews.length.toString() + ' تقييماً لهذا الفرع',
                          textAlign: TextAlign.right,
                          style: AppTextStyles.body),
                    ],
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          if (reviews.isEmpty)
            const OwnerCard(
              child: Text('لا توجد تقييمات لهذا الفرع حتى الآن.',
                  textAlign: TextAlign.right, style: AppTextStyles.body),
            ),
          for (final review in reviews) ...[
            OwnerCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Text(
                    review.customerName +
                        ' · ' +
                        review.rating.toString() +
                        ' / ٥',
                    textAlign: TextAlign.right,
                    style: AppTextStyles.bodyMedium,
                  ),
                  const SizedBox(height: 6),
                  Text(review.comment,
                      textAlign: TextAlign.right, style: AppTextStyles.body),
                  if (review.ownerReply?.isNotEmpty == true) ...[
                    const SizedBox(height: 8),
                    Text('رد المحطة: ' + review.ownerReply!,
                        textAlign: TextAlign.right,
                        style: AppTextStyles.caption),
                  ],
                  Align(
                    alignment: Alignment.centerRight,
                    child: TextButton.icon(
                      onPressed: () => _reply(review),
                      icon: const Icon(Icons.reply),
                      label: Text(
                        review.ownerReply == null
                            ? 'الرد على التقييم'
                            : 'تعديل الرد',
                      ),
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 10),
          ],
        ],
      );

  Widget _informationTab() => ListView(
        padding: const EdgeInsets.all(20),
        children: [
          stationImage(height: 190, imagePath: station.imagePath),
          const SizedBox(height: 14),
          OwnerCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                OwnerDetailRow('المدينة', station.city),
                OwnerDetailRow('العنوان التفصيلي', station.address),
                OwnerDetailRow('ساعات العمل',
                    station.openingTime + ' – ' + station.closingTime),
                OwnerDetailRow(
                    'حالة التشغيل', station.active ? 'مفتوحة' : 'مغلقة'),
                OwnerDetailRow('خط العرض', station.latitude?.toString() ?? '—'),
                OwnerDetailRow(
                    'خط الطول', station.longitude?.toString() ?? '—'),
                OwnerDetailRow('رقم التواصل', station.phone),
              ],
            ),
          ),
          const SizedBox(height: 12),
          OwnerCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Align(
                  alignment: Alignment.centerRight,
                  child: StatusPill(station.reviewStatusLabel,
                      tone: _reviewStatusTone),
                ),
                if (station.reviewStatus == 'not_submitted' ||
                    station.reviewStatus == 'rejected') ...[
                  const SizedBox(height: 8),
                  Text(
                    station.reviewStatus == 'rejected'
                        ? 'حدّث الوثائق المطلوبة ثم أعد إرسال المحطة للمراجعة.'
                        : 'ارفع الوثائق لإرسال المحطة للمراجعة.',
                    textAlign: TextAlign.right,
                    style: AppTextStyles.body,
                  ),
                  const SizedBox(height: 10),
                  OwnerButton(
                    label: station.reviewStatus == 'rejected'
                        ? 'تحديث الوثائق'
                        : 'ارفع الوثائق لإرسال المحطة للمراجعة',
                    icon: Icons.upload_file_outlined,
                    outlined: true,
                    onPressed: _edit,
                  ),
                  if (station.documents.isNotEmpty) ...[
                    const SizedBox(height: 8),
                    OwnerButton(
                      label: 'إرسال للمراجعة',
                      icon: Icons.send,
                      onPressed: _submitting ? null : _submitForReview,
                    ),
                  ],
                ],
              ],
            ),
          ),
          const SizedBox(height: 12),
          OwnerButton(
            label: 'تعديل البيانات أو رفع وثائق',
            icon: Icons.edit_outlined,
            onPressed: _edit,
          ),
          const SizedBox(height: 18),
          const SectionTitle('وثائق هذا الفرع'),
          const SizedBox(height: 8),
          if (station.documents.isEmpty)
            const OwnerCard(
              child: Text('لم تُرفع وثائق لهذا الفرع بعد.',
                  textAlign: TextAlign.right, style: AppTextStyles.body),
            ),
          for (final document in station.documents)
            Padding(
              padding: const EdgeInsets.only(bottom: 8),
              child: OwnerCard(
                child: Row(
                  children: [
                    StatusPill(_documentStatus(document.reviewStatus)),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        _documentType(document.type) + ' · ' + document.name,
                        textAlign: TextAlign.right,
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: AppTextStyles.body,
                      ),
                    ),
                    const Icon(Icons.description_outlined,
                        color: AppColors.primary),
                  ],
                ),
              ),
            ),
          const SizedBox(height: 12),
          OwnerButton(
              label: 'حذف المحطة', danger: true, onPressed: _deleteStation),
        ],
      );

  String _documentType(String type) => switch (type) {
        'identity' => 'الهوية',
        'commercial_register' => 'السجل التجاري',
        'activity_license' => 'ترخيص التشغيل',
        'premises_proof' => 'إثبات الموقع',
        _ => type,
      };

  Color get _reviewStatusTone => switch (station.reviewStatus) {
        'approved' => AppColors.success,
        'rejected' => AppColors.error,
        _ => AppColors.warning,
      };

  String _documentStatus(String status) => switch (status) {
        'approved' => 'معتمدة',
        'rejected' => 'مرفوضة',
        _ => 'قيد المراجعة',
      };
}
