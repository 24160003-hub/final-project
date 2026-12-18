import 'package:ev_yemen/core/services/active_role_session.dart';
import 'package:ev_yemen/core/services/authenticated_session_cleanup.dart';
import 'package:ev_yemen/features/car_dealer/dealer_local_store.dart';
import 'package:ev_yemen/features/service_provider/provider_local_store.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  test('clears role and runtime caches but preserves saved account data',
      () async {
    SharedPreferences.setMockInitialValues({
      'ev_yemen.active_role_session.v1':
          '{"active_role":"workshopOwner","is_authenticated":true}',
      'ev_yemen.provider.workshop.profile': '{"name":"Saved provider"}',
      'ev_yemen.dealer.profile.v1': '{"name":"Saved dealer"}',
    });
    await ActiveRoleSessionStore.instance.save(
      ActiveUserRole.workshopOwner,
      authenticated: true,
    );
    ProviderLocalStore.instance.profile = {'name': 'Old in-memory provider'};
    DealerLocalStore.instance.profile = {'name': 'Old in-memory dealer'};

    await AuthenticatedSessionCleanup.clear();

    expect(await ActiveRoleSessionStore.instance.load(), isNull);
    expect(ProviderLocalStore.instance.profile, isEmpty);
    expect(DealerLocalStore.instance.profile, isEmpty);
    final preferences = await SharedPreferences.getInstance();
    expect(preferences.getString('ev_yemen.provider.workshop.profile'),
        '{"name":"Saved provider"}');
    expect(preferences.getString('ev_yemen.dealer.profile.v1'),
        '{"name":"Saved dealer"}');
  });
}
