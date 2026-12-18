import '../../core/widgets/account_profile_components.dart';
import 'package:file_picker/file_picker.dart';
import 'dart:io';
import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../../core/services/authenticated_session_cleanup.dart';
import '../../core/services/currency_display.dart';
import '../../core/widgets/dashboard_summary_card.dart';
import '../../core/api/api_client.dart';
import '../../core/theme/app_colors.dart';
import '../../core/theme/app_text_styles.dart';
import '../../core/widgets/logout_confirmation_dialog.dart';
import '../../core/widgets/store_image_picker.dart';
import '../customer/services/customer_local_store.dart'
    show CustomerConversation;
import '../station_owner/widgets/owner_widgets.dart';
import 'dealer_conversations_screen.dart';
import 'dealer_document_upload_screen.dart';
import 'dealer_local_store.dart';
import 'dealer_account_service.dart';
import 'dealer_showrooms_screen.dart';
import 'dealer_ratings_screen.dart';
import 'dealer_booking_service.dart';
import 'dealer_car_service.dart';
import 'dealer_widgets.dart';

const _dealerTabs = [
  UnifiedNavItem('الرئيسية', Icons.home_outlined),
  UnifiedNavItem('السيارات', Icons.directions_car_outlined),
  UnifiedNavItem('الحجوزات', Icons.bolt_outlined),
  UnifiedNavItem('المحادثات', Icons.chat_bubble_outline_rounded),
  UnifiedNavItem('الملف الشخصي', Icons.person_outline),
];

class DealerApp extends StatefulWidget {
  const DealerApp({super.key});

  @override
  State<DealerApp> createState() => _DealerAppState();
}

class _DealerAppState extends State<DealerApp> {
  final _store = DealerLocalStore.instance;
  int _tab = 0;
  bool _dealerAvailable = false;
  bool _availabilitySaving = false;
  int? _activeShowroomId;
  bool _showroomChooserVisible = true;
  List<Map<String, dynamic>> _showrooms = [];
  Map<String, dynamic> _dealerUser = {};
  Map<String, dynamic> _dealerDocuments = {};
  late final Future<void> _ready = _store.initialize();

  @override
  void initState() {
    super.initState();
    _loadStores();
  }

  Future<void> _loadStores() async {
    // Show the app after local initialization. The remote profile is loaded
    // in the background so a slow API cannot block the entire first screen.
    try {
      await _ready;
      if (!mounted) return;
      final profile = await DealerAccountService().profile();
      final preferences = await SharedPreferences.getInstance();
      final savedShowroomId = preferences.getInt('dealer_active_showroom_id');
      final user = profile['user'] is Map
          ? Map<String, dynamic>.from(profile['user'] as Map)
          : <String, dynamic>{};
      final documents = profile['documents'] is Map
          ? Map<String, dynamic>.from(profile['documents'] as Map)
          : <String, dynamic>{};
      final showrooms = profile['showrooms'] is List
          ? (profile['showrooms'] as List)
              .whereType<Map>()
              .map((row) => Map<String, dynamic>.from(row))
              .toList()
          : <Map<String, dynamic>>[];
      final activeShowroomId =
          showrooms.any((row) => row['id'] == savedShowroomId)
              ? savedShowroomId
              : null;
      if (!mounted) return;
      setState(() {
        _showrooms = showrooms;
        _activeShowroomId = activeShowroomId;
        _dealerUser = user;
        _dealerDocuments = documents;
        _applyBranchProfile();
      });
    } catch (_) {
      // Keep navigation usable if the profile API is temporarily unavailable.
    }
  }

  Map<String, dynamic>? get _activeShowroom {
    for (final showroom in _showrooms) {
      if (showroom['id'] == _activeShowroomId) return showroom;
    }
    return null;
  }

  void _applyBranchProfile() {
    final showroom = _activeShowroom;
    final documents = showroom?['documents'] is Map
        ? Map<String, dynamic>.from(showroom!['documents'] as Map)
        : _dealerDocuments;
    _dealerAvailable = showroom?['is_available'] == true;
    _store.replaceRuntimeProfile({
      'name': showroom?['name'] ??
          (_showrooms.length > 1 ? 'معارض متعددة' : _dealerUser['name'] ?? ''),
      'userName': _dealerUser['name'] ?? '',
      'registration': showroom?['registration'] ?? '',
      'phone': showroom?['phone'] ?? _dealerUser['phone'] ?? '',
      'email': _dealerUser['email'] ?? '',
      'address': showroom?['address'] ?? showroom?['location'] ?? '',
      'location': showroom?['location'] ?? '',
      'verification_status': _dealerUser['verification_status'] ?? '',
      for (final type in const [
        'identity',
        'commercial_register',
        'agency_license',
        'premises_proof'
      ])
        'document_$type': documents[type] is Map
            ? (documents[type] as Map)['name']?.toString() ?? ''
            : '',
    });
  }

  Future<void> _openBranchManager({bool openAddOnStart = false}) async {
    final result = await Navigator.push<int>(
      context,
      MaterialPageRoute<int>(
        builder: (_) => DealerShowroomsScreen(
          selectedShowroomId: _activeShowroomId,
          openAddOnStart: openAddOnStart,
        ),
      ),
    );
    if (!mounted) return;
    List<Map<String, dynamic>> refreshedShowrooms;
    try {
      refreshedShowrooms = await DealerAccountService().showrooms();
    } catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(
          content: Text(
              error is ApiException ? error.message : 'تعذر تحديث الفروع.'),
        ));
      }
      return;
    }
    final requestedId = result == null
        ? _activeShowroomId
        : result < 0
            ? null
            : result;
    final nextId = refreshedShowrooms.any((row) => row['id'] == requestedId)
        ? requestedId
        : null;
    final preferences = await SharedPreferences.getInstance();
    if (nextId == null) {
      await preferences.remove('dealer_active_showroom_id');
    } else {
      await preferences.setInt('dealer_active_showroom_id', nextId);
    }
    setState(() {
      _showrooms = refreshedShowrooms;
      _activeShowroomId = nextId;
      _store.replaceOrders([]);
      _applyBranchProfile();
      if (openAddOnStart) {
        _showroomChooserVisible = true;
      } else if (result != null) {
        _showroomChooserVisible = nextId == null;
      }
    });
  }

  Future<void> _selectShowroom(int? id) async {
    final preferences = await SharedPreferences.getInstance();
    if (id == null) {
      await preferences.remove('dealer_active_showroom_id');
    } else {
      await preferences.setInt('dealer_active_showroom_id', id);
    }
    if (!mounted) return;
    setState(() {
      _activeShowroomId = id;
      _showroomChooserVisible = id == null;
      _store.replaceOrders([]);
      _applyBranchProfile();
    });
  }

  void _openTab(int tab) => setState(() {
        _tab = tab;
        if (tab == 1) _showroomChooserVisible = true;
      });

  Future<void> _reloadShowrooms() async {
    final rows = await DealerAccountService().showrooms();
    if (!mounted) return;
    setState(() => _showrooms = rows);
  }

  Future<void> _deleteShowroom(Map<String, dynamic> showroom) async {
    final id = (showroom['id'] as num?)?.toInt();
    if (id == null) return;
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('حذف المعرض'),
        content: const Text(
          'ستبقى السيارات المرتبطة بالمعرض في حسابك لكن سيُزال ارتباطها به. كما سيُحذف سجل وثائق هذا المعرض. هل تريد المتابعة؟',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialogContext, false),
            child: const Text('إلغاء'),
          ),
          FilledButton(
            style: FilledButton.styleFrom(backgroundColor: AppColors.error),
            onPressed: () => Navigator.pop(dialogContext, true),
            child: const Text('حذف المعرض'),
          ),
        ],
      ),
    );
    if (confirmed != true) return;
    try {
      await DealerAccountService().deleteShowroom(id);
      final rows = await DealerAccountService().showrooms();
      final activeWasDeleted = _activeShowroomId == id;
      if (activeWasDeleted) {
        final preferences = await SharedPreferences.getInstance();
        final nextId = rows.isEmpty ? null : (rows.first['id'] as num).toInt();
        if (nextId == null) {
          await preferences.remove('dealer_active_showroom_id');
        } else {
          await preferences.setInt('dealer_active_showroom_id', nextId);
        }
        _activeShowroomId = nextId;
        _store.replaceOrders([]);
        _applyBranchProfile();
      }
      if (!mounted) return;
      setState(() {
        _showrooms = rows;
        if (activeWasDeleted) _showroomChooserVisible = true;
      });
      ScaffoldMessenger.of(context)
          .showSnackBar(const SnackBar(content: Text('تم حذف المعرض.')));
    } on ApiException catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.message)));
      }
    } catch (_) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('تعذر حذف المعرض. حاول مرة أخرى.')),
        );
      }
    }
  }

  Future<void> _openEditProfile() async {
    if (_activeShowroomId == null) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
        content: Text('اختر الفرع الذي تريد تعديل بياناته.'),
      ));
      return;
    }
    final saved = await Navigator.push<bool>(
      context,
      MaterialPageRoute<bool>(
        builder: (_) => DealerEditProfileScreen(
          store: _store,
          showroomId: _activeShowroomId!,
        ),
      ),
    );
    if (saved != true || !mounted) return;
    try {
      final profile = await DealerAccountService().profile();
      _showrooms = (profile['showrooms'] as List? ?? const [])
          .whereType<Map>()
          .map((row) => Map<String, dynamic>.from(row))
          .toList();
      _dealerUser = profile['user'] is Map
          ? Map<String, dynamic>.from(profile['user'] as Map)
          : _dealerUser;
      _dealerDocuments = profile['documents'] is Map
          ? Map<String, dynamic>.from(profile['documents'] as Map)
          : _dealerDocuments;
      setState(_applyBranchProfile);
    } catch (_) {
      // The edit screen already saved the server data; current view remains valid.
    }
  }

  static const _titles = [
    'لوحة التحكم',
    'سياراتي / المعرض',
    'الحجوزات والطلبات',
    'الرسائل',
    'الملف الشخصي',
  ];

  @override
  Widget build(BuildContext context) => FutureBuilder<void>(
        future: _ready,
        builder: (context, snapshot) => Scaffold(
          appBar: AppBar(
            centerTitle: true,
            title: Text(_titles[_tab],
                maxLines: 1, overflow: TextOverflow.ellipsis),
            actions: [
              const CurrencyMenuButton(),
              if (_tab < 4)
                IconButton(
                  tooltip: 'الإشعارات',
                  onPressed: _openNotifications,
                  icon: const Icon(Icons.notifications_none),
                ),
            ],
          ),
          body: snapshot.connectionState != ConnectionState.done
              ? const Center(
                  child: CircularProgressIndicator(color: AppColors.brand))
              : AnimatedBuilder(
                  animation:
                      Listenable.merge([_store, CurrencyDisplay.instance]),
                  builder: (context, _) => IndexedStack(
                    index: _tab,
                    children: [
                      DealerDashboardScreen(
                        key: ValueKey('dashboard-$_activeShowroomId'),
                        store: _store,
                        showroomId: _activeShowroomId,
                        isActive: _tab == 0,
                        onOpenTab: _openTab,
                        onAddVehicle: (vehicle) => _addVehicle(vehicle),
                      ),
                      DealerCarsScreen(
                          key: ValueKey('cars-$_activeShowroomId'),
                          store: _store,
                          showroomId: _activeShowroomId,
                          showrooms: _showrooms,
                          showroomChooserVisible: _showroomChooserVisible,
                          onSelectShowroom: _selectShowroom,
                          onAddShowroom: () =>
                              _openBranchManager(openAddOnStart: true),
                          onDeleteShowroom: _deleteShowroom,
                          onReloadShowrooms: _reloadShowrooms,
                          onAddVehicle: (vehicle) => _addVehicle(vehicle)),
                      DealerOrdersScreen(
                          key: ValueKey('orders-$_activeShowroomId'),
                          store: _store,
                          showroomId: _activeShowroomId),
                      DealerConversationsScreen(onOpen: _openChat),
                      DealerProfileScreen(
                        store: _store,
                        onSettings: _openSettings,
                        onNotifications: _openNotifications,
                        onEditProfile: _openEditProfile,
                        onLogout: _logout,
                        isAvailable: _dealerAvailable,
                        activeShowroomId: _activeShowroomId,
                        availabilitySaving: _availabilitySaving,
                        onAvailabilityChanged: _setDealerAvailability,
                      ),
                    ],
                  ),
                ),
          bottomNavigationBar: UnifiedBottomNavBar(
              index: _tab, items: _dealerTabs, onTap: _openTab),
        ),
      );

  Future<void> _addVehicle([DealerVehicle? vehicle]) async {
    if (_activeShowroomId != null &&
        _activeShowroom?['review_status'] != 'approved') {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
        content: Text('لا يمكن إضافة سيارة قبل اعتماد الفرع من الإدارة.'),
      ));
      return;
    }
    await Navigator.push<bool>(
      context,
      MaterialPageRoute<bool>(
        builder: (_) => DealerVehicleFormScreen(
            vehicle: vehicle, showroomId: _activeShowroomId),
      ),
    );
  }

  Future<void> _setDealerAvailability(bool value) async {
    if (_activeShowroomId == null) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
        content: Text('اختر فرعًا لتغيير حالة توفره.'),
      ));
      return;
    }
    final previous = _dealerAvailable;
    setState(() {
      _dealerAvailable = value;
      _availabilitySaving = true;
    });
    try {
      final updated = await DealerAccountService()
          .updateShowroomAvailability(_activeShowroomId!, value);
      final index =
          _showrooms.indexWhere((row) => row['id'] == _activeShowroomId);
      if (index >= 0) _showrooms[index] = updated;
      _dealerAvailable = updated['is_available'] == true;
    } on ApiException catch (error) {
      _dealerAvailable = previous;
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.message)));
      }
    } catch (_) {
      _dealerAvailable = previous;
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('تعذر حفظ حالة التوفر.')),
        );
      }
    } finally {
      if (mounted) setState(() => _availabilitySaving = false);
    }
  }

  Future<void> _openChat(CustomerConversation conversation) async {
    await Navigator.push<void>(
      context,
      MaterialPageRoute<void>(
        builder: (_) => DealerChatRoomScreen(conversation: conversation),
      ),
    );
  }

  void _openNotifications() => Navigator.push<void>(
        context,
        MaterialPageRoute<void>(
            builder: (_) => const DealerNotificationsScreen()),
      );

  void _openSettings() => Navigator.push<void>(
        context,
        MaterialPageRoute<void>(
            builder: (_) => DealerSettingsScreen(
                store: _store, onEditProfile: _openEditProfile)),
      );

  Future<void> _logout() async {
    final confirmed = await showLogoutConfirmationDialog(context);
    if (!confirmed || !mounted) return;
    await AuthenticatedSessionCleanup.clear();
    if (!mounted) return;
    AuthenticatedSessionCleanup.returnToAccountSelection(context);
  }
}

