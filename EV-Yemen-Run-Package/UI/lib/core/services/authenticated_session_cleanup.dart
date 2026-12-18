import 'package:flutter/material.dart';

import '../../features/account_selection/account_type_selection_screen.dart';
import '../../features/car_dealer/dealer_local_store.dart';
import '../../features/car_dealer/dealer_auth_service.dart';
import '../../features/service_provider/provider_local_store.dart';
import '../../features/station_owner/services/station_owner_local_store.dart';
import 'active_role_session.dart';
import 'provider_auth_service.dart';

/// Clears credentials and in-memory state while keeping saved account data.
class AuthenticatedSessionCleanup {
  AuthenticatedSessionCleanup._();

  static Future<void> clear() async {
    final active = await ActiveRoleSessionStore.instance.load();

    // Revoke any provider token left from an earlier role/session. This is
    // harmless for other roles and prevents a stale bearer token from leaking
    // into a later provider login.
    try {
      await ProviderAuthService.instance.logout();
    } catch (_) {
      // Local credentials and role state must still be cleared offline.
    }

    try {
      await DealerAuthService.instance.logout();
    } catch (_) {
      // The dealer token is removed locally even when the server is offline.
    }

    try {
      ProviderLocalStore.instance.clearRuntimeSession();
      DealerLocalStore.instance.clearRuntimeSession();
      switch (active?.role) {
        case ActiveUserRole.stationOwner:
          await StationOwnerLocalStore.instance.logout();
        case ActiveUserRole.workshopOwner:
        case ActiveUserRole.sparePartsProvider:
        case ActiveUserRole.serviceProvider:
        case ActiveUserRole.carDealer:
        case ActiveUserRole.customer:
        case null:
          break;
      }
    } finally {
      // Never leave an authenticated role selected if a store cleanup fails.
      await ActiveRoleSessionStore.instance.clear();
    }
  }

  static void returnToAccountSelection(BuildContext context) {
    Navigator.of(context, rootNavigator: true).pushAndRemoveUntil(
      MaterialPageRoute<void>(
        builder: (_) => const AccountTypeSelectionScreen(),
      ),
      (_) => false,
    );
  }
}
