import 'package:flutter/material.dart';

import '../../core/api/api_client.dart';
import '../../core/theme/app_colors.dart';
import '../../core/theme/app_text_styles.dart';
import '../../core/widgets/app_shared_components.dart';
import '../customer/services/customer_local_store.dart';
import 'dealer_chat_service.dart';
import 'dealer_widgets.dart';

class DealerConversationsScreen extends StatefulWidget {
  const DealerConversationsScreen({
    super.key,
    required this.onOpen,
  });

  final ValueChanged<CustomerConversation> onOpen;

  @override
  State<DealerConversationsScreen> createState() =>
      _DealerConversationsScreenState();
}

class _DealerConversationsScreenState extends State<DealerConversationsScreen> {
  final _service = DealerChatService();
  String _query = '';
  List<CustomerConversation> _conversations = [];
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _refresh();
  }

  Future<void> _refresh() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      _conversations = await _service.list();
    } catch (error) {
      _error = error is ApiException
          ? error.message
          : 'تعذر تحميل المحادثات. تحقق من الاتصال وحاول مجددًا.';
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_loading && _conversations.isEmpty) {
      return const Center(
        child: CircularProgressIndicator(color: AppColors.brand),
      );
    }
    if (_error != null && _conversations.isEmpty) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(_error!, textAlign: TextAlign.center),
              const SizedBox(height: 12),
              OutlinedButton.icon(
                onPressed: _loading ? null : _refresh,
                icon: const Icon(Icons.refresh),
                label: const Text('إعادة المحاولة'),
              ),
            ],
          ),
        ),
      );
    }
    final conversations = _conversations
        .where((item) => '${item.customerName} ${item.lastMessage}'
            .toLowerCase()
            .contains(_query.toLowerCase()))
        .toList();
    return RefreshIndicator(
      onRefresh: _refresh,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(24, 16, 24, 24),
        children: [
          Align(
            alignment: AlignmentDirectional.centerStart,
            child: TextButton.icon(
              onPressed: _loading ? null : _refresh,
              icon: const Icon(Icons.refresh),
              label: const Text('تحديث المحادثات'),
            ),
          ),
          if (_error != null)
            Padding(
              padding: const EdgeInsets.only(bottom: 8),
              child: Text(
                _error!,
                textAlign: TextAlign.right,
                style: const TextStyle(color: AppColors.error),
              ),
            ),
          dealerSearchField(
            hint: 'ابحث باسم العميل أو محتوى الرسالة',
            onChanged: (value) => setState(() => _query = value.trim()),
          ),
          const SizedBox(height: 14),
          Text('محادثات العملاء (${_conversations.length})',
              textAlign: TextAlign.right, style: AppTextStyles.label),
          const SizedBox(height: 10),
          if (conversations.isEmpty)
            DealerEmptyCard(
              title: _query.isEmpty
                  ? 'لا توجد محادثات بعد'
                  : 'لا توجد نتائج مطابقة',
              description: _query.isEmpty
                  ? 'ستظهر هنا المحادثات المحفوظة في النظام.'
                  : 'جرّب البحث باسم عميل أو رسالة أخرى.',
            ),
          for (final conversation in conversations)
            Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: AppCard(
                child: ListTile(
                  contentPadding: EdgeInsets.zero,
                  leading: const CircleAvatar(
                    backgroundColor: AppColors.mint,
                    child: Icon(Icons.person_outline, color: AppColors.brand),
                  ),
                  title: Text(
                    conversation.customerName.isEmpty
                        ? 'عميل'
                        : conversation.customerName,
                    textAlign: TextAlign.right,
                    style: AppTextStyles.bodyMedium,
                  ),
                  subtitle: Text(
                    conversation.lastMessage.isEmpty
                        ? 'لا توجد رسائل بعد'
                        : conversation.lastMessage,
                    textAlign: TextAlign.right,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: AppTextStyles.caption,
                  ),
                  trailing: Directionality(
                    textDirection: TextDirection.ltr,
                    child: Text(conversation.updatedAt,
                        style: AppTextStyles.caption),
                  ),
                  onTap: () => widget.onOpen(conversation),
                ),
              ),
            ),
        ],
      ),
    );
  }
}

class DealerChatRoomScreen extends StatefulWidget {
  const DealerChatRoomScreen({
    super.key,
    required this.conversation,
  });

  final CustomerConversation conversation;

  @override
  State<DealerChatRoomScreen> createState() => _DealerChatRoomScreenState();
}