class DealerDashboardScreen extends StatefulWidget {
  const DealerDashboardScreen({
    super.key,
    required this.store,
    required this.onOpenTab,
    required this.onAddVehicle,
    required this.showroomId,
    required this.isActive,
  });
  final DealerLocalStore store;
  final ValueChanged<int> onOpenTab;
  final ValueChanged<DealerVehicle?> onAddVehicle;
  final int? showroomId;
  final bool isActive;

  @override
  State<DealerDashboardScreen> createState() => _DealerDashboardScreenState();
}

class _DealerDashboardScreenState extends State<DealerDashboardScreen> {
  final _carsApi = DealerCarService();
  late Future<List<DealerVehicle>> _cars =
      _carsApi.list(showroomId: widget.showroomId);

  @override
  void initState() {
    super.initState();
    _loadBranchOrders();
  }

  @override
  void didUpdateWidget(covariant DealerDashboardScreen oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (widget.isActive && !oldWidget.isActive) {
      _reloadCars();
      _loadBranchOrders();
    }
  }

  Future<void> _loadBranchOrders() async {
    try {
      final requestedShowroomId = widget.showroomId;
      final orders =
          await DealerBookingService().list(showroomId: requestedShowroomId);
      if (!mounted || requestedShowroomId != widget.showroomId) return;
      widget.store.replaceOrders(orders);
    } catch (_) {
      // The dashboard remains usable; the orders tab surfaces API errors.
    }
  }

  Future<void> _reloadCars() async {
    setState(() => _cars = _carsApi.list(showroomId: widget.showroomId));
    await Future.wait([_cars, _loadBranchOrders()]);
  }

  @override
  Widget build(BuildContext context) {
    final recentOrder =
        widget.store.orders.isEmpty ? null : widget.store.orders.first;
    final hour = DateTime.now().hour;
    final greeting = hour >= 5 && hour < 12
        ? 'صباح الخير'
        : hour >= 12 && hour < 17
            ? 'مساء الخير'
            : 'مساء الخير';
    final pendingOrders = widget.store.orders
        .where((order) =>
            order.statusCode == 'pending' ||
            order.statusCode == 'pending_deposit')
        .length;
    return FutureBuilder<List<DealerVehicle>>(
      future: _cars,
      builder: (context, snapshot) {
        final vehicles = snapshot.data ?? const <DealerVehicle>[];
        final publishedCars =
            vehicles.where((vehicle) => vehicle.available).length;
        final unavailableCars =
            vehicles.where((vehicle) => !vehicle.available).length;
        return RefreshIndicator(
          onRefresh: _reloadCars,
          child: ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: const EdgeInsets.fromLTRB(24, 16, 24, 24),
            children: [
              Container(
                padding:
                    const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
                decoration: BoxDecoration(
                  color: AppColors.mint,
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(color: AppColors.border),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Text(
                        '$greeting، ${widget.store.profile['name'] ?? 'معرض السيارات'}',
                        textAlign: TextAlign.right,
                        style:
                            AppTextStyles.h3.copyWith(color: AppColors.brand)),
                    const SizedBox(height: 6),
                    Text('إليك ملخص نشاط معرضك اليوم',
                        textAlign: TextAlign.right,
                        style: AppTextStyles.body.copyWith(
                          color: AppColors.secondary,
                        )),
                  ],
                ),
              ),
              const SizedBox(height: 12),
              LayoutBuilder(builder: (context, constraints) {
                final cards = [
                  DashboardSummaryCard(
                      title: 'السيارات',
                      icon: Icons.directions_car_outlined,
                      primaryLabel: 'إجمالي السيارات',
                      primaryValue: '${vehicles.length}',
                      segments: [
                        DashboardSegment(publishedCars, AppColors.success),
                        DashboardSegment(
                            unavailableCars, DashboardTones.neutral),
                      ],
                      statRows: [
                        [
                          DashboardStat('متاحة للبيع', publishedCars,
                              AppColors.success, DashboardTones.successSurface),
                          DashboardStat(
                              'غير متاحة',
                              unavailableCars,
                              DashboardTones.neutral,
                              DashboardTones.neutralSurface),
                        ]
                      ]),
                  DashboardSummaryCard(
                      title: 'الحجوزات',
                      icon: Icons.event_note_outlined,
                      primaryLabel: 'إجمالي الحجوزات',
                      primaryValue: '${widget.store.orders.length}',
                      segments: [
                        DashboardSegment(pendingOrders, AppColors.warning),
                        DashboardSegment(
                            widget.store.orders.length - pendingOrders,
                            AppColors.success),
                      ],
                      statRows: [
                        [
                          DashboardStat('بانتظار التأكيد', pendingOrders,
                              AppColors.warning, DashboardTones.warningSurface),
                          DashboardStat(
                              'بقية الحجوزات',
                              widget.store.orders.length - pendingOrders,
                              AppColors.success,
                              DashboardTones.successSurface),
                        ]
                      ]),
                ];
                if (constraints.maxWidth >= 800 ||
                    MediaQuery.sizeOf(context).width >= 800) {
                  return IntrinsicHeight(
                      child: Row(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Expanded(child: cards[0]),
                      const SizedBox(width: 12),
                      Expanded(child: cards[1]),
                    ],
                  ));
                }
                return Column(children: [
                  cards[0],
                  const SizedBox(height: 12),
                  cards[1],
                ]);
              }),
              const SizedBox(height: 18),
              AppButton(
                label: 'إضافة سيارة جديدة',
                icon: Icons.add_rounded,
                onPressed: () => widget.onAddVehicle(null),
              ),
              const SizedBox(height: 22),
              DealerSectionTitle('حجوزات حديثة',
                  action: 'عرض الكل', onAction: () => widget.onOpenTab(2)),
              if (recentOrder == null)
                const DealerEmptyCard(
                    title: 'لا توجد حجوزات حديثة',
                    description:
                        'ستظهر حجوزات العملاء هنا عند تسجيلها في النظام.')
              else
                DealerOrderCard(
                    order: recentOrder,
                    onTap: () => Navigator.push<void>(
                          context,
                          MaterialPageRoute<void>(
                              builder: (_) => DealerOrderDetailsScreen(
                                  orderId: recentOrder.id,
                                  store: widget.store,
                                  showroomId: widget.showroomId)),
                        )),
              const SizedBox(height: 6),
              DealerSectionTitle('أحدث السيارات',
                  action: 'عرض الكل', onAction: () => widget.onOpenTab(1)),
              if (snapshot.connectionState != ConnectionState.done)
                const Padding(
                  padding: EdgeInsets.all(20),
                  child: Center(
                      child: CircularProgressIndicator(color: AppColors.brand)),
                )
              else if (snapshot.hasError)
                DealerEmptyCard(
                  title: 'تعذر تحميل السيارات',
                  description: snapshot.error is ApiException
                      ? (snapshot.error as ApiException).message
                      : 'تحقق من الاتصال ثم أعد المحاولة.',
                )
              else if (vehicles.isEmpty)
                const DealerEmptyCard(
                  title: 'لا توجد سيارات مضافة',
                  description: 'ستظهر هنا السيارات التي تضيفها إلى المعرض.',
                )
              else
                for (final vehicle in vehicles.take(2))
                  Padding(
                    padding: const EdgeInsets.only(bottom: 10),
                    child: DealerVehicleCard(
                      vehicle: vehicle,
                      compact: true,
                      onTap: () => Navigator.push<void>(
                        context,
                        MaterialPageRoute<void>(
                            builder: (_) => DealerVehicleDetailsScreen(
                                  vehicleId: vehicle.id,
                                  vehicle: vehicle,
                                  onEdit: () => widget.onAddVehicle(vehicle),
                                )),
                      ),
                    ),
                  ),
            ],
          ),
        );
      },
    );
  }
}

