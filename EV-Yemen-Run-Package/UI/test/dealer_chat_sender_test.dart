import 'package:flutter_test/flutter_test.dart';
import 'package:ev_yemen/features/car_dealer/dealer_chat_service.dart';

void main() {
  test('dealer chat messages retain API sender identity', () {
    final message = DealerChatMessage.fromJson({
      'id': 12,
      'content': 'Hello',
      'date_time': '2026-12-15T12:00:00Z',
      'sender_type': 'customer',
      'sender_id': 44,
    });

    expect(message.senderId, 44);
    expect(message.fromCustomer, isTrue);
  });
}
