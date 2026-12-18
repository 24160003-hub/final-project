import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:latlong2/latlong.dart';

import '../../core/theme/app_colors.dart';
import '../../core/services/currency_display.dart';
import '../../core/theme/app_spacing.dart';
import '../../core/theme/app_text_styles.dart';
import '../../core/services/provider_auth_service.dart';
import '../station_owner/widgets/owner_widgets.dart';
import 'provider_account_screens.dart';
import 'provider_local_store.dart';
import 'provider_ratings_view.dart';
import 'provider_workshops_tab.dart';

enum ProviderViewTab { location, workshops, reviews, profile }

enum ProviderContentState { loading, empty, error, populated }

class ProviderLocationReviewsScreen extends StatefulWidget {
  const ProviderLocationReviewsScreen(
      {super.key,
      required this.subtype,
      required this.latitude,
      required this.longitude,
      this.address,
      this.activeBranch,
      this.loading = false,
      this.loadError,
      this.onRetryLoad,
      this.onBranchUpdated,
      this.onBranchSelected,
      this.locationState = ProviderContentState.populated});

  final String subtype;
  final double latitude;
  final double longitude;
  final String? address;
  final Map<String, dynamic>? activeBranch;
  final bool loading;
  final String? loadError;
  final VoidCallback? onRetryLoad;
  final VoidCallback? onBranchUpdated;
  final ValueChanged<String>? onBranchSelected;
  final ProviderContentState locationState;

  @override
  State<ProviderLocationReviewsScreen> createState() =>
      _ProviderLocationReviewsScreenState();
}

class _ProviderLocationReviewsScreenState
    extends State<ProviderLocationReviewsScreen> {
  ProviderViewTab tab = ProviderViewTab.location;
  bool get isWorkshop => widget.subtype.contains('ورشة');
  String get placeName =>
      widget.activeBranch?['name']?.toString().isNotEmpty == true
          ? '${widget.activeBranch!['name']}'
          : (widget.subtype == 'مزود خدمة'
              ? 'موقع المنشأة'
              : (isWorkshop ? 'موقع الورشة' : 'موقع المتجر'));
  String get placeAddress => widget.address?.isNotEmpty == true
      ? widget.address!
      : 'لم يحدد عنوان لهذا الفرع';
  ProviderContentState get locationState => widget.loading
      ? ProviderContentState.loading
      : widget.loadError != null
          ? ProviderContentState.error
          : widget.activeBranch == null
              ? ProviderContentState.empty
              : widget.locationState;

  @override
  Widget build(BuildContext context) => ListenableBuilder(
    listenable: CurrencyDisplay.instance,
    builder: (context, _) => Scaffold(
        appBar: AppBar(
          centerTitle: true,
          title: Text(switch (tab) {
            ProviderViewTab.location => 'الموقع',
            ProviderViewTab.workshops => 'الفروع',
            ProviderViewTab.reviews => 'التقييمات',
            ProviderViewTab.profile => 'الملف الشخصي',
          }),
          actions: [
            const CurrencyMenuButton(),
            if (Navigator.of(context).canPop())
              OwnerBackAction(onPressed: () => Navigator.pop(context)),
          ],
        ),
        body: IndexedStack(
          index: tab.index,
          children: [
            _LocationView(
              title: placeName,
              address: placeAddress,
              coordinates:
                  '${widget.latitude.toStringAsFixed(5)}, ${widget.longitude.toStringAsFixed(5)}',
              facilityId: (widget.activeBranch?['id'] as num?)?.toInt(),
              available: widget.activeBranch?['is_available'] != false,
              state: locationState,
              onRetry: widget.onRetryLoad ?? () {},
              onBranchUpdated: widget.onBranchUpdated,
            ),
            ProviderWorkshopsTab(
              subtype: widget.subtype,
              onSelectBranch: _selectBranch,
              onBranchChanged: widget.onBranchUpdated ?? () {},
            ),
            const ProviderRatingsView(),
            ProviderProfileTab(
              subtype: widget.subtype,
              activeBranch: widget.activeBranch,
              onBranchUpdated: widget.onBranchUpdated,
              onBranchSelected: widget.onBranchSelected,
            ),
          ],
        ),
        bottomNavigationBar: UnifiedBottomNavBar(
          index: tab.index,
          items: const [
            UnifiedNavItem('الموقع', Icons.location_on_outlined),
            UnifiedNavItem('الفروع', Icons.store_mall_directory_outlined),
            UnifiedNavItem('التقييمات', Icons.chat_bubble_outline_rounded),
            UnifiedNavItem('الملف الشخصي', Icons.account_circle_outlined),
          ],
          onTap: (index) => setState(() => tab = ProviderViewTab.values[index]),
        ),
      ),
  );

  void _selectBranch(String id) {
    widget.onBranchSelected?.call(id);
    setState(() => tab = ProviderViewTab.location);
  }
}