class DealerCarsScreen extends StatefulWidget {
  const DealerCarsScreen(
      {super.key,
      required this.store,
      required this.onAddVehicle,
      required this.showroomId,
      required this.showrooms,
      required this.showroomChooserVisible,
      required this.onSelectShowroom,
      required this.onAddShowroom,
      required this.onDeleteShowroom,
      required this.onReloadShowrooms});
  final DealerLocalStore store;
  final Future<void> Function(DealerVehicle?) onAddVehicle;
  final int? showroomId;
  final List<Map<String, dynamic>> showrooms;
  final bool showroomChooserVisible;
  final ValueChanged<int?> onSelectShowroom;
  final VoidCallback onAddShowroom;
  final ValueChanged<Map<String, dynamic>> onDeleteShowroom;
  final Future<void> Function() onReloadShowrooms;

  @override
  State<DealerCarsScreen> createState() => _DealerCarsScreenState();
}

class _DealerCarsScreenState extends State<DealerCarsScreen> {
  String _query = '';
  final _carsApi = DealerCarService();
  late Future<List<DealerVehicle>> _cars =
      _carsApi.list(showroomId: widget.showroomId);

  Future<void> _reload() async {
    setState(() => _cars = _carsApi.list(showroomId: widget.showroomId));
    await _cars;
  }

  @override
  Widget build(BuildContext context) {
    if (widget.showroomChooserVisible) return _showroomChooser();
    return FutureBuilder<List<DealerVehicle>>(
      future: _cars,
      builder: (context, snapshot) {
        if (snapshot.connectionState != ConnectionState.done) {
          return const Center(
              child: CircularProgressIndicator(color: AppColors.brand));
        }
        if (snapshot.hasError) {
          final message = snapshot.error is ApiException
              ? (snapshot.error as ApiException).message
              : 'تعذر تحميل سيارات المعرض. تحقق من الاتصال ثم أعد المحاولة.';
          return Center(
              child: Padding(
                  padding: const EdgeInsets.all(24),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Text(message, textAlign: TextAlign.center),
                      const SizedBox(height: 12),
                      OutlinedButton.icon(
                          onPressed: _reload,
                          icon: const Icon(Icons.refresh),
                          label: const Text('إعادة المحاولة')),
                    ],
                  )));
        }
        final all = snapshot.data ?? const <DealerVehicle>[];
        final vehicles = all
            .where((vehicle) =>
                '${vehicle.make} ${vehicle.model} ${vehicle.year}'
                    .toLowerCase()
                    .contains(_query.toLowerCase()))
            .toList();
        return RefreshIndicator(
            onRefresh: _reload,
            child: ListView(
              physics: const AlwaysScrollableScrollPhysics(),
              padding: const EdgeInsets.fromLTRB(24, 16, 24, 24),
              children: [
                _selectedShowroomHeader(),
                const SizedBox(height: 12),
                dealerSearchField(
                    hint: 'ابحث عن سيارة',
                    onChanged: (value) =>
                        setState(() => _query = value.trim())),
                const SizedBox(height: 12),
                Text(
                    '${all.length} سيارة • ${all.where((v) => v.draft).length} قيد مراجعة',
                    textAlign: TextAlign.right,
                    style: AppTextStyles.caption),
                const SizedBox(height: 12),
                if (vehicles.isEmpty)
                  DealerEmptyCard(
                    title: _query.isEmpty
                        ? 'لا توجد سيارات في المعرض'
                        : 'لا توجد نتائج',
                    description: _query.isEmpty
                        ? 'أضف سيارتك الأولى ليكتشف العملاء خياراتك.'
                        : 'جرّب البحث باسم أو طراز آخر.',
                  ),
                for (final vehicle in vehicles)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 14),
                    child: Column(
                      children: [
                        DealerVehiclePhoto(
                            path: vehicle.primaryImagePath,
                            paths: vehicle.photoPaths,
                            height: 216),
                        const SizedBox(height: 10),
                        DealerVehicleCard(
                            vehicle: vehicle,
                            onTap: () async {
                              final changed = await Navigator.push<bool>(
                                context,
                                MaterialPageRoute<bool>(
                                    builder: (_) => DealerVehicleDetailsScreen(
                                          vehicleId: vehicle.id,
                                          vehicle: vehicle,
                                          onEdit: () async {
                                            await widget.onAddVehicle(vehicle);
                                            if (context.mounted) {
                                              Navigator.pop(context, true);
                                            }
                                          },
                                        )),
                              );
                              if (changed == true) await _reload();
                            }),
                      ],
                    ),
                  ),
                const SizedBox(height: 2),
                AppButton(
                    label: '＋ إضافة سيارة جديدة',
                    onPressed: () async {
                      await widget.onAddVehicle(null);
                      if (context.mounted) await _reload();
                    }),
              ],
            ));
      },
    );
  }

  Widget _showroomChooser() => RefreshIndicator(
        onRefresh: widget.onReloadShowrooms,
        child: ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.fromLTRB(24, 18, 24, 28),
          children: [
            const Text('معارضك',
                textAlign: TextAlign.right, style: AppTextStyles.h1),
            const SizedBox(height: 6),
            const Text('اختر المعرض لعرض بياناته وسياراته وإدارته.',
                textAlign: TextAlign.right, style: AppTextStyles.body),
            const SizedBox(height: 16),
            if (widget.showrooms.isEmpty)
              const DealerEmptyCard(
                title: 'لا توجد معارض بعد',
                description: 'أضف معرضك لبدء إدارة سياراته وبياناته.',
              )
            else
              for (final showroom in widget.showrooms)
                Padding(
                  padding: const EdgeInsets.only(bottom: 10),
                  child: AppCard(
                    child: InkWell(
                      borderRadius: BorderRadius.circular(14),
                      onTap: () {
                        final id = (showroom['id'] as num?)?.toInt();
                        if (id != null) widget.onSelectShowroom(id);
                      },
                      child: Padding(
                        padding: const EdgeInsets.symmetric(vertical: 6),
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Row(
                              children: [
                                const Icon(Icons.chevron_left_rounded,
                                    color: AppColors.secondary, size: 28),
                                const SizedBox(width: 10),
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment:
                                        CrossAxisAlignment.stretch,
                                    children: [
                                      Row(
                                        mainAxisAlignment:
                                            MainAxisAlignment.end,
                                        children: [
                                          Flexible(
                                            child: Text(
                                                '${showroom['name'] ?? 'فرع سيارات'}',
                                                textAlign: TextAlign.right,
                                                style: AppTextStyles.h3),
                                          ),
                                          if (showroom['review_status'] ==
                                              'approved') ...[
                                            const SizedBox(width: 5),
                                            const Icon(Icons.verified,
                                                size: 17,
                                                color: AppColors.brand),
                                          ],
                                        ],
                                      ),
                                      const SizedBox(height: 4),
                                      Text(
                                        '${showroom['location'] ?? ''}${(showroom['address'] ?? '').toString().isEmpty ? '' : ' • ${showroom['address']}'}',
                                        textAlign: TextAlign.right,
                                        maxLines: 2,
                                        overflow: TextOverflow.ellipsis,
                                        style: AppTextStyles.caption,
                                      ),
                                    ],
                                  ),
                                ),
                                const SizedBox(width: 12),
                                _ShowroomThumbnail(showroom: showroom),
                              ],
                            ),
                            const SizedBox(height: 4),
                            Row(
                              children: [
                                if (showroom['review_status'] != 'approved')
                                  AppStatusBadge(
                                    showroom['review_status'] == 'rejected'
                                        ? 'مرفوض'
                                        : 'قيد المراجعة',
                                  ),
                                IconButton(
                                  tooltip: 'حذف المعرض',
                                  onPressed: () =>
                                      widget.onDeleteShowroom(showroom),
                                  icon: const Icon(Icons.delete_outline_rounded,
                                      color: AppColors.error),
                                ),
                              ],
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
                ),
            const SizedBox(height: 8),
            AppButton(
              label: 'إضافة فرع',
              icon: Icons.add_business_outlined,
              onPressed: widget.onAddShowroom,
            ),
          ],
        ),
      );

  Widget _selectedShowroomHeader() {
    final showroom = widget.showrooms
        .where((row) => (row['id'] as num?)?.toInt() == widget.showroomId)
        .firstOrNull;
    return AppCard(
      child: Row(
        children: [
          OutlinedButton.icon(
            onPressed: () => widget.onSelectShowroom(null),
            icon: const Icon(Icons.store_mall_directory_outlined),
            label: const Text('المعارض'),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Text('${showroom?['name'] ?? 'المعرض المحدد'}',
                textAlign: TextAlign.right,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: AppTextStyles.h3),
          ),
        ],
      ),
    );
  }
}

