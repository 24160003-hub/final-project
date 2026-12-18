import '../../../../core/widgets/account_profile_components.dart';
import 'package:flutter/material.dart';

import '../../../../core/theme/app_colors.dart';
import '../../../../core/theme/app_text_styles.dart';
import '../../models/owner_profile.dart';
import '../../services/station_owner_api_service.dart';

class ProfileScreen extends StatelessWidget {
  const ProfileScreen({
    super.key,
    required this.profile,
    required this.onOpenSettings,
    required this.onLogout,
  });

  final VoidCallback onOpenSettings;
  final VoidCallback onLogout;
  final OwnerProfile? profile;

  @override
  Widget build(BuildContext context) {
    final account = StationOwnerApiService.instance.currentAccount;
    final documents = account?.documents ?? const {};
    final status = _verificationStatus(
      StationOwnerApiService.instance.applicationStatus,
    );

    final name = profile?.fullName.trim().isNotEmpty == true
        ? profile!.fullName.trim()
        : 'صاحب المحطة';
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        AccountProfileHeader(
          name: name,
          avatar: _OwnerAvatar(
              image: profile?.storeImagePath,
              initial: String.fromCharCode(name.runes.first)),
          subtitle: profile?.phone,
          detail: _VerificationPill(status: status),
        ),
        const SizedBox(height: 14),
        AccountMenuCard(children: [
          AccountMenuExpandable(
              title: 'بيانات الحساب والمنشأة',
              icon: Icons.business_outlined,
              child: _AccountCard(profile: profile)),
          AccountMenuExpandable(
              title: 'الوثائق والتحقق',
              icon: Icons.folder_open_outlined,
              child: _DocumentsCard(documents: documents)),
          AccountMenuRow(
              title: 'إعدادات الحساب',
              icon: Icons.settings_outlined,
              onTap: onOpenSettings),
          AccountMenuRow(
              title: 'تسجيل الخروج',
              icon: Icons.logout_rounded,
              danger: true,
              onTap: onLogout),
        ]),
        const SizedBox(height: 16),
        const Text('EV Yemen • الإصدار 1.0.0',
            textAlign: TextAlign.center, style: AppTextStyles.caption),
      ],
    );
  }
}

Future<void> showOwnerProfileEditor(BuildContext context) async {
  final current = StationOwnerApiService.instance.currentAccount?.profile;
  if (current == null) return;

  final updated = await showModalBottomSheet<OwnerProfile>(
    context: context,
    isScrollControlled: true,
    useSafeArea: true,
    backgroundColor: Colors.transparent,
    builder: (_) => _EditProfileSheet(profile: current),
  );
  if (updated == null || !context.mounted) return;

  try {
    await StationOwnerApiService.instance.updateProfile(updated);
    if (context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('تم تحديث الملف الشخصي.')),
      );
    }
  } on StationOwnerApiException catch (error) {
    if (context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(error.message)),
      );
    }
  }
}

class _OwnerAvatar extends StatelessWidget {
  const _OwnerAvatar({required this.image, required this.initial});

  final String? image;
  final String initial;

  @override
  Widget build(BuildContext context) => Container(
        width: 78,
        height: 78,
        decoration: BoxDecoration(
          shape: BoxShape.circle,
          color: AppColors.mint,
          border: Border.all(color: AppColors.brand.withValues(alpha: .16)),
        ),
        clipBehavior: Clip.antiAlias,
        child: image?.startsWith('http') == true
            ? Image.network(
                image!,
                fit: BoxFit.cover,
                errorBuilder: (_, __, ___) => _fallback(),
              )
            : _fallback(),
      );

  Widget _fallback() => Center(
        child: Text(
          initial,
          style: AppTextStyles.h1.copyWith(color: AppColors.brand),
        ),
      );
}

class _VerificationStatus {
  const _VerificationStatus(this.label, this.color);
  final String label;
  final Color color;
}

_VerificationStatus _verificationStatus(String value) => switch (value) {
      'approved' => const _VerificationStatus('موثّق', AppColors.success),
      'rejected' => const _VerificationStatus('مرفوض', AppColors.error),
      _ => const _VerificationStatus('قيد المراجعة', AppColors.warning),
    };

class _VerificationPill extends StatelessWidget {
  const _VerificationPill({required this.status});
  final _VerificationStatus status;

