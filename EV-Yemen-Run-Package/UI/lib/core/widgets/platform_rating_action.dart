import 'package:flutter/material.dart';

import '../theme/app_colors.dart';
import '../theme/app_text_styles.dart';

class PlatformRatingAction extends StatelessWidget {
  const PlatformRatingAction({super.key, required this.onPressed});
  final VoidCallback onPressed;
  @override
  Widget build(BuildContext context) => Directionality(
        textDirection: TextDirection.rtl,
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
          child: Align(
            alignment: Alignment.centerRight,
            child: SizedBox(
              height: 42,
              child: FilledButton.icon(
                onPressed: onPressed,
                icon: const Icon(Icons.rate_review_outlined, size: 18),
                label: const Text('تقييم منصة EV Yemen'),
                style: FilledButton.styleFrom(
                  backgroundColor: AppColors.brand,
                  foregroundColor: AppColors.white,
                  minimumSize: const Size(0, 42),
                  padding: const EdgeInsets.symmetric(horizontal: 16),
                  shape: const StadiumBorder(),
                  textStyle: AppTextStyles.button,
                ),
              ),
            ),
          ),
        ),
      );
}

Future<void> showPlatformRatingDialog(BuildContext context,
        Future<bool> Function(int stars, String comment) onSubmit) =>
    showDialog<void>(
        context: context,
        builder: (_) => _PlatformRatingDialog(onSubmit: onSubmit));

class _PlatformRatingDialog extends StatefulWidget {
  const _PlatformRatingDialog({required this.onSubmit});
  final Future<bool> Function(int stars, String comment) onSubmit;
  @override
  State<_PlatformRatingDialog> createState() => _PlatformRatingDialogState();
}

class _PlatformRatingDialogState extends State<_PlatformRatingDialog> {
  final _comment = TextEditingController();
  int _stars = 5;
  bool _sending = false;

  @override
  void dispose() {
    _comment.dispose();
    super.dispose();
  }

  Future<void> _send() async {
    if (_sending) return;
    setState(() => _sending = true);
    try {
      final success = await widget.onSubmit(_stars, _comment.text.trim());
      if (mounted && success) Navigator.of(context).pop();
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

  @override
  Widget build(BuildContext context) => Directionality(
        textDirection: TextDirection.rtl,
        child: PopScope(
            canPop: !_sending,
            child: AlertDialog(
              title:
                  const Text('تقييم منصة EV Yemen', textAlign: TextAlign.right),
              content: SingleChildScrollView(
                  child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const Text('اختر تقييمك للمنصة',
                      textAlign: TextAlign.right, style: AppTextStyles.body),
                  Wrap(alignment: WrapAlignment.start, children: [
                    for (var i = 1; i <= 5; i++)
                      IconButton(
                          tooltip: '$i نجوم',
                          onPressed: _sending
                              ? null
                              : () => setState(() => _stars = i),
                          icon: Icon(
                              i <= _stars ? Icons.star : Icons.star_border,
                              color: AppColors.accent)),
                  ]),
                  TextField(
                      controller: _comment,
                      maxLines: 3,
                      maxLength: 2000,
                      textAlign: TextAlign.right,
                      decoration: const InputDecoration(
                          labelText: 'تعليق اختياري',
                          border: OutlineInputBorder())),
                ],
              )),
              actions: [
                TextButton(
                    onPressed:
                        _sending ? null : () => Navigator.of(context).pop(),
                    child: const Text('إلغاء')),
                FilledButton(
                    onPressed: _sending ? null : _send,
                    style: FilledButton.styleFrom(
                        backgroundColor: AppColors.brand),
                    child:
                        Text(_sending ? 'جارٍ الإرسال...' : 'إرسال التقييم')),
              ],
            )),
      );
}