class _ShowroomThumbnail extends StatefulWidget {
  const _ShowroomThumbnail({required this.showroom});

  final Map<String, dynamic> showroom;

  @override
  State<_ShowroomThumbnail> createState() => _ShowroomThumbnailState();
}

class _ShowroomThumbnailState extends State<_ShowroomThumbnail> {
  late Future<Uint8List> _image;

  int? get _showroomId => (widget.showroom['id'] as num?)?.toInt();

  @override
  void initState() {
    super.initState();
    _image = _loadImage();
  }

  @override
  void didUpdateWidget(covariant _ShowroomThumbnail oldWidget) {
    super.didUpdateWidget(oldWidget);
    if ((oldWidget.showroom['id'] as num?)?.toInt() != _showroomId) {
      _image = _loadImage();
    }
  }

  Future<Uint8List> _loadImage() {
    final id = _showroomId;
    if (id == null) return Future.error(StateError('Missing showroom id'));
    // Request by authenticated endpoint directly; some existing API responses
    // omit image_available even though the server has the image stored.
    return DealerAccountService().showroomImage(id);
  }

  @override
  Widget build(BuildContext context) {
    Widget fallback() => Container(
          width: 58,
          height: 58,
          decoration: BoxDecoration(
            color: AppColors.mint,
            borderRadius: BorderRadius.circular(10),
          ),
          child: const Icon(Icons.storefront_outlined,
              color: AppColors.brand, size: 28),
        );
    if (_showroomId == null) return fallback();
    return ClipRRect(
      borderRadius: BorderRadius.circular(10),
      child: SizedBox(
        width: 58,
        height: 58,
        child: FutureBuilder<Uint8List>(
          future: _image,
          builder: (context, snapshot) {
            if (snapshot.hasError) return fallback();
            if (!snapshot.hasData) {
              return const ColoredBox(
                color: AppColors.surface,
                child: Center(
                  child: SizedBox(
                    width: 18,
                    height: 18,
                    child: CircularProgressIndicator(
                        strokeWidth: 2, color: AppColors.brand),
                  ),
                ),
              );
            }
            return Image.memory(snapshot.data!,
                fit: BoxFit.cover, errorBuilder: (_, __, ___) => fallback());
          },
        ),
      ),
    );
  }
}

class DealerVehicleDetailsScreen extends StatefulWidget {
  const DealerVehicleDetailsScreen({
    super.key,
    required this.vehicleId,
    required this.onEdit,
    this.vehicle,
  });
  final String vehicleId;
  final VoidCallback onEdit;
  final DealerVehicle? vehicle;

  @override
  State<DealerVehicleDetailsScreen> createState() =>
      _DealerVehicleDetailsScreenState();
}

class _DealerVehicleDetailsScreenState
    extends State<DealerVehicleDetailsScreen> {
  bool _availabilitySaving = false;
  late DealerVehicle _currentVehicle = widget.vehicle ??
      DealerLocalStore.instance.vehicles.firstWhere(
        (item) => item.id == widget.vehicleId,
      );

  Future<void> _toggleAvailability() async {
    if (_availabilitySaving) return;
    setState(() => _availabilitySaving = true);
    try {
      await DealerCarService()
          .setAvailability(_currentVehicle, !_currentVehicle.available);
      if (!mounted) return;
      setState(() => _currentVehicle =
          _currentVehicle.copyWith(available: !_currentVehicle.available));
    } catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(
            content: Text(error is ApiException
                ? error.message
                : 'تعذر تحديث حالة السيارة.')));
      }
    } finally {
      if (mounted) setState(() => _availabilitySaving = false);
    }
  }

  @override
  Widget build(BuildContext context) => _page(context, _currentVehicle);

  Widget _page(BuildContext context, DealerVehicle vehicle) => Scaffold(
        appBar: AppBar(
            automaticallyImplyLeading: false,
            centerTitle: true,
            title: const Text('تفاصيل السيارة'),
            actions: [
              OwnerBackAction(onPressed: () => Navigator.pop(context))
            ]),
        body: ListView(
          padding: const EdgeInsets.fromLTRB(24, 16, 24, 24),
          children: [
            DealerVehiclePhoto(
                path: vehicle.primaryImagePath,
                paths: vehicle.photoPaths,
                height: 260),
            const SizedBox(height: 14),
            Text(vehicle.displayName,
                textAlign: TextAlign.left, style: AppTextStyles.h2),
            const SizedBox(height: 8),
            Directionality(
              textDirection: TextDirection.ltr,
              child: Text(
                  'البطارية ${vehicle.batteryKwh} kWh • مدى البطارية ${vehicle.rangeKm} km',
                  textAlign: TextAlign.right,
                  style: AppTextStyles.body),
            ),
            const SizedBox(height: 8),
            Directionality(
              textDirection: TextDirection.ltr,
              child: Text(
                  'منفذ ${vehicle.connector} • ${vehicle.available ? 'متوفرة للحجز' : 'متوقفة'} • ${CurrencyDisplay.instance.format(vehicle.priceYer.toDouble(), from: vehicle.priceCurrency)}',
                  textAlign: TextAlign.right,
                  style: AppTextStyles.body),
            ),
            const SizedBox(height: 8),
            const Text('السيارة منشورة مباشرة للعملاء',
                textAlign: TextAlign.right, style: AppTextStyles.caption),
            const SizedBox(height: 4),
            Text(
                'الفرع: ${vehicle.showroomName ?? (vehicle.showroomId == null ? 'غير معيّن' : 'فرع #${vehicle.showroomId}')}',
                textAlign: TextAlign.right,
                style: AppTextStyles.caption),
            const SizedBox(height: 18),
            AppButton(label: 'تعديل بيانات السيارة', onPressed: widget.onEdit),
            if (int.tryParse(widget.vehicleId) != null) ...[
              const SizedBox(height: 10),
              AppButton(
                  label: _availabilitySaving
                      ? 'جارٍ تحديث الحالة...'
                      : vehicle.available
                          ? 'إيقاف التوفر'
                          : 'إتاحة السيارة',
                  outlined: true,
                  onPressed: _availabilitySaving ? null : _toggleAvailability),
              const SizedBox(height: 8),
              OutlinedButton(
                  onPressed: () async {
                    final confirmed = await showDialog<bool>(
                        context: context,
                        builder: (dialogContext) => AlertDialog(
                              title: const Text('حذف السيارة'),
                              content: const Text('هل تريد حذف هذه السيارة؟'),
                              actions: [
                                TextButton(
                                    onPressed: () =>
                                        Navigator.pop(dialogContext, false),
                                    child: const Text('إلغاء')),
                                TextButton(
                                    onPressed: () =>
                                        Navigator.pop(dialogContext, true),
                                    child: const Text('حذف'))
                              ],
                            ));
                    if (confirmed != true || !context.mounted) return;
                    try {
                      await DealerCarService().delete(widget.vehicleId);
                      if (context.mounted) Navigator.pop(context, true);
                    } catch (error) {
                      if (context.mounted) {
                        ScaffoldMessenger.of(context).showSnackBar(SnackBar(
                            content: Text(error is ApiException
                                ? error.message
                                : 'تعذر حذف السيارة.')));
                      }
                    }
                  },
                  child: const Text('حذف السيارة')),
            ],
          ],
        ),
      );
}

class DealerVehicleFormScreen extends StatefulWidget {
  const DealerVehicleFormScreen({super.key, this.vehicle, this.showroomId});
  final DealerVehicle? vehicle;
  final int? showroomId;

  @override
  State<DealerVehicleFormScreen> createState() =>
      _DealerVehicleFormScreenState();
}