  @override
  Widget build(BuildContext context) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 5),
        decoration: BoxDecoration(
          color: status.color.withValues(alpha: .09),
          borderRadius: BorderRadius.circular(20),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(Icons.verified_user_outlined, size: 15, color: status.color),
            const SizedBox(width: 5),
            Text(
              status.label,
              style: AppTextStyles.caption.copyWith(
                color: status.color,
                fontWeight: FontWeight.w700,
              ),
            ),
          ],
        ),
      );
}

class _AccountCard extends StatelessWidget {
  const _AccountCard({required this.profile});
  final OwnerProfile? profile;

  @override
  Widget build(BuildContext context) => _ProfileCard(
        title: 'بيانات الحساب والمنشأة',
        icon: Icons.business_outlined,
        child: Column(
          children: [
            _InfoRow('اسم المنشأة', _value(profile?.establishment)),
            _InfoRow('البريد الإلكتروني', _value(profile?.email)),
            _InfoRow('المدينة', _value(profile?.city)),
            _InfoRow('العنوان', _value(profile?.address)),
            _InfoRow('رقم السجل التجاري', _value(profile?.registrationNumber),
                last: true),
          ],
        ),
      );
}

class _DocumentsCard extends StatelessWidget {
  const _DocumentsCard({required this.documents});
  final Map<String, dynamic> documents;

  @override
  Widget build(BuildContext context) {
    const items = <(String, String)>[
      ('identity', 'الهوية الشخصية'),
      ('commercial_register', 'السجل التجاري'),
      ('activity_license', 'ترخيص تشغيل محطة الشحن'),
      ('premises_proof', 'إثبات ملكية / إيجار الموقع'),
    ];

    return _ProfileCard(
      title: 'الوثائق والتحقق',
      icon: Icons.folder_open_outlined,
      child: Column(
        children: [
          for (var i = 0; i < items.length; i++) ...[
            _DocumentRow(
              title: items[i].$2,
              document: documents[items[i].$1],
            ),
            if (i != items.length - 1)
              const Divider(height: 18, color: AppColors.border),
          ],
        ],
      ),
    );
  }
}

class _DocumentRow extends StatelessWidget {
  const _DocumentRow({required this.title, required this.document});
  final String title;
  final dynamic document;

  @override
  Widget build(BuildContext context) {
    final attached = document != null;
    final name = attached ? document.name.toString() : 'لم يتم إرفاقه';
    final color = attached ? AppColors.success : AppColors.warning;
    return Row(
      children: [
        Icon(
          attached ? Icons.check_circle_outline : Icons.error_outline,
          color: color,
          size: 20,
        ),
        const SizedBox(width: 10),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(title,
                  textAlign: TextAlign.right, style: AppTextStyles.label),
              Text(name,
                  textAlign: TextAlign.right,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: AppTextStyles.caption.copyWith(color: color)),
            ],
          ),
        ),
      ],
    );
  }
}

class _ProfileCard extends StatelessWidget {
  const _ProfileCard({
    required this.title,
    required this.icon,
    required this.child,
  });
  final String title;
  final IconData icon;
  final Widget child;

  @override
  Widget build(BuildContext context) => Container(
        padding: const EdgeInsets.all(18),
        decoration: BoxDecoration(
          color: AppColors.white,
          borderRadius: BorderRadius.circular(20),
          border: Border.all(color: AppColors.border),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              children: [
                Container(
                  width: 38,
                  height: 38,
                  decoration: BoxDecoration(
                    color: AppColors.mint,
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Icon(icon, color: AppColors.brand, size: 20),
                ),
                const SizedBox(width: 11),
                Expanded(
                  child: Text(title,
                      textAlign: TextAlign.right, style: AppTextStyles.h3),
                ),
              ],
            ),
            const SizedBox(height: 14),
            child,
          ],
        ),
      );
}

class _InfoRow extends StatelessWidget {
  const _InfoRow(this.title, this.value, {this.last = false});
  final String title;
  final String value;
  final bool last;

  @override
  Widget build(BuildContext context) => Padding(
        padding: EdgeInsets.only(bottom: last ? 0 : 13),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Expanded(
              child: Text(value,
                  textAlign: TextAlign.left, style: AppTextStyles.body),
            ),
            const SizedBox(width: 14),
            Text(title,
                textAlign: TextAlign.right, style: AppTextStyles.caption),
          ],
        ),
      );
}

String _value(String? value) =>
    value?.trim().isNotEmpty == true ? value!.trim() : '—';

class _EditProfileSheet extends StatefulWidget {
  const _EditProfileSheet({required this.profile});
  final OwnerProfile profile;

  @override
  State<_EditProfileSheet> createState() => _EditProfileSheetState();
}

