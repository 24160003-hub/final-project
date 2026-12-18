import 'package:flutter/material.dart';

import '../theme/app_colors.dart';

Future<bool> showLogoutConfirmationDialog(BuildContext context) async =>
    await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('تسجيل الخروج'),
        content: const Text('هل تريد تسجيل الخروج والعودة لاختيار نوع الحساب؟'),
        actions: [
          Directionality(
            textDirection: TextDirection.rtl,
            child: Row(mainAxisSize: MainAxisSize.min, children: [
              FilledButton(
                style: FilledButton.styleFrom(
                  backgroundColor: AppColors.error,
                  minimumSize: const Size(0, 40),
                  padding: const EdgeInsets.symmetric(horizontal: 14),
                ),
                onPressed: () => Navigator.pop(dialogContext, true),
                child: const Text('تسجيل الخروج'),
              ),
              const SizedBox(width: 8),
              TextButton(
                onPressed: () => Navigator.pop(dialogContext, false),
                child: const Text('إلغاء'),
              ),
            ]),
          ),
        ],
      ),
    ) ??
    false;