class _DealerVehicleFormScreenState extends State<DealerVehicleFormScreen> {
  final _formKey = GlobalKey<FormState>();
  late final _make = TextEditingController(text: widget.vehicle?.make ?? '');
  late final _model = TextEditingController(text: widget.vehicle?.model ?? '');
  late final _year = TextEditingController(text: widget.vehicle?.year ?? '');
  late final _battery =
      TextEditingController(text: widget.vehicle?.batteryKwh ?? '');
  late final _range =
      TextEditingController(text: widget.vehicle?.rangeKm ?? '');
  late final _mileage =
      TextEditingController(text: widget.vehicle?.mileageKm ?? '');
  late final _price = TextEditingController(
      text: widget.vehicle == null ? '' : '${widget.vehicle!.priceYer}');
  String _connector = 'CCS2';
  String? _condition;
  int? _selectedShowroomId;
  String _priceCurrency = 'YER';
  List<Map<String, dynamic>> _approvedShowrooms = [];
  bool _loadingShowrooms = false;
  List<String> _photos = [];
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    _connector = widget.vehicle?.connector ?? 'CCS2';
    _priceCurrency = widget.vehicle?.priceCurrency ?? 'YER';
    _condition = switch (widget.vehicle?.condition) {
      'new' => 'new',
      'used' => 'used',
      _ => null,
    };
    _selectedShowroomId = widget.showroomId ?? widget.vehicle?.showroomId;
    if (_selectedShowroomId == null) _loadApprovedShowrooms();
    _photos = [];
  }

  Future<void> _loadApprovedShowrooms() async {
    setState(() => _loadingShowrooms = true);
    try {
      final rows = await DealerAccountService().showrooms();
      if (!mounted) return;
      setState(() => _approvedShowrooms =
          rows.where((row) => row['review_status'] == 'approved').toList());
    } catch (_) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
        content: Text('تعذر تحميل الفروع المعتمدة. تحقق من الاتصال.'),
      ));
    } finally {
      if (mounted) setState(() => _loadingShowrooms = false);
    }
  }

  @override
  void dispose() {
    _make.dispose();
    _model.dispose();
    _year.dispose();
    _battery.dispose();
    _range.dispose();
    _mileage.dispose();
    _price.dispose();
    super.dispose();
  }

  int get _existingPhotoCount => widget.vehicle?.photoPaths.length ?? 0;

  int get _photoSlots {
    final slots = 4 - _existingPhotoCount - _photos.length;
    return slots < 0 ? 0 : slots;
  }

  Future<void> _pickPhotos() async {
    final slots = _photoSlots;
    if (slots == 0) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
            content: Text('وصلت السيارة إلى الحد الأقصى وهو 4 صور.')),
      );
      return;
    }
    final result = await FilePicker.platform
        .pickFiles(type: FileType.image, allowMultiple: true);
    if (!mounted || result == null) return;
    final picked = result.files
        .where((file) => file.path != null && !_photos.contains(file.path))
        .map((file) => file.path!)
        .toList();
    setState(() => _photos = [..._photos, ...picked.take(slots)]);
    if (picked.length > slots && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
            content:
                Text('يمكن إضافة $slots صورة إضافية فقط؛ الحد الكلي 4 صور.')),
      );
    }
  }

  void _removePhoto(String path) => setState(() => _photos.remove(path));

  Widget _showroomField() {
    if (_loadingShowrooms) {
      return const Center(child: CircularProgressIndicator());
    }
    if (_approvedShowrooms.isEmpty) {
      return const Text(
          'لا يوجد فرع معتمد. أرسل الفرع للمراجعة وانتظر اعتماده.');
    }
    return DropdownButtonFormField<int>(
      value: _approvedShowrooms.any((row) => row['id'] == _selectedShowroomId)
          ? _selectedShowroomId
          : null,
      decoration: const InputDecoration(labelText: 'اختر الفرع المعتمد'),
      items: _approvedShowrooms
          .map((row) => DropdownMenuItem<int>(
                value: row['id'] as int,
                child: Text('${row['name'] ?? 'فرع'}'),
              ))
          .toList(),
      onChanged: (value) => setState(() => _selectedShowroomId = value),
    );
  }

  Widget _selectedPhotoPreviews() => Wrap(
        spacing: 8,
        runSpacing: 8,
        children: [
          for (final path in _photos)
            Stack(
              children: [
                ClipRRect(
                  borderRadius: BorderRadius.circular(10),
                  child: SizedBox(
                    width: 88,
                    height: 76,
                    child: Image.file(
                      File(path),
                      fit: BoxFit.cover,
                      errorBuilder: (_, __, ___) =>
                          const Icon(Icons.broken_image_outlined),
                    ),
                  ),
                ),
                PositionedDirectional(
                  top: 2,
                  end: 2,
                  child: IconButton.filled(
                    visualDensity: VisualDensity.compact,
                    style: IconButton.styleFrom(
                      backgroundColor: Colors.black.withOpacity(.65),
                      foregroundColor: Colors.white,
                    ),
                    onPressed: () => _removePhoto(path),
                    icon: const Icon(Icons.close, size: 16),
                    tooltip: 'حذف الصورة المختارة',
                  ),
                ),
              ],
            ),
        ],
      );

  Future<void> _save() async {
    if (!_formKey.currentState!.validate()) return;
    if (_selectedShowroomId == null) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
        content: Text('اختر الفرع الذي ستُسجل السيارة تحته.'),
      ));
      return;
    }
    final price = double.tryParse(_price.text.replaceAll(',', ''));
    if (price == null || price <= 0) {
      ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('أدخل سعراً صحيحاً للسيارة.')));
      return;
    }
    setState(() => _busy = true);
    final old = widget.vehicle;
    final isExistingApiCar = old != null && int.tryParse(old.id) != null;
    try {
      await DealerCarService().save(
        old: isExistingApiCar ? old : null,
        fields: {
          'showroom_id': '$_selectedShowroomId',
          'manufacturer': _make.text.trim(),
          'model': _model.text.trim(),
          'year': _year.text.trim(),
          'battery_kwh': _battery.text.trim(),
          'range_km': _range.text.trim(),
          'mileage_km': _mileage.text.trim(),
          'condition': _condition ?? '',
          'connector': _connector,
          'price': price.toStringAsFixed(2),
          'price_currency': _priceCurrency,
          'car_status': old?.available == false ? 'unavailable' : 'available',
        },
        imagePaths: _photos,
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(
        content: Text(isExistingApiCar
            ? 'تم حفظ التعديلات بنجاح.'
            : 'تم نشر السيارة مباشرة.'),
      ));
      Navigator.pop(context, true);
    } catch (error) {
      if (!mounted) return;
      setState(() => _busy = false);
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(
        content: Text(error is ApiException
            ? error.message
            : 'تعذر حفظ السيارة. تحقق من الاتصال وحاول مجددًا.'),
      ));
    }
  }

  Widget _input(String label, TextEditingController controller,
          {bool numeric = false}) =>
      Padding(
        padding: const EdgeInsets.only(bottom: 10),
        child: AppCard(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(label,
                  textAlign: TextAlign.right, style: AppTextStyles.label),
              const SizedBox(height: 8),
              Directionality(
                textDirection: numeric ? TextDirection.ltr : TextDirection.rtl,
                child: TextFormField(
                  controller: controller,
                  keyboardType: numeric
                      ? const TextInputType.numberWithOptions(decimal: true)
                      : null,
                  textAlign: numeric ? TextAlign.left : TextAlign.right,
                  validator: (value) => value == null || value.trim().isEmpty
                      ? 'هذا الحقل مطلوب'
                      : null,
                  decoration: const InputDecoration(),
                ),
              ),
            ],
          ),
        ),
      );

  @override
  Widget build(BuildContext context) => Scaffold(
        resizeToAvoidBottomInset: true,
        appBar: AppBar(
            automaticallyImplyLeading: false,
            centerTitle: true,
            title: Text(widget.vehicle == null
                ? 'إضافة سيارة جديدة'
                : 'تعديل بيانات السيارة'),
            actions: [
              OwnerBackAction(onPressed: () => Navigator.pop(context))
            ]),
        body: Form(
          key: _formKey,
          child: ListView(
            padding: const EdgeInsets.fromLTRB(24, 16, 24, 24),
            children: [
              const DealerSectionTitle('المعلومات الأساسية'),
              _input('الشركة والطراز', _make),
              _input('اسم الطراز', _model),
              _input('سنة الصنع', _year, numeric: true),
              const DealerSectionTitle('المواصفات الفنية والشحن'),
              _input('البطارية (kWh)', _battery, numeric: true),
              _input('مدى البطارية (km)', _range, numeric: true),
              _input('المسافة المقطوعة (km)', _mileage, numeric: true),
              AppCard(
                child: DropdownButtonFormField<String>(
                  value: _condition,
                  decoration: const InputDecoration(labelText: 'حالة السيارة'),
                  validator: (value) =>
                      value == null ? 'اختر حالة السيارة' : null,
                  items: const [
                    DropdownMenuItem(value: 'new', child: Text('جديدة')),
                    DropdownMenuItem(value: 'used', child: Text('مستعملة')),
                  ],
                  onChanged: (value) => setState(() => _condition = value),
                ),
              ),
              AppCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    const Text('نوع منفذ الشحن',
                        textAlign: TextAlign.right, style: AppTextStyles.label),
                    DropdownButtonFormField<String>(
                      value: _connector,
                      items: const [
                        DropdownMenuItem(value: 'CCS2', child: Text('CCS2')),
                        DropdownMenuItem(value: 'GB/T', child: Text('GB/T')),
                        DropdownMenuItem(
                            value: 'CHAdeMO', child: Text('CHAdeMO')),
                      ],
                      onChanged: (value) =>
                          setState(() => _connector = value ?? _connector),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 12),
              const DealerSectionTitle('السعر والصور'),
              if (widget.showroomId == null) ...[
                AppCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      const Text('فرع السيارة',
                          textAlign: TextAlign.right,
                          style: AppTextStyles.label),
                      const SizedBox(height: 8),
                      _showroomField(),
                    ],
                  ),
                ),
                const SizedBox(height: 12),
              ],
              AppCard(
                child: DropdownButtonFormField<String>(
                  value: _priceCurrency,
                  decoration:
                      const InputDecoration(labelText: 'عملة سعر السيارة'),
                  items: const [
                    DropdownMenuItem(
                        value: 'USD', child: Text('USD — دولار أمريكي')),
                    DropdownMenuItem(
                        value: 'SAR', child: Text('SAR — ريال سعودي')),
                    DropdownMenuItem(
                        value: 'YER', child: Text('YER — ريال يمني')),
                  ],
                  onChanged: (value) =>
                      setState(() => _priceCurrency = value ?? _priceCurrency),
                ),
              ),
              _input('السعر ($_priceCurrency)', _price, numeric: true),
              AppCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    const Text('صور السيارة',
                        textAlign: TextAlign.right, style: AppTextStyles.label),
                    const SizedBox(height: 8),
                    if (widget.vehicle?.photoPaths.isNotEmpty == true) ...[
                      Text(
                        'الصور الحالية محفوظة على الخادم (${widget.vehicle!.photoPaths.length})',
                        textAlign: TextAlign.right,
                        style: AppTextStyles.caption,
                      ),
                      const SizedBox(height: 8),
                      DealerVehiclePhoto(
                        path: widget.vehicle!.primaryImagePath,
                        paths: widget.vehicle!.photoPaths,
                        height: 145,
                      ),
                      const SizedBox(height: 10),
                    ],
                    OutlinedButton.icon(
                      onPressed: _photoSlots == 0 ? null : _pickPhotos,
                      icon: const Icon(Icons.add_photo_alternate_outlined),
                      label: Text(_photoSlots == 0
                          ? 'اكتمل الحد الأقصى (4/4)'
                          : '＋ اختر صورًا (${_existingPhotoCount + _photos.length}/4)'),
                    ),
                    if (_photos.isNotEmpty) ...[
                      const SizedBox(height: 8),
                      _selectedPhotoPreviews(),
                    ],
                    const SizedBox(height: 4),
                    Text(
                      'يمكن حفظ 4 صور إجمالًا. الصور الموجودة لا تُحذف عند إضافة صور جديدة.',
                      textAlign: TextAlign.right,
                      style: AppTextStyles.caption,
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 16),
              AppButton(
                  label: _busy ? 'جارٍ الحفظ…' : 'حفظ بيانات السيارة',
                  onPressed: _busy ? null : _save),
            ],
          ),
        ),
      );
}

