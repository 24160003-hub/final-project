import 'package:ev_yemen/core/api/api_client.dart' as dealer;
import 'package:ev_yemen/core/config/api_config.dart';
import 'package:ev_yemen/core/services/api_client.dart' as provider;
import 'package:ev_yemen/features/customer/services/customer_api_client.dart';
import 'package:ev_yemen/features/station_owner/services/station_owner_api_client.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

const _apiBaseUrlOverride = String.fromEnvironment('API_BASE_URL');

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  test('uses a per-device API root and derives each actor path from it',
      () async {
    if (_apiBaseUrlOverride.isEmpty) {
      debugDefaultTargetPlatformOverride = TargetPlatform.windows;
      addTearDown(() => debugDefaultTargetPlatformOverride = null);
      expect(ApiConfig.apiBaseUrl, 'http://127.0.0.1:8021/api');
    } else {
      expect(ApiConfig.apiBaseUrl, 'http://198.51.100.25:9821/api');
    }

    expect(CustomerApiClient.baseUrl, '${ApiConfig.apiBaseUrl}/customer/v1');
    expect(
      StationOwnerApiClient.baseUrl,
      '${ApiConfig.apiBaseUrl}/station-owner/v1',
    );
    expect(provider.ApiClient.baseUrl, ApiConfig.apiBaseUrl);

    Uri? requestedUri;
    final carDealerApi = dealer.ApiClient(
      client: MockClient((request) async {
        requestedUri = request.url;
        return http.Response('{"ok":true}', 200);
      }),
    );
    await carDealerApi.get('connection-check');
    expect(requestedUri, Uri.parse('${ApiConfig.apiBaseUrl}/connection-check'));
  });
}
