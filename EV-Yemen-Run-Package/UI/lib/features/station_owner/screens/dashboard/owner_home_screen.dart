import 'dart:async';

import 'package:flutter/material.dart';
import '../../../../core/services/currency_display.dart';

import '../../../../core/services/active_role_session.dart';
import '../../../../core/widgets/logout_confirmation_dialog.dart';
import '../../../../core/theme/app_colors.dart';
import '../../../../core/widgets/app_shared_components.dart';
import '../../../account_selection/account_type_selection_screen.dart';
import '../../models/owner_notification_settings.dart';
import '../../models/owner_station.dart';
import '../../services/station_owner_api_service.dart';
import '../../widgets/owner_widgets.dart';
import '../notifications/notifications_screen.dart';
import '../profile/notification_settings_screen.dart';
import '../profile/profile_screen.dart';
import '../profile/settings_screen.dart';
import '../reviews/reviews_screen.dart';
import '../stations/station_form_screen.dart';
import '../stations/stations_screen.dart';
import 'dashboard_screen.dart';

class OwnerHome extends StatefulWidget {
  const OwnerHome({super.key, this.initialTab = 0, this.store});

  final int initialTab;
  final StationOwnerApiService? store;

  @override
  State<OwnerHome> createState() => _OwnerHomeState();
}

class _OwnerHomeState extends State<OwnerHome> {
  late final StationOwnerApiService store =
      widget.store ?? StationOwnerApiService.instance;
  late int tab;

  @override
  void initState() {
    super.initState();
    tab = widget.initialTab.clamp(0, 3);
    store.addListener(_onStoreChanged);
  }

  @override
  void dispose() {
    store.removeListener(_onStoreChanged);
    super.dispose();
  }

  void _onStoreChanged() {
    if (mounted) setState(() {});
  }

  void selectTab(int value) => setState(() => tab = value);

  @override
  Widget build(BuildContext context) {
    const titles = ['لوحة التحكم', 'محطاتي', 'التقييمات', 'حسابي'];
    final pages = [
      DashboardScreen(store: store, onAdd: () => _openForm()),
      StationsScreen(store: store, onAdd: () => _openForm()),
      ReviewsScreen(store: store),
      ProfileScreen(
        profile: store.currentAccount?.profile,
        onOpenSettings: _openSettings,
        onLogout: _openLogout,
      ),
    ];

    return AnimatedBuilder(
      animation: CurrencyDisplay.instance,
      builder: (context, _) => Scaffold(
      appBar: AppBar(
        centerTitle: true,
        title: Text(titles[tab]),
        actions: [
          const CurrencyMenuButton(),
          if (tab < 3)
            IconButton(
              tooltip: store.unreadCount > 0
                  ? 'الإشعارات (${store.unreadCount})'
                  : 'الإشعارات',
              onPressed: _openNotifications,
              icon: Stack(
                clipBehavior: Clip.none,
                children: [
                  const Icon(Icons.notifications_none),
                  if (store.unreadCount > 0)
                    Positioned(
                      right: -8,
                      top: -6,
                      child: Container(
                        constraints:
                            const BoxConstraints(minWidth: 18, minHeight: 18),
                        padding: const EdgeInsets.symmetric(horizontal: 4),
                        alignment: Alignment.center,
                        decoration: const BoxDecoration(
                          color: AppColors.error,
                          borderRadius: BorderRadius.all(Radius.circular(10)),
                        ),
                        child: Text(
                          store.unreadCount > 99
                              ? '99+'
                              : '${store.unreadCount}',
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 10,
                            fontWeight: FontWeight.w700,
                            height: 1,
                          ),
                        ),
                      ),
                    ),
                ],
              ),
            ),
        ],
      ),
      body: IndexedStack(index: tab, children: pages),
      bottomNavigationBar:
          UnifiedBottomNavBar(index: tab, onTap: selectTab, items: const [
        UnifiedNavItem('لوحة التحكم', Icons.home_outlined),
        UnifiedNavItem('محطاتي', Icons.bolt_outlined),
        UnifiedNavItem('التقييمات', Icons.chat_bubble_outline_rounded),
        UnifiedNavItem('حسابي', Icons.person_outline),
      ]),
    ));
  }

  Future<void> _openForm({OwnerStation? station}) async {
    final result = await Navigator.push<StationFormResult>(
      context,
      MaterialPageRoute(
        builder: (_) =>
            StationFormScreen(edit: station != null, station: station),
      ),
    );
    if (result != null) {
      await store.saveStation(result.station, documents: result.documents);
    }
  }

  void _openNotifications() {
    unawaited(_refreshNotificationsSilently());
    Navigator.push<void>(
      context,
      MaterialPageRoute(
        builder: (_) => NotificationsScreen(
          store: store,
          preferences: _notificationPreferences,
          onPreferencesChanged: _savePreferences,
          onBackToDashboard: () {
            Navigator.pop(context);
            selectTab(0);
          },
        ),
      ),
    );
  }

  Future<void> _refreshNotificationsSilently() async {
    try {
      await store.refreshNotifications();
    } catch (_) {
      // Preserve cached notifications if the refresh is temporarily offline.
    }
  }

  NotificationPreferences get _notificationPreferences =>
      NotificationPreferences(
        reviews: store.notificationSettings.reviews,
        station: store.notificationSettings.station,
        account: store.notificationSettings.account,
      );

  void _savePreferences(NotificationPreferences value) =>
      store.saveNotificationSettings(OwnerNotificationSettings(
        reviews: value.reviews,
        station: value.station,
        account: value.account,
      ));

  Future<void> _saveSettingsPreferences(NotificationPreferences value) =>
      store.saveNotificationSettings(OwnerNotificationSettings(
        reviews: value.reviews,
        station: value.station,
        account: value.account,
      ));

  void _openSettings() => Navigator.push<void>(
        context,
        MaterialPageRoute(
          builder: (_) => SettingsScreen(
            preferences: _notificationPreferences,
            onPreferencesChanged: _saveSettingsPreferences,
            language: store.language,
            onLanguageChanged: store.saveLanguage,
            onLogout: _openLogout,
          ),
        ),
      );

  void _openLogout() => _confirmLogout();

  Future<void> _confirmLogout() async {
    final confirm = await showLogoutConfirmationDialog(context);
    if (!confirm || !mounted) return;
    await store.logout();
    await ActiveRoleSessionStore.instance.clear();
    if (!mounted) return;
    Navigator.pushAndRemoveUntil(
      context,
      MaterialPageRoute(builder: (_) => const AccountTypeSelectionScreen()),
      (route) => false,
    );
  }
}