class DealerOrdersScreen extends StatefulWidget {
  const DealerOrdersScreen(
      {super.key, required this.store, required this.showroomId});
  final DealerLocalStore store;
  final int? showroomId;

  @override
  State<DealerOrdersScreen> createState() => _DealerOrdersScreenState();
}

class _DealerOrdersScreenState extends State<DealerOrdersScreen> {
  String _query = '';
  String _filter = 'الكل';
  bool _loading = true;
  String? _error;
  final _bookingsApi = DealerBookingService();
  static const _filters = [
    'الكل',
    'جديدة',
    'بانتظار العربون',
    'قيد التنفيذ',
    'مكتملة',
    'ملغاة'
  ];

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
      final requestedShowroomId = widget.showroomId;
      final orders = await _bookingsApi.list(showroomId: requestedShowroomId);
      if (!mounted || requestedShowroomId != widget.showroomId) return;
      widget.store.replaceOrders(orders);
    } catch (error) {
      _error = error is ApiException
          ? error.message
          : 'تعذر تحميل الحجوزات من الخادم. تحقق من الاتصال وحاول مجددًا.';
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final statusCode = switch (_filter) {
      'جديدة' => 'pending',
      'بانتظار العربون' => 'pending_deposit',
      'قيد التنفيذ' => 'confirmed',
      'مكتملة' => 'completed',
      'ملغاة' => 'cancelled',
      _ => '',
    };
    final orders = widget.store.orders
        .where((order) =>
            (_filter == 'الكل' || order.statusCode == statusCode) &&
            '${order.customer} ${order.vehicleName} ${order.id}'
                .toLowerCase()
                .contains(_query.toLowerCase()))
        .toList();
    if (_loading && widget.store.orders.isEmpty) {
      return const Center(
          child: CircularProgressIndicator(color: AppColors.brand));
    }
    if (_error != null && widget.store.orders.isEmpty) {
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
    return ListView(
      padding: const EdgeInsets.fromLTRB(24, 16, 24, 24),
      children: [
        Align(
          alignment: AlignmentDirectional.centerStart,
          child: TextButton.icon(
            onPressed: _loading ? null : _refresh,
            icon: const Icon(Icons.refresh),
            label: const Text('تحديث'),
          ),
        ),
        if (_error != null)
          Padding(
            padding: const EdgeInsets.only(bottom: 8),
            child: Text(_error!,
                textAlign: TextAlign.right,
                style: const TextStyle(color: AppColors.error)),
          ),
        dealerSearchField(
            hint: 'ابحث باسم العميل أو السيارة',
            onChanged: (value) => setState(() => _query = value.trim())),
        const SizedBox(height: 14),
        const Text('حجوزات العملاء',
            textAlign: TextAlign.right, style: AppTextStyles.label),
        const SizedBox(height: 10),
        SizedBox(
          width: double.infinity,
          child: AppButton(
              label: 'الكل (${widget.store.orders.length})',
              onPressed: () => setState(() => _filter = 'الكل')),
        ),
        const SizedBox(height: 8),
        for (final row in [
          _filters.sublist(1, 3),
          _filters.sublist(3, 5),
        ])
          Padding(
            padding: const EdgeInsets.only(bottom: 8),
            child: Row(
              children: [
                for (var i = 0; i < row.length; i++) ...[
                  if (i > 0) const SizedBox(width: 8),
                  Expanded(
                    child: OutlinedButton(
                      onPressed: () => setState(() => _filter = row[i]),
                      style: OutlinedButton.styleFrom(
                        foregroundColor: AppColors.brand,
                        side: const BorderSide(color: AppColors.border),
                        minimumSize: const Size.fromHeight(48),
                      ),
                      child: Text(row[i]),
                    ),
                  ),
                ],
              ],
            ),
          ),
        const SizedBox(height: 8),
        if (orders.isEmpty)
          DealerEmptyCard(
              title: _filter == 'الكل'
                  ? 'لا توجد حجوزات حتى الآن'
                  : 'لا توجد حجوزات $_filter',
              description:
                  'ستظهر هنا الحجوزات المسجلة في النظام لسيارات معرضك.'),
        for (final order in orders)
          DealerOrderCard(
              order: order,
              onTap: () => Navigator.push<void>(
                    context,
                    MaterialPageRoute<void>(
                        builder: (_) => DealerOrderDetailsScreen(
                            orderId: order.id,
                            store: widget.store,
                            showroomId: widget.showroomId)),
                  )),
      ],
    );
  }
}

class DealerOrderDetailsScreen extends StatefulWidget {
  const DealerOrderDetailsScreen(
      {super.key, required this.orderId, required this.store, this.showroomId});
  final String orderId;
  final DealerLocalStore store;
  final int? showroomId;

  @override
  State<DealerOrderDetailsScreen> createState() =>
      _DealerOrderDetailsScreenState();
}

class _DealerOrderDetailsScreenState extends State<DealerOrderDetailsScreen> {
  final _bookingsApi = DealerBookingService();
  bool _loading = true;
  bool _busy = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _loadDetails();
  }

  Future<void> _loadDetails() async {
    try {
      widget.store.replaceOrder(await _bookingsApi.show(widget.orderId,
          showroomId: widget.showroomId));
      _error = null;
    } catch (error) {
      _error =
          error is ApiException ? error.message : 'تعذر تحميل تفاصيل الحجز.';
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _changeStatus(DealerOrder order, String status) async {
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      widget.store.replaceOrder(await _bookingsApi
          .updateStatus(order.id, status, showroomId: widget.showroomId));
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('تم تحديث حالة الحجز.')),
        );
      }
    } catch (error) {
      _error = error is ApiException
          ? error.message
          : 'تعذر تحديث الحجز. تحقق من الاتصال وحاول مجددًا.';
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) => AnimatedBuilder(
        animation: widget.store,
        builder: (context, _) {
          final matches = widget.store.orders
              .where((item) => item.id == widget.orderId)
              .toList();
          if (matches.isEmpty && _loading) {
            return const Scaffold(
                body: Center(
                    child: CircularProgressIndicator(color: AppColors.brand)));
          }
          if (matches.isEmpty) {
            return Scaffold(
              appBar: AppBar(
                title: const Text('تفاصيل الحجز'),
                actions: [
                  OwnerBackAction(onPressed: () => Navigator.pop(context))
                ],
              ),
              body: Center(
                child: Padding(
                  padding: const EdgeInsets.all(24),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Text(_error ?? 'الحجز غير موجود.',
                          textAlign: TextAlign.center),
                      const SizedBox(height: 12),
                      OutlinedButton.icon(
                        onPressed: _loading ? null : _loadDetails,
                        icon: const Icon(Icons.refresh),
                        label: const Text('إعادة المحاولة'),
                      ),
                    ],
                  ),
                ),
              ),
            );
          }
          final order = matches.first;
          return Scaffold(
            appBar: AppBar(
                automaticallyImplyLeading: false,
                centerTitle: true,
                title: const Text('تفاصيل الطلب'),
                actions: [
                  OwnerBackAction(onPressed: () => Navigator.pop(context))
                ]),
            body: ListView(
              padding: const EdgeInsets.fromLTRB(24, 16, 24, 24),
              children: [
                Align(
                    alignment: AlignmentDirectional.centerStart,
                    child: AppStatusBadge(order.status)),
                const SizedBox(height: 12),
                Directionality(
                  textDirection: TextDirection.ltr,
                  child: Text(
                      [order.customer, order.phone, order.city]
                          .where((value) => value.trim().isNotEmpty)
                          .join(' • '),
                      textAlign: TextAlign.right,
                      style: AppTextStyles.body),
                ),
                const SizedBox(height: 12),
                DealerVehiclePhoto(
                  path: order.photoPaths.isEmpty ? '' : order.photoPaths.first,
                  paths: order.photoPaths,
                ),
                const SizedBox(height: 12),
                AppCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Text(order.vehicleName,
                          textAlign: TextAlign.right,
                          style: AppTextStyles.bodyMedium),
                      const SizedBox(height: 8),
                      Directionality(
                        textDirection: TextDirection.ltr,
                        child: Text(
                            CurrencyDisplay.instance.format(
                                order.priceYer.toDouble(),
                                from: order.priceCurrency),
                            textAlign: TextAlign.right,
                            style: AppTextStyles.h3),
                      ),
                      const SizedBox(height: 6),
                      Text(order.connector,
                          textAlign: TextAlign.right,
                          style: AppTextStyles.caption),
                    ],
                  ),
                ),
                const SizedBox(height: 14),
                if (order.payment.isNotEmpty)
                  Text('الدفع • ${order.payment}',
                      textAlign: TextAlign.right, style: AppTextStyles.body),
                if (_error != null)
                  Text(_error!,
                      textAlign: TextAlign.right,
                      style: const TextStyle(color: AppColors.error)),
                const SizedBox(height: 14),
                if (order.statusCode == 'pending') ...[
                  AppButton(
                      label: 'تأكيد الحجز',
                      onPressed: _busy
                          ? null
                          : () => _changeStatus(order, 'confirmed')),
                  const SizedBox(height: 8),
                  AppButton(
                    label: 'رفض الحجز',
                    danger: true,
                    onPressed:
                        _busy ? null : () => _changeStatus(order, 'cancelled'),
                  ),
                ],
                if (order.statusCode == 'pending_deposit')
                  AppButton(
                    label: 'إلغاء طلب العربون',
                    danger: true,
                    onPressed:
                        _busy ? null : () => _changeStatus(order, 'cancelled'),
                  ),
                if (order.statusCode == 'confirmed')
                  AppButton(
                      label: 'تحديد كمكتمل',
                      onPressed: _busy
                          ? null
                          : () => _changeStatus(order, 'completed')),
              ],
            ),
          );
        },
      );
}

