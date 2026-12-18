import '../../core/api/api_client.dart';
import '../customer/services/customer_local_store.dart';
import 'dealer_auth_service.dart';

class DealerChatMessage {
  const DealerChatMessage({
    required this.id,
    required this.content,
    required this.sentAt,
    required this.senderType,
    this.senderId,
  });

  final String id;
  final String content;
  final String sentAt;
  final String senderType;
  final int? senderId;

  bool get fromCustomer => senderType == 'customer';
  bool get fromDealer => senderType == 'car_dealer';

  factory DealerChatMessage.fromJson(Map<String, dynamic> data) =>
      DealerChatMessage(
        id: '${data['id'] ?? ''}',
        content: '${data['content'] ?? ''}',
        sentAt: _formatDate('${data['date_time'] ?? ''}'),
        senderType: '${data['sender_type'] ?? 'unknown'}',
        senderId: int.tryParse('${data['sender_id'] ?? ''}'),
      );
}

class DealerChatThread {
  const DealerChatThread({required this.conversation, required this.messages});

  final CustomerConversation conversation;
  final List<DealerChatMessage> messages;
}

class DealerChatService {
  DealerChatService({ApiClient? api, DealerAuthService? auth})
      : _api = api ?? ApiClient(),
        _auth = auth ?? DealerAuthService.instance;

  final ApiClient _api;
  final DealerAuthService _auth;

  Future<int?> currentUserId() async {
    final user = await _auth.currentUser();
    final id = user?['id'] ?? user?['user_id'];
    return id is num ? id.toInt() : int.tryParse(id?.toString() ?? '');
  }

  Future<List<CustomerConversation>> list() async {
    final response = await _api.get(
      'auth/car-dealer/chats',
      bearerToken: await _token(),
    );
    final data = response['data'];
    if (data is! List) {
      throw const ApiException(
        code: 'invalid_response',
        message: 'تعذر قراءة المحادثات من الخادم.',
      );
    }
    return data
        .whereType<Map>()
        .map((row) => _conversation(Map<String, dynamic>.from(row)))
        .toList();
  }

  Future<DealerChatThread> messages(String roomId) async {
    final response = await _api.get(
      'auth/car-dealer/chats/$roomId',
      bearerToken: await _token(),
    );
    final data = response['data'];
    if (data is! Map) {
      throw const ApiException(
        code: 'invalid_response',
        message: 'تعذر قراءة الرسائل من الخادم.',
      );
    }
    final payload = Map<String, dynamic>.from(data);
    final rows =
        payload['messages'] is List ? payload['messages'] as List : const [];
    final messages = rows
        .whereType<Map>()
        .map((item) => DealerChatMessage.fromJson(
              Map<String, dynamic>.from(item),
            ))
        .toList();
    final customer = payload['customer'] is Map
        ? Map<String, dynamic>.from(payload['customer'] as Map)
        : const <String, dynamic>{};
    final latest = messages.isEmpty ? null : messages.last;
    return DealerChatThread(
      conversation: CustomerConversation(
        id: '${payload['id'] ?? roomId}',
        dealerName: '',
        carName: '',
        lastMessage: latest?.content ?? '',
        updatedAt: latest?.sentAt ?? '',
        customerName: '${customer['name'] ?? 'عميل'}',
        customerEmail: '${customer['email'] ?? ''}',
      ),
      messages: messages,
    );
  }

  Future<DealerChatMessage> send(String roomId, String content) async {
    final response = await _api.post(
      'auth/car-dealer/chats/$roomId/messages',
      body: {'content': content.trim()},
      bearerToken: await _token(),
    );
    final data = response['data'];
    if (data is! Map) {
      throw const ApiException(
        code: 'invalid_response',
        message: 'لم يؤكد الخادم إرسال الرسالة.',
      );
    }
    return DealerChatMessage.fromJson(Map<String, dynamic>.from(data));
  }

  Future<String> _token() async {
    final token = await _auth.readToken();
    if (token == null || token.isEmpty) {
      throw const ApiException(
        code: 'unauthenticated',
        message: 'انتهت الجلسة، سجّل الدخول مجددًا.',
      );
    }
    return token;
  }

  CustomerConversation _conversation(Map<String, dynamic> data) {
    final customer = data['customer'] is Map
        ? Map<String, dynamic>.from(data['customer'] as Map)
        : const <String, dynamic>{};
    return CustomerConversation(
      id: '${data['id'] ?? ''}',
      dealerName: '',
      carName: '',
      lastMessage: '${data['last_message'] ?? ''}',
      updatedAt: _formatDate('${data['updated_at'] ?? ''}'),
      customerName: '${customer['name'] ?? 'عميل'}',
      customerEmail: '${customer['email'] ?? ''}',
    );
  }
}

String _formatDate(String value) {
  final parsed = DateTime.tryParse(value)?.toLocal();
  if (parsed == null) return value;
  final date = '${parsed.day.toString().padLeft(2, '0')}/'
      '${parsed.month.toString().padLeft(2, '0')}/${parsed.year}';
  if (parsed.hour == 0 && parsed.minute == 0) return date;
  return '$date ${parsed.hour.toString().padLeft(2, '0')}:'
      '${parsed.minute.toString().padLeft(2, '0')}';
}