class _EditProfileSheetState extends State<_EditProfileSheet> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _name;
  late final TextEditingController _email;
  late final TextEditingController _phone;
  late final TextEditingController _facility;
  late final TextEditingController _city;
  late final TextEditingController _address;
  late final TextEditingController _register;

  @override
  void initState() {
    super.initState();
    _name = TextEditingController(text: widget.profile.fullName);
    _email = TextEditingController(text: widget.profile.email);
    _phone = TextEditingController(text: widget.profile.phone);
    _facility = TextEditingController(text: widget.profile.establishment);
    _city = TextEditingController(text: widget.profile.city);
    _address = TextEditingController(text: widget.profile.address);
    _register = TextEditingController(text: widget.profile.registrationNumber);
  }

  @override
  void dispose() {
    _name.dispose();
    _email.dispose();
    _phone.dispose();
    _facility.dispose();
    _city.dispose();
    _address.dispose();
    _register.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => Padding(
        padding:
            EdgeInsets.only(bottom: MediaQuery.viewInsetsOf(context).bottom),
        child: Align(
          alignment: Alignment.bottomCenter,
          child: ConstrainedBox(
            constraints: BoxConstraints(
              maxWidth: 720,
              maxHeight: MediaQuery.sizeOf(context).height * .92,
            ),
            child: Material(
              color: AppColors.canvas,
              clipBehavior: Clip.antiAlias,
              borderRadius:
                  const BorderRadius.vertical(top: Radius.circular(24)),
              child: SingleChildScrollView(
                padding: const EdgeInsets.fromLTRB(20, 14, 20, 24),
                child: Form(
                  key: _formKey,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Center(
                        child: Container(
                          width: 38,
                          height: 4,
                          decoration: BoxDecoration(
                            color: AppColors.border,
                            borderRadius: BorderRadius.circular(4),
                          ),
                        ),
                      ),
                      const SizedBox(height: 18),
                      Text('تعديل البيانات الشخصية',
                          textAlign: TextAlign.right, style: AppTextStyles.h2),
                      const SizedBox(height: 5),
                      const Text('حدّث بيانات الحساب والمنشأة المرتبطة به.',
                          textAlign: TextAlign.right,
                          style: AppTextStyles.caption),
                      const SizedBox(height: 18),
                      _editField('الاسم الكامل', _name,
                          validator: (value) =>
                              value == null || value.trim().isEmpty
                                  ? 'أدخل الاسم الكامل'
                                  : null),
                      _editField('رقم الهاتف', _phone,
                          keyboardType: TextInputType.phone),
                      _editField('البريد الإلكتروني', _email,
                          keyboardType: TextInputType.emailAddress,
                          validator: (value) => value != null &&
                                  value.trim().isNotEmpty &&
                                  !value.contains('@')
                              ? 'تحقق من البريد الإلكتروني'
                              : null),
                      _editField('اسم المنشأة', _facility),
                      _editField('المدينة', _city),
                      _editField('العنوان', _address, maxLines: 2),
                      _editField('رقم السجل التجاري', _register),
                      const SizedBox(height: 8),
                      FilledButton(
                        onPressed: _save,
                        style: FilledButton.styleFrom(
                          backgroundColor: AppColors.brand,
                          minimumSize: const Size.fromHeight(50),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(14),
                          ),
                        ),
                        child: const Text('حفظ التغييرات'),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),
        ),
      );

  Widget _editField(
    String label,
    TextEditingController controller, {
    TextInputType? keyboardType,
    String? Function(String?)? validator,
    int maxLines = 1,
  }) =>
      Padding(
        padding: const EdgeInsets.only(bottom: 12),
        child: TextFormField(
          controller: controller,
          keyboardType: keyboardType,
          validator: validator,
          maxLines: maxLines,
          textAlign: TextAlign.right,
          decoration: InputDecoration(
            labelText: label,
            filled: true,
            fillColor: AppColors.white,
            border: OutlineInputBorder(
              borderRadius: BorderRadius.circular(14),
              borderSide: const BorderSide(color: AppColors.border),
            ),
            enabledBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(14),
              borderSide: const BorderSide(color: AppColors.border),
            ),
          ),
        ),
      );

  void _save() {
    if (!_formKey.currentState!.validate()) return;
    Navigator.pop(
      context,
      widget.profile.copyWith(
        fullName: _name.text.trim(),
        phone: _phone.text.trim(),
        email: _email.text.trim(),
        establishment: _facility.text.trim(),
        city: _city.text.trim(),
        address: _address.text.trim(),
        registrationNumber: _register.text.trim(),
      ),
    );
  }
}