class _LocationView extends StatefulWidget {
  const _LocationView({
    required this.title,
    required this.address,
    required this.coordinates,
    required this.facilityId,
    required this.available,
    required this.state,
    required this.onRetry,
    required this.onBranchUpdated,
  });

  final String title;
  final String address;
  final String coordinates;
  final int? facilityId;
  final bool available;
  final ProviderContentState state;
  final VoidCallback onRetry;
  final VoidCallback? onBranchUpdated;

  @override
  State<_LocationView> createState() => _LocationViewState();
}

class _LocationViewState extends State<_LocationView> {
  late LatLng _selected;
  final MapController _mapController = MapController();
  double _zoom = 14;
  bool _saving = false;

  @override
  void initState() {
    super.initState();
    _selected = _parseCoordinates(widget.coordinates);
  }

  @override
  void didUpdateWidget(covariant _LocationView oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.coordinates != widget.coordinates) {
      _selected = _parseCoordinates(widget.coordinates);
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (mounted) _mapController.move(_selected, _zoom);
      });
    }
  }

  LatLng _parseCoordinates(String value) {
    final pair = value.split(',');
    if (pair.length == 2) {
      final latitude = double.tryParse(pair[0].trim());
      final longitude = double.tryParse(pair[1].trim());
      if (latitude != null && longitude != null) {
        return LatLng(latitude, longitude);
      }
    }
    return const LatLng(15.3694, 44.1910);
  }

  Future<void> _saveLocation() async {
    if (widget.facilityId == null) return;
    setState(() => _saving = true);
    try {
      await ProviderAuthService.instance.updateProfile({
        'facility_id': widget.facilityId,
        'latitude': _selected.latitude,
        'longitude': _selected.longitude,
      });
      await ProviderLocalStore.instance
          .setLocation(_selected.latitude, _selected.longitude);
      widget.onBranchUpdated?.call();
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('تم حفظ موقع المنشأة على الخادم.')),
      );
    } catch (error) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('تعذر حفظ الموقع: $error')),
      );
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  void _moveZoom(double delta) {
    _zoom = (_zoom + delta).clamp(3, 19);
    _mapController.move(_selected, _zoom);
    setState(() {});
  }

  @override
  Widget build(BuildContext context) => switch (widget.state) {
        ProviderContentState.loading => const _StateView(
            icon: Icons.map_outlined,
            title: 'جارٍ تحميل الموقع',
            message: 'يرجى الانتظار حتى تظهر خريطة الموقع.',
            loading: true,
          ),
        ProviderContentState.empty => const _StateView(
            icon: Icons.location_off_outlined,
            title: 'لم تتم إضافة موقع بعد',
            message: 'سيظهر موقع مزود الخدمة هنا عند توفره.',
          ),
        ProviderContentState.error => _StateView(
            icon: Icons.wifi_off,
            title: 'تعذّر تحميل الموقع',
            message: 'تحقق من الاتصال وحاول تحديث الصفحة.',
            showRetry: true,
            onRetry: widget.onRetry,
          ),
        ProviderContentState.populated => _populated(context),
      };

  Widget _populated(BuildContext context) => RefreshIndicator(
        onRefresh: () async =>
            await Future<void>.delayed(const Duration(milliseconds: 450)),
        child: ListView(
          padding: const EdgeInsets.fromLTRB(20, 6, 20, 20),
          children: [
            Text(widget.title,
                textAlign: TextAlign.right, style: AppTextStyles.h2),
            const SizedBox(height: 10),
            _MapPreview(
              controller: _mapController,
              point: _selected,
              zoom: _zoom,
              onPointChanged: (point) => setState(() => _selected = point),
              onZoomIn: () => _moveZoom(1),
              onZoomOut: () => _moveZoom(-1),
            ),
            const SizedBox(height: 8),
            const Text('اضغط على الخريطة لتحديد موقع المنشأة، ثم احفظه.',
                textAlign: TextAlign.right, style: AppTextStyles.caption),
            const SizedBox(height: 14),
            AppCard(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const Text('العنوان التفصيلي',
                      textAlign: TextAlign.right, style: AppTextStyles.caption),
                  const SizedBox(height: 2),
                  Text(widget.address,
                      textAlign: TextAlign.right,
                      style: AppTextStyles.bodyMedium),
                  const SizedBox(height: 8),
                  const Divider(height: 1, color: AppColors.border),
                  const SizedBox(height: 8),
                  const Text('الإحداثيات',
                      textAlign: TextAlign.right, style: AppTextStyles.caption),
                  const SizedBox(height: 2),
                  Directionality(
                    textDirection: TextDirection.ltr,
                    child: Text(
                        '${_selected.latitude.toStringAsFixed(5)}, ${_selected.longitude.toStringAsFixed(5)}',
                        textAlign: TextAlign.left,
                        style: TextStyle(
                            fontFamily: 'Cairo',
                            fontSize: 14,
                            fontWeight: FontWeight.w600,
                            color: AppColors.ink)),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 10),
            SizedBox(
              width: double.infinity,
              child: ElevatedButton.icon(
                onPressed:
                    _saving || widget.facilityId == null ? null : _saveLocation,
                icon: _saving
                    ? const SizedBox.square(
                        dimension: 18,
                        child: CircularProgressIndicator(strokeWidth: 2),
                      )
                    : const Icon(Icons.save_outlined),
                label: Text(_saving ? 'جارٍ الحفظ...' : 'حفظ موقع المنشأة'),
              ),
            ),
            const SizedBox(height: 8),
            AppStatusBadge(
                widget.available ? 'حالة الفرع: متاح' : 'حالة الفرع: غير متاح'),
          ],
        ),
      );
}

