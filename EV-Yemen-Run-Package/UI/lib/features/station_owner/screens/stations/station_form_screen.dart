import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:file_picker/file_picker.dart';
import 'package:latlong2/latlong.dart';
import '../../../../core/services/currency_display.dart';
import '../../../../core/theme/app_spacing.dart';
import '../../../../core/theme/app_colors.dart';
import '../../../../core/theme/app_text_styles.dart';
import '../../models/station_charger.dart';
import '../../models/owner_station.dart';
import '../../utils/owner_feedback.dart';
import '../../widgets/owner_widgets.dart';
import '../../services/station_owner_api_service.dart';
import '../auth/station_owner_location_picker.dart';
import 'charger_management_screen.dart';

class StationFormResult {
  const StationFormResult({required this.station, required this.documents});

  final OwnerStation station;
  final Map<String, OwnerUpload> documents;
}

class StationFormScreen extends StatefulWidget {
  const StationFormScreen(
      {super.key, this.edit = false, this.initialChargers, this.station});
  final bool edit;
  final List<StationCharger>? initialChargers;
  final OwnerStation? station;
  @override
  State<StationFormScreen> createState() => _StationFormScreenState();
}

class _StationFormScreenState extends State<StationFormScreen> {
  late final name = TextEditingController(text: widget.station?.name ?? '');
  late final city = TextEditingController(
    text: widget.station?.city ??
        StationOwnerApiService.instance.currentAccount?.profile.city ??
        '',
  );
  late final address =
      TextEditingController(text: widget.station?.address ?? '');
  late final phone = TextEditingController(text: widget.station?.phone ?? '');
  late final latitude =
      TextEditingController(text: widget.station?.latitude?.toString() ?? '');
  late final longitude =
      TextEditingController(text: widget.station?.longitude?.toString() ?? '');
  late final openingTime =
      TextEditingController(text: widget.station?.openingTime ?? '08:00');
  late final closingTime =
      TextEditingController(text: widget.station?.closingTime ?? '22:00');
  late List<StationCharger> chargers = [
    ...(widget.initialChargers ??
        widget.station?.chargers ??
        <StationCharger>[])
  ];
  late bool active = widget.station?.active ?? true;
  late String? imagePath = widget.station?.imagePath;
  Uint8List? selectedImageBytes;
  bool pickingImage = false;
  bool error = false;
  final Map<String, OwnerUpload> selectedDocuments = {};
  static const stationDocumentTypes = {
    'commercial_register': 'السجل التجاري للمحطة',
    'activity_license': 'ترخيص تشغيل المحطة',
    'premises_proof': 'إثبات موقع المحطة',
  };
  @override
  void dispose() {
    name.dispose();
    city.dispose();
    address.dispose();
    phone.dispose();
    latitude.dispose();
    longitude.dispose();
    openingTime.dispose();
    closingTime.dispose();
    super.dispose();
  }

  Future<void> manageChargers() async {
    final result = await Navigator.push<List<StationCharger>>(
        context,
        MaterialPageRoute(
            builder: (_) => ChargerManagementScreen(chargers: chargers)));
    if (result != null) setState(() => chargers = result);
  }

  Future<void> _pickLocation() async {
    final initialLatitude = double.tryParse(latitude.text.trim());
    final initialLongitude = double.tryParse(longitude.text.trim());
    final initial = initialLatitude != null && initialLongitude != null
        ? LatLng(initialLatitude, initialLongitude)
        : null;
    final point = await Navigator.push<LatLng>(
      context,
      MaterialPageRoute(
        builder: (_) => StationOwnerLocationPicker(initial: initial),
      ),
    );
    if (point == null || !mounted) return;
    setState(() {
      latitude.text = point.latitude.toString();
      longitude.text = point.longitude.toString();
    });
  }

  Future<void> _pickStationImage() async {
    try {
      final selection = await FilePicker.platform.pickFiles(
        type: FileType.image,
        withData: true,
        allowMultiple: false,
      );
      if (selection == null || selection.files.isEmpty) return;
      final selected = selection.files.single;
      if (selected.bytes == null || selected.size > 5 * 1024 * 1024) {
        if (mounted)
          showOwnerMessage(context, 'تعذّر قراءة الصورة أو تجاوزت 5 MB.');
        return;
      }
      setState(() => pickingImage = true);
      if (!mounted) return;
      setState(() {
        selectedImageBytes = selected.bytes;
        imagePath = encodeOwnerUpload(selected.name, selected.bytes!);
        pickingImage = false;
      });
    } catch (_) {
      if (mounted) {
        setState(() => pickingImage = false);
        showOwnerMessage(context, 'تعذّر اختيار الصورة. حاول مرة أخرى.');
      }
    }
  }

