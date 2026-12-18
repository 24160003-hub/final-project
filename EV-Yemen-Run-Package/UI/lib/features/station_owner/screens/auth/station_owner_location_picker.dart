import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:geolocator/geolocator.dart';
import 'package:latlong2/latlong.dart';

import '../../../../core/theme/app_text_styles.dart';
import '../../widgets/owner_widgets.dart';

class StationOwnerLocationPicker extends StatefulWidget {
  const StationOwnerLocationPicker({super.key, this.initial});

  final LatLng? initial;

  @override
  State<StationOwnerLocationPicker> createState() =>
      _StationOwnerLocationPickerState();
}

class _StationOwnerLocationPickerState
    extends State<StationOwnerLocationPicker> {
  static const _sanaa = LatLng(15.3694, 44.1910);
  static const _brand = Color(0xFF1B5F51);
  static const _mint = Color(0xFFE9F6EF);

  final MapController _mapController = MapController();
  final NetworkTileProvider _tileProvider = NetworkTileProvider();
  late LatLng _selected = widget.initial ?? _sanaa;
  bool _mapReady = false;
  bool _locating = false;

  void _moveTo(LatLng point, {double? zoom}) {
    setState(() => _selected = point);
    if (_mapReady) {
      _mapController.move(point, zoom ?? _mapController.camera.zoom);
    }
  }

  void _onPositionChanged(MapCamera camera, bool hasGesture) {
    if (!hasGesture) return;
    final center = camera.center;
    if ((center.latitude - _selected.latitude).abs() < 0.0000001 &&
        (center.longitude - _selected.longitude).abs() < 0.0000001) {
      return;
    }
    setState(() => _selected = center);
  }

  Future<void> _locateMe() async {
    if (_locating) return;
    setState(() => _locating = true);
    try {
      if (!await Geolocator.isLocationServiceEnabled()) {
        throw const FormatException('فعّل خدمة الموقع ثم حاول مجدداً.');
      }
      var permission = await Geolocator.checkPermission();
      if (permission == LocationPermission.denied) {
        permission = await Geolocator.requestPermission();
      }
      if (permission == LocationPermission.denied ||
          permission == LocationPermission.deniedForever) {
        throw const FormatException('لم يُسمح بالوصول إلى موقعك الحالي.');
      }
      final position = await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(
          accuracy: LocationAccuracy.high,
          timeLimit: Duration(seconds: 20),
        ),
      );
      if (mounted) {
        _moveTo(LatLng(position.latitude, position.longitude), zoom: 16);
      }
    } catch (error) {
      if (mounted) {
        final message = error is FormatException
            ? error.message
            : 'تعذر تحديد موقعك الحالي. تحقق من إذن الموقع وحاول مجدداً.';
        ScaffoldMessenger.of(context)
          ..hideCurrentSnackBar()
          ..showSnackBar(SnackBar(content: Text(message)));
      }
    } finally {
      if (mounted) setState(() => _locating = false);
    }
  }

  void _zoom(double delta) {
    if (!_mapReady) return;
    final camera = _mapController.camera;
    _mapController.move(
      camera.center,
      (camera.zoom + delta).clamp(5.0, 20.0),
    );
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(
          automaticallyImplyLeading: false,
          centerTitle: true,
          title: const Text('تحديد الموقع على الخريطة'),
          actions: [OwnerBackAction(onPressed: () => Navigator.pop(context))],
        ),
        body: SafeArea(
          child: Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
            child: Column(
              children: [
                Expanded(
                  child: ClipRRect(
                    borderRadius: BorderRadius.circular(16),
                    child: Stack(
                      fit: StackFit.expand,
                      children: [
                        FlutterMap(
                          mapController: _mapController,
                          options: MapOptions(
                            initialCenter: _selected,
                            initialZoom: widget.initial == null ? 13.5 : 16,
                            minZoom: 5,
                            maxZoom: 20,
                            backgroundColor: _mint,
                            interactionOptions: const InteractionOptions(
                              flags: InteractiveFlag.all,
                            ),
                            onMapReady: () => setState(() => _mapReady = true),
                            onTap: (_, point) => _moveTo(point),
                            onPositionChanged: _onPositionChanged,
                          ),
                          children: [
                            ColorFiltered(
                              colorFilter: const ColorFilter.matrix([
                                0.29, 0.29, 0.29, 0, 27,
                                0.20, 0.20, 0.20, 0, 95,
                                0.22, 0.22, 0.22, 0, 81,
                                0, 0, 0, 1, 0,
                              ]),
                              child: TileLayer(
                                urlTemplate:
                                    'https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}',
                                tileProvider: _tileProvider,
                                maxNativeZoom: 17,
                                maxZoom: 20,
                              ),
                            ),
                            RichAttributionWidget(
                              attributions: [
                                TextSourceAttribution('Tiles © Esri'),
                              ],
                            ),
                          ],
                        ),
                        IgnorePointer(
                          child: Center(
                            child: Transform.translate(
                              offset: const Offset(0, -25),
                              child: const Icon(
                                Icons.location_pin,
                                size: 54,
                                color: _brand,
                              ),
                            ),
                          ),
                        ),
                        PositionedDirectional(
                          top: 12,
                          end: 12,
                          child: Column(
                            children: [
                              FloatingActionButton.small(
                                heroTag: 'station_owner_zoom_in',
                                tooltip: 'تكبير الخريطة',
                                backgroundColor: Colors.white,
                                foregroundColor: _brand,
                                onPressed: () => _zoom(1),
                                child: const Icon(Icons.add),
                              ),
                              const SizedBox(height: 8),
                              FloatingActionButton.small(
                                heroTag: 'station_owner_zoom_out',
                                tooltip: 'تصغير الخريطة',
                                backgroundColor: Colors.white,
                                foregroundColor: _brand,
                                onPressed: () => _zoom(-1),
                                child: const Icon(Icons.remove),
                              ),
                            ],
                          ),
                        ),
                        PositionedDirectional(
                          top: 12,
                          start: 12,
                          child: Column(
                            children: [
                              FloatingActionButton.small(
                                heroTag: 'station_owner_my_location',
                                tooltip: 'موقعي الحالي',
                                backgroundColor: Colors.white,
                                foregroundColor: _brand,
                                onPressed: _locating ? null : _locateMe,
                                child: _locating
                                    ? const SizedBox.square(
                                        dimension: 18,
                                        child: CircularProgressIndicator(
                                            strokeWidth: 2),
                                      )
                                    : const Icon(Icons.my_location),
                              ),
                              const SizedBox(height: 8),
                              FloatingActionButton.small(
                                heroTag: 'station_owner_center_sanaa',
                                tooltip: 'مركز صنعاء',
                                backgroundColor: Colors.white,
                                foregroundColor: _brand,
                                onPressed: () => _moveTo(_sanaa, zoom: 14),
                                child: const Icon(Icons.location_city),
                              ),
                            ],
                          ),
                        ),
                        Positioned(
                          left: 12,
                          right: 12,
                          bottom: 14,
                          child: Center(
                            child: DecoratedBox(
                              decoration: BoxDecoration(
                                color: const Color.fromARGB(240, 255, 255, 255),
                                borderRadius: BorderRadius.circular(12),
                              ),
                              child: Padding(
                                padding: const EdgeInsets.symmetric(
                                    horizontal: 12, vertical: 8),
                                child: Directionality(
                                  textDirection: TextDirection.ltr,
                                  child: Text(
                                    '${_selected.latitude.toStringAsFixed(7)}, ${_selected.longitude.toStringAsFixed(7)}',
                                    style: AppTextStyles.bodyMedium.copyWith(
                                      color: _brand,
                                      fontWeight: FontWeight.w700,
                                    ),
                                  ),
                                ),
                              ),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
                const Padding(
                  padding: EdgeInsets.symmetric(vertical: 10),
                  child: Text(
                    'اضغط على الخريطة أو حرّكها لوضع المؤشر بدقة.',
                    textAlign: TextAlign.center,
                    style: AppTextStyles.caption,
                  ),
                ),
              ],
            ),
          ),
        ),
        bottomNavigationBar: OwnerStickyAction(
          child: OwnerButton(
            label: 'تأكيد الموقع',
            onPressed: () => Navigator.pop(context, _selected),
          ),
        ),
      );
}
