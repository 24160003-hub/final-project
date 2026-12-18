import '../../core/widgets/account_profile_components.dart';
import 'dart:typed_data';

import 'package:file_picker/file_picker.dart';

import 'package:flutter/material.dart';

import '../../core/api/api_client.dart';
import '../../core/services/provider_auth_service.dart';
import '../../core/widgets/logout_confirmation_dialog.dart';
import '../../core/services/authenticated_session_cleanup.dart';
import '../../core/widgets/business_branches_screen.dart';
import '../../core/theme/app_colors.dart';
import '../../core/theme/app_text_styles.dart';
import '../station_owner/widgets/owner_widgets.dart';
import 'provider_local_store.dart';
import 'provider_documents_screen.dart';

class ProviderProfileScreen extends StatelessWidget {
  const ProviderProfileScreen({super.key, required this.subtype});
  final String subtype;
  ProviderLocalStore get store => ProviderLocalStore.instance;

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(
            automaticallyImplyLeading: false,
            title: const Text('الملف الشخصي'),
            centerTitle: true),
        body: ProviderProfileTab(subtype: subtype),
      );
}

class ProviderProfileTab extends StatefulWidget {
  const ProviderProfileTab({
    super.key,
    required this.subtype,
    this.activeBranch,
    this.onBranchUpdated,
    this.onBranchSelected,
  });
  final String subtype;
  final Map<String, dynamic>? activeBranch;
  final VoidCallback? onBranchUpdated;
  final ValueChanged<String>? onBranchSelected;

  @override
  State<ProviderProfileTab> createState() => _ProviderProfileTabState();
}

class _ProviderProfileTabState extends State<ProviderProfileTab> {
  final store = ProviderLocalStore.instance;
  bool loading = true;
  String? loadError;
  bool? _available;
  bool _availabilitySaving = false;

  @override
  void initState() {
    super.initState();
    _loadProfile();
  }