class DealerProfileScreen extends StatelessWidget {
  const DealerProfileScreen({
    super.key,
    required this.store,
    required this.onSettings,
    required this.onNotifications,
    required this.onEditProfile,
    required this.onLogout,
    required this.isAvailable,
    required this.availabilitySaving,
    required this.onAvailabilityChanged,
    required this.activeShowroomId,
  });
  final DealerLocalStore store;
  final VoidCallback onSettings, onNotifications, onLogout, onEditProfile;
  final bool isAvailable, availabilitySaving;
  final ValueChanged<bool> onAvailabilityChanged;
  final int? activeShowroomId;

  @override
  Widget build(BuildContext context) {
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        AccountProfileHeader(
          name: store.profile['name']?.trim().isNotEmpty == true
              ? store.profile['name']!
              : 'معرض السيارات',
          avatar: _DealerProfileAvatar(showroomId: activeShowroomId),
          subtitle: store.profile['phone'],
          detail: store.profile['verification_status'] == 'approved'
              ? null
              : AppStatusBadge(
                  store.profile['verification_status'] == 'rejected'
                      ? 'الحساب مرفوض'
                      : 'قيد مراجعة الإدارة'),
        ),
        const SizedBox(height: 14),
        AccountMenuCard(children: [
          SwitchListTile(
            contentPadding: const EdgeInsets.symmetric(horizontal: 4),
            secondary:
                const Icon(Icons.storefront_outlined, color: AppColors.brand),
            title:
                const Text('المعرض متوفر حالياً', textAlign: TextAlign.right),
            subtitle: Text(
                activeShowroomId == null
                    ? 'اختر فرعًا لإدارة توفره للعملاء'
                    : isAvailable
                        ? 'يظهر هذا الفرع للعملاء كمتاح'
                        : 'هذا الفرع غير متاح للعملاء',
                textAlign: TextAlign.right,
                style: AppTextStyles.caption),
            value: isAvailable,
            onChanged: availabilitySaving || activeShowroomId == null
                ? null
                : onAvailabilityChanged,
          ),
          _profileLink('الوثائق والمتطلبات', Icons.description_outlined, () {
            Navigator.push<void>(
              context,
              MaterialPageRoute<void>(
                builder: (_) => const DealerDocumentUploadScreen.profile(),
              ),
            );
          }),
          _profileLink('إعدادات الحساب', Icons.settings_outlined, onSettings),
          _profileLink('الإشعارات', Icons.notifications_none, onNotifications),
          _profileLink(
            'التقييمات',
            Icons.star_border,
            () => Navigator.push<void>(
              context,
              MaterialPageRoute<void>(
                  builder: (_) =>
                      DealerRatingsScreen(showroomId: activeShowroomId)),
            ),
          ),
          _profileLink(
            'السياسة والخصوصية',
            Icons.privacy_tip_outlined,
            () => Navigator.push<void>(
              context,
              MaterialPageRoute<void>(
                builder: (_) =>
                    const DealerInfoScreen(title: 'السياسة والخصوصية'),
              ),
            ),
          ),
          _profileLink(
            'المساعدة والدعم',
            Icons.support_agent_outlined,
            () => Navigator.push<void>(
              context,
              MaterialPageRoute<void>(
                  builder: (_) => const DealerSupportScreen()),
            ),
          ),
          AccountMenuRow(
              title: 'تسجيل الخروج',
              icon: Icons.logout_rounded,
              danger: true,
              onTap: onLogout),
        ]),
      ],
    );
  }

  Widget _profileLink(String title, IconData icon, VoidCallback onTap) =>
      AccountMenuRow(title: title, icon: icon, onTap: onTap);
}

class DealerEditProfileScreen extends StatefulWidget {
  const DealerEditProfileScreen(
      {super.key, required this.store, required this.showroomId});
  final DealerLocalStore store;
  final int showroomId;

  @override
  State<DealerEditProfileScreen> createState() =>
      _DealerEditProfileScreenState();
}

class _DealerEditProfileScreenState extends State<DealerEditProfileScreen> {
  late final _name = TextEditingController(text: widget.store.profile['name']);
  late final _registration =
      TextEditingController(text: widget.store.profile['registration']);
  late final _phone =
      TextEditingController(text: widget.store.profile['phone']);
  late final _email =
      TextEditingController(text: widget.store.profile['email']);
  late final _address =
      TextEditingController(text: widget.store.profile['address']);
  String? _imagePath;

  @override
  void dispose() {
    _name.dispose();
    _registration.dispose();
    _phone.dispose();
    _email.dispose();
    _address.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        resizeToAvoidBottomInset: true,
        appBar: AppBar(title: const Text('تعديل بيانات المعرض')),
        body: ListView(
          padding: const EdgeInsets.fromLTRB(24, 16, 24, 24),
          children: [
            _edit('اسم المعرض', _name),
            _edit('رقم السجل التجاري', _registration),
            _edit('رقم التواصل', _phone,
                ltr: true, keyboard: TextInputType.phone),
            _edit('البريد الإلكتروني', _email,
                ltr: true,
                keyboard: TextInputType.emailAddress,
                readOnly: true),
            _edit('العنوان', _address),
            const SizedBox(height: 8),
            StoreImagePicker(
              onChanged: (path) => setState(() => _imagePath = path),
              maxBytes: 5 * 1024 * 1024,
              persistCopy: false,
            ),
            const SizedBox(height: 12),
            AppButton(
                label: _busy ? 'جارٍ الحفظ...' : 'حفظ التعديلات',
                onPressed: _busy ? null : _save),
          ],
        ),
      );

  Widget _edit(String label, TextEditingController controller,
          {bool ltr = false, bool readOnly = false, TextInputType? keyboard}) =>
      Padding(
        padding: const EdgeInsets.only(bottom: 10),
        child: AppCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(label,
                  textAlign: TextAlign.right, style: AppTextStyles.label),
              const SizedBox(height: 8),
              Directionality(
                  textDirection: ltr ? TextDirection.ltr : TextDirection.rtl,
                  child: TextField(
                    controller: controller,
                    keyboardType: keyboard,
                    readOnly: readOnly,
                    textAlign: ltr ? TextAlign.left : TextAlign.right,
                  )),
            ],
          ),
        ),
      );

  bool _busy = false;

  Future<void> _save() async {
    setState(() => _busy = true);
    try {
      final fields = <String, dynamic>{
        'showroom_id': widget.showroomId,
        'showroom_name': _name.text.trim(),
        'commercial_registration_number': _registration.text.trim(),
        'showroom_location': _address.text.trim(),
        'showroom_address': _address.text.trim(),
        'showroom_phone': _phone.text.trim(),
      };
      final data = await DealerAccountService().updateProfile(fields,
          filePaths: _imagePath == null ? const {} : {'image': _imagePath!});
      final user = data['user'] is Map
          ? Map<String, dynamic>.from(data['user'] as Map)
          : <String, dynamic>{};
      final showroom = data['showroom'] is Map
          ? Map<String, dynamic>.from(data['showroom'] as Map)
          : <String, dynamic>{};
      final documents = data['documents'] is Map
          ? Map<String, dynamic>.from(data['documents'] as Map)
          : <String, dynamic>{};
      widget.store.replaceRuntimeProfile({
        'name': showroom['name'] ?? user['name'] ?? '',
        'registration': showroom['registration'] ?? '',
        'phone': user['phone'] ?? '',
        'email': user['email'] ?? '',
        'address': showroom['address'] ?? '',
        'location': showroom['location'] ?? '',
        'verification_status': user['verification_status'] ?? '',
        for (final type in const [
          'identity',
          'commercial_register',
          'agency_license',
          'premises_proof'
        ])
          'document_$type': documents[type] is Map
              ? (documents[type] as Map)['name']?.toString() ?? ''
              : '',
      });
      if (mounted) {
        Navigator.pop(context, true);
      }
    } on ApiException catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.message)));
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }
}

class DealerSettingsScreen extends StatelessWidget {
  const DealerSettingsScreen(
      {super.key, required this.store, required this.onEditProfile});
  final DealerLocalStore store;
  final VoidCallback onEditProfile;

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: const Text('الإعدادات')),
        body: ListView(
          padding: const EdgeInsets.fromLTRB(24, 24, 24, 24),
          children: [
            AppCard(
                child: ListTile(
              contentPadding: EdgeInsets.zero,
              leading: const Icon(Icons.edit_outlined, color: AppColors.brand),
              title: const Text('تعديل بيانات الفرع'),
              trailing: const Icon(Icons.chevron_left),
              onTap: onEditProfile,
            )),
            const SizedBox(height: 16),
            const AppCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Text('لغة التطبيق',
                      textAlign: TextAlign.right, style: AppTextStyles.label),
                  SizedBox(height: 8),
                  Text('العربية',
                      textAlign: TextAlign.right, style: AppTextStyles.body),
                  SizedBox(height: 4),
                  Text('واجهة عربية • اتجاه من اليمين إلى اليسار',
                      textAlign: TextAlign.right, style: AppTextStyles.caption),
                ],
              ),
            ),
            const SizedBox(height: 16),
            AppCard(
              child: ListTile(
                contentPadding: EdgeInsets.zero,
                title:
                    const Text('إعدادات الإشعارات', textAlign: TextAlign.right),
                subtitle: const Text(
                    'طلبات ورسائل العملاء • تخصيص التنبيهات ووسائل الاستلام',
                    textAlign: TextAlign.right),
                trailing: const Icon(Icons.chevron_left_rounded),
                onTap: () => Navigator.push<void>(
                    context,
                    MaterialPageRoute<void>(
                        builder: (_) =>
                            DealerNotificationSettingsScreen(store: store))),
              ),
            ),
            const SizedBox(height: 16),
            OutlinedButton(
                onPressed: () => Navigator.push<void>(
                    context,
                    MaterialPageRoute<void>(
                        builder: (_) => const DealerInfoScreen(
                            title: 'السياسة والخصوصية'))),
                child: const Text('السياسة والخصوصية')),
            const SizedBox(height: 8),
            OutlinedButton(
                onPressed: () => Navigator.push<void>(
                    context,
                    MaterialPageRoute<void>(
                        builder: (_) => const DealerSupportScreen())),
                child: const Text('المساعدة والدعم')),
          ],
        ),
      );
}

