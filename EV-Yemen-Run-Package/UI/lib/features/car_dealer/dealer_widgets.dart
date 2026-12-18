import 'dart:io';

import 'package:flutter/material.dart';

import '../../core/theme/app_colors.dart';
import '../../core/services/currency_display.dart';
import '../../core/theme/app_spacing.dart';
import '../../core/theme/app_text_styles.dart';
import '../../core/widgets/app_shared_components.dart';
import 'dealer_local_store.dart';
import 'dealer_auth_service.dart';

class DealerSectionTitle extends StatelessWidget {
  const DealerSectionTitle(this.title, {super.key, this.action, this.onAction});
  final String title;
  final String? action;
  final VoidCallback? onAction;

  @override
  Widget build(BuildContext context) => Row(children: [
        if (action != null)
          TextButton(onPressed: onAction, child: Text(action!)),
        const Spacer(),
        Text(title, textAlign: TextAlign.right, style: AppTextStyles.h2),
      ]);
}

class DealerVehiclePhoto extends StatefulWidget {
  const DealerVehiclePhoto(
      {super.key,
      required this.path,
      this.paths = const [],
      this.height = 216});
  final String path;
  final List<String> paths;
  final double height;

  @override
  State<DealerVehiclePhoto> createState() => _DealerVehiclePhotoState();
}

class _DealerVehiclePhotoState extends State<DealerVehiclePhoto> {
  int _currentIndex = 0;
  late Future<String?> _token;

  @override
  void initState() {
    super.initState();
    _token = DealerAuthService.instance.readToken();
  }

  List<String> get _images {
    final paths = widget.paths.where((path) => path.trim().isNotEmpty).toList();
    if (paths.isNotEmpty) return paths;
    return widget.path.trim().isEmpty ? const [] : [widget.path];
  }

  Widget _fallback() => Container(
        color: AppColors.surface,
        alignment: Alignment.center,
        child: const Icon(Icons.directions_car_outlined,
            size: 56, color: AppColors.brand),
      );

  Widget _image(String path, {BoxFit fit = BoxFit.cover}) {
    if (path.startsWith('http://') || path.startsWith('https://')) {
      return FutureBuilder<String?>(
        future: _token,
        builder: (context, snapshot) {
          if (snapshot.connectionState != ConnectionState.done) {
            return _fallback();
          }
          return Image.network(
            path,
            headers: snapshot.data == null
                ? const {}
                : {'Authorization': 'Bearer ${snapshot.data}'},
            fit: fit,
            errorBuilder: (_, __, ___) => _fallback(),
          );
        },
      );
    }
    if (path.startsWith('assets/')) {
      return Image.asset(path,
          fit: fit, errorBuilder: (_, __, ___) => _fallback());
    }
    final file = File(path);
    return file.existsSync()
        ? Image.file(file, fit: fit, errorBuilder: (_, __, ___) => _fallback())
        : _fallback();
  }

  Future<void> _openFullImage(String path) => showDialog<void>(
        context: context,
        builder: (context) => Dialog.fullscreen(
          backgroundColor: Colors.black,
          child: Stack(
            children: [
              Center(
                  child: InteractiveViewer(
                      minScale: .8,
                      maxScale: 4,
                      child: _image(path, fit: BoxFit.contain))),
              PositionedDirectional(
                top: 12,
                end: 12,
                child: IconButton.filledTonal(
                  onPressed: () => Navigator.pop(context),
                  icon: const Icon(Icons.close),
                  tooltip: 'إغلاق الصورة',
                ),
              ),
            ],
          ),
        ),
      );