  @override
  void didUpdateWidget(covariant ProviderProfileTab oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.activeBranch?['id'] != widget.activeBranch?['id']) {
      _loadProfile();
    }
  }

  Future<void> _loadProfile() async {
    setState(() {
      loading = true;
      loadError = null;
    });
    try {
      final profile = await ProviderAuthService.instance.fetchProfile();
      final remoteSettings =
          await ProviderAuthService.instance.fetchProviderSettings();
      if (remoteSettings['settings_initialized'] != true) {
        final migratedSettings =
            await ProviderAuthService.instance.updateProviderSettings(
          notificationPreferences: store.notifications,
        );
        remoteSettings.addAll(migratedSettings);
      }
      final user = Map<String, dynamic>.from(profile['user'] as Map);
      final facility = widget.activeBranch ??
          (profile['facility'] is Map
              ? Map<String, dynamic>.from(profile['facility'] as Map)
              : <String, dynamic>{});
      _available = widget.activeBranch != null
          ? widget.activeBranch!['is_available'] == true
          : remoteSettings['is_available'] == true;
      await store.saveProfile({
        'profileImageUrl': '${user['profile_image_url'] ?? ''}',
        'name': '${user['name'] ?? ''}',
        'phone': '${user['phone'] ?? ''}',
        'email': '${user['email'] ?? ''}',
        'business': '${facility['name'] ?? ''}',
        'city': '${facility['city'] ?? ''}',
        'address': '${facility['address'] ?? ''}',
        'registration': '${facility['commercial_registration_number'] ?? ''}',
        'category': '${facility['category'] ?? ''}',
        'serviceType': '${profile['service_type'] ?? ''}',
        'providerSubtype': '${profile['provider_subtype'] ?? ''}',
        'accountStatus': '${profile['service_provider_status'] ?? ''}',
        'verificationStatus': '${profile['verification_status'] ?? ''}',
      });
    } on ApiException catch (error) {
      loadError = error.message;
    } catch (_) {
      loadError = 'تعذر تحميل الملف الشخصي. حاول مجدداً.';
    }
    if (mounted) setState(() => loading = false);
  }

  Future<void> _setAvailability(bool value) async {
    final previous = _available ?? false;
    setState(() {
      _available = value;
      _availabilitySaving = true;
    });
    try {
      final facilityId = (widget.activeBranch?['id'] as num?)?.toInt();
      if (facilityId != null) {
        final available = await ProviderAuthService.instance
            .updateFacilityAvailability(id: facilityId, isAvailable: value);
        if (mounted) setState(() => _available = available);
        widget.onBranchUpdated?.call();
      } else {
        final settings =
            await ProviderAuthService.instance.updateProviderSettings(
          isAvailable: value,
        );
        if (mounted)
          setState(() => _available = settings['is_available'] == true);
      }
    } on ApiException catch (error) {
      if (!mounted) return;
      setState(() => _available = previous);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(error.message)),
      );
    } catch (_) {
      if (!mounted) return;
      setState(() => _available = previous);
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('تعذر حفظ حالة توفر الخدمة.')),
      );
    } finally {
      if (mounted) setState(() => _availabilitySaving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    if (loading) return const Center(child: CircularProgressIndicator());
    if (loadError != null) {
      return Center(
        child: Column(mainAxisSize: MainAxisSize.min, children: [
          Text(loadError!, textAlign: TextAlign.center),
          TextButton(
              onPressed: _loadProfile, child: const Text('إعادة المحاولة')),
        ]),
      );
    }
    return AnimatedBuilder(
      animation: store,
      builder: (context, _) =>
          ListView(padding: const EdgeInsets.all(16), children: [
        AccountProfileHeader(
          name: store.profile['business']?.trim().isNotEmpty == true
              ? store.profile['business']!
              : (store.profile['name'] ?? widget.subtype),
          avatar: ClipOval(
              child: (store.profile['profileImageUrl'] ?? '').isNotEmpty
                  ? _ProviderProfileImage(
                      revision: store.profile['profileImageUrl']!)
                  : const ColoredBox(
                      color: AppColors.mint,
                      child: Icon(Icons.person_outline,
                          color: AppColors.brand, size: 38))),
          subtitle: store.profile['phone'],
          detail: store.profile['verificationStatus'] == 'approved'
              ? null
              : AppStatusBadge(store.profile['verificationStatus'] == 'rejected'
                  ? 'الحساب مرفوض'
                  : 'قيد مراجعة الإدارة'),
        ),
        const SizedBox(height: 14),
        AccountMenuCard(children: [
          SwitchListTile(
            contentPadding: const EdgeInsets.symmetric(horizontal: 4),
            secondary:
                const Icon(Icons.storefront_outlined, color: AppColors.brand),
            title: Text(
                widget.activeBranch == null
                    ? 'توفر الحساب'
                    : 'توفر الفرع: ${widget.activeBranch?['name'] ?? ''}',
                textAlign: TextAlign.right),
            subtitle: Text(
                (_available ?? false)
                    ? 'الخدمة متاحة في هذا الفرع'
                    : 'الخدمة متوقفة في هذا الفرع',
                textAlign: TextAlign.right,
                style: AppTextStyles.caption),
            value: _available ?? false,
            onChanged: _availabilitySaving ||
                    _available == null ||
                    (widget.activeBranch != null &&
                        widget.activeBranch?['review_status'] != 'approved')
                ? null
                : _setAvailability,
          ),
          _menu(
              context,
              'الوثائق والمتطلبات',
              Icons.description_outlined,
              () => _push(
                  context, ProviderDocumentsScreen(subtype: widget.subtype))),
          _menu(
              context,
              'إعدادات الحساب',
              Icons.edit_outlined,
              () => _push(
                  context,
                  ProviderAccountSettingsScreen(
                    subtype: widget.subtype,
                    activeBranch: widget.activeBranch,
                    onBranchUpdated: widget.onBranchUpdated,
                  ))),
          _menu(
              context,
              'الإشعارات',
              Icons.notifications_none,
              () => _push(context,
                  ProviderNotificationsScreen(subtype: widget.subtype))),
          _menu(context, 'إعدادات الإشعارات', Icons.tune,
              () => _push(context, const ProviderNotificationSettingsScreen())),
          _menu(context, 'الدعم والمساعدة', Icons.support_agent,
              () => _push(context, const ProviderSupportScreen())),
          _menu(context, 'الخصوصية', Icons.privacy_tip_outlined,
              () => _push(context, const ProviderPrivacyScreen())),
          AccountMenuRow(
              title: 'تسجيل الخروج',
              icon: Icons.logout_rounded,
              danger: true,
              onTap: () => _confirmLogout(context)),
        ]),
      ]),
    );
  }

  Future<void> _push(BuildContext context, Widget page) async {
    await Navigator.push<void>(
      context,
      MaterialPageRoute<void>(builder: (_) => page),
    );
    if (mounted) await _loadProfile();
  }

  Widget _menu(BuildContext context, String label, IconData icon,
          VoidCallback onTap) =>
      AccountMenuRow(title: label, icon: icon, onTap: onTap);
  Future<void> _confirmLogout(BuildContext context) async {
    final confirm = await showLogoutConfirmationDialog(context);
    if (confirm == true && context.mounted) {
      await AuthenticatedSessionCleanup.clear();
      if (!context.mounted) return;
      AuthenticatedSessionCleanup.returnToAccountSelection(context);
    }
  }
}

