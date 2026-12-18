import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:geolocator/geolocator.dart';
import 'package:latlong2/latlong.dart';

import '../../core/theme/app_colors.dart';
import '../station_owner/widgets/owner_widgets.dart';

class ProviderMapPoint {
  const ProviderMapPoint(this.latitude, this.longitude);
  final double latitude;
  final double longitude;
}

class ProviderMapPicker extends StatefulWidget {
  const ProviderMapPicker({super.key, this.initial});
  final ProviderMapPoint? initial;

  @override
  State<ProviderMapPicker> createState() => _ProviderMapPickerState();
}

class _ProviderMapPickerState extends State<ProviderMapPicker> {
  late LatLng _point = LatLng(
    widget.initial?.latitude ?? 15.3694,
    widget.initial?.longitude ?? 44.1910,
  );
  final MapController _map = MapController();
  double _zoom = 14;
  bool _mapReady = false;
  bool _locating = false;

  Future<void> _locate() async {
    setState(() => _locating = true);
    try {
      if (!await Geolocator.isLocationServiceEnabled()) {
        throw Exception('فعّل خدمة الموقع في الهاتف أولاً.');
      }
      var permission = await Geolocator.checkPermission();
      if (permission == LocationPermission.denied) {
        permission = await Geolocator.requestPermission();
      }
      if (permission == LocationPermission.denied ||
          permission == LocationPermission.deniedForever) {
        throw Exception('اسمح للتطبيق بالوصول إلى الموقع من إعدادات الهاتف.');
      }
      final position = await Geolocator.getCurrentPosition();
      if (!mounted) return;
      final next = LatLng(position.latitude, position.longitude);
      setState(() => _point = next);
      if (_mapReady) _map.move(next, _zoom);
    } catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
              content: Text(error.toString().replaceFirst('Exception: ', ''))),
        );
      }
    } finally {
      if (mounted) setState(() => _locating = false);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(
          automaticallyImplyLeading: false,
          title: const Text('تحديد موقع المنشأة'),
          centerTitle: true,
          actions: [OwnerBackAction(onPressed: () => Navigator.pop(context))],
        ),
        body: Stack(
          children: [
            FlutterMap(
              mapController: _map,
              options: MapOptions(
                initialCenter: _point,
                initialZoom: _zoom,
                minZoom: 4,
                maxZoom: 19,
                interactionOptions:
                    const InteractionOptions(flags: InteractiveFlag.all),
                onMapReady: () => _mapReady = true,
                onTap: (_, point) => setState(() => _point = point),
              ),
              children: [
                TileLayer(
                  urlTemplate:
                      'https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}',
                  tileProvider: NetworkTileProvider(),
                ),
                MarkerLayer(markers: [
                  Marker(
                    point: _point,
                    width: 52,
                    height: 58,
                    child: const Icon(Icons.location_on,
                        color: AppColors.error, size: 48),
                  ),
                ]),
                RichAttributionWidget(
                  attributions: [
                    TextSourceAttribution(
                        'Esri, HERE, Garmin, (c) OpenStreetMap contributors'),
                  ],
                ),
              ],
            ),
            Positioned(
              top: 14,
              left: 14,
              child: Column(children: [
                _MapActionButton(
                  icon: Icons.add,
                  onTap: () {
                    _zoom = (_zoom + 1).clamp(4, 19);
                    if (_mapReady) _map.move(_point, _zoom);
                  },
                ),
                const SizedBox(height: 8),
                _MapActionButton(
                  icon: Icons.remove,
                  onTap: () {
                    _zoom = (_zoom - 1).clamp(4, 19);
                    if (_mapReady) _map.move(_point, _zoom);
                  },
                ),
                const SizedBox(height: 8),
                _MapActionButton(
                  icon: _locating ? Icons.hourglass_top : Icons.my_location,
                  onTap: _locating ? null : _locate,
                  tooltip: 'تحديد موقعي',
                ),
              ]),
            ),
            Positioned(
              bottom: 12,
              right: 12,
              child: DecoratedBox(
                decoration: BoxDecoration(
                  color: AppColors.white.withOpacity(.95),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: const Padding(
                  padding: EdgeInsets.all(8),
                  child: Text('اضغط على الخريطة لاختيار الموقع'),
                ),
              ),
            ),
          ],
        ),
        bottomNavigationBar: SafeArea(
          minimum: const EdgeInsets.all(16),
          child: Column(mainAxisSize: MainAxisSize.min, children: [
            Directionality(
              textDirection: TextDirection.ltr,
              child: Text(
                  '${_point.latitude.toStringAsFixed(6)}, ${_point.longitude.toStringAsFixed(6)}'),
            ),
            const SizedBox(height: 8),
            OwnerButton(
              label: 'تأكيد الموقع',
              onPressed: () => Navigator.pop(
                context,
                ProviderMapPoint(_point.latitude, _point.longitude),
              ),
            ),
          ]),
        ),
      );
}

class _MapActionButton extends StatelessWidget {
  const _MapActionButton(
      {required this.icon, required this.onTap, this.tooltip});
  final IconData icon;
  final VoidCallback? onTap;
  final String? tooltip;

  @override
  Widget build(BuildContext context) => Material(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(12),
        elevation: 2,
        child: IconButton(
          tooltip: tooltip,
          onPressed: onTap,
          icon: Icon(icon, color: AppColors.brand),
        ),
      );
}
