import '../../../core/services/api_client.dart';
import '../../../core/models/business_document.dart';

class ProviderRegistrationService {
  ProviderRegistrationService._();
  static final instance = ProviderRegistrationService._();
  final _api = ApiClient.instance;

  Future<void> register({
    required Map<String, String> values,
    required String subtype,
    required double latitude,
    required double longitude,
    required String imagePath,
    required Map<String, BusinessDocument> documents,
  }) async {
    final files = <String, String>{'store_image': imagePath};
    for (final entry in documents.entries) {
      files['documents[${entry.key}]'] = entry.value.path;
    }
    final result = await _api.postMultipart('service-providers', fields: {
      'name': values['name']!,
      'email': values['email']!,
      'phone': values['phone']!,
      'password': values['password']!,
      'business_name': values['business']!,
      'city': values['city']!,
      'address': values['address']!,
      'commercial_registration_number': values['registration']!,
      'category': values['category']!,
      'provider_subtype': subtype == 'صاحب ورشة' ? 'workshop_owner' : 'spare_parts_provider',
      'latitude': '$latitude',
      'longitude': '$longitude',
    }, files: files);
    if (result['data'] is! Map || (result['data'] as Map)['verification_status'] != 'pending') {
      throw const ApiException(statusCode: 500, code: 'invalid_registration_response', message: 'استجابة تسجيل الحساب غير مكتملة.');
    }
  }

  Future<void> resendVerification(String email) async {
    await _api.post('service-providers/email/resend', authenticated: false, body: {'email': email.trim()});
  }
}