class ProviderAccountSettingsScreen extends StatelessWidget {
  const ProviderAccountSettingsScreen(
      {super.key,
      required this.subtype,
      this.activeBranch,
      this.onBranchUpdated});
  final String subtype;
  final Map<String, dynamic>? activeBranch;
  final VoidCallback? onBranchUpdated;
  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: const Text('إعدادات الحساب')),
        body: ListView(padding: const EdgeInsets.all(16), children: [
          AppCard(
              child: ListTile(
            leading: const Icon(Icons.manage_accounts_outlined,
                color: AppColors.brand),
            title: const Text('تعديل الحساب'),
            trailing: const Icon(Icons.chevron_left),
            onTap: () => Navigator.push<void>(
                context,
                MaterialPageRoute(
                    builder: (_) => ProviderEditProfileScreen(
                        subtype: subtype,
                        activeBranch: activeBranch,
                        onBranchUpdated: onBranchUpdated))),
          )),
        ]),
      );
}

class ProviderEditProfileScreen extends StatefulWidget {
  const ProviderEditProfileScreen(
      {super.key,
      required this.subtype,
      this.activeBranch,
      this.onBranchUpdated});
  final String subtype;
  final Map<String, dynamic>? activeBranch;
  final VoidCallback? onBranchUpdated;
  @override
  State<ProviderEditProfileScreen> createState() =>
      _ProviderEditProfileScreenState();
}

class _ProviderEditProfileScreenState extends State<ProviderEditProfileScreen> {
  final controllers = <String, TextEditingController>{};
  final store = ProviderLocalStore.instance;
  final errors = <String, String>{};
  bool saving = false;
  Uint8List? _imageBytes;
  String? _imageName;

