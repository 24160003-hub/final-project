import 'package:flutter/material.dart';

import '../../../../core/theme/app_colors.dart';
import '../../../../core/theme/app_text_styles.dart';
import '../../widgets/owner_widgets.dart';

class NotificationPreferences {
  const NotificationPreferences({
    this.reviews = true,
    this.station = true,
    this.account = true,
  });

  final bool reviews;
  final bool station;
  final bool account;

  NotificationPreferences copyWith(
          {bool? reviews, bool? station, bool? account}) =>
      NotificationPreferences(
        reviews: reviews ?? this.reviews,
        station: station ?? this.station,
        account: account ?? this.account,
      );
}

class NotificationSettingsScreen extends StatefulWidget {
  const NotificationSettingsScreen({
    super.key,
    required this.initialPreferences,
  });

  final NotificationPreferences initialPreferences;

  @override
  State<NotificationSettingsScreen> createState() =>
      _NotificationSettingsScreenState();
}

class _NotificationSettingsScreenState
    extends State<NotificationSettingsScreen> {
  late NotificationPreferences preferences;

  @override
  void initState() {
    super.initState();
    preferences = widget.initialPreferences;
  }

  @override
  Widget build(BuildContext context) {
    final allOff =
        !preferences.reviews && !preferences.station && !preferences.account;
    return Scaffold(
      appBar: AppBar(
        automaticallyImplyLeading: false,
        centerTitle: true,
        title: const Text('إعدادات الإشعارات'),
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
                  const Text('إعدادات الإشعارات',
                      textAlign: TextAlign.right, style: AppTextStyles.h1),
                  const SizedBox(height: 5),
                  Text(
                    allOff
                        ? 'جميع التنبيهات متوقفة. فعّل ما ترغب بمتابعته.'
                        : 'تحكم في التنبيهات التي تصلك عن حسابك ومحطاتك.',
                    textAlign: TextAlign.right,
                    style: AppTextStyles.caption,
                  ),
                  const SizedBox(height: 18),
                  Container(
                    padding: const EdgeInsets.all(18),
                    decoration: BoxDecoration(
                      color: AppColors.white,
                      borderRadius: BorderRadius.circular(20),
                      border: Border.all(color: AppColors.border),
                    ),
                    child: Column(
                      children: [
                        _PreferenceTile(
                          icon: Icons.star_border,
                          title: 'إشعارات التقييمات الجديدة',
                          subtitle: 'عند وصول تقييم جديد لأحد فروعك.',
                          value: preferences.reviews,
                          onChanged: (value) => setState(() => preferences =
                              preferences.copyWith(reviews: value)),
                        ),
                        const Divider(height: 14, color: AppColors.border),
                        _PreferenceTile(
                          icon: Icons.ev_station,
                          title: 'تنبيهات حالة المحطة',
                          subtitle: 'عند تغيّر حالة مراجعة المحطة.',
                          value: preferences.station,
                          onChanged: (value) => setState(() => preferences =
                              preferences.copyWith(station: value)),
                        ),
                        const Divider(height: 14, color: AppColors.border),
                        _PreferenceTile(
                          icon: Icons.manage_accounts_outlined,
                          title: 'تحديثات الحساب والوثائق',
                          subtitle: 'متابعة حالة الحساب ومستندات التحقق.',
                          value: preferences.account,
                          onChanged: (value) => setState(() => preferences =
                              preferences.copyWith(account: value)),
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
      bottomNavigationBar: OwnerStickyAction(
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 680),
            child: SizedBox(
              width: double.infinity,
              child: OwnerButton(
                label: 'حفظ الإعدادات',
                onPressed: () => Navigator.pop(context, preferences),
              ),
            ),
          ),
        ),
      ),
    );
  }
}

class _PreferenceTile extends StatelessWidget {
  const _PreferenceTile({
    required this.icon,
    required this.title,
    required this.subtitle,
    required this.value,
    required this.onChanged,
  });
  final IconData icon;
  final String title;
  final String subtitle;
  final bool value;
  final ValueChanged<bool> onChanged;

  @override
  Widget build(BuildContext context) => Row(
        children: [
          Switch.adaptive(
            value: value,
            activeColor: AppColors.brand,
            onChanged: onChanged,
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: Text(title,
                          textAlign: TextAlign.right,
                          style: AppTextStyles.label),
                    ),
                    const SizedBox(width: 9),
                    CircleAvatar(
                      radius: 17,
                      backgroundColor: AppColors.mint,
                      child: Icon(icon, size: 17, color: AppColors.brand),
                    ),
                  ],
                ),
                Text(subtitle,
                    textAlign: TextAlign.right, style: AppTextStyles.caption),
              ],
            ),
          ),
        ],
      );
}