class _DealerChatRoomScreenState extends State<DealerChatRoomScreen> {
  final _service = DealerChatService();
  final _controller = TextEditingController();
  final _scrollController = ScrollController();
  List<DealerChatMessage> _messages = [];
  String _customerName = '';
  int? _currentUserId;
  bool _loading = true;
  bool _sending = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _customerName = widget.conversation.customerName;
    _loadMessages();
  }

  @override
  void dispose() {
    _controller.dispose();
    _scrollController.dispose();
    super.dispose();
  }

  Future<void> _loadMessages() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      _currentUserId ??= await _service.currentUserId();
      final thread = await _service.messages(widget.conversation.id);
      _messages = thread.messages;
      _customerName = thread.conversation.customerName;
      if (_messages.isNotEmpty) {
        WidgetsBinding.instance.addPostFrameCallback((_) {
          if (_scrollController.hasClients) {
            _scrollController
                .jumpTo(_scrollController.position.maxScrollExtent);
          }
        });
      }
    } catch (error) {
      _error =
          error is ApiException ? error.message : 'تعذر تحميل رسائل المحادثة.';
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _send() async {
    final text = _controller.text.trim();
    if (text.isEmpty || _sending) return;
    setState(() {
      _sending = true;
      _error = null;
    });
    try {
      final message = await _service.send(widget.conversation.id, text);
      _controller.clear();
      setState(() => _messages = [..._messages, message]);
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (_scrollController.hasClients) {
          _scrollController.animateTo(
            _scrollController.position.maxScrollExtent,
            duration: const Duration(milliseconds: 180),
            curve: Curves.easeOut,
          );
        }
      });
    } catch (error) {
      setState(() => _error = error is ApiException
          ? error.message
          : 'تعذر إرسال الرسالة. تحقق من الاتصال وحاول مجددًا.');
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(
          title: Text(_customerName.isEmpty ? 'محادثة العميل' : _customerName),
        ),
        body: Column(
          children: [
            Expanded(
              child: _loading && _messages.isEmpty
                  ? const Center(
                      child: CircularProgressIndicator(color: AppColors.brand),
                    )
                  : _error != null && _messages.isEmpty
                      ? Center(
                          child: Padding(
                            padding: const EdgeInsets.all(24),
                            child: Column(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Text(_error!, textAlign: TextAlign.center),
                                const SizedBox(height: 12),
                                OutlinedButton.icon(
                                  onPressed: _loading ? null : _loadMessages,
                                  icon: const Icon(Icons.refresh),
                                  label: const Text('إعادة المحاولة'),
                                ),
                              ],
                            ),
                          ),
                        )
                      : _messages.isEmpty
                          ? const Center(
                              child: Text('لا توجد رسائل في هذه المحادثة بعد.',
                                  textAlign: TextAlign.center,
                                  style: AppTextStyles.body),
                            )
                          : ListView.builder(
                              controller: _scrollController,
                              padding: const EdgeInsets.all(16),
                              itemCount: _messages.length,
                              itemBuilder: (context, index) =>
                                  _messageBubble(_messages[index]),
                            ),
            ),
            if (_error != null && _messages.isNotEmpty)
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 12),
                child: Text(_error!,
                    textAlign: TextAlign.center,
                    style: const TextStyle(color: AppColors.error)),
              ),
            SafeArea(
              top: false,
              child: Padding(
                padding: const EdgeInsets.all(12),
                child: Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: _controller,
                        minLines: 1,
                        maxLines: 4,
                        textInputAction: TextInputAction.send,
                        onSubmitted: (_) => _send(),
                        decoration: const InputDecoration(
                          hintText: 'اكتب ردك',
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    IconButton.filled(
                      onPressed: _sending ? null : _send,
                      tooltip: 'إرسال الرسالة',
                      icon: _sending
                          ? const SizedBox(
                              width: 18,
                              height: 18,
                              child: CircularProgressIndicator(strokeWidth: 2),
                            )
                          : const Icon(Icons.send),
                    ),
                  ],
                ),
              ),
            ),
          ],
        ),
      );

  Widget _messageBubble(DealerChatMessage message) {
    final outgoing = message.senderId != null
        ? message.senderId == _currentUserId
        : message.fromDealer;
    final incoming = !outgoing;
    final alignment = incoming
        ? AlignmentDirectional.centerStart
        : outgoing
            ? AlignmentDirectional.centerEnd
            : AlignmentDirectional.center;
    final color = outgoing ? AppColors.brand : AppColors.white;
    final textColor = outgoing ? AppColors.white : AppColors.secondary;
    return Align(
      alignment: alignment,
      child: Container(
        margin: const EdgeInsets.only(bottom: 10),
        padding: const EdgeInsets.all(12),
        constraints: const BoxConstraints(maxWidth: 300),
        decoration: BoxDecoration(
          color: color,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(
            color: outgoing ? AppColors.brand : AppColors.border,
          ),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            if (!incoming && !outgoing)
              const Text('رسالة سابقة',
                  textAlign: TextAlign.right, style: AppTextStyles.caption),
            Text(message.content,
                textAlign: TextAlign.right,
                style: AppTextStyles.body.copyWith(color: textColor)),
            Directionality(
              textDirection: TextDirection.ltr,
              child: Text(message.sentAt,
                  textAlign: TextAlign.left,
                  style: AppTextStyles.caption.copyWith(
                    color: outgoing
                        ? AppColors.white.withOpacity(.8)
                        : AppColors.secondary,
                  )),
            ),
          ],
        ),
      ),
    );
  }
}