  Future<void> _pickImage() async {
    final result = await FilePicker.platform
        .pickFiles(type: FileType.image, withData: true);
    if (!mounted || result == null) return;
    final file = result.files.single;
    if (file.bytes == null || file.size > 5 * 1024 * 1024) {
      ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('اختر صورة لا تتجاوز 5 ميجابايت.')));
      return;
    }
    setState(() {
      _imageBytes = file.bytes;
      _imageName = file.name;
    });
  }

  @override
  void initState() {
    super.initState();
    for (final key in [
      'name',
      'phone',
      'email',
      'business',
      'city',
      'address',
      'registration',
      'category',
    ]) {
      final branchKey = switch (key) {
        'business' => 'name',
        'registration' => 'commercial_registration_number',
        _ => key,
      };
      final branchValue = widget.activeBranch?[branchKey]?.toString();
      controllers[key] = TextEditingController(
        text: branchValue ?? store.profile[key] ?? '',
      );
    }
  }

  @override
  void dispose() {
    for (final c in controllers.values) {
      c.dispose();
    }
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
      appBar: AppBar(
          automaticallyImplyLeading: false,
          title: const Text('تعديل الحساب'),
          centerTitle: true,
          actions: [OwnerBackAction(onPressed: () => Navigator.pop(context))]),
      body: ListView(padding: const EdgeInsets.all(20), children: [
        Center(
            child: Column(children: [
          ClipOval(
              child: SizedBox.square(
                  dimension: 88,
                  child: _imageBytes != null
                      ? Image.memory(_imageBytes!, fit: BoxFit.cover)
                      : (store.profile['profileImageUrl'] ?? '').isNotEmpty
                          ? _ProviderProfileImage(
                              revision: store.profile['profileImageUrl']!)
                          : const Icon(Icons.person_outline, size: 48))),
          TextButton.icon(
              onPressed: saving ? null : _pickImage,
              icon: const Icon(Icons.photo_camera_outlined),
              label: const Text('اختيار صورة الحساب')),
        ])),
        for (final field in [
          ('name', 'الاسم الكامل'),
          ('phone', 'رقم الهاتف'),
          ('email', 'البريد الإلكتروني'),
          ('business', 'اسم المنشأة'),
          ('city', 'المدينة'),
          ('address', 'العنوان'),
          ('registration', 'رقم السجل التجاري'),
          ('category', 'التخصص / نوع النشاط')
        ])
          Padding(
              padding: const EdgeInsets.only(bottom: 12),
              child: CustomLabeledTextField(
                  label: field.$2,
                  controller: controllers[field.$1],
                  enabled: !saving,
                  errorText: errors[field.$1],
                  onChanged: (_) => setState(() => errors.remove(field.$1)),
                  keyboardType:
                      field.$1 == 'phone' ? TextInputType.phone : null,
                  textDirection: field.$1 == 'phone' ? TextDirection.ltr : null,
                  textAlign:
                      field.$1 == 'phone' ? TextAlign.left : TextAlign.right)),
        const SizedBox(height: 12),
        OwnerButton(
            label: saving ? 'جارٍ الحفظ...' : 'حفظ التعديلات',
            onPressed: saving ? null : _saveProfile)
      ]));

  Future<void> _saveProfile() async {
    setState(() {
      saving = true;
      errors.clear();
    });
    const apiFields = {
      'name': 'name',
      'phone': 'phone',
      'email': 'email',
      'business': 'business_name',
      'city': 'city',
      'address': 'address',
      'registration': 'commercial_registration_number',
      'category': 'category',
    };
    try {
      final fields = <String, dynamic>{
        for (final entry in apiFields.entries)
          entry.value: controllers[entry.key]!.text.trim(),
        if (widget.activeBranch?['id'] is num)
          'facility_id': (widget.activeBranch!['id'] as num).toInt(),
      };
      final profile = await ProviderAuthService.instance.updateProfile(fields,
          imageName: _imageName, imageBytes: _imageBytes);
      final user = Map<String, dynamic>.from(profile['user'] as Map);
      final facility = Map<String, dynamic>.from(profile['facility'] as Map);
      await store.saveProfile({
        'profileImageUrl': '${user['profile_image_url'] ?? ''}',
        'name': '${user['name'] ?? ''}',
        'phone': '${user['phone'] ?? ''}',
        'email': '${user['email'] ?? ''}',
        'business': '${facility['name'] ?? ''}',
        'city': '${facility['city'] ?? ''}',
        'address': '${facility['address'] ?? ''}',
        'registration': '${facility['commercial_registration_number'] ?? ''}',
        'category': '${facility['category'] ?? ''}',
      });
      widget.onBranchUpdated?.call();
      if (mounted) Navigator.pop(context);
    } on ApiException catch (error) {
      const fieldNames = {
        'name': 'name',
        'phone': 'phone',
        'email': 'email',
        'business_name': 'business',
        'city': 'city',
        'address': 'address',
        'commercial_registration_number': 'registration',
        'category': 'category',
      };
      for (final entry in error.validationErrors.entries) {
        final field = fieldNames[entry.key];
        if (field != null) errors[field] = entry.value;
      }
      if (mounted && errors.isEmpty) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.message)));
      }
    } catch (_) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('تعذر حفظ التعديلات. تحقق من الاتصال.')),
        );
      }
    } finally {
      if (mounted) setState(() => saving = false);
    }
  }
}

class ProviderNotificationSettingsScreen extends StatefulWidget {
  const ProviderNotificationSettingsScreen({super.key});

  @override
  State<ProviderNotificationSettingsScreen> createState() =>
      _ProviderNotificationSettingsScreenState();
}

