import 'package:flutter/material.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../../core/services/provider_auth_service.dart';
import 'provider_location_reviews_screen.dart';
import 'provider_local_store.dart';

class ProviderApp extends StatefulWidget {
  const ProviderApp({super.key, required this.subtype});
  final String subtype;
  @override
  State<ProviderApp> createState() => _ProviderAppState();
}

class _ProviderAppState extends State<ProviderApp> {
  final store = ProviderLocalStore.instance;
  Map<String, dynamic>? _activeBranch;
  bool _loading = true;
  String? _loadError;

  @override
  void initState() {
    super.initState();
    store.addListener(_changed);
    _load();
  }

  Future<void> _load() async {
    if (mounted && !_loading) setState(() => _loading = true);
    await store.load(widget.subtype);
    try {
      final branches = await ProviderAuthService.instance.fetchBranches();
      final preferences = await SharedPreferences.getInstance();
      final savedId =
          preferences.getInt('ev_yemen.provider.active_facility.v1');
      final matchingBranch = branches.cast<Map<String, dynamic>?>().firstWhere(
            (item) => item?['id'] == savedId,
            orElse: () => null,
          );
      final branch =
          matchingBranch ?? (branches.isNotEmpty ? branches.first : null);
      final branchId = (branch?['id'] as num?)?.toInt();
      if (branchId != null && branchId != savedId) {
        await preferences.setInt(
          'ev_yemen.provider.active_facility.v1',
          branchId,
        );
      } else if (branchId == null) {
        await preferences.remove('ev_yemen.provider.active_facility.v1');
      }
      _activeBranch = branch;
      final latitude = (branch?['latitude'] as num?)?.toDouble();
      final longitude = (branch?['longitude'] as num?)?.toDouble();
      if (latitude != null && longitude != null) {
        await store.setLocation(latitude, longitude);
      }
      _loadError = null;
    } catch (error) {
      _activeBranch = null;
      _loadError = error.toString();
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _setActiveBranch(String selectedId) async {
    final id = int.tryParse(selectedId);
    if (id == null) return;
    final preferences = await SharedPreferences.getInstance();
    await preferences.setInt('ev_yemen.provider.active_facility.v1', id);
    if (mounted) setState(() => _loading = true);
    await _load();
  }

  void _changed() {
    if (mounted) setState(() {});
  }

  @override
  void dispose() {
    store.removeListener(_changed);
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => ProviderLocationReviewsScreen(
      subtype: widget.subtype,
      latitude: store.latitude,
      longitude: store.longitude,
      address: _activeBranch?['address']?.toString(),
      activeBranch: _activeBranch,
      loading: _loading,
      loadError: _loadError,
      onRetryLoad: _load,
      onBranchUpdated: _load,
      onBranchSelected: _setActiveBranch,
      locationState: _activeBranch?['latitude'] is num &&
              _activeBranch?['longitude'] is num
          ? ProviderContentState.populated
          : ProviderContentState.empty);
}