class _MapPreview extends StatelessWidget {
  const _MapPreview({
    required this.controller,
    required this.point,
    required this.zoom,
    required this.onPointChanged,
    required this.onZoomIn,
    required this.onZoomOut,
  });

  final MapController controller;
  final LatLng point;
  final double zoom;
  final ValueChanged<LatLng> onPointChanged;
  final VoidCallback onZoomIn;
  final VoidCallback onZoomOut;

  @override
  Widget build(BuildContext context) => ClipRRect(
        borderRadius: BorderRadius.circular(AppSpacing.radiusLg),
        child: SizedBox(
          height: 205,
          child: Stack(
            children: [
              Positioned.fill(
                child: FlutterMap(
                  mapController: controller,
                  options: MapOptions(
                    initialCenter: point,
                    initialZoom: zoom,
                    interactionOptions: const InteractionOptions(
                      flags: InteractiveFlag.all,
                    ),
                    onTap: (_, tappedPoint) => onPointChanged(tappedPoint),
                  ),
                  children: [
                    TileLayer(
                      urlTemplate:
                          'https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}',
                      tileProvider: NetworkTileProvider(),
                    ),
                    MarkerLayer(markers: [
                      Marker(
                        point: point,
                        width: 48,
                        height: 52,
                        child: const Icon(Icons.location_on_rounded,
                            color: AppColors.brand, size: 46),
                      ),
                    ]),
                  ],
                ),
              ),
              Positioned(
                top: 12,
                left: 12,
                child: Column(
                  children: [
                    _MapButton(icon: Icons.add, onPressed: onZoomIn),
                    const SizedBox(height: 4),
                    _MapButton(icon: Icons.remove, onPressed: onZoomOut),
                  ],
                ),
              ),
              Positioned(
                bottom: 12,
                left: 12,
                child: _MapButton(
                  icon: Icons.center_focus_strong_outlined,
                  onPressed: () => controller.move(point, zoom),
                ),
              ),
              const Positioned(
                bottom: 12,
                right: 12,
                child: Directionality(
                  textDirection: TextDirection.ltr,
                  child: Text('Sana’a • Yemen',
                      style: TextStyle(
                          fontFamily: 'Cairo',
                          color: AppColors.secondary,
                          fontSize: 10,
                          fontWeight: FontWeight.w600)),
                ),
              ),
            ],
          ),
        ),
      );
}

class _MapButton extends StatelessWidget {
  const _MapButton({required this.icon, required this.onPressed});
  final IconData icon;
  final VoidCallback? onPressed;

  @override
  Widget build(BuildContext context) => Material(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(12),
        elevation: 1,
        child: InkWell(
          onTap: onPressed,
          borderRadius: BorderRadius.circular(12),
          child: SizedBox(
            width: 42,
            height: 42,
            child: Icon(icon, color: AppColors.brand, size: 21),
          ),
        ),
      );
}

class _StateView extends StatelessWidget {
  const _StateView({
    required this.icon,
    required this.title,
    required this.message,
    this.loading = false,
    this.onRetry,
    this.showRetry = false,
  });

  final IconData icon;
  final String title;
  final String message;
  final bool loading;
  final bool showRetry;
  final VoidCallback? onRetry;

  @override
  Widget build(BuildContext context) => ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(24, 46, 24, 24),
        children: [
          Center(
            child: AppCard(
              padding: const EdgeInsets.all(24),
              child: Column(
                children: [
                  if (loading)
                    const SizedBox(
                      width: 36,
                      height: 36,
                      child: CircularProgressIndicator(strokeWidth: 2.5),
                    )
                  else
                    Icon(icon, size: 36, color: AppColors.brand),
                  const SizedBox(height: 14),
                  Text(title,
                      textAlign: TextAlign.center,
                      style: AppTextStyles.heading),
                  const SizedBox(height: 6),
                  Text(message,
                      textAlign: TextAlign.center,
                      style: AppTextStyles.caption),
                  if (showRetry) ...[
                    const SizedBox(height: 16),
                    SizedBox(
                      width: double.infinity,
                      child: OutlinedButton.icon(
                        onPressed: onRetry,
                        icon: const Icon(Icons.refresh, size: 18),
                        label: const Text('إعادة المحاولة'),
                      ),
                    ),
                  ],
                ],
              ),
            ),
          ),
        ],
      );
}