class _ProviderNotificationSettingsScreenState
    extends State<ProviderNotificationSettingsScreen> {
  final store = ProviderLocalStore.instance;
  Map<String, bool> preferences = {};
  bool loading = true;
  String? error;
  String? savingKey;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      loading = true;
      error = null;
    });
    try {
      var settings = await ProviderAuthService.instance.fetchProviderSettings();
      if (settings['settings_initialized'] != true) {
        settings = await ProviderAuthService.instance.updateProviderSettings(
          isAvailable: store.available,
          notificationPreferences: store.notifications,
        );
      }
      final raw = settings['notification_preferences'];
      if (!mounted) return;
      setState(() {
        preferences = raw is Map
            ? raw.map((key, value) => MapEntry('$key', value == true))
            : <String, bool>{'reviews': true, 'account': true, 'offers': false};
        loading = false;
      });
    } on ApiException catch (exception) {
      if (mounted)
        setState(() {
          error = exception.message;
          loading = false;
        });
    } catch (_) {
      if (mounted)
        setState(() {
          error = 'تعذر تحميل إعدادات الإشعارات.';
          loading = false;
        });
    }
  }

  Future<void> _setPreference(String key, bool value) async {
    final previous = preferences[key] ?? false;
    setState(() {
      preferences[key] = value;
      savingKey = key;
    });
    try {
      final result = await ProviderAuthService.instance.updateProviderSettings(
        notificationPreferences: preferences,
      );
      final raw = result['notification_preferences'];
      if (mounted && raw is Map) {
        setState(() => preferences = raw.map(
              (name, enabled) => MapEntry('$name', enabled == true),
            ));
      }
    } on ApiException catch (exception) {
      if (!mounted) return;
      setState(() => preferences[key] = previous);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(exception.message)),
      );
    } catch (_) {
      if (!mounted) return;
      setState(() => preferences[key] = previous);
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('تعذر حفظ تفضيل الإشعار.')),
      );
    } finally {
      if (mounted) setState(() => savingKey = null);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
        appBar: AppBar(
            automaticallyImplyLeading: false,
            title: const Text('إعدادات الإشعارات'),
            centerTitle: true,
            actions: [
              OwnerBackAction(onPressed: () => Navigator.pop(context))
            ]),
        body: loading
            ? const Center(child: CircularProgressIndicator())
            : error != null
                ? Center(
                    child: Column(mainAxisSize: MainAxisSize.min, children: [
                    Text(error!, textAlign: TextAlign.center),
                    TextButton(
                        onPressed: _load, child: const Text('إعادة المحاولة')),
                  ]))
                : ListView(padding: const EdgeInsets.all(20), children: [
                    for (final item in [
                      ('reviews', 'تقييمات العملاء'),
                      ('account', 'الحساب والتحديثات'),
                      ('offers', 'العروض والتنبيهات')
                    ])
                      AppCard(
                        child: SwitchListTile(
                          title: Text(item.$2, textAlign: TextAlign.right),
                          value: preferences[item.$1] ?? false,
                          onChanged: savingKey != null
                              ? null
                              : (value) => _setPreference(item.$1, value),
                        ),
                      ),
                    const SizedBox(height: 12),
                    const Text('يتم حفظ اختياراتك في حسابك على الخادم.',
                        textAlign: TextAlign.right,
                        style: AppTextStyles.caption)
                  ]));
  }
}

class ProviderNotificationsScreen extends StatefulWidget {
  const ProviderNotificationsScreen({super.key, required this.subtype});
  final String subtype;

  @override
  State<ProviderNotificationsScreen> createState() =>
      _ProviderNotificationsScreenState();
}