  Future<void> _pickStationDocument(String type) async {
    try {
      final selection = await FilePicker.platform.pickFiles(
        type: FileType.custom,
        allowedExtensions: const ['pdf', 'png', 'jpg', 'jpeg'],
        withData: true,
      );
      if (selection == null || selection.files.isEmpty) return;
      final file = selection.files.single;
      if (file.bytes == null || file.size > 10 * 1024 * 1024) {
        if (mounted)
          showOwnerMessage(context, 'تعذّر قراءة الملف أو تجاوز 10 MB.');
        return;
      }
      setState(() => selectedDocuments[type] = OwnerUpload(
            name: file.name,
            bytes: file.bytes!,
          ));
    } catch (_) {
      if (mounted) showOwnerMessage(context, 'تعذّر اختيار الوثيقة.');
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(
            automaticallyImplyLeading: false,
            centerTitle: true,
            title: Text(widget.edit ? 'تعديل المحطة' : 'إضافة محطة جديدة'),
            actions: [
              OwnerBackAction(onPressed: () => Navigator.pop(context))
            ]),
        body: SafeArea(
            child: Column(children: [
          Expanded(
              child: SingleChildScrollView(
                  padding: const EdgeInsets.all(20),
                  child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Text(
                            widget.edit
                                ? 'تعديل بيانات المحطة'
                                : 'بيانات المحطة الجديدة',
                            textAlign: TextAlign.right,
                            style: AppTextStyles.title),
                        const SizedBox(height: 20),
                        CustomLabeledTextField(
                            label: 'اسم المحطة',
                            hint: 'أدخل اسم المحطة',
                            controller: name,
                            errorText: error && name.text.trim().isEmpty
                                ? 'هذا الحقل مطلوب'
                                : null),
                        const SizedBox(height: 12),
                        CustomLabeledTextField(
                            label: 'المدينة', hint: 'صنعاء', controller: city),
                        const SizedBox(height: 12),
                        CustomLabeledTextField(
                            label: 'العنوان التفصيلي',
                            hint: 'المدينة، الشارع، أقرب معلم',
                            controller: address,
                            errorText: error && address.text.trim().isEmpty
                                ? 'هذا الحقل مطلوب'
                                : null),
                        const SizedBox(height: 12),
                        CustomLabeledTextField(
                            label: 'رقم التواصل',
                            hint: '+967 7XX XXX XXX',
                            controller: phone,
                            keyboardType: TextInputType.phone),
                        const SizedBox(height: 12),
                        const Text('إضافة صورة للمحطة',
                            textAlign: TextAlign.right,
                            style: AppTextStyles.bodyMedium),
                        const SizedBox(height: 8),
                        InkWell(
                          onTap: pickingImage ? null : _pickStationImage,
                          borderRadius:
                              BorderRadius.circular(AppSpacing.radiusMd),
                          child: Stack(
                            children: [
                              if (selectedImageBytes != null)
                                ClipRRect(
                                    borderRadius: BorderRadius.circular(
                                        AppSpacing.radiusMd),
                                    child: Image.memory(selectedImageBytes!,
                                        height: 145,
                                        width: double.infinity,
                                        fit: BoxFit.cover))
                              else
                                stationImage(height: 145, imagePath: imagePath),
                              if (pickingImage)
                                const Positioned.fill(
                                  child: ColoredBox(
                                    color: Color(0x66000000),
                                    child: Center(
                                        child: CircularProgressIndicator()),
                                  ),
                                ),
                              if (imagePath != null && !pickingImage)
                                PositionedDirectional(
                                  top: 8,
                                  end: 8,
                                  child: IconButton.filled(
                                    tooltip: 'إزالة الصورة',
                                    onPressed: () => setState(() {
                                      imagePath = null;
                                      selectedImageBytes = null;
                                    }),
                                    icon: const Icon(Icons.close_rounded),
                                  ),
                                ),
                            ],
                          ),
                        ),
                        const SizedBox(height: 6),
                        TextButton.icon(
                          onPressed: pickingImage ? null : _pickStationImage,
                          icon: const Icon(Icons.photo_library_outlined),
                          label: Text(imagePath == null
                              ? 'اختيار صورة من الجهاز'
                              : 'استبدال الصورة'),
                        ),
                        const SizedBox(height: 14),
                        CustomLabeledTextField(
                            label: 'خط العرض',
                            hint: '15.3694',
                            controller: latitude,
                            keyboardType: const TextInputType.numberWithOptions(
                                decimal: true, signed: true)),
                        const SizedBox(height: 12),
                        CustomLabeledTextField(
                            label: 'خط الطول',
                            hint: '44.1910',
                            controller: longitude,
                            keyboardType: const TextInputType.numberWithOptions(
                                decimal: true, signed: true)),
                        const SizedBox(height: 12),
                        OwnerButton(
                          label: 'تحديد الموقع على الخريطة',
                          outlined: true,
                          icon: Icons.map_outlined,
                          onPressed: _pickLocation,
                        ),
                        const SizedBox(height: 12),
                        CustomLabeledTextField(
                            label: 'وقت الافتتاح (HH:mm)',
                            hint: '08:00',
                            controller: openingTime),
                        const SizedBox(height: 12),
                        CustomLabeledTextField(
                            label: 'وقت الإغلاق (HH:mm)',
                            hint: '22:00',
                            controller: closingTime),
                        const SizedBox(height: 16),
                        const SectionTitle('وثائق المحطة'),
                        const SizedBox(height: 8),
                        for (final entry in stationDocumentTypes.entries)
                          Padding(
                            padding: const EdgeInsets.only(bottom: 8),
                            child: OutlinedButton.icon(
                              onPressed: () => _pickStationDocument(entry.key),
                              icon: const Icon(Icons.attach_file_rounded),
                              label: Text(
                                selectedDocuments[entry.key]?.name ??
                                    (widget.station?.documents.any((document) =>
                                                document.type == entry.key) ==
                                            true
                                        ? 'مرفق محفوظ · ' + entry.value
                                        : entry.value),
                                textAlign: TextAlign.center,
                              ),
                            ),
                          ),
                        if (widget.station == null && selectedDocuments.isEmpty)
                          const Text(
                            'يمكن حفظ المحطة الآن كغير مرسلة، ثم رفع الوثائق وإرسالها للمراجعة من صفحة البيانات والوثائق.',
                            textAlign: TextAlign.right,
                            style: AppTextStyles.caption,
                          ),
                        const SizedBox(height: 14),
                        OwnerCard(
                            padding: const EdgeInsets.symmetric(
                                horizontal: 14, vertical: 5),
                            child: SwitchListTile(
                                contentPadding: EdgeInsets.zero,
                                value: active,
                                activeColor: AppColors.primary,
                                onChanged: (v) => setState(() => active = v),
                                title: const Text('المحطة متاحة للعمل',
                                    textAlign: TextAlign.right,
                                    style: AppTextStyles.bodyMedium))),
                        const SizedBox(height: 16),
                        Row(children: [
                          Expanded(
                              child: Text('إدارة الشواحن (${chargers.length})',
                                  textAlign: TextAlign.right,
                                  style: AppTextStyles.h3)),
                          TextButton.icon(
                              onPressed: manageChargers,
                              icon: const Icon(Icons.edit_outlined),
                              label: const Text('إدارة'))
                        ]),
                        OwnerCard(
                            child: Column(children: [
                          for (final charger in chargers)
                            ListTile(
                                contentPadding: EdgeInsets.zero,
                                title: Text(
                                    '${charger.id} · ${charger.connector}',
                                    textAlign: TextAlign.right,
                                    style: AppTextStyles.bodyMedium),
                                subtitle: Text(
                                    '${charger.powerKw} kW · ${CurrencyDisplay.instance.format(double.tryParse(charger.tariff) ?? 0, from: charger.tariffCurrency)} / kWh · ${charger.available ? 'متاح' : 'غير متاح'}',
                                    textAlign: TextAlign.right,
                                    style: AppTextStyles.caption),
                                trailing: const Icon(Icons.ev_station_rounded,
                                    color: AppColors.primary)),
                          if (chargers.isEmpty)
                            const Text('لم تتم إضافة نقاط شحن بعد',
                                textAlign: TextAlign.right,
                                style: AppTextStyles.caption),
                          Align(
                              alignment: Alignment.centerRight,
                              child: TextButton.icon(
                                  onPressed: manageChargers,
                                  icon: const Icon(Icons.add),
                                  label: const Text('إضافة نقطة شحن')))
                        ])),
                      ]))),
          OwnerStickyAction(
              child: OwnerButton(
                  label: 'حفظ المحطة',
                  onPressed: () {
                    setState(() => error = true);
                    if (name.text.trim().isEmpty ||
                        city.text.trim().isEmpty ||
                        address.text.trim().isEmpty) {
                      return;
                    }
                    Navigator.pop(
                      context,
                      StationFormResult(
                        station: OwnerStation(
                          id: widget.station?.id ?? '',
                          name: name.text.trim(),
                          city: city.text.trim(),
                          address: address.text.trim(),
                          phone: phone.text.trim(),
                          active: active,
                          chargers: chargers,
                          imagePath: imagePath,
                          latitude: double.tryParse(latitude.text.trim()),
                          longitude: double.tryParse(longitude.text.trim()),
                          openingTime: openingTime.text.trim(),
                          closingTime: closingTime.text.trim(),
                        ),
                        documents:
                            Map<String, OwnerUpload>.from(selectedDocuments),
                      ),
                    );
                  }))
        ])),
      );
}
