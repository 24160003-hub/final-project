import 'package:flutter/material.dart';

import '../../../../core/theme/app_text_styles.dart';
import '../../widgets/owner_widgets.dart';
import '../../services/station_owner_api_service.dart';
import '../profile/notification_settings_screen.dart';

class NotificationsScreen extends StatelessWidget {
  const NotificationsScreen({
    super.key,
    this.store,
    required this.preferences,
    required this.onPreferencesChanged,
    required this.onBackToDashboard,
  });

  final StationOwnerApiService? store;
  final NotificationPreferences preferences;
  final ValueChanged<NotificationPreferences> onPreferencesChanged;
  final VoidCallback onBackToDashboard;

  StationOwnerApiService get _store => store ?? StationOwnerApiService.instance;

  @override
  Widget build(BuildContext context) => AnimatedBuilder(
      animation: _store,
      builder: (context, _) => Scaffold(
            appBar: AppBar(
              automaticallyImplyLeading: false,
              centerTitle: true,
              title: Text(_store.unreadCount > 0
                  ? 'الإشعارات (${_store.unreadCount})'
                  : 'الإشعارات'),
              actions: [
                OwnerBackAction(onPressed: () => Navigator.pop(context))
              ],
            ),
            body: ListView(
              padding: const EdgeInsets.fromLTRB(24, 16, 24, 24),
              children: [
                const Text('الإشعارات',
                    textAlign: TextAlign.right, style: AppTextStyles.h1),
                const SizedBox(height: 12),
                if (_store.notifications.isEmpty)
                  const OwnerCard(
                      child: Text('لا توجد إشعارات حالياً.',
                          textAlign: TextAlign.right,
                          style: AppTextStyles.body)),
                for (final item in _store.notifications) ...[
                  OwnerCard(
                    padding: const EdgeInsets.all(16),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Text('${item['notification_title'] ?? 'إشعار'}',
                            textAlign: TextAlign.right,
                            style: AppTextStyles.bodyMedium),
                        const SizedBox(height: 6),
                        Text('${item['content'] ?? ''}',
                            textAlign: TextAlign.right,
                            style: AppTextStyles.body),
                        const SizedBox(height: 8),
                        Text('${item['notification_time'] ?? ''}',
                            textAlign: TextAlign.right,
                            style: AppTextStyles.caption),
                        if (item['is_read'] != true)
                          Align(
                              alignment: Alignment.centerRight,
                              child: TextButton(
                                  onPressed: () async {
                                    try {
                                      await _store.markNotificationRead(
                                          int.parse(
                                              '${item['notification_id']}'));
                                    } on StationOwnerApiException catch (error) {
                                      if (context.mounted)
                                        ScaffoldMessenger.of(context)
                                            .showSnackBar(SnackBar(
                                                content: Text(error.message)));
                                    }
                                  },
                                  child: const Text('تعليم كمقروء'))),
                      ],
                    ),
                  ),
                  const SizedBox(height: 12),
                ],
                if (_store.unreadCount > 0)
                  OwnerButton(
                      label: 'تعليم الكل كمقروء',
                      outlined: true,
                      onPressed: () async {
                        try {
                          await _store.markAllNotificationsRead();
                        } on StationOwnerApiException catch (error) {
                          if (context.mounted)
                            ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(content: Text(error.message)));
                        }
                      }),
                const SizedBox(height: 10),
                OwnerButton(
                  label: 'إعدادات الإشعارات',
                  outlined: true,
                  onPressed: () async {
                    final result =
                        await Navigator.push<NotificationPreferences>(
                      context,
                      MaterialPageRoute(
                        builder: (_) => NotificationSettingsScreen(
                          initialPreferences: preferences,
                        ),
                      ),
                    );
                    if (result != null) onPreferencesChanged(result);
                  },
                ),
              ],
            ),
            bottomNavigationBar: OwnerStickyAction(
              child: OwnerButton(
                label: 'العودة إلى لوحة التحكم',
                onPressed: onBackToDashboard,
              ),
            ),
          ));
}