class _ProviderNotificationsScreenState
    extends State<ProviderNotificationsScreen> {
  bool _loading = true;
  String? _error;
  List<Map<String, dynamic>> _notifications = [];

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      _notifications = await ProviderAuthService.instance.fetchNotifications();
    } on ApiException catch (error) {
      _error = error.message;
    } catch (_) {
      _error = 'تعذر تحميل الإشعارات. تحقق من الاتصال وحاول مجدداً.';
    }
    if (mounted) setState(() => _loading = false);
  }

  Future<void> _openNotification(Map<String, dynamic> notification) async {
    final target = notification['target'];
    if (target is! Map || target['type'] != 'facility') return;
    final branchId = (target['id'] as num?)?.toInt();
    if (branchId == null) return;

    await Navigator.push<void>(
      context,
      MaterialPageRoute<void>(
        builder: (_) => BusinessBranchesScreen(
          businessKey: widget.subtype == 'صاحب قطع غيار'
              ? 'parts_provider'
              : 'workshop_owner',
          title: widget.subtype,
          highlightBranchId: branchId,
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(
          automaticallyImplyLeading: false,
          title: const Text('الإشعارات'),
          centerTitle: true,
          actions: [OwnerBackAction(onPressed: () => Navigator.pop(context))],
        ),
        body: _loading
            ? const Center(child: CircularProgressIndicator())
            : _error != null
                ? Center(
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(_error!, textAlign: TextAlign.center),
                        TextButton(
                          onPressed: _load,
                          child: const Text('إعادة المحاولة'),
                        ),
                      ],
                    ),
                  )
                : _notifications.isEmpty
                    ? const Center(child: Text('لا توجد إشعارات حالياً.'))
                    : ListView.separated(
                        padding: const EdgeInsets.all(20),
                        itemCount: _notifications.length,
                        separatorBuilder: (_, __) => const SizedBox(height: 12),
                        itemBuilder: (context, index) {
                          final notification = _notifications[index];
                          final time = DateTime.tryParse(
                            '${notification['time'] ?? ''}',
                          )?.toLocal();
                          return AppCard(
                            child: ListTile(
                              onTap: () => _openNotification(notification),
                              leading: const Icon(Icons.notifications_none),
                              title: Text(
                                '${notification['title'] ?? 'إشعار'}',
                                textAlign: TextAlign.right,
                              ),
                              subtitle: Text(
                                [
                                  '${notification['message'] ?? ''}',
                                  if (time != null)
                                    '${time.year}-${time.month.toString().padLeft(2, '0')}-${time.day.toString().padLeft(2, '0')} ${time.hour.toString().padLeft(2, '0')}:${time.minute.toString().padLeft(2, '0')}',
                                ].where((line) => line.isNotEmpty).join('\n'),
                                textAlign: TextAlign.right,
                              ),
                            ),
                          );
                        },
                      ),
      );
}

class ProviderSupportScreen extends StatelessWidget {
  const ProviderSupportScreen({super.key});
  @override
  Widget build(BuildContext context) => const _InfoScreen(
      title: 'الدعم والمساعدة',
      text:
          'للمساعدة في حساب مزود الخدمة، تواصل مع فريق EV Yemen عبر مركز الدعم.');
}

class ProviderPrivacyScreen extends StatelessWidget {
  const ProviderPrivacyScreen({super.key});
  @override
  Widget build(BuildContext context) => const _InfoScreen(
      title: 'الخصوصية',
      text: 'تُستخدم بيانات حسابك وموقع منشأتك لتقديم خدمات EV Yemen للعملاء.');
}

class _InfoScreen extends StatelessWidget {
  const _InfoScreen({required this.title, required this.text});
  final String title, text;
  @override
  Widget build(BuildContext context) => Scaffold(
      appBar: AppBar(
          automaticallyImplyLeading: false,
          title: Text(title),
          centerTitle: true,
          actions: [OwnerBackAction(onPressed: () => Navigator.pop(context))]),
      body: Padding(
          padding: const EdgeInsets.all(20),
          child: AppCard(
              child: Text(text,
                  textAlign: TextAlign.right, style: AppTextStyles.body))));
}

class _ProviderProfileImage extends StatefulWidget {
  const _ProviderProfileImage({required this.revision});
  final String revision;
  @override
  State<_ProviderProfileImage> createState() => _ProviderProfileImageState();
}

class _ProviderProfileImageState extends State<_ProviderProfileImage> {
  late Future<Uint8List> _image =
      ProviderAuthService.instance.fetchProfileImage();
  @override
  void didUpdateWidget(covariant _ProviderProfileImage oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.revision != widget.revision) {
      _image = ProviderAuthService.instance.fetchProfileImage();
    }
  }

  @override
  Widget build(BuildContext context) => FutureBuilder<Uint8List>(
        future: _image,
        builder: (context, snapshot) => snapshot.hasData
            ? Image.memory(snapshot.data!, fit: BoxFit.cover)
            : const ColoredBox(
                color: AppColors.mint,
                child: Icon(Icons.person_outline,
                    color: AppColors.brand, size: 30)),
      );
}