  @override
  Widget build(BuildContext context) {
    final images = _images;
    final safeIndex =
        images.isEmpty ? 0 : _currentIndex.clamp(0, images.length - 1);
    final gallery = images.isEmpty ? const [''] : images;
    return ClipRRect(
      borderRadius: BorderRadius.circular(AppSpacing.radiusMd),
      child: SizedBox(
        width: double.infinity,
        height: widget.height,
        child: Stack(
          fit: StackFit.expand,
          children: [
            PageView.builder(
              key: ValueKey(images.join('|')),
              itemCount: gallery.length,
              onPageChanged: (index) => setState(() => _currentIndex = index),
              itemBuilder: (context, index) => GestureDetector(
                onTap: gallery[index].isEmpty
                    ? null
                    : () => _openFullImage(gallery[index]),
                child: _image(gallery[index]),
              ),
            ),
            if (images.isNotEmpty)
              PositionedDirectional(
                bottom: 8,
                end: 8,
                child: Container(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
                  decoration: BoxDecoration(
                      color: Colors.black.withOpacity(.62),
                      borderRadius: BorderRadius.circular(20)),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Text('${safeIndex + 1}/${images.length}',
                          style: const TextStyle(
                              color: Colors.white, fontSize: 11)),
                      if (images.length > 1) ...[
                        const SizedBox(width: 6),
                        ...List.generate(
                            images.length,
                            (index) => Container(
                                  width: 5,
                                  height: 5,
                                  margin:
                                      const EdgeInsets.symmetric(horizontal: 2),
                                  decoration: BoxDecoration(
                                      color: index == safeIndex
                                          ? Colors.white
                                          : Colors.white54,
                                      shape: BoxShape.circle),
                                )),
                      ],
                    ],
                  ),
                ),
              ),
          ],
        ),
      ),
    );
  }
}

class DealerVehicleCard extends StatelessWidget {
  const DealerVehicleCard({
    super.key,
    required this.vehicle,
    required this.onTap,
    this.compact = false,
  });
  final DealerVehicle vehicle;
  final VoidCallback onTap;
  final bool compact;

  @override
  Widget build(BuildContext context) => InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(AppSpacing.radiusMd),
        child: AppCard(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(vehicle.displayName,
                  textAlign: TextAlign.left,
                  style: AppTextStyles.bodyMedium,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis),
              const SizedBox(height: 6),
              Directionality(
                textDirection: TextDirection.ltr,
                child: Text(
                  CurrencyDisplay.instance.format(vehicle.priceYer.toDouble(), from: vehicle.priceCurrency),
                  textAlign: TextAlign.right,
                  style: AppTextStyles.h3,
                ),
              ),
              const SizedBox(height: 4),
              Directionality(
                textDirection: TextDirection.ltr,
                child: Text(
                  '${vehicle.connector} • ${vehicle.rangeKm} كم • ${vehicle.available ? 'متوفرة للحجز' : 'متوقفة'}',
                  textAlign: TextAlign.right,
                  style: AppTextStyles.caption,
                  maxLines: compact ? 1 : 2,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
            ],
          ),
        ),
      );
}

class DealerOrderCard extends StatelessWidget {
  const DealerOrderCard({
    super.key,
    required this.order,
    required this.onTap,
  });
  final DealerOrder order;
  final VoidCallback onTap;

  Color get _statusTone => switch (order.status) {
        'جديد' => AppColors.brand,
        'قيد التنفيذ' => AppColors.info,
        'مكتمل' => AppColors.success,
        _ => AppColors.error,
      };

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.only(bottom: 10),
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(AppSpacing.radiusMd),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Align(
                alignment: AlignmentDirectional.centerStart,
                child: AppStatusBadge(order.status, tone: _statusTone),
              ),
              const SizedBox(height: 8),
              AppCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Text('${order.customer} • ${order.requestType}',
                        textAlign: TextAlign.right,
                        style: AppTextStyles.bodyMedium),
                    const SizedBox(height: 8),
                    Text(order.vehicleName,
                        textAlign: TextAlign.right, style: AppTextStyles.body),
                    const SizedBox(height: 8),
                    Directionality(
                      textDirection: TextDirection.ltr,
                      child: Text('${order.id} • ${order.city} • ${order.date}',
                          textAlign: TextAlign.right,
                          style: AppTextStyles.caption),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      );
}

class DealerEmptyCard extends StatelessWidget {
  const DealerEmptyCard({
    super.key,
    required this.title,
    required this.description,
  });
  final String title, description;

  @override
  Widget build(BuildContext context) => AppCard(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(title, textAlign: TextAlign.right, style: AppTextStyles.h3),
            const SizedBox(height: 4),
            Text(description,
                textAlign: TextAlign.right, style: AppTextStyles.caption),
          ],
        ),
      );
}

Widget dealerSearchField({
  required String hint,
  required ValueChanged<String> onChanged,
}) =>
    TextField(
      onChanged: onChanged,
      textAlign: TextAlign.right,
      decoration: InputDecoration(
        hintText: hint,
        prefixIcon: const Icon(Icons.search),
        border: OutlineInputBorder(
            borderRadius: BorderRadius.circular(AppSpacing.radiusMd)),
      ),
    );
