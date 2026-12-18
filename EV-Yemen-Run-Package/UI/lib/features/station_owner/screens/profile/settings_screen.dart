import 'package:flutter/material.dart';

import '../../../../core/theme/app_colors.dart';
import '../../../../core/theme/app_text_styles.dart';
import '../../services/station_owner_api_service.dart';
import '../../widgets/owner_widgets.dart';
import 'language_settings_screen.dart';
import 'notification_settings_screen.dart';
import 'privacy_policy_screen.dart';
import 'profile_screen.dart';

class SettingsScreen extends StatefulWidget {
  const SettingsScreen({
    super.key,
    required this.preferences,
    required this.onPreferencesChanged,
    required this.language,
    required this.onLanguageChanged,
    required this.onLogout,
  });

  final NotificationPreferences preferences;
  final Future<void> Function(NotificationPreferences) onPreferencesChanged;
  final String language;
  final ValueChanged<String> onLanguageChanged;
  final VoidCallback onLogout;

  @override
  State<SettingsScreen> createState() => _SettingsScreenState();
}

class _SettingsScreenState extends State<SettingsScreen> {
  late NotificationPreferences _preferences;
  bool _saving = false;

  @override
  void initState() {
    super.initState();
    _preferences = widget.preferences;
  }

  @override
  Widget build(BuildContext context) {
    final account = StationOwnerApiService.instance.currentAccount;
    final profile = account?.profile;
    final status = StationOwnerApiService.instance.applicationStatus;
    final statusLabel = switch (status) {
      'approved' => 'موثّق',
      'rejected' => 'مرفوض',
      _ => 'قيد المراجعة',
    };
    final statusColor = switch (status) {
      'approved' => AppColors.success,
      'rejected' => AppColors.error,
      _ => AppColors.warning,
    };

    return Scaffold(
      appBar: AppBar(
        automaticallyImplyLeading: false,
        centerTitle: true,
        title: const Text('الإعدادات'),
        actions: [OwnerBackAction(onPressed: () => Navigator.pop(context))],
      ),
      body: ListView(
        padding: const EdgeInsets.fromLTRB(20, 20, 20, 28),
        children: [
          Center(
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 720),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const Text('إعدادات الحساب',
                      textAlign: TextAlign.right, style: AppTextStyles.h1),
                  const SizedBox(height: 5),
                  const Text('إدارة بياناتك وتفضيلات استخدام التطبيق.',
                      textAlign: TextAlign.right, style: AppTextStyles.caption),
                  const SizedBox(height: 18),
                  _SettingsCard(
                    title: 'معلومات الحساب والتوثيق',
                    subtitle: 'ملخص بيانات المالك وحالة ملفات التحقق.',
                    icon: Icons.verified_user_outlined,
                    child: Column(
                      children: [
                        Row(
                          children: [
                            Container(
                              padding: const EdgeInsets.symmetric(
                                  horizontal: 11, vertical: 6),
                              decoration: BoxDecoration(
                                color: statusColor.withValues(alpha: .09),
                                borderRadius: BorderRadius.circular(20),
                              ),
                              child: Text(
                                statusLabel,
                                style: AppTextStyles.caption.copyWith(
                                  color: statusColor,
                                  fontWeight: FontWeight.w700,
                                ),
                              ),
                            ),
                            const Spacer(),
                            const Text('حالة التوثيق',
                                style: AppTextStyles.label),
                          ],
                        ),
                        const Divider(height: 22, color: AppColors.border),
                        ListTile(
                          contentPadding: EdgeInsets.zero,
                          leading: const Icon(Icons.edit_outlined, color: AppColors.brand),
                          title: const Text('تعديل البيانات الشخصية'),
                          trailing: const Icon(Icons.chevron_left),
                          onTap: profile == null ? null : () => showOwnerProfileEditor(context),
                        ),
                        _OverviewRow('الاسم', _display(profile?.fullName)),
                        _OverviewRow('رقم الهاتف', _display(profile?.phone)),
                        _OverviewRow('المدينة', _display(profile?.city)),
                        _OverviewRow(
                          'الوثائق المرفقة',
                          '${account?.documents.length ?? 0} وثائق',
                          last: true,
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 18),
                  _SettingsCard(
                    title: 'الإشعارات والتفضيلات',
                    subtitle: 'اختر التنبيهات التي ترغب في استلامها.',
                    icon: Icons.notifications_active_outlined,
                    child: Column(
                      children: [
                        _PreferenceTile(
                          title: 'إشعارات التقييمات الجديدة',
                          subtitle: 'عند وصول تقييم جديد لأحد فروعك.',
                          value: _preferences.reviews,
                          onChanged: (value) => setState(() => _preferences =
                              _preferences.copyWith(reviews: value)),
                        ),
                        const Divider(height: 8, color: AppColors.border),
                        _PreferenceTile(
                          title: 'تنبيهات حالة المحطة',
                          subtitle: 'عند تحديث حالة مراجعة أي محطة.',
                          value: _preferences.station,
                          onChanged: (value) => setState(() => _preferences =
                              _preferences.copyWith(station: value)),
                        ),
                        const Divider(height: 8, color: AppColors.border),
                        _PreferenceTile(
                          title: 'تحديثات الحساب والوثائق',
                          subtitle: 'التنبيهات المتعلقة بالحساب وملفات التحقق.',
                          value: _preferences.account,
                          onChanged: (value) => setState(() => _preferences =
                              _preferences.copyWith(account: value)),
                        ),
                        const Divider(height: 18, color: AppColors.border),
                        _SettingsAction(
                          icon: Icons.language_rounded,
                          title: 'لغة التطبيق',
                          subtitle: widget.language,
                          onTap: _openLanguage,
                        ),
                        const SizedBox(height: 14),
                        SizedBox(
                          width: double.infinity,
                          child: FilledButton.icon(
                            onPressed: _saving ? null : _savePreferences,
                            icon: _saving
                                ? const SizedBox(
                                    width: 17,
                                    height: 17,
                                    child: CircularProgressIndicator(
                                      strokeWidth: 2,
                                      color: Colors.white,
                                    ),
                                  )
                                : const Icon(Icons.check_rounded, size: 19),
                            label: Text(_saving
                                ? 'جارٍ حفظ التفضيلات'
                                : 'حفظ التفضيلات'),
                            style: FilledButton.styleFrom(
                              backgroundColor: AppColors.brand,
                              minimumSize: const Size.fromHeight(48),
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(13),
                              ),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 18),
                  _SettingsCard(
                    title: 'الأمان وكلمة المرور',
                    subtitle: 'إدارة بيانات الدخول الخاصة بالحساب.',
                    icon: Icons.lock_outline_rounded,
                    child: _SettingsAction(
                      icon: Icons.password,
                      title: 'تغيير كلمة المرور',
                      subtitle: 'تحديث كلمة المرور وحماية الحساب',
                      onTap: _showPasswordDialog,
                    ),
                  ),
                  const SizedBox(height: 18),
                  _SettingsCard(
                    title: 'المساعدة وتسجيل الخروج',
                    subtitle: 'معلومات الخصوصية وإدارة الجلسة.',
                    icon: Icons.help_outline_rounded,
                    child: Column(
                      children: [
                        _SettingsAction(
                          icon: Icons.policy_outlined,
                          title: 'السياسة والخصوصية',
                          subtitle: 'اطّلع على سياسة استخدام التطبيق.',
                          onTap: () => Navigator.push<void>(
                            context,
                            MaterialPageRoute(
                              builder: (_) => const PrivacyPolicyScreen(),
                            ),
                          ),
                        ),
                        const Divider(height: 22, color: AppColors.border),
                        _SettingsAction(
                          icon: Icons.logout_rounded,
                          title: 'تسجيل الخروج',
                          subtitle: 'إنهاء جلسة هذا الحساب بأمان.',
                          color: AppColors.error,
                          onTap: widget.onLogout,
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  Future<void> _savePreferences() async {
    setState(() => _saving = true);
    try {
      await widget.onPreferencesChanged(_preferences);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('تم حفظ تفضيلات الإشعارات.')),
        );
      }
    } on StationOwnerApiException catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.message)));
      }
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  Future<void> _openLanguage() async {
    final result = await Navigator.push<String>(
      context,
      MaterialPageRoute(
        builder: (_) => LanguageSettingsScreen(language: widget.language),
      ),
    );
    if (result != null) widget.onLanguageChanged(result);
  }

  Future<void> _showPasswordDialog() async {
    final formKey = GlobalKey<FormState>();
    final current = TextEditingController();
    final next = TextEditingController();
    final confirmation = TextEditingController();
    var hideCurrent = true;
    var hideNext = true;
    var hideConfirmation = true;

    final valid = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => StatefulBuilder(
        builder: (context, setDialogState) => AlertDialog(
          title: const Text('تغيير كلمة المرور', textAlign: TextAlign.right),
          content: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 460),
            child: SingleChildScrollView(
              child: Form(
                key: formKey,
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    _passwordField(
                      'كلمة المرور الحالية',
                      current,
                      hideCurrent,
                      () => setDialogState(() => hideCurrent = !hideCurrent),
                    ),
                    _passwordField(
                      'كلمة المرور الجديدة',
                      next,
                      hideNext,
                      () => setDialogState(() => hideNext = !hideNext),
                      validator: (value) => value == null || value.length < 8
                          ? 'يجب ألا تقل كلمة المرور عن 8 أحرف'
                          : null,
                    ),
                    _passwordField(
                      'تأكيد كلمة المرور الجديدة',
                      confirmation,
                      hideConfirmation,
                      () => setDialogState(
                          () => hideConfirmation = !hideConfirmation),
                      validator: (value) => value != next.text
                          ? 'كلمتا المرور غير متطابقتين'
                          : null,
                    ),
                    const SizedBox(height: 8),
                    Container(
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: AppColors.mint,
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: const Text(
                        'لا يتوفر حالياً مسار تغيير كلمة المرور لحساب صاحب المحطة. لن تُرسل هذه البيانات أو تُحفظ.',
                        textAlign: TextAlign.right,
                        style: AppTextStyles.caption,
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(dialogContext, false),
              child: const Text('إغلاق'),
            ),
            FilledButton(
              onPressed: () {
                if (formKey.currentState!.validate()) {
                  Navigator.pop(dialogContext, true);
                }
              },
              style: FilledButton.styleFrom(backgroundColor: AppColors.brand),
              child: const Text('فحص المدخلات'),
            ),
          ],
        ),
      ),
    );

    current.dispose();
    next.dispose();
    confirmation.dispose();
    if (valid == true && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text(
              'لم يتم تغيير كلمة المرور؛ الخدمة غير متاحة لحساب صاحب المحطة حالياً.'),
        ),
      );
    }
  }

  Widget _passwordField(
    String label,
    TextEditingController controller,
    bool obscure,
    VoidCallback onToggle, {
    String? Function(String?)? validator,
  }) =>
      Padding(
        padding: const EdgeInsets.only(bottom: 12),
        child: TextFormField(
          controller: controller,
          obscureText: obscure,
          textDirection: TextDirection.ltr,
          textAlign: TextAlign.left,
          validator: validator ??
              (value) => value == null || value.isEmpty ? 'أدخل $label' : null,
          decoration: InputDecoration(
            labelText: label,
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
            suffixIcon: IconButton(
              tooltip: obscure ? 'إظهار كلمة المرور' : 'إخفاء كلمة المرور',
              onPressed: onToggle,
              icon: Icon(obscure
                  ? Icons.visibility_off_outlined
                  : Icons.visibility_outlined),
            ),
          ),
        ),
      );
}

class _SettingsCard extends StatelessWidget {
  const _SettingsCard({
    required this.title,
    required this.subtitle,
    required this.icon,
    required this.child,
  });
  final String title;
  final String subtitle;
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
                  width: 40,
                  height: 40,
                  decoration: BoxDecoration(
                    color: AppColors.mint,
                    borderRadius: BorderRadius.circular(13),
                  ),
                  child: Icon(icon, color: AppColors.brand, size: 21),
                ),
                const SizedBox(width: 11),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Text(title,
                          textAlign: TextAlign.right, style: AppTextStyles.h3),
                      Text(subtitle,
                          textAlign: TextAlign.right,
                          style: AppTextStyles.caption),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 16),
            child,
          ],
        ),
      );
}

class _PreferenceTile extends StatelessWidget {
  const _PreferenceTile({
    required this.title,
    required this.subtitle,
    required this.value,
    required this.onChanged,
  });
  final String title;
  final String subtitle;
  final bool value;
  final ValueChanged<bool> onChanged;

  @override
  Widget build(BuildContext context) => SwitchListTile(
        contentPadding: EdgeInsets.zero,
        value: value,
        activeColor: AppColors.brand,
        onChanged: onChanged,
        title:
            Text(title, textAlign: TextAlign.right, style: AppTextStyles.label),
        subtitle: Text(subtitle,
            textAlign: TextAlign.right, style: AppTextStyles.caption),
      );
}

class _OverviewRow extends StatelessWidget {
  const _OverviewRow(this.title, this.value, {this.last = false});
  final String title;
  final String value;
  final bool last;

  @override
  Widget build(BuildContext context) => Padding(
        padding: EdgeInsets.only(bottom: last ? 0 : 8),
        child: Row(
          children: [
            Expanded(
              child: Text(value,
                  textAlign: TextAlign.left, style: AppTextStyles.body),
            ),
            const SizedBox(width: 12),
            Text(title,
                textAlign: TextAlign.right, style: AppTextStyles.caption),
          ],
        ),
      );
}

class _SettingsAction extends StatelessWidget {
  const _SettingsAction({
    required this.icon,
    required this.title,
    required this.subtitle,
    required this.onTap,
    this.color = AppColors.brand,
  });
  final IconData icon;
  final String title;
  final String subtitle;
  final VoidCallback onTap;
  final Color color;

  @override
  Widget build(BuildContext context) => InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(14),
        child: Padding(
          padding: const EdgeInsets.symmetric(vertical: 5),
          child: Row(
            children: [
              const Icon(Icons.chevron_left_rounded,
                  color: AppColors.secondary),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Text(title,
                        textAlign: TextAlign.right,
                        style: AppTextStyles.label.copyWith(color: color)),
                    Text(subtitle,
                        textAlign: TextAlign.right,
                        style: AppTextStyles.caption),
                  ],
                ),
              ),
              const SizedBox(width: 12),
              CircleAvatar(
                radius: 19,
                backgroundColor: color.withValues(alpha: .09),
                child: Icon(icon, size: 19, color: color),
              ),
            ],
          ),
        ),
      );
}

String _display(String? value) =>
    value?.trim().isNotEmpty == true ? value!.trim() : '—';
