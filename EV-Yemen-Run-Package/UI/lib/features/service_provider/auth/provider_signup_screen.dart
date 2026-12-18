import 'dart:io';

import 'package:flutter/material.dart';

import '../../../core/api/api_client.dart';
import '../../../core/models/business_document.dart';
import '../../../core/services/business_approval_store.dart';
import '../../../core/services/business_document_picker.dart';
import '../../../core/services/auth_validators.dart';
import '../../../core/services/provider_auth_service.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_text_styles.dart';
import '../../../core/widgets/business_approval_screen.dart';
import '../../../core/widgets/business_document_tile.dart';
import '../../../core/widgets/store_image_picker.dart';
import '../../station_owner/widgets/owner_widgets.dart';
import '../provider_map_picker.dart';

class ProviderSignupScreen extends StatefulWidget {
  const ProviderSignupScreen({super.key, required this.subtype});
  final String subtype;
  @override
  State<ProviderSignupScreen> createState() => _ProviderSignupScreenState();
}

class _ProviderSignupScreenState extends State<ProviderSignupScreen> {
  final fields = {
    for (final key in [
      'name',
      'phone',
      'email',
      'password',
      'business',
      'city',
      'address',
      'registration',
      'category'
    ])
      key: TextEditingController()
  };
  static const requiredDocuments = <String, String>{
    'identity': 'الهوية الشخصية',
    'commercial_register': 'السجل التجاري',
    'activity_license': 'ترخيص مزاولة النشاط',
    'premises_proof': 'إثبات ملكية / إيجار الموقع',
  };
  final Map<String, BusinessDocument> documents = {};
  final Map<String, String> _serverErrors = {};
  String? _submissionError;
  bool errors = false;
  bool submitting = false;
  bool locationSelected = false;
  String? storeImagePath;
  double latitude = 15.3694, longitude = 44.1910;
  @override
  void dispose() {
    for (final field in fields.values) {
      field.dispose();
    }
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
      resizeToAvoidBottomInset: true,
      appBar: AppBar(
        automaticallyImplyLeading: false,
        title: const Text('إنشاء حساب مزود خدمة'),
        centerTitle: true,
        actions: [OwnerBackAction(onPressed: () => Navigator.pop(context))],
      ),
      body: SingleChildScrollView(
          padding: const EdgeInsets.fromLTRB(20, 16, 20, 24),
          child:
              Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
            Text('بيانات ${widget.subtype}',
                textAlign: TextAlign.right, style: AppTextStyles.h1),
            const SizedBox(height: 14),
            _field('الاسم الكامل', 'name', required: true),
            _field('رقم الهاتف', 'phone',
                required: true, keyboard: TextInputType.phone),
            _field('البريد الإلكتروني', 'email',
                required: true, keyboard: TextInputType.emailAddress),
            _field('كلمة المرور', 'password', required: true, obscure: true),
            _field(
                widget.subtype == 'صاحب ورشة'
                    ? 'اسم الورشة'
                    : 'اسم متجر قطع الغيار',
                'business',
                required: true),
            _field('المدينة / المحافظة', 'city', required: true),
            _field('العنوان التفصيلي', 'address', required: true),
            _field('رقم السجل التجاري', 'registration', required: true),
            _field(widget.subtype == 'صاحب ورشة' ? 'التخصص' : 'نوع النشاط',
                'category',
                required: true,
                hint: widget.subtype == 'صاحب ورشة'
                    ? 'صيانة عامة، بطاريات...'
                    : 'قطع غيار سيارات كهربائية'),
            const SizedBox(height: 8),
            _locationCard(),
            const SizedBox(height: 18),
            StoreImagePicker(
              maxBytes: 2 * 1024 * 1024,
              onChanged: (path) => setState(() {
                storeImagePath = path;
                _serverErrors.remove('store_image');
                _submissionError = null;
              }),
              error: errors &&
                  (storeImagePath == null ||
                      _serverErrors.containsKey('store_image')),
            ),
            const SizedBox(height: 18),
            const Text('رفع الوثائق',
                textAlign: TextAlign.right, style: AppTextStyles.h2),
            const SizedBox(height: 8),
            for (final entry in requiredDocuments.entries) ...[
              BusinessDocumentTile(
                title: entry.value,
                instruction: switch (entry.key) {
                  'identity' => 'ارفع صورة واضحة وسارية لهوية مالك النشاط.',
                  'commercial_register' =>
                    'أرفق السجل التجاري المطابق لبيانات المنشأة.',
                  'activity_license' => 'أرفق ترخيص النشاط أو ما يثبت مزاولته.',
                  _ => 'أرفق عقد ملكية أو إيجار موقع الورشة أو المتجر.',
                },
                document: documents[entry.key],
                maxSizeMb: 2,
                error: errors &&
                    (!documents.containsKey(entry.key) ||
                        _serverErrors.containsKey('documents.${entry.key}')),
                onPick: () => _pickDocument(entry.key),
                onRemove: () => setState(() {
                  documents.remove(entry.key);
                  _serverErrors.remove('documents.${entry.key}');
                  _submissionError = null;
                }),
              ),
              const SizedBox(height: 10),
            ],
            if (_submissionError != null) ...[
              const SizedBox(height: 8),
              Text(
                _submissionError!,
                textAlign: TextAlign.right,
                style: const TextStyle(color: AppColors.error),
              ),
            ],
            const SizedBox(height: 20)
          ])),
      bottomNavigationBar: OwnerStickyAction(
          keyboardAware: true,
          child: OwnerButton(
              label: submitting ? 'جارٍ إنشاء الحساب...' : 'إنشاء حساب',
              onPressed: submitting ? null : _submit)));

  String? _serverFieldError(String key) {
    final serverKey = switch (key) {
      'business' => 'business_name',
      'registration' => 'commercial_registration_number',
      _ => key,
    };
    return _serverErrors[serverKey];
  }

  String? _localFieldError(String key, bool required) {
    if (!errors) return null;
    if (key == 'phone' && !isValidYemenPhone(fields[key]!.text)) {
      return 'أدخل رقم هاتف يمني صالحاً';
    }
    if (key == 'email' &&
        (fields[key]!.text.trim().isEmpty ||
            !isValidEmail(fields[key]!.text))) {
      return 'أدخل بريداً إلكترونياً صالحاً';
    }
    if (key == 'password' && !isValidPassword(fields[key]!.text)) {
      return 'كلمة المرور يجب أن تتكون من 8 أحرف على الأقل';
    }
    if (required && fields[key]!.text.trim().isEmpty) {
      return 'هذا الحقل مطلوب';
    }
    return null;
  }

  Widget _field(String label, String key,
          {bool required = false,
          bool obscure = false,
          TextInputType? keyboard,
          String? hint}) =>
      Padding(
        padding: const EdgeInsets.only(bottom: 10),
        child: Directionality(
          textDirection: key == 'phone' ? TextDirection.ltr : TextDirection.rtl,
          child: obscure
              ? OwnerPasswordField(
                  label: label,
                  hint: hint,
                  controller: fields[key],
                  errorText:
                      _serverFieldError(key) ?? _localFieldError(key, required),
                  onChanged: (_) => setState(() {
                    _serverErrors.remove(_fieldServerKey(key));
                    _submissionError = null;
                  }),
                )
              : CustomLabeledTextField(
                  label: label,
                  hint: hint ?? (key == 'phone' ? '+967 7XX XXX XXX' : null),
                  controller: fields[key],
                  keyboardType: keyboard,
                  textDirection: key == 'phone' ? TextDirection.ltr : null,
                  textAlign: key == 'phone' ? TextAlign.left : TextAlign.right,
                  errorText:
                      _serverFieldError(key) ?? _localFieldError(key, required),
                  onChanged: (_) => setState(() {
                    _serverErrors.remove(_fieldServerKey(key));
                    _submissionError = null;
                  }),
                ),
        ),
      );

  String _fieldServerKey(String key) => switch (key) {
        'business' => 'business_name',
        'registration' => 'commercial_registration_number',
        _ => key,
      };
  Widget _locationCard() => AppCard(
          child:
              Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        const Text('تحديد الموقع على الخريطة',
            textAlign: TextAlign.right, style: AppTextStyles.label),
        const SizedBox(height: 8),
        Text(
            locationSelected
                ? 'تم تحديد موقع المنشأة'
                : 'اختر موقع الورشة أو المتجر بدقة',
            textAlign: TextAlign.right,
            style: AppTextStyles.caption),
        if (locationSelected)
          Directionality(
              textDirection: TextDirection.ltr,
              child: Text(
                  '${latitude.toStringAsFixed(5)}, ${longitude.toStringAsFixed(5)}',
                  textAlign: TextAlign.left,
                  style: AppTextStyles.bodyMedium)),
        const SizedBox(height: 8),
        OwnerButton(
            label: locationSelected ? 'تعديل الموقع' : 'فتح محدد الخريطة',
            outlined: true,
            icon: Icons.map_outlined,
            onPressed: _chooseLocation)
      ]));
  Future<void> _chooseLocation() async {
    final point = await Navigator.push<ProviderMapPoint>(
        context,
        MaterialPageRoute(
            builder: (_) => ProviderMapPicker(
                initial: locationSelected
                    ? ProviderMapPoint(latitude, longitude)
                    : null)));
    if (point != null) {
      setState(() {
        latitude = point.latitude;
        longitude = point.longitude;
        locationSelected = true;
      });
    }
  }

  Future<void> _pickDocument(String key) async {
    try {
      final approvalKey = widget.subtype == 'صاحب ورشة'
          ? 'workshop_owner'
          : widget.subtype == 'صاحب قطع غيار'
              ? 'parts_provider'
              : 'service_provider';
      final document = await BusinessDocumentPicker.pick(
        folder: approvalKey,
        maxBytes: 2 * 1024 * 1024,
      );
      if (document != null && mounted) {
        setState(() {
          documents[key] = document;
          _serverErrors.remove('documents.$key');
          _submissionError = null;
        });
      }
    } on BusinessDocumentPickerException catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.message)));
      }
    } catch (_) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(content: Text('تعذّر فتح منتقي الملفات.')));
      }
    }
  }

  Future<void> _submit() async {
    setState(() {
      errors = true;
      _serverErrors.clear();
      _submissionError = null;
    });
    if (fields['name']!.text.trim().isEmpty ||
        !isValidYemenPhone(fields['phone']!.text) ||
        fields['email']!.text.trim().isEmpty ||
        !isValidEmail(fields['email']!.text) ||
        !isValidPassword(fields['password']!.text) ||
        fields['business']!.text.trim().isEmpty ||
        fields['city']!.text.trim().isEmpty ||
        fields['address']!.text.trim().isEmpty ||
        fields['registration']!.text.trim().isEmpty ||
        fields['category']!.text.trim().isEmpty ||
        requiredDocuments.keys.any((key) => !documents.containsKey(key)) ||
        storeImagePath == null ||
        !locationSelected) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
          content: Text(
              'يرجى إكمال البيانات المطلوبة ورفع الوثائق وتحديد الموقع.')));
      return;
    }

    final filePaths = <String, String>{
      'store_image': storeImagePath!,
      for (final entry in documents.entries)
        'documents[${entry.key}]': entry.value.path,
    };
    final Map<String, int> fileSizes;
    try {
      fileSizes = {
        'store_image': await File(storeImagePath!).length(),
        for (final entry in documents.entries) entry.key: entry.value.size,
      };
    } on FileSystemException {
      setState(() {
        _submissionError = 'تعذر قراءة أحد الملفات المختارة. أرفقه مجدداً.';
      });
      return;
    }
    const maxFileBytes = 2 * 1024 * 1024;
    const maxRequestFileBytes = 7 * 1024 * 1024;
    if (fileSizes.values.any((size) => size > maxFileBytes) ||
        fileSizes.values.fold<int>(0, (total, size) => total + size) >
            maxRequestFileBytes) {
      setState(() {
        _submissionError =
            'حجم كل ملف يجب ألا يتجاوز 2 MB، ومجموع الملفات 7 MB.';
      });
      return;
    }

    setState(() => submitting = true);
    final approvalKey = widget.subtype == 'صاحب ورشة'
        ? 'workshop_owner'
        : widget.subtype == 'صاحب قطع غيار'
            ? 'parts_provider'
            : 'service_provider';
    try {
      await ProviderAuthService.instance.register(
        fields: {
          for (final key in [
            'name',
            'phone',
            'email',
            'password',
            'city',
            'address',
            'category',
          ])
            key: fields[key]!.text.trim(),
          'business_name': fields['business']!.text.trim(),
          'commercial_registration_number': fields['registration']!.text.trim(),
          if (widget.subtype == 'صاحب ورشة')
            'provider_subtype': 'workshop_owner',
          if (widget.subtype == 'صاحب قطع غيار')
            'provider_subtype': 'spare_parts_provider',
          'latitude': latitude.toString(),
          'longitude': longitude.toString(),
        },
        filePaths: filePaths,
      );
      if (!mounted) return;
      setState(() => submitting = false);
      Navigator.pushAndRemoveUntil(
        context,
        MaterialPageRoute<void>(
          builder: (_) => BusinessApprovalScreen(
            businessKey: approvalKey,
            businessTitle: widget.subtype,
            statusOverride: BusinessApprovalStatus.pending,
          ),
        ),
        (route) => route.isFirst,
      );
    } on ApiException catch (error) {
      if (!mounted) return;
      setState(() {
        submitting = false;
        errors = true;
        _serverErrors.addAll(error.validationErrors);
        _submissionError = error.validationErrors.isEmpty
            ? error.message
            : 'راجع الحقول المحددة ثم حاول الإرسال مجدداً.';
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        submitting = false;
        _submissionError =
            'تعذر إرسال الطلب. تحقق من اتصال الإنترنت وحاول مجدداً.';
      });
    }
  }
}