class DealerNotificationSettingsScreen extends StatefulWidget {
  const DealerNotificationSettingsScreen({super.key, required this.store});
  final DealerLocalStore store;

  @override
  State<DealerNotificationSettingsScreen> createState() =>
      _DealerNotificationSettingsScreenState();
}

class _DealerNotificationSettingsScreenState
    extends State<DealerNotificationSettingsScreen> {
  late final Map<String, bool> _settings =
      Map.of(widget.store.notificationSettings);
  bool _loading = true;
  bool _saving = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final values = await DealerAccountService().notificationSettings();
      if (!mounted) return;
      setState(() {
        _settings
          ..clear()
          ..addAll(values);
        _loading = false;
      });
    } catch (error) {
      if (!mounted) return;
      setState(() => _loading = false);
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(
          content: Text(error is ApiException
              ? error.message
              : 'تعذر تحميل الإعدادات.')));
    }
  }

  Future<void> _toggle(String key, bool value) async {
    final oldValue = _settings[key] ?? false;
    setState(() {
      _settings[key] = value;
      _saving = true;
    });
    try {
      final updated =
          await DealerAccountService().updateNotificationSettings({key: value});
      if (!mounted) return;
      setState(() {
        _settings
          ..clear()
          ..addAll(updated);
        _saving = false;
      });
    } catch (error) {
      if (!mounted) return;
      setState(() {
        _settings[key] = oldValue;
        _saving = false;
      });
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(
          content: Text(
              error is ApiException ? error.message : 'تعذر حفظ الإعداد.')));
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: const Text('إعدادات الإشعارات')),
        body: _loading
            ? const Center(
                child: CircularProgressIndicator(color: AppColors.brand))
            : ListView(
                padding: const EdgeInsets.all(24),
                children: [
                  _section('أنواع الإشعارات', [
                    _switch('طلبات جديدة', 'orders'),
                    _switch('رسائل العملاء', 'messages'),
                    _switch('حالة الحساب', 'account'),
                    _switch('عروض وتحديثات المعرض', 'offers'),
                  ]),
                  const SizedBox(height: 16),
                  _section('قنوات الاستلام', [
                    _switch('إشعارات التطبيق', 'push'),
                    _switch('البريد الإلكتروني', 'email'),
                  ]),
                ],
              ),
      );

  Widget _section(String title, List<Widget> children) => AppCard(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(title, textAlign: TextAlign.right, style: AppTextStyles.h3),
            const SizedBox(height: 8),
            ...children,
          ],
        ),
      );

  Widget _switch(String title, String key) => SwitchListTile(
        contentPadding: EdgeInsets.zero,
        title: Text(title, textAlign: TextAlign.right),
        value: _settings[key] ?? false,
        activeTrackColor: AppColors.brand,
        onChanged: _saving ? null : (value) => _toggle(key, value),
      );
}

class DealerNotificationsScreen extends StatefulWidget {
  const DealerNotificationsScreen({super.key});

  @override
  State<DealerNotificationsScreen> createState() =>
      _DealerNotificationsScreenState();
}

class _DealerNotificationsScreenState extends State<DealerNotificationsScreen> {
  late Future<List<Map<String, dynamic>>> _notifications =
      DealerAccountService().notifications();

  void _reload() =>
      setState(() => _notifications = DealerAccountService().notifications());

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: const Text('الإشعارات'), actions: [
          IconButton(
              onPressed: _reload,
              icon: const Icon(Icons.refresh),
              tooltip: 'تحديث')
        ]),
        body: FutureBuilder<List<Map<String, dynamic>>>(
          future: _notifications,
          builder: (context, snapshot) {
            if (snapshot.connectionState != ConnectionState.done) {
              return const Center(
                  child: CircularProgressIndicator(color: AppColors.brand));
            }
            if (snapshot.hasError) {
              return Center(
                  child: Column(mainAxisSize: MainAxisSize.min, children: [
                Text(snapshot.error is ApiException
                    ? (snapshot.error as ApiException).message
                    : 'تعذر تحميل الإشعارات.'),
                TextButton(
                    onPressed: _reload, child: const Text('إعادة المحاولة'))
              ]));
            }
            final items = snapshot.data ?? const [];
            if (items.isEmpty) {
              return const Center(child: Text('لا توجد إشعارات حتى الآن.'));
            }
            return ListView.separated(
              padding: const EdgeInsets.fromLTRB(24, 24, 24, 24),
              itemCount: items.length,
              separatorBuilder: (_, __) => const SizedBox(height: 10),
              itemBuilder: (context, index) {
                final item = items[index];
                return _DealerNotificationCard(
                  title: '${item['title'] ?? 'إشعار'}',
                  detail: '${item['message'] ?? ''}',
                  time: _notificationDate(item['time'] as String?),
                );
              },
            );
          },
        ),
      );

  String _notificationDate(String? value) {
    final date = DateTime.tryParse(value ?? '')?.toLocal();
    if (date == null) return '';
    String two(int n) => n.toString().padLeft(2, '0');
    return '${date.year}-${two(date.month)}-${two(date.day)} • ${two(date.hour)}:${two(date.minute)}';
  }
}

class _DealerNotificationCard extends StatelessWidget {
  const _DealerNotificationCard(
      {required this.title, required this.detail, required this.time});
  final String title, detail, time;
  @override
  Widget build(BuildContext context) => AppCard(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(title,
                textAlign: TextAlign.right, style: AppTextStyles.bodyMedium),
            Text(detail, textAlign: TextAlign.right, style: AppTextStyles.body),
            Text(time,
                textAlign: TextAlign.right, style: AppTextStyles.caption),
          ],
        ),
      );
}

class DealerInfoScreen extends StatelessWidget {
  const DealerInfoScreen({super.key, required this.title});
  final String title;
  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: Text(title)),
        body: ListView(
          padding: const EdgeInsets.all(24),
          children: [
            Text(
                title == 'السياسة والخصوصية'
                    ? 'نحافظ على بيانات المعرض ونستخدمها لإدارة السيارات والطلبات والتواصل مع العملاء.'
                    : 'فريق دعم الوكلاء جاهز لمساعدتك في إدارة معرضك وطلبات العملاء.',
                textAlign: TextAlign.right,
                style: AppTextStyles.body),
          ],
        ),
      );
}

class DealerSupportScreen extends StatefulWidget {
  const DealerSupportScreen({super.key});
  @override
  State<DealerSupportScreen> createState() => _DealerSupportScreenState();
}

class _DealerSupportScreenState extends State<DealerSupportScreen> {
  final _message = TextEditingController();
  @override
  void dispose() {
    _message.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        resizeToAvoidBottomInset: true,
        appBar: AppBar(title: const Text('المساعدة والدعم')),
        body: ListView(
          padding: const EdgeInsets.all(24),
          children: [
            const Text('فريق دعم الوكلاء جاهز لمساعدتك',
                textAlign: TextAlign.right, style: AppTextStyles.body),
            const SizedBox(height: 8),
            const Directionality(
                textDirection: TextDirection.ltr,
                child: Text('+967 1 234 567', textAlign: TextAlign.right)),
            const SizedBox(height: 16),
            TextField(
                controller: _message,
                maxLines: 4,
                decoration:
                    const InputDecoration(hintText: 'اكتب رسالتك للدعم')),
            const SizedBox(height: 14),
            AppButton(
                label: 'إرسال الرسالة',
                onPressed: () {
                  if (_message.text.trim().isEmpty) return;
                  _message.clear();
                  ScaffoldMessenger.of(context).showSnackBar(
                      const SnackBar(content: Text('تم إرسال رسالتك للدعم.')));
                }),
          ],
        ),
      );
}

class _DealerProfileAvatar extends StatefulWidget {
  const _DealerProfileAvatar({required this.showroomId});

  final int? showroomId;

  @override
  State<_DealerProfileAvatar> createState() => _DealerProfileAvatarState();
}

class _DealerProfileAvatarState extends State<_DealerProfileAvatar> {
  late Future<Uint8List?> _image;

  @override
  void initState() {
    super.initState();
    _image = _loadImage();
  }

  @override
  void didUpdateWidget(covariant _DealerProfileAvatar oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.showroomId != widget.showroomId) {
      _image = _loadImage();
    }
  }

  Future<Uint8List?> _loadImage() async {
    final service = DealerAccountService();
    final showroomId = widget.showroomId;
    if (showroomId != null) {
      try {
        final showrooms = await service.showrooms();
        final showroom = showrooms.where((item) {
          final id = (item['id'] as num?)?.toInt();
          return id == showroomId;
        }).firstOrNull;
        if (showroom != null &&
            (showroom['image_endpoint'] != null ||
                showroom['image_available'] == true)) {
          return await service.showroomImage(showroomId);
        }
      } catch (_) {
        // Fall back to the registration image below.
      }
    }
    try {
      return await service.showroomProfileImage();
    } catch (_) {
      return null;
    }
  }

  Widget _placeholder() => const CircleAvatar(
        radius: 34,
        backgroundColor: AppColors.mint,
        child:
            Icon(Icons.storefront_outlined, color: AppColors.brand, size: 30),
      );

  @override
  Widget build(BuildContext context) => FutureBuilder<Uint8List?>(
        future: _image,
        builder: (context, snapshot) {
          final bytes = snapshot.data;
          if (bytes == null || snapshot.hasError) return _placeholder();
          return ClipOval(
            child: Image.memory(
              bytes,
              width: 68,
              height: 68,
              fit: BoxFit.cover,
              errorBuilder: (_, __, ___) => _placeholder(),
            ),
          );
        },
      );
}
