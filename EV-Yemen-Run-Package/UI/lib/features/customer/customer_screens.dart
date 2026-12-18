import '../../core/widgets/platform_rating_action.dart';
import '../../core/widgets/app_shared_components.dart' show ReviewEntryCard;
import '../../core/widgets/account_profile_components.dart';
import 'dart:async';
import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:geolocator/geolocator.dart';
import 'package:http/http.dart' as http;
import 'package:latlong2/latlong.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../../core/services/active_role_session.dart';
import '../../core/services/currency_display.dart';
import '../../core/widgets/logout_confirmation_dialog.dart';
import '../../core/theme/app_colors.dart';
import '../../core/theme/app_text_styles.dart';
import '../account_selection/account_type_selection_screen.dart';
import '../station_owner/widgets/owner_widgets.dart';
import 'models/customer_catalog_car.dart';
import 'models/customer_vehicle_selection.dart';
import 'services/customer_api_client.dart';
import 'services/customer_local_store.dart';

const _customerItems = [
  UnifiedNavItem('الرئيسية', Icons.home_outlined),
  UnifiedNavItem('السيارات', Icons.directions_car_outlined),
  UnifiedNavItem('المحادثات', Icons.chat_bubble_outline_rounded),
  UnifiedNavItem('حسابي', Icons.person_outline),
];
const _guestItems = [
  UnifiedNavItem('الخريطة', Icons.map_outlined),
  UnifiedNavItem('معرض السيارات', Icons.directions_car_outlined),
];

const _cachedStationsKey = 'ev_yemen.customer.cached_stations.v1';

bool _isCustomerNetworkFailure(Object error) =>
    error is CustomerApiException &&
    (error.message.contains('تعذر الاتصال بالخادم') ||
        error.message.contains('مهلة الاتصال'));

Future<List<Map<String, dynamic>>> _readCachedStations() async {
  try {
    final prefs = await SharedPreferences.getInstance();
    final cached = prefs.getString(_cachedStationsKey);
    if (cached == null) return [];
    return (jsonDecode(cached) as List)
        .whereType<Map>()
        .map(Map<String, dynamic>.from)
        .toList();
  } catch (_) {
    return [];
  }
}

Future<void> _cacheStations(List<Map<String, dynamic>> stations) async {
  try {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_cachedStationsKey, jsonEncode(stations));
  } catch (_) {
    // Caching is best-effort and must not affect online/API status.
  }
}

String _stationLocationLabel(Map<String, dynamic> station) {
  final city = (station['city'] ?? '').toString().trim();
  final address = (station['address'] ?? '').toString().trim();
  if (city.isEmpty) return address.isEmpty ? 'الموقع غير محدد' : address;
  if (address.isEmpty) return city;
  return '$city • $address';
}

Future<void> _activateCustomer(Map<String, dynamic> user) async {
  final store = CustomerLocalStore.instance;
  final email = (user['email'] as String? ?? '').trim();
  await store.activateLogin(email);
  await store.saveProfile(store.profile.copyWith(
    name: user['name'] as String? ?? store.profile.name,
    email: email,
    phone: user['phone'] as String? ?? '',
    userId: (user['id'] ?? user['user_id'] ?? store.profile.userId).toString(),
  ));
  await ActiveRoleSessionStore.instance
      .save(ActiveUserRole.customer, authenticated: true);
}

class CustomerWelcomeScreen extends StatelessWidget {
  const CustomerWelcomeScreen({super.key});

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(
          automaticallyImplyLeading: false,
          title: const Text('مرحباً بك في EV Yemen'),
          actions: [OwnerBackAction(onPressed: () => Navigator.pop(context))],
        ),
        body: ListView(padding: const EdgeInsets.all(24), children: [
          const SizedBox(height: 24),
          const Icon(Icons.electric_car_rounded,
              size: 92, color: AppColors.brand),
          const SizedBox(height: 18),
          const Text('تنقّل بثقة في اليمن',
              textAlign: TextAlign.right, style: AppTextStyles.h2),
          const SizedBox(height: 8),
          const Text(
              'اكتشف محطات الشحن ووكلاء السيارات ومزودي الخدمات في مكان واحد.',
              textAlign: TextAlign.right,
              style: AppTextStyles.body),
          const SizedBox(height: 18),
          const SizedBox(height: 22),
          AppButton(
              label: 'إنشاء حساب',
              onPressed: () => Navigator.push(
                  context,
                  MaterialPageRoute<void>(
                      builder: (_) => const CustomerSignupScreen()))),
          const SizedBox(height: 8),
          AppButton(
              label: 'تسجيل الدخول',
              outlined: true,
              onPressed: () => Navigator.push(
                  context,
                  MaterialPageRoute<void>(
                      builder: (_) => const CustomerLoginScreen()))),
          TextButton(
              onPressed: () => Navigator.pushAndRemoveUntil(
                  context,
                  MaterialPageRoute<void>(
                      builder: (_) => const CustomerAppScreen(isGuest: true)),
                  (_) => false),
              child: const Text('تصفح كزائر')),
        ]),
      );
}

class CustomerLoginScreen extends StatefulWidget {
  const CustomerLoginScreen({super.key});
  @override
  State<CustomerLoginScreen> createState() => _CustomerLoginScreenState();
}

class _CustomerLoginScreenState extends State<CustomerLoginScreen> {
  final _email = TextEditingController();
  final _password = TextEditingController();
  String? _error;
  bool _busy = false;

  @override
  void dispose() {
    _email.dispose();
    _password.dispose();
    super.dispose();
  }

  Future<void> _login() async {
    if (_busy) return;
    if (_email.text.trim().isEmpty || _password.text.isEmpty) {
      setState(() => _error = 'يرجى إدخال البريد الإلكتروني وكلمة المرور');
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final user = await CustomerApiService.instance.login(
        identifier: _email.text.trim(),
        password: _password.text,
      );
      await _activateCustomer(user);
      if (!mounted) return;
      setState(() => _busy = false);
      Navigator.of(context).pushAndRemoveUntil(
        MaterialPageRoute<void>(builder: (_) => const CustomerAppScreen()),
        (_) => false,
      );
    } on CustomerApiException catch (error) {
      if (mounted) {
        setState(() {
          _busy = false;
          _error = error.message;
        });
      }
    } catch (_) {
      if (mounted) {
        setState(() {
          _busy = false;
          _error = 'تعذر تسجيل الدخول حالياً.';
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        resizeToAvoidBottomInset: true,
        appBar: AppBar(
            automaticallyImplyLeading: false,
            title: const Text('تسجيل الدخول'),
            actions: [
              OwnerBackAction(onPressed: () => Navigator.pop(context))
            ]),
        body: SingleChildScrollView(
            padding: const EdgeInsets.fromLTRB(24, 22, 24, 36),
            child: Center(
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 520),
                child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Text('مرحباً بعودتك',
                          textAlign: TextAlign.right, style: AppTextStyles.h1),
                      const Text('أدخل بياناتك للعودة إلى حسابك.',
                          textAlign: TextAlign.right,
                          style: AppTextStyles.body),
                      const SizedBox(height: 22),
                      CustomLabeledTextField(
                          label: 'البريد الإلكتروني أو رقم الهاتف',
                          hint: 'example@email.com / +967...',
                          controller: _email,
                          keyboardType: TextInputType.emailAddress,
                          textDirection: TextDirection.ltr,
                          textAlign: TextAlign.left),
                      const SizedBox(height: 14),
                      OwnerPasswordField(
                          label: 'كلمة المرور',
                          hint: 'أدخل كلمة المرور',
                          controller: _password),
                      if (_error != null)
                        Padding(
                            padding: const EdgeInsets.only(top: 8),
                            child: Text(_error!,
                                textAlign: TextAlign.right,
                                style:
                                    const TextStyle(color: AppColors.error))),
                      TextButton(
                          onPressed: () => _message(context,
                              'يرجى التواصل مع الدعم لاستعادة كلمة المرور.'),
                          child: const Text('هل نسيت كلمة المرور؟')),
                      TextButton(
                          onPressed: () => Navigator.push(
                              context,
                              MaterialPageRoute<void>(
                                  builder: (_) =>
                                      const CustomerSignupScreen())),
                          child: const Text('ليس لديك حساب؟ إنشاء حساب جديد')),
                      TextButton(
                          onPressed: () =>
                              Navigator.of(context).pushAndRemoveUntil(
                                MaterialPageRoute<void>(
                                    builder: (_) =>
                                        const CustomerAppScreen(isGuest: true)),
                                (_) => false,
                              ),
                          child: const Text('استكشاف كزائر')),
                    ]),
              ),
            )),
        bottomNavigationBar: OwnerStickyAction(
            keyboardAware: true,
            child: AppButton(
                label: _busy ? 'جارٍ تسجيل الدخول…' : 'دخول',
                onPressed: _busy ? null : _login)),
      );
}

class CustomerSignupScreen extends StatefulWidget {
  const CustomerSignupScreen({super.key});
  @override
  State<CustomerSignupScreen> createState() => _CustomerSignupScreenState();
}

class _CustomerSignupScreenState extends State<CustomerSignupScreen> {
  final _name = TextEditingController();
  final _email = TextEditingController();
  final _phone = TextEditingController();
  final _password = TextEditingController();
  final _confirm = TextEditingController();
  String? _error;
  bool _busy = false;
  @override
  void dispose() {
    _name.dispose();
    _email.dispose();
    _phone.dispose();
    _password.dispose();
    _confirm.dispose();
    super.dispose();
  }

  Future<void> _create() async {
    if (_busy) return;
    if (_name.text.trim().isEmpty ||
        _email.text.trim().isEmpty ||
        _phone.text.trim().isEmpty ||
        _password.text.isEmpty ||
        _confirm.text.isEmpty) {
      setState(() => _error = 'يرجى إكمال الحقول المطلوبة');
      return;
    }
    if (!_email.text.contains('@') ||
        _password.text.length < 8 ||
        _password.text != _confirm.text) {
      setState(() => _error =
          'تحقق من البريد الإلكتروني وكلمة المرور (8 أحرف على الأقل) وتأكيدها');
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final user = await CustomerApiService.instance.register(
        name: _name.text.trim(),
        email: _email.text.trim(),
        phone: _phone.text.trim(),
        password: _password.text,
        passwordConfirmation: _confirm.text,
      );
      if (!mounted) return;
      setState(() => _busy = false);
      Navigator.pushReplacement(
        context,
        MaterialPageRoute<void>(
          builder: (_) => CustomerOtpVerificationScreen(
            emailSent: user['_otp_sent'] == true,
            profile: CustomerProfile(
              name: user['name'] as String? ?? '',
              email: user['email'] as String? ?? _email.text.trim(),
              phone: user['phone'] as String? ?? _phone.text.trim(),
              userId: (user['id'] ?? user['user_id'] ?? '').toString(),
            ),
          ),
        ),
      );
    } on CustomerApiException catch (error) {
      if (mounted) {
        setState(() {
          _busy = false;
          _error = error.message;
        });
      }
    } catch (_) {
      if (mounted) {
        setState(() {
          _busy = false;
          _error = 'تعذر إنشاء الحساب حالياً.';
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        resizeToAvoidBottomInset: true,
        appBar: AppBar(
            automaticallyImplyLeading: false,
            title: const Text('إنشاء حساب'),
            actions: [
              OwnerBackAction(onPressed: () => Navigator.pop(context))
            ]),
        body: SingleChildScrollView(
            padding: const EdgeInsets.fromLTRB(24, 18, 24, 38),
            child: Center(
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 520),
                child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      const Text('أنشئ حسابك للبدء باستخدام خدمات EV Yemen.',
                          textAlign: TextAlign.right,
                          style: AppTextStyles.body),
                      const SizedBox(height: 16),
                      CustomLabeledTextField(
                          label: 'الاسم الكامل',
                          hint: 'أدخل اسمك الكامل',
                          controller: _name),
                      const SizedBox(height: 12),
                      CustomLabeledTextField(
                          label: 'البريد الإلكتروني',
                          hint: 'example@email.com',
                          controller: _email,
                          keyboardType: TextInputType.emailAddress,
                          textDirection: TextDirection.ltr,
                          textAlign: TextAlign.left),
                      const SizedBox(height: 12),
                      Directionality(
                          textDirection: TextDirection.ltr,
                          child: CustomLabeledTextField(
                              label: 'رقم الهاتف',
                              hint: '+967 ...',
                              controller: _phone,
                              keyboardType: TextInputType.phone,
                              textDirection: TextDirection.ltr,
                              textAlign: TextAlign.left)),
                      const SizedBox(height: 12),
                      OwnerPasswordField(
                          label: 'كلمة المرور',
                          hint: 'أدخل كلمة المرور',
                          controller: _password),
                      const SizedBox(height: 12),
                      OwnerPasswordField(
                          label: 'تأكيد كلمة المرور',
                          hint: 'أعد إدخال كلمة المرور',
                          controller: _confirm),
                      if (_error != null)
                        Padding(
                            padding: const EdgeInsets.only(top: 10),
                            child: Text(_error!,
                                textAlign: TextAlign.right,
                                style:
                                    const TextStyle(color: AppColors.error))),
                      const SizedBox(height: 8),
                      TextButton(
                          onPressed: () => Navigator.push(
                              context,
                              MaterialPageRoute<void>(
                                  builder: (_) => const CustomerLoginScreen())),
                          child: const Text('لديك حساب بالفعل؟ تسجيل الدخول')),
                    ]),
              ),
            )),
        bottomNavigationBar: OwnerStickyAction(
            keyboardAware: true,
            child: AppButton(
                label: _busy ? 'جارٍ إنشاء الحساب…' : 'إنشاء الحساب',
                onPressed: _busy ? null : _create)),
      );
}

class CustomerOtpVerificationScreen extends StatefulWidget {
  const CustomerOtpVerificationScreen({
    super.key,
    required this.profile,
    this.emailSent = true,
  });
  final CustomerProfile profile;
  final bool emailSent;
  @override
  State<CustomerOtpVerificationScreen> createState() =>
      _CustomerOtpVerificationScreenState();
}

class _CustomerOtpVerificationScreenState
    extends State<CustomerOtpVerificationScreen> {
  final _digits = List.generate(6, (_) => TextEditingController());
  final _focus = List.generate(6, (_) => FocusNode());
  String? _error;
  String? _notice;
  bool _busy = false;
  bool _resending = false;
  int _resendSeconds = 0;
  Timer? _resendTimer;

  @override
  void initState() {
    super.initState();
    if (widget.emailSent) {
      _resendSeconds = 60;
      _resendTimer = Timer.periodic(const Duration(seconds: 1), _tickTimer);
    } else {
      _notice =
          'تعذر إرسال الرسالة الآن. تحقق من إعداد البريد ثم أعد المحاولة.';
    }
  }

  void _tickTimer(Timer timer) {
    if (!mounted) {
      timer.cancel();
      return;
    }
    setState(() {
      if (_resendSeconds > 0) _resendSeconds--;
      if (_resendSeconds == 0) timer.cancel();
    });
  }

  void _startResendTimer() {
    _resendTimer?.cancel();
    setState(() => _resendSeconds = 60);
    _resendTimer = Timer.periodic(const Duration(seconds: 1), _tickTimer);
  }

  @override
  void dispose() {
    for (final item in _digits) {
      item.dispose();
    }
    for (final item in _focus) {
      item.dispose();
    }
    _resendTimer?.cancel();
    super.dispose();
  }

  Future<void> _resend() async {
    if (_resending || _resendSeconds > 0) return;
    setState(() {
      _resending = true;
      _notice = null;
      _error = null;
    });
    _startResendTimer();
    try {
      final response =
          await CustomerApiService.instance.resendRegistrationOtp();
      if (mounted) {
        setState(() {
          _resending = false;
          _notice = (response['message'] ?? 'تم إرسال رمز جديد.').toString();
        });
      }
    } on CustomerApiException catch (error) {
      if (mounted) {
        setState(() {
          _resending = false;
          _error = error.message;
        });
      }
    } catch (_) {
      if (mounted) {
        setState(() {
          _resending = false;
          _error = 'تعذر إعادة إرسال الرمز حالياً.';
        });
      }
    }
  }

  Future<void> _verify() async {
    if (_busy) return;
    final code = _digits.map((e) => e.text).join();
    if (code.length != 6) {
      setState(() => _error = 'أدخل رمز التحقق المكوّن من 6 أرقام');
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await CustomerApiService.instance.verifyRegistrationOtp(code);
      await _activateCustomer(widget.profile.toJson());
      if (!mounted) return;
      Navigator.pushAndRemoveUntil(
        context,
        MaterialPageRoute<void>(builder: (_) => const CustomerAppScreen()),
        (_) => false,
      );
    } on CustomerApiException catch (error) {
      if (mounted) {
        setState(() {
          _busy = false;
          _error = error.message;
        });
      }
    } catch (_) {
      if (mounted) {
        setState(() {
          _busy = false;
          _error = 'تعذر تأكيد الرمز حالياً.';
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        resizeToAvoidBottomInset: true,
        appBar: AppBar(
            automaticallyImplyLeading: false,
            title: const Text('تأكيد الرمز'),
            actions: [
              OwnerBackAction(onPressed: () => Navigator.pop(context))
            ]),
        body: SingleChildScrollView(
            padding: const EdgeInsets.fromLTRB(24, 26, 24, 30),
            child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const SizedBox(height: 18),
                  const CircleAvatar(
                      radius: 72,
                      backgroundColor: AppColors.brand,
                      child: CircleAvatar(
                          radius: 45,
                          backgroundColor: Colors.white,
                          child: Icon(Icons.verified_user_outlined,
                              size: 48, color: AppColors.brand))),
                  const SizedBox(height: 24),
                  const Text('تأكيد الرمز',
                      textAlign: TextAlign.center, style: AppTextStyles.h2),
                  const Text('أرسلنا رمز التحقق إلى بريدك الإلكتروني:',
                      textAlign: TextAlign.center, style: AppTextStyles.body),
                  Directionality(
                      textDirection: TextDirection.ltr,
                      child: Text(widget.profile.email,
                          textAlign: TextAlign.center,
                          style: AppTextStyles.bodyMedium)),
                  const SizedBox(height: 24),
                  Directionality(
                      textDirection: TextDirection.ltr,
                      child: Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: List.generate(
                              6,
                              (i) => Expanded(
                                      child: Padding(
                                    padding: EdgeInsetsDirectional.only(
                                        end: i == 5 ? 0 : 6),
                                    child: SizedBox(
                                      height: 62,
                                      child: TextField(
                                        controller: _digits[i],
                                        focusNode: _focus[i],
                                        maxLength: 1,
                                        textAlign: TextAlign.center,
                                        keyboardType: TextInputType.number,
                                        textDirection: TextDirection.ltr,
                                        style: AppTextStyles.h2,
                                        decoration: const InputDecoration(
                                          counterText: '',
                                          contentPadding: EdgeInsets.zero,
                                        ),
                                        onChanged: (value) {
                                          if (value.isNotEmpty && i < 5) {
                                            _focus[i + 1].requestFocus();
                                          }
                                          if (value.isEmpty && i > 0) {
                                            _focus[i - 1].requestFocus();
                                          }
                                        },
                                      ),
                                    ),
                                  ))))),
                  const SizedBox(height: 18),
                  if (_notice != null)
                    Text(_notice!,
                        textAlign: TextAlign.center,
                        style: const TextStyle(color: AppColors.success)),
                  TextButton(
                      onPressed:
                          _resending || _resendSeconds > 0 ? null : _resend,
                      child: Text(_resending
                          ? 'جارٍ إعادة الإرسال…'
                          : _resendSeconds > 0
                              ? 'إعادة إرسال الرمز بعد ${(_resendSeconds ~/ 60).toString().padLeft(2, '0')}:${(_resendSeconds % 60).toString().padLeft(2, '0')}'
                              : 'إعادة إرسال الرمز')),
                  if (_error != null)
                    Text(_error!,
                        textAlign: TextAlign.center,
                        style: const TextStyle(color: AppColors.error)),
                ])),
        bottomNavigationBar: OwnerStickyAction(
            keyboardAware: true,
            child: AppButton(
                label: _busy ? 'جارٍ التحقق…' : 'تأكيد الرمز',
                onPressed: _busy ? null : _verify)),
      );
}

class CustomerSignupSuccessScreen extends StatelessWidget {
  const CustomerSignupSuccessScreen({super.key});
  @override
  Widget build(BuildContext context) => Scaffold(
      appBar: AppBar(
          automaticallyImplyLeading: false,
          title: const Text('تم إنشاء الحساب')),
      body: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const Icon(Icons.check_circle_outline,
                    size: 76, color: AppColors.brand),
                const SizedBox(height: 18),
                const Text('تم إنشاء حسابك بنجاح',
                    textAlign: TextAlign.center, style: AppTextStyles.h2),
                const SizedBox(height: 22),
                AppButton(
                    label: 'متابعة',
                    onPressed: () => Navigator.pushAndRemoveUntil(
                        context,
                        MaterialPageRoute<void>(
                            builder: (_) => const CustomerAppScreen()),
                        (_) => false))
              ])));
}

class CustomerAppScreen extends StatefulWidget {
  const CustomerAppScreen({super.key, this.isGuest = false});
  final bool isGuest;
  @override
  State<CustomerAppScreen> createState() => _CustomerAppScreenState();
}

class _CustomerAppScreenState extends State<CustomerAppScreen> {
  int _tab = 0;
  bool _loading = false;
  String? _loadError;
  int _unreadNotifications = 0;

  @override
  void initState() {
    super.initState();
    CurrencyDisplay.instance.load();
    _loading = true;
    _loadData();
    if (!widget.isGuest) _loadUnreadNotifications();
  }

  Future<void> _loadUnreadNotifications() async {
    try {
      final count = await CustomerApiService.instance.unreadNotificationCount();
      if (mounted) setState(() => _unreadNotifications = count);
    } on CustomerApiException {
      // Keep the navigation usable when notifications are unavailable.
    }
  }

  Future<void> _openNotifications() async {
    await Navigator.push(
        context,
        MaterialPageRoute<void>(
            builder: (_) => const CustomerNotificationsScreen()));
    if (mounted) _loadUnreadNotifications();
  }

  Future<void> _loadData() async {
    try {
      final store = CustomerLocalStore.instance;
      await store.initialize();
      if (!widget.isGuest && await CustomerApiClient.instance.token != null) {
        try {
          final user = await CustomerApiService.instance.profile();
          await store.saveProfile(store.profile.copyWith(
            name: user['name'] as String? ?? store.profile.name,
            email: user['email'] as String? ?? store.profile.email,
            phone: user['phone'] as String? ?? store.profile.phone,
            userId: (user['id'] ?? user['user_id'] ?? store.profile.userId)
                .toString(),
          ));
        } on CustomerApiException {
          // Keep the saved profile visible if the API is temporarily offline.
        }
      }
      if (mounted) {
        setState(() {
          _loading = false;
          _loadError = null;
        });
      }
    } catch (_) {
      if (mounted) {
        setState(() {
          _loading = false;
          _loadError = 'تعذر تحميل بيانات الحساب.';
        });
      }
    }
  }

  Future<void> _retry() async {
    setState(() {
      _loading = true;
      _loadError = null;
    });
    await _loadData();
  }

  void _open(Widget page) =>
      Navigator.push(context, MaterialPageRoute<void>(builder: (_) => page));

  @override
  Widget build(BuildContext context) => ListenableBuilder(
      listenable: CurrencyDisplay.instance,
      builder: (context, _) => Scaffold(
            appBar: _tab == 0
                ? null
                : AppBar(
                    title: Text(widget.isGuest
                        ? 'معرض السيارات'
                        : [
                            'الرئيسية',
                            'معرض السيارات',
                            'المحادثات',
                            'حسابي'
                          ][_tab]),
                    actions: [
                      const CurrencyMenuButton(),
                      if (!widget.isGuest && _tab == 1)
                        IconButton(
                            tooltip: 'الإشعارات',
                            onPressed: _openNotifications,
                            icon: Badge(
                              isLabelVisible: _unreadNotifications > 0,
                              label: Text('$_unreadNotifications'),
                              child: const Icon(Icons.notifications_none),
                            ))
                    ],
                  ),
            body: _loading
                ? const Center(child: CircularProgressIndicator())
                : _loadError != null
                    ? _RetryState(message: _loadError!, onRetry: _retry)
                    : IndexedStack(
                        index: _tab,
                        children: widget.isGuest
                            ? [
                                CustomerHomeScreen(
                                    isGuest: true, onOpen: _open),
                                CustomerShowroomScreen(
                                    isGuest: true, onOpen: _open),
                              ]
                            : [
                                CustomerHomeScreen(onOpen: _open),
                                CustomerShowroomScreen(onOpen: _open),
                                CustomerChatsScreen(onOpen: _open),
                                CustomerProfileScreen(
                                    onOpen: _open, onLogout: _logout)
                              ]),
            bottomNavigationBar: UnifiedBottomNavBar(
                index: _tab,
                items: widget.isGuest ? _guestItems : _customerItems,
                onTap: (i) => setState(() => _tab = i)),
          ));

  Future<void> _logout() async {
    final yes = await showLogoutConfirmationDialog(context);
    if (yes == true && mounted) {
      try {
        await CustomerApiService.instance.logout();
      } catch (_) {
        // Clear the local session below even if the server cannot be reached.
      }
      await ActiveRoleSessionStore.instance.clear();
      if (!mounted) return;
      Navigator.pushAndRemoveUntil(
          context,
          MaterialPageRoute<void>(
              builder: (_) => const AccountTypeSelectionScreen()),
          (_) => false);
    }
  }
}

class CustomerHomeScreen extends StatelessWidget {
  const CustomerHomeScreen(
      {super.key, this.isGuest = false, required this.onOpen});
  final bool isGuest;
  final ValueChanged<Widget> onOpen;
  @override
  Widget build(BuildContext context) => Stack(fit: StackFit.expand, children: [
        SafeArea(
            child: Stack(children: [
          _HomeStationPins(isGuest: isGuest, onOpen: onOpen),
          const Positioned(top: 8, right: 16, child: _VehicleBanner()),
          Positioned(
              right: 22,
              bottom: 82,
              child: FloatingActionButton.small(
                  heroTag: 'customer_ai_assistant',
                  onPressed: () => onOpen(const CustomerAssistantScreen()),
                  backgroundColor: Colors.white,
                  foregroundColor: AppColors.brand,
                  child: const Icon(Icons.auto_awesome))),
          Positioned(
            right: 24,
            bottom: 12,
            child: Align(
              alignment: AlignmentDirectional.centerStart,
              child: IntrinsicWidth(
                child: InkWell(
                  borderRadius: BorderRadius.circular(12),
                  onTap: () => isGuest
                      ? _requireSignup(context)
                      : onOpen(const CustomerSuggestedRouteScreen()),
                  child: AppCard(
                    padding:
                        const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        const Icon(Icons.navigation_outlined,
                            size: 20, color: AppColors.brand),
                        const SizedBox(width: 8),
                        const Column(
                          mainAxisSize: MainAxisSize.min,
                          crossAxisAlignment: CrossAxisAlignment.end,
                          children: [
                            Text('المسار المقترح',
                                textAlign: TextAlign.right,
                                style: AppTextStyles.bodyMedium),
                            Text('المحطة المناسبة لوجهتك',
                                textAlign: TextAlign.right,
                                style: AppTextStyles.caption),
                          ],
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ),
          ),
        ])),
      ]);
}

class _HomeStationPins extends StatefulWidget {
  const _HomeStationPins({required this.isGuest, required this.onOpen});
  final bool isGuest;
  final ValueChanged<Widget> onOpen;

  @override
  State<_HomeStationPins> createState() => _HomeStationPinsState();
}

class _HomeStationPinsState extends State<_HomeStationPins> {
  List<Map<String, dynamic>> _stations = [];
  bool _offline = false;

  @override
  void initState() {
    super.initState();
    _loadStations();
  }

  Future<void> _loadStations() async {
    late final List<Map<String, dynamic>> rows;
    try {
      rows = await CustomerApiService.instance.stations(perPage: 100);
    } catch (error) {
      final cached = await _readCachedStations();
      if (mounted)
        setState(() {
          _stations = cached;
          _offline = _isCustomerNetworkFailure(error);
        });
      return;
    }
    final visibleRows = rows.isEmpty ? await _readCachedStations() : rows;
    if (rows.isNotEmpty) unawaited(_cacheStations(rows));
    if (mounted)
      setState(() {
        _stations = visibleRows;
        _offline = false;
      });
  }

  @override
  Widget build(BuildContext context) => Positioned.fill(
        child: Stack(
          children: [
            _CustomerStationsMap(
              stations: _stations,
              offline: _offline,
              homeDesign: true,
              showStatus: false,
              onStationTap: (station) => widget.onOpen(
                CustomerPlaceDetailScreen(
                  title: (station['station_name'] ?? 'محطة شحن').toString(),
                  kind: 'محطة شحن',
                  stationId: _customerInt(station['station_id']),
                  isGuest: widget.isGuest,
                ),
              ),
            ),
          ],
        ),
      );
}

class _CustomerStationsMap extends StatefulWidget {
  const _CustomerStationsMap({
    required this.stations,
    required this.onStationTap,
    this.offline = false,
    this.showStatus = true,
    this.homeDesign = false,
    this.initialCenter,
    this.initialZoom = 13.5,
  });

  final List<Map<String, dynamic>> stations;
  final ValueChanged<Map<String, dynamic>> onStationTap;
  final bool offline;
  final bool showStatus;
  final bool homeDesign;
  final LatLng? initialCenter;
  final double initialZoom;

  @override
  State<_CustomerStationsMap> createState() => _CustomerStationsMapState();
}

class _CustomerStationsMapState extends State<_CustomerStationsMap> {
  final MapController _mapController = MapController();
  final NetworkTileProvider _tileProvider = NetworkTileProvider();
  LatLng? _currentLocation;
  String? _locationMessage;
  bool _locating = false;
  bool _mapReady = false;
  String? _routeRequestKey;
  String? _loadedRouteKey;
  List<LatLng> _roadRoute = const [];

  @override
  void initState() {
    super.initState();
    if (widget.homeDesign) {
      WidgetsBinding.instance.addPostFrameCallback((_) => _locateUser());
    }
  }

  void _showLocationMessage(String message) {
    if (!mounted) return;
    ScaffoldMessenger.of(context)
      ..hideCurrentSnackBar()
      ..showSnackBar(SnackBar(content: Text(message)));
  }

  Future<void> _locateUser() async {
    if (_locating) return;
    setState(() {
      _locating = true;
      _locationMessage = null;
    });
    try {
      if (!await Geolocator.isLocationServiceEnabled()) {
        throw const _LocationUnavailable(
            'خدمة الموقع متوقفة. فعّل GPS ثم حاول مجدداً.');
      }
      var permission = await Geolocator.checkPermission();
      if (permission == LocationPermission.denied) {
        permission = await Geolocator.requestPermission();
      }
      if (permission == LocationPermission.denied ||
          permission == LocationPermission.deniedForever) {
        throw const _LocationUnavailable(
            'لم يُسمح بالوصول إلى موقعك. يمكنك تفعيل الإذن من إعدادات المتصفح أو الجهاز.');
      }
      final position = await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(
          accuracy: LocationAccuracy.high,
          timeLimit: Duration(seconds: 20),
        ),
      );
      final point = LatLng(position.latitude, position.longitude);
      if (mounted) {
        setState(() => _currentLocation = point);
        if (_mapReady) _mapController.move(point, 16.0);
      }
    } on _LocationUnavailable catch (error) {
      if (mounted) setState(() => _locationMessage = error.message);
      _showLocationMessage(error.message);
    } catch (error) {
      final message = error is TimeoutException
          ? 'انتهت مهلة تحديد الموقع. تحقق من GPS وحاول مجدداً.'
          : 'تعذر تحديد موقعك الحالي. تحقق من إذن الموقع واتصالك ثم حاول مجدداً.';
      if (mounted) {
        setState(() => _locationMessage = message);
      }
      _showLocationMessage(message);
    } finally {
      if (mounted) setState(() => _locating = false);
    }
  }

  List<LatLng> _fallbackRoadRoute(LatLng start, LatLng end) {
    final deltaLat = end.latitude - start.latitude;
    final deltaLng = end.longitude - start.longitude;
    final bend = deltaLng >= 0 ? 1.0 : -1.0;
    return List<LatLng>.generate(7, (index) {
      final progress = index / 6;
      final curve = (progress * (1 - progress)) * 0.003 * bend;
      return LatLng(
        start.latitude + deltaLat * progress + curve * 0.35,
        start.longitude + deltaLng * progress + curve,
      );
    });
  }

  Future<void> _loadRoadRoute(
      LatLng start, LatLng end, String requestKey) async {
    var points = _fallbackRoadRoute(start, end);
    try {
      final uri = Uri.parse(
        'https://router.project-osrm.org/route/v1/driving/'
        '${start.longitude},${start.latitude};${end.longitude},${end.latitude}'
        '?overview=full&geometries=geojson',
      );
      final response = await http.get(uri).timeout(const Duration(seconds: 10));
      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        if (body is Map && body['code'] == 'Ok') {
          final routes = body['routes'];
          final firstRoute =
              routes is List && routes.isNotEmpty ? routes.first : null;
          final geometry = firstRoute is Map ? firstRoute['geometry'] : null;
          final coordinates = geometry is Map ? geometry['coordinates'] : null;
          if (coordinates is List && coordinates.length >= 2) {
            points = coordinates
                .whereType<List>()
                .where((coordinate) => coordinate.length >= 2)
                .map((coordinate) => LatLng(
                      (coordinate[1] as num).toDouble(),
                      (coordinate[0] as num).toDouble(),
                    ))
                .toList(growable: false);
          }
        }
      }
    } catch (_) {
      // Keep the local multi-point route when OSRM is offline or unavailable.
    }

    if (mounted && _routeRequestKey == requestKey) {
      setState(() {
        _roadRoute = points;
        _loadedRouteKey = requestKey;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final stations = widget.stations;
    final markers = <Marker>[];
    const sanaaCenter = LatLng(15.3694, 44.1910);
    final origin = _currentLocation;
    final stationSelectionOrigin = origin ?? sanaaCenter;
    Map<String, dynamic>? recommendedStation;
    LatLng? recommendedPoint;
    var nearestDistance = double.infinity;
    if (widget.homeDesign) {
      for (final station in stations) {
        final latitude = double.tryParse(station['latitude']?.toString() ?? '');
        final longitude =
            double.tryParse(station['longitude']?.toString() ?? '');
        if (latitude == null || longitude == null) continue;
        final distance = (latitude - stationSelectionOrigin.latitude) *
                (latitude - stationSelectionOrigin.latitude) +
            (longitude - stationSelectionOrigin.longitude) *
                (longitude - stationSelectionOrigin.longitude);
        if (distance < nearestDistance) {
          nearestDistance = distance;
          recommendedStation = station;
          recommendedPoint = LatLng(latitude, longitude);
        }
      }
    }

    final routeKey = recommendedPoint == null || origin == null
        ? null
        : '${origin.latitude},${origin.longitude}>'
            '${recommendedPoint.latitude},${recommendedPoint.longitude}';
    if (widget.homeDesign &&
        origin != null &&
        routeKey != null &&
        routeKey != _routeRequestKey) {
      _routeRequestKey = routeKey;
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (mounted && recommendedPoint != null) {
          _loadRoadRoute(origin, recommendedPoint, routeKey);
        }
      });
    }
    final displayRoute = recommendedPoint == null || origin == null
        ? const <LatLng>[]
        : (_loadedRouteKey == routeKey && _roadRoute.isNotEmpty
            ? _roadRoute
            : _fallbackRoadRoute(origin, recommendedPoint));

    for (final station in stations) {
      final latitude = double.tryParse(station['latitude']?.toString() ?? '');
      final longitude = double.tryParse(station['longitude']?.toString() ?? '');
      if (latitude == null || longitude == null) continue;
      final point = LatLng(latitude, longitude);
      final isRecommendedStation = widget.homeDesign &&
          recommendedStation != null &&
          (identical(station, recommendedStation) ||
              station['station_id']?.toString() ==
                  recommendedStation['station_id']?.toString());
      markers.add(Marker(
        point: point,
        width: isRecommendedStation ? 190 : 150,
        height: isRecommendedStation ? 84 : 68,
        alignment: Alignment.topCenter,
        child: Material(
          color: Colors.transparent,
          child: InkWell(
            onTap: () => widget.onStationTap(station),
            borderRadius: BorderRadius.circular(10),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                if (isRecommendedStation)
                  Container(
                    padding:
                        const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                    decoration: BoxDecoration(
                      color: AppColors.brand,
                      borderRadius: BorderRadius.circular(16),
                      boxShadow: const [
                        BoxShadow(color: Color(0x33000000), blurRadius: 5),
                      ],
                    ),
                    child: const Text('محطة الشحن المقترحة',
                        style: TextStyle(
                            color: Colors.white, fontWeight: FontWeight.w600)),
                  )
                else
                  Container(
                    constraints: const BoxConstraints(maxWidth: 142),
                    padding:
                        const EdgeInsets.symmetric(horizontal: 7, vertical: 3),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(8),
                      boxShadow: const [
                        BoxShadow(color: Color(0x33000000), blurRadius: 4),
                      ],
                    ),
                    child: Text(
                      (station['station_name'] ?? 'محطة شحن').toString(),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: AppTextStyles.caption,
                    ),
                  ),
                Icon(Icons.location_on,
                    color: isRecommendedStation
                        ? const Color(0xFF238B45)
                        : AppColors.brand,
                    size: isRecommendedStation ? 46 : 34),
              ],
            ),
          ),
        ),
      ));
    }

    if (_currentLocation != null) {
      markers.add(Marker(
        point: _currentLocation!,
        width: widget.homeDesign ? 150 : 44,
        height: widget.homeDesign ? 74 : 44,
        alignment: Alignment.topCenter,
        child: widget.homeDesign
            ? const Column(mainAxisSize: MainAxisSize.min, children: [
                Text('موقعك الحالي',
                    style: TextStyle(
                        color: Colors.white,
                        backgroundColor: AppColors.ink,
                        fontWeight: FontWeight.w600)),
                Icon(Icons.directions_car_filled,
                    color: AppColors.ink, size: 38),
              ])
            : const Icon(Icons.my_location, color: Colors.blue, size: 30),
      ));
    }

    return Stack(fit: StackFit.expand, children: [
      Positioned.fill(
        child: SizedBox.expand(
          child: FlutterMap(
            mapController: _mapController,
            options: MapOptions(
              initialCenter: widget.initialCenter ?? sanaaCenter,
              initialZoom: widget.initialZoom,
              minZoom: 5,
              maxZoom: 20,
              backgroundColor: const Color(0xFFE9F6EF),
              interactionOptions: const InteractionOptions(
                flags: InteractiveFlag.all,
              ),
              onMapReady: () {
                _mapReady = true;
                final requestedCenter = widget.initialCenter;
                final location = _currentLocation;
                if (requestedCenter != null) {
                  _mapController.move(requestedCenter, widget.initialZoom);
                } else if (location != null) {
                  _mapController.move(location, 16.0);
                }
              },
            ),
            children: [
              ColorFiltered(
                colorFilter: const ColorFilter.matrix(
                  <double>[
                    0.29,
                    0.29,
                    0.29,
                    0,
                    27,
                    0.20,
                    0.20,
                    0.20,
                    0,
                    95,
                    0.22,
                    0.22,
                    0.22,
                    0,
                    81,
                    0,
                    0,
                    0,
                    1,
                    0,
                  ],
                ),
                child: TileLayer(
                  urlTemplate:
                      'https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}',
                  tileProvider: _tileProvider,
                  maxNativeZoom: 17,
                  maxZoom: 20,
                ),
              ),
              if (widget.homeDesign && recommendedPoint != null)
                PolylineLayer(polylines: [
                  Polyline(
                    points: displayRoute,
                    color: const Color(0xFF1B5F51),
                    strokeWidth: 6,
                    borderColor: Colors.white,
                    borderStrokeWidth: 2,
                  ),
                ]),
              MarkerLayer(markers: markers),
              RichAttributionWidget(
                attributions: [TextSourceAttribution('Tiles © Esri')],
              ),
            ],
          ),
        ),
      ),
      if (widget.homeDesign)
        Positioned(
          left: 14,
          bottom: 18,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              FloatingActionButton.small(
                heroTag: 'customer_home_map_zoom_in',
                tooltip: 'تكبير الخريطة',
                backgroundColor: Colors.white,
                foregroundColor: const Color(0xFF1B5F51),
                onPressed: () => _mapController.move(
                  _mapController.camera.center,
                  (_mapController.camera.zoom + 1).clamp(5, 18).toDouble(),
                ),
                child: const Icon(Icons.add),
              ),
              const SizedBox(height: 8),
              FloatingActionButton.small(
                heroTag: 'customer_home_map_zoom_out',
                tooltip: 'تصغير الخريطة',
                backgroundColor: Colors.white,
                foregroundColor: const Color(0xFF1B5F51),
                onPressed: () => _mapController.move(
                  _mapController.camera.center,
                  (_mapController.camera.zoom - 1).clamp(5, 18).toDouble(),
                ),
                child: const Icon(Icons.remove),
              ),
              const SizedBox(height: 8),
              FloatingActionButton.small(
                heroTag: 'customer_home_map_my_location',
                tooltip: 'تحديد موقعي',
                backgroundColor: const Color(0xFF1B5F51),
                foregroundColor: Colors.white,
                onPressed: _locating ? null : _locateUser,
                child: _locating
                    ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          valueColor:
                              AlwaysStoppedAnimation<Color>(Colors.white),
                        ),
                      )
                    : const Icon(Icons.my_location),
              ),
            ],
          ),
        )
      else
        Positioned(
          right: 10,
          top: 10,
          child: FloatingActionButton.small(
            heroTag: 'customer_map_my_location',
            onPressed: _locating ? null : _locateUser,
            tooltip: 'تحديد موقعي',
            child: _locating
                ? const SizedBox(
                    width: 18,
                    height: 18,
                    child: CircularProgressIndicator(strokeWidth: 2))
                : const Icon(Icons.my_location),
          ),
        ),
      if (widget.showStatus && (widget.offline || _locationMessage != null))
        Positioned(
          left: 10,
          top: 10,
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 420),
            child: Material(
              color: Colors.white.withValues(alpha: .94),
              borderRadius: BorderRadius.circular(10),
              child: Padding(
                padding:
                    const EdgeInsets.symmetric(horizontal: 10, vertical: 7),
                child: Text(
                  widget.offline
                      ? 'أنت غير متصل بالإنترنت - يتم عرض البيانات المحفوظة'
                      : _locationMessage!,
                  textAlign: TextAlign.right,
                  style: AppTextStyles.caption,
                ),
              ),
            ),
          ),
        ),
    ]);
  }
}

class _LocationUnavailable implements Exception {
  const _LocationUnavailable(this.message);
  final String message;
}

class CustomerShowroomScreen extends StatefulWidget {
  const CustomerShowroomScreen(
      {super.key, this.isGuest = false, required this.onOpen});
  final bool isGuest;
  final ValueChanged<Widget> onOpen;

  @override
  State<CustomerShowroomScreen> createState() => _CustomerShowroomScreenState();
}

class _CustomerShowroomScreenState extends State<CustomerShowroomScreen> {
  final _api = CustomerApiService.instance;
  List<CustomerCatalogCar> _cars = [];
  List<Map<String, dynamic>> _manufacturers = [];
  List<Map<String, dynamic>> _models = [];
  List<Map<String, dynamic>> _showrooms = [];
  List<int> _catalogYears = [];
  String _query = '';
  String _chargerType = 'الكل';
  double _catalogPriceCap = 100000;
  bool _catalogMetadataLoaded = false;
  RangeValues _priceRange = const RangeValues(0, 100000);
  int? _manufacturerId;
  int? _dealerId;
  int? _showroomId;
  int? _year;
  bool _loading = true;
  String? _error;
  Timer? _searchDebounce;
  int _requestNumber = 0;

  @override
  void initState() {
    super.initState();
    _loadMetadata();
    _loadCars();
  }

  @override
  void dispose() {
    _searchDebounce?.cancel();
    super.dispose();
  }

  List<int> get _years {
    final years = _catalogYears.isNotEmpty
        ? _catalogYears
        : _models
            .map((model) => _customerInt(model['manufacturing_year']))
            .where((value) => value > 0)
            .toSet()
            .toList();
    return years.toSet().toList()..sort((a, b) => b.compareTo(a));
  }

  List<String> get _connectors => _models
      .map((model) => (model['charger_type'] ?? '').toString().trim())
      .where((value) => value.isNotEmpty)
      .toSet()
      .toList()
    ..sort();

  List<int> get _dealerIds => _showrooms
      .map((showroom) => _customerInt(showroom['user_id']))
      .where((value) => value > 0)
      .toSet()
      .toList();

  Future<void> _loadMetadata() async {
    try {
      final results = await Future.wait<Object>([
        _api.manufacturers(),
        _api.models(),
        _api.showrooms(),
      ]);
      if (!mounted) return;
      setState(() {
        _manufacturers = results[0] as List<Map<String, dynamic>>;
        _models = results[1] as List<Map<String, dynamic>>;
        _showrooms = results[2] as List<Map<String, dynamic>>;
      });
    } on CustomerApiException {
      // The car list remains usable if metadata endpoints are temporarily down.
    }
  }

  Future<void> _loadCars() async {
    final requestNumber = ++_requestNumber;
    if (!widget.isGuest) {
      _refreshCustomerFavoriteCache();
    }
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final response = await _api.cars(
        query: _query,
        manufacturerId: _manufacturerId,
        dealerId: _dealerId,
        showroomId: _showroomId,
        year: _year,
        chargerType: _chargerType == 'الكل' ? null : _chargerType,
        minPrice: _priceRange.start > 0 ? _priceRange.start : null,
        maxPrice: _catalogMetadataLoaded && _priceRange.end < _catalogPriceCap
            ? _priceRange.end
            : null,
        priceCurrency: 'USD',
      );
      if (!mounted || requestNumber != _requestNumber) return;
      final cars = response.map(CustomerCatalogCar.fromApi).toList();
      setState(() {
        _cars = cars;
        if (!_catalogMetadataLoaded &&
            _year == null &&
            _query.isEmpty &&
            _manufacturerId == null &&
            _dealerId == null &&
            _showroomId == null &&
            _chargerType == 'الكل') {
          var highestPrice = 100000.0;
          final years = <int>{};
          for (final car in cars) {
            if (car.priceValue > highestPrice) highestPrice = car.priceValue;
            final year = int.tryParse(car.year) ?? 0;
            if (year > 0) years.add(year);
          }
          _catalogPriceCap = highestPrice;
          _priceRange = RangeValues(0, _catalogPriceCap);
          _catalogYears = years.toList();
          _catalogMetadataLoaded = true;
        }
        _loading = false;
      });
    } on CustomerApiException catch (error) {
      if (!mounted || requestNumber != _requestNumber) return;
      setState(() {
        _loading = false;
        _error = error.message;
      });
    } catch (_) {
      if (!mounted || requestNumber != _requestNumber) return;
      setState(() {
        _loading = false;
        _error = 'تعذر تحميل السيارات حالياً.';
      });
    }
  }

  Future<void> _openFilters() async {
    final filterCurrency = CurrencyDisplay.instance.code;
    var manufacturerId = _manufacturerId;
    var dealerId = _dealerId;
    var showroomId = _showroomId;
    var year = _year;
    var chargerType = _chargerType;
    // Keep the query range internally in USD, but present it in the currency
    // currently selected by the customer.
    var priceRange = RangeValues(
      CurrencyDisplay.instance
          .convert(_priceRange.start, 'USD', filterCurrency),
      CurrencyDisplay.instance.convert(_priceRange.end, 'USD', filterCurrency),
    );
    final priceRangeMaximum = CurrencyDisplay.instance
        .convert(_catalogPriceCap, 'USD', filterCurrency);

    final applied = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      backgroundColor: Colors.transparent,
      shape: const RoundedRectangleBorder(
          borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
      builder: (context) => Align(
        alignment: Alignment.bottomCenter,
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 540),
          child: Material(
            color: AppColors.canvas,
            borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
            clipBehavior: Clip.antiAlias,
            child: StatefulBuilder(
              builder: (context, setSheetState) => SafeArea(
                child: SingleChildScrollView(
                  padding: EdgeInsets.fromLTRB(
                      20, 8, 20, MediaQuery.of(context).viewInsets.bottom + 20),
                  child: Directionality(
                    textDirection: TextDirection.rtl,
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Row(children: [
                          const Icon(Icons.filter_list_rounded,
                              color: AppColors.brand),
                          const SizedBox(width: 8),
                          const Text('الفلترة', style: AppTextStyles.h2),
                          const Spacer(),
                          TextButton(
                            onPressed: () => setSheetState(() {
                              manufacturerId = null;
                              dealerId = null;
                              showroomId = null;
                              year = null;
                              chargerType = 'الكل';
                              priceRange = RangeValues(0, priceRangeMaximum);
                            }),
                            child: const Text('إعادة ضبط'),
                          ),
                        ]),
                        const Divider(height: 16),
                        _filterLabel('الشركة المصنعة'),
                        const SizedBox(height: 6),
                        DropdownButtonFormField<int>(
                          value: manufacturerId ?? 0,
                          isExpanded: true,
                          decoration: _filterDropdownDecoration(),
                          items: [
                            const DropdownMenuItem(
                                value: 0, child: Text('كل الشركات')),
                            for (final manufacturer in _manufacturers)
                              DropdownMenuItem(
                                value: _customerInt(
                                    manufacturer['manufacturer_id']),
                                child: Text(
                                    (manufacturer['manufacturer_name'] ?? '')
                                        .toString()),
                              ),
                          ],
                          onChanged: (value) => setSheetState(
                              () => manufacturerId = value == 0 ? null : value),
                        ),
                        const SizedBox(height: 14),
                        Row(children: [
                          Expanded(child: _filterLabel('الوكيل')),
                          const SizedBox(width: 12),
                          Expanded(child: _filterLabel('المعرض')),
                        ]),
                        const SizedBox(height: 6),
                        Row(children: [
                          Expanded(
                            child: DropdownButtonFormField<int>(
                              value: dealerId ?? 0,
                              isExpanded: true,
                              decoration: _filterDropdownDecoration(),
                              items: [
                                const DropdownMenuItem(
                                    value: 0, child: Text('كل الوكلاء')),
                                for (final id in _dealerIds)
                                  DropdownMenuItem(
                                      value: id,
                                      child: Text(_dealerNameForId(id))),
                              ],
                              onChanged: (value) => setSheetState(
                                  () => dealerId = value == 0 ? null : value),
                            ),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: DropdownButtonFormField<int>(
                              value: showroomId ?? 0,
                              isExpanded: true,
                              decoration: _filterDropdownDecoration(),
                              items: [
                                const DropdownMenuItem(
                                    value: 0, child: Text('كل المعارض')),
                                for (final showroom in _showrooms)
                                  DropdownMenuItem(
                                    value:
                                        _customerInt(showroom['showroom_id']),
                                    child: Text(
                                        (showroom['showroom_name'] ?? '')
                                            .toString()),
                                  ),
                              ],
                              onChanged: (value) => setSheetState(
                                  () => showroomId = value == 0 ? null : value),
                            ),
                          ),
                        ]),
                        const SizedBox(height: 14),
                        Row(children: [
                          Expanded(child: _filterLabel('سنة الصنع')),
                          const SizedBox(width: 12),
                          Expanded(child: _filterLabel('نوع الشاحن')),
                        ]),
                        const SizedBox(height: 6),
                        Row(children: [
                          Expanded(
                            child: DropdownButtonFormField<int>(
                              value: year ?? 0,
                              isExpanded: true,
                              decoration: _filterDropdownDecoration(),
                              items: [
                                const DropdownMenuItem(
                                    value: 0, child: Text('كل السنوات')),
                                for (final value in _years)
                                  DropdownMenuItem(
                                      value: value,
                                      child: Text(value.toString())),
                              ],
                              onChanged: (value) => setSheetState(
                                  () => year = value == 0 ? null : value),
                            ),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: DropdownButtonFormField<String>(
                              value: chargerType,
                              isExpanded: true,
                              decoration: _filterDropdownDecoration(),
                              items: [
                                const DropdownMenuItem(
                                    value: 'الكل', child: Text('كل الأنواع')),
                                for (final value in _connectors)
                                  DropdownMenuItem(
                                      value: value, child: Text(value)),
                              ],
                              onChanged: (value) => setSheetState(
                                  () => chargerType = value ?? chargerType),
                            ),
                          ),
                        ]),
                        const SizedBox(height: 16),
                        const Text('نطاق السعر', textAlign: TextAlign.right),
                        const SizedBox(height: 8),
                        Row(children: [
                          Expanded(child: _priceBadge(priceRange.start)),
                          const Padding(
                              padding: EdgeInsets.symmetric(horizontal: 8),
                              child: Text('—')),
                          Expanded(child: _priceBadge(priceRange.end)),
                        ]),
                        Directionality(
                          textDirection: TextDirection.ltr,
                          child: RangeSlider(
                            values: priceRange,
                            min: 0,
                            max: priceRangeMaximum,
                            onChanged: (value) =>
                                setSheetState(() => priceRange = value),
                          ),
                        ),
                        const SizedBox(height: 12),
                        AppButton(
                          label: 'عرض النتائج',
                          onPressed: () => Navigator.pop(context, true),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ),
          ),
        ),
      ),
    );
    if (applied == true && mounted) {
      setState(() {
        _manufacturerId = manufacturerId;
        _dealerId = dealerId;
        _showroomId = showroomId;
        _year = year;
        _chargerType = chargerType;
        _priceRange = RangeValues(
          CurrencyDisplay.instance
              .convert(priceRange.start, filterCurrency, 'USD'),
          CurrencyDisplay.instance
              .convert(priceRange.end, filterCurrency, 'USD'),
        );
      });
      _loadCars();
    }
  }

  Widget _filterLabel(String label) => Padding(
        padding: const EdgeInsets.only(right: 4),
        child: Text(label,
            textAlign: TextAlign.right, style: AppTextStyles.caption),
      );

  InputDecoration _filterDropdownDecoration() => InputDecoration(
        filled: true,
        fillColor: Colors.grey.shade50,
        contentPadding:
            const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: BorderSide(color: Colors.grey.shade300),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: BorderSide(color: Colors.grey.shade300),
        ),
      );

  Widget _priceBadge(double value) => Container(
        alignment: Alignment.center,
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 7),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(10),
          border: Border.all(color: Colors.grey.shade300),
        ),
        child: Text(
          CurrencyDisplay.instance.format(
            value,
            from: CurrencyDisplay.instance.code,
            to: CurrencyDisplay.instance.code,
          ),
          style: AppTextStyles.bodyMedium,
        ),
      );

  String _dealerNameForId(int dealerId) {
    final matching = _showrooms
        .where((showroom) => _customerInt(showroom['user_id']) == dealerId);
    return matching.isEmpty
        ? 'وكيل $dealerId'
        : _customerDealerName(matching.first);
  }

  void _search(String value) {
    setState(() => _query = value.trim());
    _searchDebounce?.cancel();
    _searchDebounce = Timer(const Duration(milliseconds: 350), _loadCars);
  }

  void _openShowroom(Map<String, dynamic> showroom) {
    final address =
        (showroom['showroom_address'] ?? showroom['showroom_location'] ?? '')
            .toString();
    widget.onOpen(CustomerDealerDetailScreen(
      dealerName: _customerDealerName(showroom),
      dealerId: _customerInt(showroom['user_id']),
      showroomId: _customerInt(showroom['showroom_id']),
      showroomName: (showroom['showroom_name'] ?? '').toString(),
      showroomAddress: address,
      isGuest: widget.isGuest,
    ));
  }

  @override
  Widget build(BuildContext context) => ListView(
        padding: const EdgeInsets.all(16),
        children: [
          const Text('المعارض المعتمدة',
              textAlign: TextAlign.right, style: AppTextStyles.heading),
          const SizedBox(height: 8),
          if (!_loading && _error == null && _showrooms.isEmpty)
            const _EmptyHint(text: 'لا توجد معارض متاحة حالياً.'),
          for (final showroom in _showrooms)
            Padding(
              padding: const EdgeInsets.only(bottom: 8),
              child: AppCard(
                child: ListTile(
                  contentPadding: EdgeInsets.zero,
                  leading: (showroom['image_url'] ?? '').toString().isEmpty
                      ? const Icon(Icons.storefront, color: AppColors.brand)
                      : ClipRRect(
                          borderRadius: BorderRadius.circular(8),
                          child: Image.network(showroom['image_url'].toString(),
                              width: 54,
                              height: 54,
                              fit: BoxFit.cover,
                              errorBuilder: (_, __, ___) => const Icon(
                                  Icons.storefront,
                                  color: AppColors.brand)),
                        ),
                  title: Row(
                    mainAxisAlignment: MainAxisAlignment.end,
                    children: [
                      Flexible(
                          child: Text(
                        (showroom['showroom_name'] ?? 'فرع سيارات').toString(),
                        textAlign: TextAlign.right,
                      )),
                      if (showroom['review_status'] == 'approved') ...[
                        const SizedBox(width: 5),
                        const Icon(Icons.verified,
                            size: 17, color: AppColors.brand),
                      ],
                    ],
                  ),
                  subtitle: Text(
                    [
                      _customerDealerName(showroom),
                      (showroom['showroom_location'] ?? '').toString(),
                      'السيارات المتاحة: ' +
                          (showroom['available_cars_count'] ?? 0).toString(),
                    ].where((value) => value.trim().isNotEmpty).join(' • '),
                    textAlign: TextAlign.right,
                  ),
                  trailing: const Icon(Icons.chevron_left),
                  onTap: () => _openShowroom(showroom),
                ),
              ),
            ),
          const SizedBox(height: 12),
          Row(
            children: [
              Flexible(
                fit: FlexFit.loose,
                child: OutlinedButton.icon(
                  onPressed: _openFilters,
                  icon: const Icon(Icons.tune, size: 18),
                  label: const Text('الفلترة'),
                ),
              ),
              const SizedBox(width: 8),
              const Expanded(
                child: Text('السيارات',
                    textAlign: TextAlign.right, style: AppTextStyles.h2),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Material(
            color: Colors.transparent,
            child: TextField(
              onChanged: _search,
              decoration: InputDecoration(
                hintText: 'ابحث عن سيارة أو شركة أو وكيل',
                prefixIcon: const Icon(Icons.search),
                filled: true,
                fillColor: AppColors.white,
                border:
                    OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
              ),
            ),
          ),
          const SizedBox(height: 8),
          Material(
            type: MaterialType.transparency,
            child: Wrap(
              spacing: 8,
              children: [
                ChoiceChip(
                  label: const Text('كل السنوات'),
                  selected: _year == null,
                  onSelected: (_) {
                    setState(() => _year = null);
                    _loadCars();
                  },
                ),
                for (final year in _years)
                  ChoiceChip(
                    label: Text(year.toString()),
                    selected: _year == year,
                    onSelected: (_) {
                      setState(() => _year = year);
                      _loadCars();
                    },
                  ),
              ],
            ),
          ),
          if (_loading)
            const Padding(
              padding: EdgeInsets.all(24),
              child: Center(child: CircularProgressIndicator()),
            ),
          if (_error != null)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 12),
              child: Column(children: [
                Text(_error!, textAlign: TextAlign.center),
                TextButton(
                    onPressed: _loadCars,
                    child: const Text('إعادة تحميل السيارات')),
              ]),
            ),
          if (!_loading && _error == null && _cars.isEmpty)
            const _EmptyHint(text: 'لا توجد سيارات متاحة حالياً.'),
          for (final car in _cars)
            Padding(
              padding: const EdgeInsets.only(bottom: 12),
              child: AppCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Container(
                      height: 132,
                      decoration: BoxDecoration(
                        color: AppColors.mint,
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: car.imageUrl.isEmpty
                          ? const Icon(Icons.directions_car,
                              size: 62, color: AppColors.brand)
                          : ClipRRect(
                              borderRadius: BorderRadius.circular(10),
                              child: Image.network(car.imageUrl,
                                  fit: BoxFit.cover,
                                  errorBuilder: (_, __, ___) => const Icon(
                                      Icons.directions_car,
                                      size: 62,
                                      color: AppColors.brand)),
                            ),
                    ),
                    const SizedBox(height: 10),
                    Text(car.model,
                        textAlign: TextAlign.right,
                        style: AppTextStyles.heading),
                    Text(
                      [
                        car.dealer,
                        car.showroomName,
                      ].where((value) => value.isNotEmpty).join(' • '),
                      textAlign: TextAlign.right,
                      style: AppTextStyles.caption,
                    ),
                    if (car.showroomVerified && car.showroomName.isNotEmpty)
                      const Align(
                        alignment: Alignment.centerRight,
                        child: Icon(Icons.verified,
                            size: 16, color: AppColors.brand),
                      ),
                    Directionality(
                      textDirection: TextDirection.ltr,
                      child: Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text(car.price, style: AppTextStyles.bodyMedium),
                          Text(car.batteryCapacity + ' • ' + car.year,
                              style: AppTextStyles.caption),
                        ],
                      ),
                    ),
                    const SizedBox(height: 8),
                    AppButton(
                      label: 'تفاصيل السيارة',
                      outlined: true,
                      onPressed: () => widget.onOpen(CustomerCarDetailScreen(
                          car: car, isGuest: widget.isGuest)),
                    ),
                  ],
                ),
              ),
            ),
        ],
      );
}

Map<String, dynamic> _customerMap(dynamic value) =>
    value is Map ? Map<String, dynamic>.from(value) : <String, dynamic>{};

List<Map<String, dynamic>> _customerMaps(dynamic value) => value is List
    ? value
        .whereType<Map>()
        .map((item) => Map<String, dynamic>.from(item))
        .toList(growable: false)
    : const [];

int _customerInt(dynamic value) =>
    value is int ? value : int.tryParse(value?.toString() ?? '') ?? 0;

void _refreshCustomerFavoriteCache() {
  unawaited(() async {
    try {
      await CustomerApiService.instance.refreshFavorites();
    } catch (_) {}
  }());
}

String _customerDealerName(Map<String, dynamic> showroom) {
  final dealer = _customerMap(showroom['car_dealer'] ?? showroom['carDealer']);
  final verified =
      _customerMap(dealer['verified_user'] ?? dealer['verifiedUser']);
  final user = _customerMap(verified['user']);
  final name = (user['name'] ?? showroom['showroom_name'] ?? '').toString();
  return name.isEmpty ? 'وكيل سيارات' : name;
}

class CustomerCarDetailScreen extends StatefulWidget {
  const CustomerCarDetailScreen(
      {super.key, required this.car, this.isGuest = false});
  final CustomerCatalogCar car;
  final bool isGuest;

  @override
  State<CustomerCarDetailScreen> createState() =>
      _CustomerCarDetailScreenState();
}

class _CustomerCarDetailScreenState extends State<CustomerCarDetailScreen> {
  CustomerCatalogCar? _serverCar;
  final PageController _galleryController = PageController();
  int _selectedImageIndex = 0;
  bool _loading = true;
  String? _error;

  CustomerCatalogCar get _car => _serverCar ?? widget.car;
  bool get _favorite => CustomerApiService.instance.isFavorite('car', _car.id);

  @override
  void initState() {
    super.initState();
    _loadDetails();
  }

  Future<void> _loadDetails() async {
    if (!widget.isGuest) {
      try {
        await CustomerApiService.instance.refreshFavorites();
      } catch (_) {}
    }
    try {
      final details =
          await CustomerApiService.instance.carDetails(widget.car.id);
      if (mounted) {
        setState(() {
          _serverCar = CustomerCatalogCar.fromApi(details);
          _selectedImageIndex = 0;
          _loading = false;
          _error = null;
        });
      }
    } on CustomerApiException catch (error) {
      if (mounted)
        setState(() {
          _loading = false;
          _error = error.message;
        });
    } catch (_) {
      if (mounted)
        setState(() {
          _loading = false;
          _error = 'تعذر تحميل تفاصيل السيارة.';
        });
    }
  }

  Future<void> _toggle() async {
    if (widget.isGuest) {
      await _requireSignup(context);
      return;
    }
    try {
      await CustomerApiService.instance.toggleFavorite('car', _car.id);
      if (mounted) setState(() {});
    } on CustomerApiException catch (error) {
      if (mounted) _message(context, error.message);
    }
  }

  @override
  void dispose() {
    _galleryController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final images = _car.imageUrls.isNotEmpty
        ? _car.imageUrls
        : (_car.imageUrl.isEmpty ? const <String>[] : [_car.imageUrl]);
    return Scaffold(
      appBar: AppBar(
        automaticallyImplyLeading: false,
        title: const Text('تفاصيل السيارة'),
        actions: [
          IconButton(
            onPressed: _toggle,
            icon: Icon(_favorite ? Icons.favorite : Icons.favorite_border,
                color: _favorite ? AppColors.error : AppColors.brand),
          ),
          OwnerBackAction(onPressed: () => Navigator.pop(context)),
        ],
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Container(
            height: 210,
            decoration: BoxDecoration(
              color: AppColors.mint,
              borderRadius: BorderRadius.circular(14),
            ),
            clipBehavior: Clip.antiAlias,
            child: images.isEmpty
                ? const Icon(Icons.directions_car,
                    size: 84, color: AppColors.brand)
                : Column(
                    children: [
                      Expanded(
                        child: PageView.builder(
                          controller: _galleryController,
                          itemCount: images.length,
                          onPageChanged: (index) =>
                              setState(() => _selectedImageIndex = index),
                          itemBuilder: (context, index) => Image.network(
                            images[index],
                            fit: BoxFit.cover,
                            width: double.infinity,
                            errorBuilder: (_, __, ___) => const Icon(
                                Icons.directions_car,
                                size: 84,
                                color: AppColors.brand),
                          ),
                        ),
                      ),
                      if (images.length > 1)
                        Padding(
                          padding: const EdgeInsets.symmetric(vertical: 5),
                          child: Row(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              for (var index = 0;
                                  index < images.length;
                                  index++)
                                IconButton(
                                  visualDensity: VisualDensity.compact,
                                  onPressed: () => _galleryController
                                      .animateToPage(index,
                                          duration:
                                              const Duration(milliseconds: 220),
                                          curve: Curves.easeOut),
                                  icon: Icon(
                                    Icons.circle,
                                    size: 9,
                                    color: index == _selectedImageIndex
                                        ? AppColors.brand
                                        : AppColors.border,
                                  ),
                                  tooltip: 'الصورة ${index + 1}',
                                ),
                            ],
                          ),
                        ),
                    ],
                  ),
          ),
          if (_loading)
            const Padding(
              padding: EdgeInsets.all(12),
              child: Center(child: CircularProgressIndicator()),
            ),
          if (_error != null)
            Row(children: [
              Expanded(child: Text(_error!, textAlign: TextAlign.right)),
              TextButton(onPressed: _loadDetails, child: const Text('إعادة')),
            ]),
          const SizedBox(height: 14),
          Text(_car.model, textAlign: TextAlign.right, style: AppTextStyles.h2),
          Text(_car.dealer,
              textAlign: TextAlign.right, style: AppTextStyles.body),
          const SizedBox(height: 12),
          AppCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                _VehicleSpecTile(
                    label: 'الشركة المصنعة',
                    value: _car.manufacturer.isEmpty
                        ? 'غير محددة'
                        : _car.manufacturer,
                    icon: Icons.business),
                const SizedBox(height: 8),
                _VehicleSpecTile(
                    label: 'سنة الصنع',
                    value: _car.year.isEmpty ? 'غير محددة' : _car.year,
                    icon: Icons.calendar_today_outlined),
                const SizedBox(height: 8),
                _VehicleSpecTile(
                    label: 'سعة البطارية',
                    value: _car.batteryCapacity,
                    icon: Icons.bolt_outlined),
                const SizedBox(height: 8),
                _VehicleSpecTile(
                    label: 'منفذ الشحن',
                    value: _car.connector,
                    icon: Icons.ev_station),
                const SizedBox(height: 8),
                if (_car.condition == 'new' || _car.condition == 'used')
                  Text(
                      'حالة السيارة: ${_car.condition == 'new' ? 'جديدة' : 'مستعملة'}',
                      textAlign: TextAlign.right),
                if (_car.condition == 'used' && _car.mileageKm != null) ...[
                  const SizedBox(height: 8),
                  Text('المسافة المقطوعة: ${_car.mileageKm} كم',
                      textAlign: TextAlign.right),
                ],
                Directionality(
                  textDirection: TextDirection.ltr,
                  child: Text('السعر: ' + _car.price,
                      textAlign: TextAlign.right,
                      style: AppTextStyles.bodyMedium),
                ),
                if (_car.showroomName.isNotEmpty) ...[
                  const SizedBox(height: 8),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.end,
                    children: [
                      Flexible(
                          child: Text('الفرع: ' + _car.showroomName,
                              textAlign: TextAlign.right)),
                      if (_car.showroomVerified) ...[
                        const SizedBox(width: 5),
                        const Icon(Icons.verified,
                            size: 17, color: AppColors.brand),
                      ],
                    ],
                  ),
                ],
                if (_car.showroomAddress.isNotEmpty) ...[
                  const SizedBox(height: 8),
                  Text('العنوان: ' + _car.showroomAddress,
                      textAlign: TextAlign.right),
                ],
                if (_car.description.isNotEmpty) ...[
                  const Divider(),
                  Text(_car.description, textAlign: TextAlign.right),
                ],
                const SizedBox(height: 8),
                Text(
                  _car.isAvailable
                      ? 'حالة السيارة: متاحة'
                      : 'حالة السيارة: غير متاحة حالياً',
                  textAlign: TextAlign.right,
                  style: TextStyle(
                    color: _car.isAvailable ? AppColors.brand : AppColors.error,
                  ),
                ),
                const SizedBox(height: 10),
                Text(
                    'عربون الحجز التجريبي: ${CurrencyDisplay.instance.format(_car.depositAmount, from: 'USD')}',
                    textAlign: TextAlign.right,
                    style: AppTextStyles.bodyMedium
                        .copyWith(color: AppColors.brand)),
                const SizedBox(height: 4),
                const Text('المحفظة والدفع تجريبيان ولا تخصم أموالاً حقيقية.',
                    textAlign: TextAlign.right),
              ],
            ),
          ),
          const SizedBox(height: 10),
          AppButton(
            label: 'احجز السيارة وادفع العربون التجريبي',
            onPressed:
                !_car.isAvailable ? null : () => _startCarBooking(context),
          ),
          const SizedBox(height: 14),
          OutlinedButton.icon(
            onPressed: () => widget.isGuest
                ? _requireSignup(context)
                : Navigator.push(
                    context,
                    MaterialPageRoute<void>(
                      builder: (_) => CustomerDealerDetailScreen(
                        dealerName: _car.dealer,
                        dealerId: _car.dealerId,
                        showroomId: _car.showroomId,
                        showroomName: _car.showroomName,
                        showroomAddress: _car.showroomAddress,
                        isGuest: widget.isGuest,
                      ),
                    ),
                  ),
            icon: const Icon(Icons.storefront_outlined),
            label: const Text('عرض الوكيل والمعرض'),
          ),
          AppButton(
            label: 'أضف تقييماً للسيارة',
            outlined: true,
            onPressed: () => widget.isGuest
                ? _requireSignup(context)
                : _openReviewForm(context, _car.model,
                    targetType: 'car', targetId: _car.id),
          ),
          const SizedBox(height: 8),
          AppButton(
            label: 'استفسر من الوكيل',
            outlined: true,
            onPressed: () => widget.isGuest
                ? _requireSignup(context)
                : _startInquiry(
                    context, _car.dealerId, _car.dealer, _car.model),
          ),
        ],
      ),
    );
  }

  Future<void> _startCarBooking(BuildContext context) async {
    if (widget.isGuest) {
      await _requireSignup(context);
      return;
    }
    Map<String, dynamic> wallet;
    try {
      wallet = await CustomerApiService.instance.demoWallet();
    } on CustomerApiException catch (error) {
      if (mounted) await _handleBookingApiError(context, error);
      return;
    }
    if (!mounted) return;
    final available = _customerAmount(wallet['available_balance']);
    final deposit = _car.depositAmount;
    final shortfall =
        (deposit - available).clamp(0, double.infinity).toDouble();
    final action = await showDialog<int>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('تأكيد حجز السيارة'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
                'العربون المطلوب: ${CurrencyDisplay.instance.format(deposit, from: 'USD')}'),
            const SizedBox(height: 6),
            Text(
                'الرصيد المتاح: ${CurrencyDisplay.instance.format(available, from: 'USD')}'),
            if (shortfall > 0) ...[
              const SizedBox(height: 8),
              Text(
                'الرصيد غير كافٍ. ينقصك ${CurrencyDisplay.instance.format(shortfall, from: 'USD')}.',
                style: const TextStyle(color: AppColors.error),
              ),
            ] else ...[
              const SizedBox(height: 8),
              const Text('سيُحجز العربون مؤقتاً حتى التحقق من رمز OTP.'),
            ],
            const SizedBox(height: 6),
            const Text('المحفظة والدفع تجريبيان ولا تخصم أموالاً حقيقية.'),
          ],
        ),
        actions: [
          TextButton(
              onPressed: () => Navigator.pop(dialogContext, 0),
              child: const Text('رجوع')),
          if (shortfall > 0)
            TextButton(
              onPressed: () => Navigator.pop(dialogContext, 2),
              child: const Text('فتح المحفظة'),
            )
          else
            FilledButton(
              onPressed: () => Navigator.pop(dialogContext, 1),
              child: const Text('متابعة'),
            ),
        ],
      ),
    );
    if (action == 2 && mounted) {
      await Navigator.push<void>(
        context,
        MaterialPageRoute<void>(builder: (_) => const CustomerBookingsScreen()),
      );
      return;
    }
    if (action != 1 || !mounted) return;
    try {
      final response = await CustomerApiService.instance.createCarBooking(
          _car.id, '${DateTime.now().microsecondsSinceEpoch}-${_car.id}');
      if (!mounted) return;
      final booking = response['booking'] is Map
          ? Map<String, dynamic>.from(response['booking'] as Map)
          : response;
      final bookingId = int.tryParse('${booking['id']}') ?? 0;
      if (bookingId <= 0)
        throw const CustomerApiException('لم يصل رقم الحجز من الخادم.');
      if (response['otp_sent'] != true) {
        if (mounted)
          _message(
              context, 'يوجد طلب بهذا الرقم المرجعي بالفعل. تحقق من حجوزاتي.');
        return;
      }
      final code = TextEditingController();
      final verify = await showDialog<bool>(
          context: context,
          barrierDismissible: false,
          builder: (dialogContext) => AlertDialog(
                title: const Text('تحقق من العربون التجريبي'),
                content: Column(mainAxisSize: MainAxisSize.min, children: [
                  const Text(
                      'أدخل الرمز المرسل إلى بريد حسابك. الرمز صالح لخمس دقائق، والدفع تجريبي.'),
                  const SizedBox(height: 12),
                  TextField(
                      controller: code,
                      keyboardType: TextInputType.number,
                      maxLength: 6,
                      textAlign: TextAlign.center,
                      decoration: const InputDecoration(
                          labelText: 'رمز التحقق',
                          border: OutlineInputBorder())),
                  TextButton(
                      onPressed: () async {
                        try {
                          await CustomerApiService.instance
                              .resendCarBookingOtp(bookingId);
                          if (dialogContext.mounted)
                            _message(dialogContext,
                                'أُعيد إرسال رمز التحقق إلى بريدك.');
                        } on CustomerApiException catch (e) {
                          if (dialogContext.mounted)
                            await _handleBookingApiError(dialogContext, e);
                        }
                      },
                      child: const Text('إعادة إرسال الرمز')),
                ]),
                actions: [
                  TextButton(
                      onPressed: () => Navigator.pop(dialogContext, false),
                      child: const Text('لاحقاً')),
                  FilledButton(
                      onPressed: () async {
                        try {
                          await CustomerApiService.instance
                              .verifyCarBookingPayment(
                                  bookingId, code.text.trim());
                          if (dialogContext.mounted)
                            Navigator.pop(dialogContext, true);
                        } on CustomerApiException catch (e) {
                          if (dialogContext.mounted)
                            await _handleBookingApiError(dialogContext, e);
                        }
                      },
                      child: const Text('تأكيد الدفع'))
                ],
              ));
      code.dispose();
      if (verify == true && mounted) {
        _message(context, 'تم تأكيد الحجز التجريبي بنجاح.');
        Navigator.push(
            context,
            MaterialPageRoute<void>(
                builder: (_) => const CustomerBookingsScreen()));
      }
    } on CustomerApiException catch (error) {
      if (mounted) await _handleBookingApiError(context, error);
    }
  }

  Future<void> _handleBookingApiError(
      BuildContext context, CustomerApiException error) async {
    if (!error.authenticationFailure) {
      _message(context, error.message);
      return;
    }

    final shouldLogin = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('انتهت جلسة الدخول'),
        content: const Text(
          'لحماية حسابك، انتهت صلاحية رمز الدخول المحفوظ. سجّل الدخول مرة واحدة ثم أعد متابعة الحجز.',
          textAlign: TextAlign.right,
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialogContext, false),
            child: const Text('لاحقاً'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(dialogContext, true),
            child: const Text('تسجيل الدخول'),
          ),
        ],
      ),
    );
    if (shouldLogin == true && context.mounted) {
      Navigator.of(context).pushAndRemoveUntil(
        MaterialPageRoute<void>(builder: (_) => const CustomerLoginScreen()),
        (_) => false,
      );
    }
  }
}

double _customerAmount(dynamic value) => value is num
    ? value.toDouble()
    : double.tryParse(value?.toString() ?? '') ?? 0;

Future<void> _startInquiry(
    BuildContext context, int dealerId, String dealer, String car) async {
  if (dealerId <= 0) {
    _message(context, 'لا تتوفر بيانات الوكيل لفتح المحادثة.');
    return;
  }
  try {
    final api = CustomerApiService.instance;
    final room = await api.openChatRoom(dealerId: dealerId);
    if (_customerInt(room['conversation_count']) == 0) {
      await api.sendChatMessage(
        _customerInt(room['room_id']),
        car.trim().isEmpty
            ? 'أهلاً، أود التواصل مع $dealer.'
            : 'أهلاً، أود الاستفسار عن $car.',
      );
    }
    if (!context.mounted) return;
    Navigator.push(
      context,
      MaterialPageRoute<void>(
        builder: (_) => CustomerConversationScreen(room: room),
      ),
    );
  } on CustomerApiException catch (error) {
    if (context.mounted) _message(context, error.message);
  }
}

class CustomerDealerDetailScreen extends StatefulWidget {
  const CustomerDealerDetailScreen({
    super.key,
    required this.dealerName,
    this.dealerId,
    this.showroomId,
    this.showroomName = '',
    this.showroomAddress = '',
    this.isGuest = false,
  });
  final String dealerName;
  final int? dealerId;
  final int? showroomId;
  final String showroomName;
  final String showroomAddress;
  final bool isGuest;

  @override
  State<CustomerDealerDetailScreen> createState() =>
      _CustomerDealerDetailScreenState();
}

class _CustomerDealerDetailScreenState
    extends State<CustomerDealerDetailScreen> {
  List<CustomerCatalogCar> _cars = [];
  Map<String, dynamic>? _showroom;
  bool _loading = true;
  String? _error;
  String _dealerName = '';

  String get _address => widget.showroomAddress.isNotEmpty
      ? widget.showroomAddress
      : (_showroom?['showroom_address'] ??
              _showroom?['showroom_location'] ??
              'العنوان غير متوفر')
          .toString();

  @override
  void initState() {
    super.initState();
    _dealerName = widget.dealerName;
    _loadDealer();
  }

  Future<void> _loadDealer() async {
    try {
      final showrooms = await CustomerApiService.instance.showrooms(
        query: widget.showroomName.isNotEmpty
            ? widget.showroomName
            : widget.dealerName,
      );
      Map<String, dynamic>? matched;
      for (final showroom in showrooms) {
        final showroomId = _customerInt(showroom['showroom_id']);
        final dealerId = _customerInt(showroom['user_id']);
        final isMatch = widget.showroomId != null
            ? showroomId == widget.showroomId
            : widget.dealerId != null
                ? dealerId == widget.dealerId
                : _customerDealerName(showroom) == widget.dealerName;
        if (isMatch) {
          matched = showroom;
          break;
        }
      }

      final dealerId = widget.dealerId ?? _customerInt(matched?['user_id']);
      final cars = await CustomerApiService.instance.cars(
        dealerId: dealerId > 0 ? dealerId : null,
        showroomId: widget.showroomId,
        query: dealerId > 0 ? null : widget.dealerName,
      );
      if (!mounted) return;
      setState(() {
        _showroom = matched;
        if (matched != null) _dealerName = _customerDealerName(matched);
        _cars = cars.map(CustomerCatalogCar.fromApi).toList();
        _loading = false;
      });
    } on CustomerApiException catch (error) {
      if (mounted)
        setState(() {
          _loading = false;
          _error = error.message;
        });
    } catch (_) {
      if (mounted)
        setState(() {
          _loading = false;
          _error = 'تعذر تحميل بيانات الوكيل والمعرض.';
        });
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(
          automaticallyImplyLeading: false,
          title: const Text('الوكيل والمعرض'),
          actions: [OwnerBackAction(onPressed: () => Navigator.pop(context))],
        ),
        body: ListView(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
          children: [
            AppCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Text(_dealerName,
                      textAlign: TextAlign.right, style: AppTextStyles.heading),
                  if (widget.showroomName.isNotEmpty ||
                      (_showroom?['showroom_name'] != null))
                    Row(
                      mainAxisAlignment: MainAxisAlignment.end,
                      children: [
                        Flexible(
                            child: Text(
                          widget.showroomName.isNotEmpty
                              ? widget.showroomName
                              : _showroom!['showroom_name'].toString(),
                          textAlign: TextAlign.right,
                          style: AppTextStyles.body,
                        )),
                        if (_showroom?['review_status'] == 'approved') ...[
                          const SizedBox(width: 5),
                          const Icon(Icons.verified,
                              size: 17, color: AppColors.brand),
                        ],
                      ],
                    ),
                  const SizedBox(height: 6),
                  Text(_address,
                      textAlign: TextAlign.right, style: AppTextStyles.caption),
                  const SizedBox(height: 12),
                  Text('السيارات المتاحة: ' + _cars.length.toString(),
                      textAlign: TextAlign.right),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(
                        child: AppButton(
                          label: 'عرض العنوان',
                          icon: Icons.location_on_outlined,
                          outlined: true,
                          onPressed: () => _showDealerLocation(
                              context, _dealerName, _address),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: AppButton(
                          label: 'تواصل بنا',
                          icon: Icons.chat_bubble_outline,
                          onPressed: () => widget.isGuest
                              ? _requireSignup(context)
                              : _startInquiry(
                                  context,
                                  widget.dealerId ??
                                      _customerInt(_showroom?['user_id']),
                                  _dealerName,
                                  ''),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
            if (_loading)
              const Padding(
                padding: EdgeInsets.all(24),
                child: Center(child: CircularProgressIndicator()),
              ),
            if (_error != null)
              Column(children: [
                Text(_error!, textAlign: TextAlign.center),
                TextButton(
                    onPressed: _loadDealer,
                    child: const Text('إعادة المحاولة')),
              ]),
            const SizedBox(height: 16),
            const Text('سيارات الوكيل',
                textAlign: TextAlign.right, style: AppTextStyles.heading),
            if (!_loading && _cars.isEmpty)
              const _EmptyHint(
                  text: 'لا توجد سيارات متاحة لهذا الوكيل حالياً.'),
            for (final car in _cars)
              Padding(
                padding: const EdgeInsets.only(bottom: 16),
                child: _DealerVehicleCard(
                  car: car,
                  isGuest: widget.isGuest,
                  onDetails: () => Navigator.push(
                    context,
                    MaterialPageRoute<void>(
                      builder: (_) => CustomerCarDetailScreen(
                          car: car, isGuest: widget.isGuest),
                    ),
                  ),
                ),
              ),
          ],
        ),
      );
}

Future<void> _showDealerLocation(
    BuildContext context, String dealerName, String address) async {
  await showModalBottomSheet<void>(
    context: context,
    showDragHandle: true,
    builder: (context) => SafeArea(
      child: Padding(
        padding: const EdgeInsets.fromLTRB(20, 8, 20, 24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(dealerName,
                style: AppTextStyles.heading, textAlign: TextAlign.right),
            const SizedBox(height: 10),
            Text(address,
                style: AppTextStyles.body, textAlign: TextAlign.right),
          ],
        ),
      ),
    ),
  );
}

class _DealerVehicleCard extends StatelessWidget {
  const _DealerVehicleCard({
    required this.car,
    required this.isGuest,
    required this.onDetails,
  });

  final CustomerCatalogCar car;
  final bool isGuest;
  final VoidCallback onDetails;

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: CustomerApiService.instance,
      builder: (context, _) {
        final favorite = CustomerApiService.instance.isFavorite('car', car.id);
        return AppCard(
          padding: EdgeInsets.zero,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              SizedBox(
                height: 180,
                child: Stack(
                  fit: StackFit.expand,
                  children: [
                    Container(
                      decoration: const BoxDecoration(
                        color: AppColors.mint,
                        borderRadius:
                            BorderRadius.vertical(top: Radius.circular(9)),
                      ),
                      child: car.imageUrl.isEmpty
                          ? const Icon(Icons.directions_car,
                              size: 72, color: AppColors.brand)
                          : ClipRRect(
                              borderRadius: const BorderRadius.vertical(
                                  top: Radius.circular(9)),
                              child: Image.network(
                                car.imageUrl,
                                fit: BoxFit.cover,
                                errorBuilder: (_, __, ___) => const Icon(
                                    Icons.directions_car,
                                    size: 72,
                                    color: AppColors.brand),
                              ),
                            ),
                    ),
                    Positioned(
                      left: 16,
                      top: 16,
                      child: Material(
                        color: AppColors.white.withValues(alpha: .9),
                        shape: const CircleBorder(),
                        child: IconButton(
                          tooltip:
                              favorite ? 'إزالة من المفضلة' : 'إضافة للمفضلة',
                          onPressed: () async {
                            if (isGuest) {
                              await _requireSignup(context);
                              return;
                            }
                            try {
                              await CustomerApiService.instance
                                  .toggleFavorite('car', car.id);
                            } on CustomerApiException catch (error) {
                              if (context.mounted) {
                                _message(context, error.message);
                              }
                            }
                          },
                          icon: Icon(
                            favorite ? Icons.favorite : Icons.favorite_border,
                            color: favorite ? AppColors.error : AppColors.brand,
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Directionality(
                      textDirection: TextDirection.ltr,
                      child: Text(car.price,
                          style: AppTextStyles.bodyMedium
                              .copyWith(color: AppColors.brand)),
                    ),
                    Text(car.model,
                        textAlign: TextAlign.right,
                        style: AppTextStyles.heading.copyWith(fontSize: 20)),
                    Text(
                      [car.year, car.manufacturer]
                          .where((value) => value.isNotEmpty)
                          .join(' • '),
                      textAlign: TextAlign.right,
                      style: AppTextStyles.caption,
                    ),
                    const SizedBox(height: 12),
                    Row(
                      children: [
                        Expanded(
                          child: _VehicleSpecTile(
                              label: 'منفذ الشحن',
                              value: car.connector,
                              icon: Icons.ev_station),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: _VehicleSpecTile(
                              label: 'سعة البطارية',
                              value: car.batteryCapacity,
                              icon: Icons.bolt_outlined),
                        ),
                      ],
                    ),
                    const SizedBox(height: 12),
                    Row(
                      children: [
                        Expanded(
                          child: Text(
                            car.isAvailable
                                ? 'الحالة: متاحة'
                                : 'الحالة: غير متاحة',
                            textAlign: TextAlign.center,
                            style: TextStyle(
                              color: car.isAvailable
                                  ? AppColors.brand
                                  : AppColors.error,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: AppButton(
                            label: 'عرض التفاصيل',
                            onPressed: onDetails,
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ],
          ),
        );
      },
    );
  }
}

class _VehicleSpecTile extends StatelessWidget {
  const _VehicleSpecTile(
      {required this.label, required this.value, required this.icon});
  final String label;
  final String value;
  final IconData icon;

  @override
  Widget build(BuildContext context) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
        decoration: BoxDecoration(
          color: AppColors.brand.withValues(alpha: .05),
          borderRadius: BorderRadius.circular(20),
        ),
        child: Row(
          children: [
            Icon(icon, size: 18, color: AppColors.brand),
            const SizedBox(width: 8),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.end,
                children: [
                  Text(label, style: AppTextStyles.caption),
                  Directionality(
                    textDirection: TextDirection.ltr,
                    child: Text(value,
                        textAlign: TextAlign.right,
                        style: AppTextStyles.bodyMedium),
                  ),
                ],
              ),
            ),
          ],
        ),
      );
}

class CustomerSuggestedRouteScreen extends StatefulWidget {
  const CustomerSuggestedRouteScreen({super.key});

  @override
  State<CustomerSuggestedRouteScreen> createState() =>
      _CustomerSuggestedRouteScreenState();
}

class _CustomerSuggestedRouteScreenState
    extends State<CustomerSuggestedRouteScreen> {
  final _api = CustomerApiService.instance;
  List<Map<String, dynamic>> _vehicles = [];
  List<Map<String, dynamic>> _stations = [];
  int? _modelId;
  double? _latitude;
  double? _longitude;
  Map<String, dynamic> _vehicle = {};
  Map<String, dynamic> _location = {};
  String? _error;
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _loadVehiclesAndRecommendations();
  }

  (double?, double?) _parseCoordinates(dynamic value) {
    if (value is! String) return (null, null);
    final parts = value.split(RegExp(r'[,،]'));
    if (parts.length != 2) return (null, null);
    return (double.tryParse(parts[0].trim()), double.tryParse(parts[1].trim()));
  }

  Future<void> _loadVehiclesAndRecommendations() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final result = await Future.wait<Object>([
        _api.customerCars(),
        _api.profile(),
        _api.currentCustomerVehicle(),
      ]);
      final vehicles = result[0] as List<Map<String, dynamic>>;
      final profile = result[1] as Map<String, dynamic>;
      final current = result[2] as Map<String, dynamic>;
      final savedModelId = _customerInt(current['model_id']);
      final coordinates = _parseCoordinates(profile['current_location']);
      if (!mounted) return;
      setState(() {
        _vehicles = vehicles;
        _modelId = selectedCustomerVehicleModelId(
          vehicles: vehicles,
          currentModelId: current['model_id'] == null ? null : savedModelId,
        );
        _latitude = coordinates.$1 != null &&
                coordinates.$1! >= -90 &&
                coordinates.$1! <= 90 &&
                coordinates.$2 != null &&
                coordinates.$2! >= -180 &&
                coordinates.$2! <= 180
            ? coordinates.$1
            : null;
        _longitude = _latitude == null ? null : coordinates.$2;
      });
      try {
        await _api.refreshFavorites();
      } catch (_) {}
      if (_modelId != null) await _recommend();
      if (mounted && vehicles.isEmpty) {
        setState(() {
          _loading = false;
          _error = 'أضف موديل سيارتك إلى حسابك لعرض المحطات المتوافقة.';
        });
      } else if (mounted && vehicles.length > 1) {
        setState(() => _loading = false);
      }
    } on CustomerApiException catch (error) {
      if (mounted)
        setState(() {
          _loading = false;
          _error = error.message;
        });
    }
  }

  Future<void> _recommend() async {
    if (_modelId == null) return;
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final response = await _api.stationRecommendations(
        modelId: _modelId,
        latitude: _latitude,
        longitude: _longitude,
      );
      final rows = response['data'];
      if (!mounted) return;
      setState(() {
        _stations = rows is List
            ? rows.whereType<Map>().map(Map<String, dynamic>.from).toList()
            : <Map<String, dynamic>>[];
        _location = _customerMap(response['location']);
        _vehicle = _customerMap(response['vehicle']);
        _loading = false;
      });
    } on CustomerApiException catch (error) {
      if (mounted)
        setState(() {
          _loading = false;
          _stations = [];
          _error = error.message;
        });
    }
  }

  String _chargerSummary(Map<String, dynamic> station) {
    final chargers = station['chargers'];
    if (chargers is! List || chargers.isEmpty) return 'لا توجد بيانات شواحن';
    return chargers.whereType<Map>().map((charger) {
      final type = (charger['charger_type'] ?? 'شاحن').toString();
      final status = (charger['charger_status'] ?? '').toString();
      return status.isEmpty ? type : '$type • $status';
    }).join('، ');
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(
          automaticallyImplyLeading: false,
          title: const Text('المحطات المتوافقة مع سيارتك'),
          actions: [OwnerBackAction(onPressed: () => Navigator.pop(context))],
        ),
        body: Column(children: [
          if (_vehicles.length > 1)
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 4),
              child: DropdownButtonFormField<int>(
                value: _modelId,
                decoration: const InputDecoration(labelText: 'سيارة العميل'),
                items: [
                  for (final vehicle in _vehicles)
                    DropdownMenuItem(
                      value: _customerInt(vehicle['model_id']),
                      child: Text(
                        '${vehicle['manufacturer']?['manufacturer_name'] ?? ''} ${vehicle['model_name'] ?? ''} (${vehicle['charger_type'] ?? 'منفذ غير محدد'})',
                        textAlign: TextAlign.right,
                      ),
                    ),
                ],
                onChanged: (value) {
                  setState(() => _modelId = value);
                  _recommend();
                },
              ),
            ),
          if (_location['latitude'] != null && _location['longitude'] != null)
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
              child: Text(
                'ترتيب حسب المسافة من موقعك • ${_location['source'] == 'request' ? 'الموقع المرسل' : 'الموقع المسجل بالحساب'}',
                textAlign: TextAlign.center,
                style: AppTextStyles.caption,
              ),
            ),
          Expanded(
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : _error != null
                    ? Center(child: Text(_error!, textAlign: TextAlign.center))
                    : _stations.isEmpty
                        ? _EmptyHint(
                            text: _vehicles.length > 1 && _modelId == null
                                ? 'اختر إحدى سياراتك لعرض المحطات المتوافقة.'
                                : 'لا توجد محطة متاحة متوافقة حالياً.')
                        : RefreshIndicator(
                            onRefresh: _recommend,
                            child: ListView.builder(
                              padding: const EdgeInsets.all(16),
                              itemCount: _stations.length,
                              itemBuilder: (context, index) {
                                final station = _stations[index];
                                final id = _customerInt(station['station_id']);
                                final distance = station['distance_km'];
                                return Padding(
                                  padding: const EdgeInsets.only(bottom: 10),
                                  child: AppCard(
                                    child: ListTile(
                                      leading: const Icon(Icons.ev_station,
                                          color: AppColors.brand),
                                      title: Text(
                                          (station['station_name'] ??
                                                  'محطة شحن')
                                              .toString(),
                                          textAlign: TextAlign.right),
                                      subtitle: Text(
                                        '${_stationLocationLabel(station)}\n${_chargerSummary(station)}\nتوافق ${_vehicle['charger_type'] ?? 'منفذ السيارة'} • ${_customerInt(station['compatible_chargers_count'])} شاحن متوافق${distance == null ? '' : ' • ${distance.toString()} كم'}',
                                        textAlign: TextAlign.right,
                                      ),
                                      isThreeLine: true,
                                      trailing: IconButton(
                                        tooltip: CustomerApiService.instance
                                                .isFavorite('station', id)
                                            ? 'إزالة من المفضلة'
                                            : 'إضافة للمفضلة',
                                        onPressed: () async {
                                          try {
                                            await CustomerApiService.instance
                                                .toggleFavorite('station', id);
                                            if (mounted) setState(() {});
                                          } on CustomerApiException catch (error) {
                                            if (context.mounted) {
                                              _message(context, error.message);
                                            }
                                          }
                                        },
                                        icon: Icon(
                                          CustomerApiService.instance
                                                  .isFavorite('station', id)
                                              ? Icons.favorite
                                              : Icons.favorite_border,
                                          color: CustomerApiService.instance
                                                  .isFavorite('station', id)
                                              ? AppColors.error
                                              : AppColors.brand,
                                        ),
                                      ),
                                      onTap: id > 0
                                          ? () => Navigator.push(
                                                context,
                                                MaterialPageRoute<void>(
                                                  builder: (_) =>
                                                      CustomerPlaceDetailScreen(
                                                    title: (station[
                                                                'station_name'] ??
                                                            'محطة شحن')
                                                        .toString(),
                                                    kind: 'محطة شحن',
                                                    stationId: id,
                                                  ),
                                                ),
                                              )
                                          : null,
                                    ),
                                  ),
                                );
                              },
                            ),
                          ),
          ),
        ]),
      );
}

class CustomerStationDirectoryScreen extends StatefulWidget {
  const CustomerStationDirectoryScreen({super.key, this.isGuest = false});
  final bool isGuest;

  @override
  State<CustomerStationDirectoryScreen> createState() =>
      _CustomerStationDirectoryScreenState();
}

class _CustomerStationDirectoryScreenState
    extends State<CustomerStationDirectoryScreen> {
  final _search = TextEditingController();
  final _location = TextEditingController();
  List<Map<String, dynamic>> _stations = [];
  String? _chargerType;
  bool? _available;
  bool _loading = true;
  String? _error;
  bool _offline = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _search.dispose();
    _location.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    var requestingStations = false;
    try {
      if (!widget.isGuest) await CustomerApiService.instance.refreshFavorites();
      requestingStations = true;
      final rows = await CustomerApiService.instance.stations(
        query: _search.text,
        location: _location.text,
        chargerType: _chargerType,
        available: _available,
      );
      unawaited(_cacheStations(rows));
      if (!mounted) return;
      setState(() {
        _stations = rows;
        _loading = false;
        _offline = false;
      });
    } on CustomerApiException catch (error) {
      final rows = await _readCachedStations();
      if (mounted)
        setState(() {
          _loading = false;
          _stations = rows;
          _offline = requestingStations && _isCustomerNetworkFailure(error);
          _error = rows.isEmpty ? error.message : null;
        });
    }
  }

  Future<void> _toggleFavorite(int stationId) async {
    if (widget.isGuest) {
      await _requireSignup(context);
      return;
    }
    try {
      await CustomerApiService.instance.toggleFavorite('station', stationId);
      if (mounted) setState(() {});
    } on CustomerApiException catch (error) {
      if (mounted) _message(context, error.message);
    }
  }

  String _chargers(Map<String, dynamic> station) {
    final chargers = station['chargers'];
    if (chargers is! List || chargers.isEmpty)
      return 'بيانات الشواحن غير متاحة';
    return chargers
        .whereType<Map>()
        .map((charger) =>
            '${charger['charger_type'] ?? 'شاحن'} • ${charger['charger_status'] ?? 'الحالة غير محددة'}')
        .join('، ');
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(
          automaticallyImplyLeading: false,
          title: const Text('محطات الشحن'),
          actions: [OwnerBackAction(onPressed: () => Navigator.pop(context))],
        ),
        body: Column(children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 10, 16, 8),
            child: Column(children: [
              TextField(
                controller: _search,
                textInputAction: TextInputAction.search,
                onSubmitted: (_) => _load(),
                decoration: InputDecoration(
                  hintText: 'ابحث عن محطة أو مالك',
                  prefixIcon: const Icon(Icons.search),
                  suffixIcon: IconButton(
                      onPressed: _load, icon: const Icon(Icons.search)),
                ),
              ),
              const SizedBox(height: 8),
              TextField(
                controller: _location,
                textInputAction: TextInputAction.search,
                onSubmitted: (_) => _load(),
                decoration: const InputDecoration(
                    labelText: 'المدينة أو الموقع',
                    prefixIcon: Icon(Icons.location_on_outlined)),
              ),
              const SizedBox(height: 8),
              Row(children: [
                Expanded(
                  child: TextField(
                    decoration: const InputDecoration(labelText: 'نوع الشاحن'),
                    onSubmitted: (value) {
                      _chargerType = value.trim().isEmpty ? null : value.trim();
                      _load();
                    },
                  ),
                ),
                const SizedBox(width: 10),
                DropdownButton<bool?>(
                  value: _available,
                  hint: const Text('التوفر'),
                  items: const [
                    DropdownMenuItem(value: null, child: Text('الكل')),
                    DropdownMenuItem(value: true, child: Text('متاح')),
                    DropdownMenuItem(value: false, child: Text('غير متاح')),
                  ],
                  onChanged: (value) {
                    setState(() => _available = value);
                    _load();
                  },
                ),
              ]),
            ]),
          ),
          SizedBox(
            height: 240,
            child: _CustomerStationsMap(
              stations: _stations,
              offline: _offline,
              onStationTap: (station) {
                final id = _customerInt(station['station_id']);
                if (id == 0) return;
                Navigator.push(
                  context,
                  MaterialPageRoute<void>(
                    builder: (_) => CustomerPlaceDetailScreen(
                      title: (station['station_name'] ?? 'محطة شحن').toString(),
                      kind: 'محطة شحن',
                      stationId: id,
                      isGuest: widget.isGuest,
                    ),
                  ),
                );
              },
            ),
          ),
          Expanded(
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : _error != null
                    ? Center(child: Text(_error!, textAlign: TextAlign.center))
                    : _stations.isEmpty
                        ? const _EmptyHint(text: 'لا توجد محطات مطابقة للبحث.')
                        : RefreshIndicator(
                            onRefresh: _load,
                            child: ListView.builder(
                              padding: const EdgeInsets.all(16),
                              itemCount: _stations.length,
                              itemBuilder: (context, index) {
                                final station = _stations[index];
                                final id = _customerInt(station['station_id']);
                                final favorite = CustomerApiService.instance
                                    .isFavorite('station', id);
                                return Padding(
                                  padding: const EdgeInsets.only(bottom: 10),
                                  child: AppCard(
                                    child: ListTile(
                                      leading: const Icon(Icons.ev_station,
                                          color: AppColors.brand),
                                      title: Text(
                                          (station['station_name'] ??
                                                  'محطة شحن')
                                              .toString(),
                                          textAlign: TextAlign.right),
                                      subtitle: Text(
                                          '${_stationLocationLabel(station)}\n${_chargers(station)}\n${station['has_available_chargers'] == true ? 'تتوفر شواحن' : 'لا توجد شواحن متاحة'} • ${station['station_status'] ?? 'حالة المحطة غير محددة'}',
                                          textAlign: TextAlign.right,
                                          maxLines: 3,
                                          overflow: TextOverflow.ellipsis),
                                      isThreeLine: true,
                                      trailing: widget.isGuest
                                          ? const Icon(Icons.chevron_left)
                                          : IconButton(
                                              tooltip: favorite
                                                  ? 'إزالة من المفضلة'
                                                  : 'إضافة للمفضلة',
                                              onPressed: () =>
                                                  _toggleFavorite(id),
                                              icon: Icon(
                                                favorite
                                                    ? Icons.favorite
                                                    : Icons.favorite_border,
                                                color: favorite
                                                    ? AppColors.error
                                                    : AppColors.brand,
                                              ),
                                            ),
                                      onTap: id > 0
                                          ? () => Navigator.push(
                                                context,
                                                MaterialPageRoute<void>(
                                                  builder: (_) =>
                                                      CustomerPlaceDetailScreen(
                                                    title: (station[
                                                                'station_name'] ??
                                                            'محطة شحن')
                                                        .toString(),
                                                    kind: 'محطة شحن',
                                                    stationId: id,
                                                    isGuest: widget.isGuest,
                                                  ),
                                                ),
                                              )
                                          : null,
                                    ),
                                  ),
                                );
                              },
                            ),
                          ),
          ),
        ]),
      );
}

class CustomerTripScreen extends StatefulWidget {
  const CustomerTripScreen({
    super.key,
    this.destinationName = 'الموقع المحدد',
    this.latitude = 0,
    this.longitude = 0,
    this.address = '',
  });

  final String destinationName;
  final double latitude;
  final double longitude;
  final String address;

  @override
  State<CustomerTripScreen> createState() => _CustomerTripScreenState();
}

class _CustomerTripScreenState extends State<CustomerTripScreen> {
  List<Map<String, dynamic>> _stations = [];
  bool _offline = false;

  List<Map<String, dynamic>> get _mapStations => [
        ..._stations,
        if (widget.latitude != 0 || widget.longitude != 0)
          {
            'station_id': 0,
            'station_name': widget.destinationName,
            'latitude': widget.latitude,
            'longitude': widget.longitude,
          },
      ];

  @override
  void initState() {
    super.initState();
    _loadStations();
  }

  Future<void> _loadStations() async {
    late final List<Map<String, dynamic>> rows;
    try {
      rows = await CustomerApiService.instance.stations(perPage: 100);
    } catch (error) {
      final cached = await _readCachedStations();
      if (mounted)
        setState(() {
          _stations = cached;
          _offline = _isCustomerNetworkFailure(error);
        });
      return;
    }
    unawaited(_cacheStations(rows));
    if (mounted)
      setState(() {
        _stations = rows;
        _offline = false;
      });
  }

  @override
  Widget build(BuildContext context) => Scaffold(
      appBar: AppBar(
          automaticallyImplyLeading: false,
          title: const Text('رحلتك جارية'),
          actions: [OwnerBackAction(onPressed: () => Navigator.pop(context))]),
      body: Stack(fit: StackFit.expand, children: [
        _CustomerStationsMap(
          stations: _mapStations,
          offline: _offline,
          initialCenter: widget.latitude == 0 && widget.longitude == 0
              ? null
              : LatLng(widget.latitude, widget.longitude),
          initialZoom: 15,
          onStationTap: (station) {
            final id = _customerInt(station['station_id']);
            if (id > 0) {
              Navigator.push(
                  context,
                  MaterialPageRoute<void>(
                    builder: (_) => CustomerPlaceDetailScreen(
                      title: (station['station_name'] ?? 'محطة شحن').toString(),
                      kind: 'محطة شحن',
                      stationId: id,
                    ),
                  ));
            }
          },
        ),
        SafeArea(
          child: Align(
            alignment: Alignment.bottomCenter,
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: AppCard(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Text('الموقع المحدد: ${widget.destinationName}',
                        textAlign: TextAlign.right,
                        style: AppTextStyles.heading),
                    if (widget.address.trim().isNotEmpty) ...[
                      const SizedBox(height: 4),
                      Text(widget.address, textAlign: TextAlign.right),
                    ],
                    const SizedBox(height: 8),
                    Directionality(
                      textDirection: TextDirection.ltr,
                      child: Text(
                        widget.latitude == 0 && widget.longitude == 0
                            ? 'إحداثيات الموقع غير متاحة'
                            : '${widget.latitude}, ${widget.longitude}',
                        textAlign: TextAlign.right,
                      ),
                    ),
                    const Text(
                      'لا تتوفر بيانات طريق أو زمن وصول من واجهة المحطات.',
                      textAlign: TextAlign.right,
                      style: AppTextStyles.caption,
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),
      ]));
}

class CustomerAssistantScreen extends StatefulWidget {
  const CustomerAssistantScreen({super.key});

  @override
  State<CustomerAssistantScreen> createState() =>
      _CustomerAssistantScreenState();
}

class _CustomerAssistantScreenState extends State<CustomerAssistantScreen> {
  final _input = TextEditingController();
  final _scroll = ScrollController();
  final List<Map<String, String>> _messages = [];
  Future<void> _historyWriteQueue = Future<void>.value();
  String _historyStorageKey = '';
  int _historyRevision = 0;
  bool _historyLoading = true;
  bool _sending = false;

  @override
  void initState() {
    super.initState();
    _loadHistory();
  }

  @override
  void dispose() {
    _input.dispose();
    _scroll.dispose();
    super.dispose();
  }

  Future<void> _loadHistory() async {
    final store = CustomerLocalStore.instance;
    if (!store.initialized) await store.initialize();
    final loggedIn =
        (await CustomerApiClient.instance.token)?.isNotEmpty ?? false;
    final key = store.assistantHistoryKey(loggedIn: loggedIn);
    var loadedMessages = <Map<String, String>>[];
    try {
      final preferences = await SharedPreferences.getInstance();
      final rawHistory = preferences.getString(key);
      if (rawHistory != null) {
        final decoded = jsonDecode(rawHistory);
        if (decoded is List) {
          loadedMessages = decoded
              .whereType<Map>()
              .map((value) {
                final message = Map<String, dynamic>.from(value);
                return <String, String>{
                  'role': (message['role'] ?? '').toString(),
                  'content': (message['content'] ?? '').toString(),
                };
              })
              .where((message) =>
                  (message['role'] == 'user' ||
                      message['role'] == 'assistant') &&
                  message['content']!.isNotEmpty)
              .toList();
        }
      }
    } catch (error) {
      debugPrint('Smart Assistant history could not be loaded: $error');
    }

    if (!mounted) return;
    setState(() {
      _historyStorageKey = key;
      _messages
        ..clear()
        ..addAll(loadedMessages);
      _historyLoading = false;
    });
    _jumpToLatest();
  }

  Future<void> _persistHistory() {
    if (_historyStorageKey.isEmpty) return Future<void>.value();
    final snapshot = jsonEncode(_messages);
    _historyWriteQueue = _historyWriteQueue.catchError((_) {}).then((_) async {
      try {
        final preferences = await SharedPreferences.getInstance();
        await preferences.setString(_historyStorageKey, snapshot);
      } catch (error) {
        debugPrint('Smart Assistant history could not be saved: $error');
      }
    });
    return _historyWriteQueue;
  }

  Future<void> _confirmDeleteConversation() async {
    if (_historyLoading) return;
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('حذف المحادثة'),
        content: const Text('هل تريد حذف سجل المحادثة بالكامل؟'),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialogContext, false),
            child: const Text('إلغاء'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(dialogContext, true),
            child: const Text('حذف المحادثة'),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;

    _historyRevision++;
    setState(() {
      _messages.clear();
      _sending = false;
    });
    try {
      await _historyWriteQueue.catchError((_) {});
      final preferences = await SharedPreferences.getInstance();
      await preferences.remove(_historyStorageKey);
    } catch (error) {
      debugPrint('Smart Assistant history could not be deleted: $error');
    }
  }

  Future<void> _send([String? prompt]) async {
    final text = (prompt ?? _input.text).trim();
    if (text.isEmpty || _sending || _historyLoading) return;
    final requestRevision = _historyRevision;
    final history = List<Map<String, String>>.from(_messages);
    setState(() {
      _messages.add({'role': 'user', 'content': text});
      _sending = true;
      _input.clear();
    });
    _jumpToLatest();
    await _persistHistory();

    String reply;
    try {
      reply = await CustomerApiService.instance.askAssistant(
        message: text,
        history: history,
        vehicleModel: CustomerLocalStore.instance.profile.vehicle,
      );
    } on CustomerApiException catch (error) {
      reply = error.message;
    } catch (error) {
      debugPrint('Smart Assistant request failed: $error');
      reply = 'تعذر الاتصال بالمساعد الآن: $error';
    }

    if (!mounted || requestRevision != _historyRevision) return;
    setState(() {
      _messages.add({'role': 'assistant', 'content': reply});
      _sending = false;
    });
    await _persistHistory();
    _jumpToLatest();
  }

  void _jumpToLatest() {
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (_scroll.hasClients) {
        _scroll.animateTo(_scroll.position.maxScrollExtent,
            duration: const Duration(milliseconds: 220), curve: Curves.easeOut);
      }
    });
  }

  @override
  Widget build(BuildContext context) => Scaffold(
      appBar: AppBar(
          automaticallyImplyLeading: false,
          title: const Text('المساعد الذكي'),
          actions: [
            PopupMenuButton<String>(
              tooltip: 'خيارات المحادثة',
              icon: const Icon(Icons.more_vert),
              onSelected: (value) {
                if (value == 'delete') _confirmDeleteConversation();
              },
              itemBuilder: (context) => const [
                PopupMenuItem<String>(
                  value: 'delete',
                  child: Row(children: [
                    Icon(Icons.delete_outline),
                    SizedBox(width: 10),
                    Text('حذف المحادثة'),
                  ]),
                ),
              ],
            ),
            OwnerBackAction(onPressed: () => Navigator.pop(context)),
          ]),
      body: Column(children: [
        Expanded(
          child: ListView(
            controller: _scroll,
            padding: const EdgeInsets.all(16),
            children: [
              if (_messages.isEmpty)
                const AppCard(
                    child: Text(
                        'مرحباً! أستطيع مساعدتك في شحن سيارتك الكهربائية وصيانتها.',
                        textAlign: TextAlign.right,
                        style: AppTextStyles.body)),
              for (final message in _messages)
                Align(
                  alignment: message['role'] == 'user'
                      ? AlignmentDirectional.centerStart
                      : AlignmentDirectional.centerEnd,
                  child: Container(
                    constraints: const BoxConstraints(maxWidth: 600),
                    margin: const EdgeInsets.symmetric(vertical: 5),
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: message['role'] == 'user'
                          ? AppColors.brand.withValues(alpha: .1)
                          : Colors.white,
                      borderRadius: BorderRadius.circular(14),
                    ),
                    child: Text(message['content'] ?? '',
                        textAlign: TextAlign.right),
                  ),
                ),
              if (_sending)
                const Align(
                  alignment: AlignmentDirectional.centerEnd,
                  child: Padding(
                    padding: EdgeInsets.all(10),
                    child: SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(strokeWidth: 2)),
                  ),
                ),
              if (_messages.isEmpty) ...[
                const SizedBox(height: 12),
                for (final q in [
                  'أقرب محطة شحن',
                  'محطات تدعم CCS2',
                  'ورش صيانة قريبة'
                ])
                  Padding(
                    padding: const EdgeInsets.only(bottom: 8),
                    child: OutlinedButton(
                        onPressed:
                            _sending || _historyLoading ? null : () => _send(q),
                        child: Text(q)),
                  ),
              ],
            ],
          ),
        ),
        SafeArea(
          top: false,
          child: Padding(
            padding: const EdgeInsets.fromLTRB(12, 8, 12, 10),
            child: Row(children: [
              Expanded(
                child: TextField(
                  controller: _input,
                  enabled: !_historyLoading && !_sending,
                  textInputAction: TextInputAction.send,
                  onSubmitted: (_) => _send(),
                  decoration: const InputDecoration(
                      hintText: 'اكتب سؤالك هنا', border: OutlineInputBorder()),
                ),
              ),
              const SizedBox(width: 8),
              IconButton.filled(
                  onPressed: _sending ? null : () => _send(),
                  icon: const Icon(Icons.send),
                  tooltip: 'إرسال'),
            ]),
          ),
        ),
      ]));
}

class CustomerNotificationsScreen extends StatefulWidget {
  const CustomerNotificationsScreen({super.key});

  @override
  State<CustomerNotificationsScreen> createState() =>
      _CustomerNotificationsScreenState();
}

class _CustomerNotificationsScreenState
    extends State<CustomerNotificationsScreen> {
  List<Map<String, dynamic>> _notifications = [];
  int _unreadCount = 0;
  bool _loading = true;
  String? _error;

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
      final results = await Future.wait<Object>([
        CustomerApiService.instance.notifications(),
        CustomerApiService.instance.unreadNotificationCount(),
      ]);
      final response = results[0] as Map<String, dynamic>;
      final data = response['data'];
      final rows = data is Map ? data['data'] : data;
      if (!mounted) return;
      setState(() {
        _notifications = rows is List
            ? rows.whereType<Map>().map(Map<String, dynamic>.from).toList()
            : <Map<String, dynamic>>[];
        _unreadCount = results[1] as int;
        _loading = false;
      });
    } on CustomerApiException catch (error) {
      if (mounted)
        setState(() {
          _loading = false;
          _error = error.message;
        });
    }
  }

  Future<void> _markRead(Map<String, dynamic> item) async {
    final id = _customerInt(item['notification_id']);
    if (id <= 0) return;
    try {
      await CustomerApiService.instance.markNotificationRead(id);
      await _load();
    } on CustomerApiException catch (error) {
      if (mounted) _message(context, error.message);
    }
  }

  Future<void> _markAllRead() async {
    try {
      await CustomerApiService.instance.markAllNotificationsRead();
      await _load();
    } on CustomerApiException catch (error) {
      if (mounted) _message(context, error.message);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(
          automaticallyImplyLeading: false,
          title: Text('الإشعارات ($_unreadCount)'),
          actions: [
            if (_unreadCount > 0)
              TextButton(
                  onPressed: _markAllRead, child: const Text('قراءة الكل')),
            OwnerBackAction(onPressed: () => Navigator.pop(context)),
          ],
        ),
        body: _loading
            ? const Center(child: CircularProgressIndicator())
            : _error != null
                ? Center(child: Text(_error!, textAlign: TextAlign.center))
                : _notifications.isEmpty
                    ? const _EmptyHint(text: 'لا توجد إشعارات في حسابك حالياً.')
                    : RefreshIndicator(
                        onRefresh: _load,
                        child: ListView.builder(
                          padding: const EdgeInsets.all(16),
                          itemCount: _notifications.length,
                          itemBuilder: (context, index) {
                            final item = _notifications[index];
                            final title = (item['title'] ??
                                    item['notification_title'] ??
                                    item['notification_type'] ??
                                    'إشعار جديد')
                                .toString();
                            final body = (item['message'] ??
                                    item['notification_message'] ??
                                    item['content'] ??
                                    item['description'] ??
                                    '')
                                .toString();
                            final createdAt = (item['notification_time'] ??
                                    item['created_at'] ??
                                    '')
                                .toString();
                            return Padding(
                              padding: const EdgeInsets.only(bottom: 10),
                              child: AppCard(
                                child: ListTile(
                                  leading: const Icon(
                                      Icons.notifications_active_outlined,
                                      color: AppColors.brand),
                                  title:
                                      Text(title, textAlign: TextAlign.right),
                                  subtitle: Text(
                                      [body, createdAt]
                                          .where((value) => value.isNotEmpty)
                                          .join('\n'),
                                      textAlign: TextAlign.right),
                                  trailing: IconButton(
                                    tooltip: 'تحديد كمقروء',
                                    onPressed: () => _markRead(item),
                                    icon: const Icon(Icons.done),
                                  ),
                                ),
                              ),
                            );
                          },
                        ),
                      ),
      );
}

Future<void> _requireSignup(BuildContext context) async {
  await Navigator.push(context,
      MaterialPageRoute<void>(builder: (_) => const CustomerSignupScreen()));
}

class _VehicleBanner extends StatefulWidget {
  const _VehicleBanner();

  @override
  State<_VehicleBanner> createState() => _VehicleBannerState();
}

class _VehicleBannerState extends State<_VehicleBanner> {
  List<Map<String, dynamic>> _models = [];
  final _customModel = TextEditingController();

  @override
  void initState() {
    super.initState();
    _loadVehicleOptions();
  }

  Future<void> _loadVehicleOptions() async {
    final api = CustomerApiService.instance;
    try {
      if (!await api.hasCustomerSession) {
        final models = await api.models();
        if (mounted) setState(() => _models = models);
        return;
      }
      final selection = await api.vehicleSelection();
      final models = _customerMaps(selection['catalog']);
      if (!mounted) return;
      setState(() => _models = models);
      final model = _customerMap(selection['current_vehicle']);
      if (model.isNotEmpty) {
        final store = CustomerLocalStore.instance;
        await store.saveProfile(store.profile.copyWith(
          vehicle: _modelName(model),
        ));
      }
    } catch (_) {
      // Keep the locally persisted vehicle available if the API is offline.
    }
  }

  @override
  void dispose() {
    _customModel.dispose();
    super.dispose();
  }

  String _modelName(Map<String, dynamic> model) {
    final manufacturer = model['manufacturer'];
    final maker = manufacturer is Map
        ? (manufacturer['manufacturer_name'] ?? '').toString()
        : (model['manufacturer_name'] ?? '').toString();
    final name = (model['model_name'] ?? '').toString();
    return '$maker $name'.trim();
  }

  Future<void> _chooseVehicle() async {
    _customModel.clear();
    final value = await showModalBottomSheet<String>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (sheetContext) => SafeArea(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxHeight: 560, maxWidth: 460),
          child: Material(
            color: Colors.white,
            borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
            child: Directionality(
              textDirection: TextDirection.rtl,
              child: Column(mainAxisSize: MainAxisSize.min, children: [
                const Padding(
                  padding: EdgeInsets.all(16),
                  child: Text('اختر سيارتك الحالية', style: AppTextStyles.h2),
                ),
                Flexible(
                  child: ListView(
                    shrinkWrap: true,
                    children: [
                      for (final model in _models)
                        ListTile(
                          leading: const Icon(Icons.electric_car_outlined),
                          title: Text(_modelName(model)),
                          onTap: () =>
                              Navigator.pop(sheetContext, _modelName(model)),
                        ),
                      if (_models.isEmpty)
                        const Padding(
                          padding: EdgeInsets.all(16),
                          child: Text(
                              'قائمة الموديلات غير متاحة حالياً. يمكنك إدخال موديلك يدوياً.'),
                        ),
                      Padding(
                        padding: const EdgeInsets.fromLTRB(16, 8, 16, 20),
                        child: Row(children: [
                          Expanded(
                            child: TextField(
                              controller: _customModel,
                              decoration: const InputDecoration(
                                  labelText: 'موديل آخر',
                                  hintText: 'مثال: Tesla Model S'),
                            ),
                          ),
                          const SizedBox(width: 8),
                          IconButton.filled(
                            onPressed: () {
                              final custom = _customModel.text.trim();
                              if (custom.isNotEmpty) {
                                Navigator.pop(sheetContext, custom);
                              }
                            },
                            icon: const Icon(Icons.check),
                            tooltip: 'اختيار السيارة',
                          ),
                        ]),
                      ),
                    ],
                  ),
                ),
              ]),
            ),
          ),
        ),
      ),
    );
    if (value == null || value.trim().isEmpty) return;
    final vehicleName = value.trim();
    int? modelId;
    for (final model in _models) {
      if (_modelName(model) == vehicleName) {
        modelId = _customerInt(model['model_id']);
        break;
      }
    }
    final api = CustomerApiService.instance;
    try {
      if (await api.hasCustomerSession) {
        await api.setCurrentCustomerVehicle(modelId);
      }
      final store = CustomerLocalStore.instance;
      await store.saveProfile(store.profile.copyWith(vehicle: vehicleName));
    } on CustomerApiException catch (error) {
      if (mounted) _message(context, error.message);
    } catch (_) {
      if (mounted) _message(context, 'تعذر حفظ السيارة الحالية.');
    }
  }

  @override
  Widget build(BuildContext context) => AnimatedBuilder(
      animation: CustomerLocalStore.instance,
      builder: (context, _) {
        final profile = CustomerLocalStore.instance.profile;
        final width =
            (MediaQuery.sizeOf(context).width - 32).clamp(0, 420).toDouble();
        return SizedBox(
          width: width,
          child: Material(
            color: Colors.white,
            elevation: 5,
            borderRadius: BorderRadius.circular(18),
            child: InkWell(
              borderRadius: BorderRadius.circular(18),
              onTap: _chooseVehicle,
              child: Padding(
                padding:
                    const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                child: Directionality(
                  textDirection: TextDirection.rtl,
                  child: Row(children: [
                    const Icon(Icons.electric_car_rounded,
                        color: AppColors.brand, size: 30),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Text(
                              profile.name.isEmpty
                                  ? 'أهلاً، سيارتك الحالية'
                                  : 'أهلاً ${profile.name}، سيارتك الحالية',
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: AppTextStyles.caption),
                          Text(
                              profile.vehicle.isEmpty
                                  ? 'اختر سيارتك'
                                  : profile.vehicle,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: AppTextStyles.bodyMedium),
                        ],
                      ),
                    ),
                    const SizedBox(width: 6),
                    const Icon(Icons.keyboard_arrow_down_rounded,
                        color: AppColors.brand),
                  ]),
                ),
              ),
            ),
          ),
        );
      });
}

class _SectionHeading extends StatelessWidget {
  const _SectionHeading({required this.title, this.action, this.onAction});
  final String title;
  final String? action;
  final VoidCallback? onAction;
  @override
  Widget build(BuildContext context) => Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Row(children: [
        if (action != null)
          TextButton(onPressed: onAction, child: Text(action!)),
        const Spacer(),
        Text(title, style: AppTextStyles.heading)
      ]));
}

class CustomerBrowseScreen extends StatelessWidget {
  const CustomerBrowseScreen({super.key, required this.kind});
  final String kind;
  @override
  Widget build(BuildContext context) =>
      kind.contains('ورشة') || kind.contains('ورش') || kind.contains('خدمة')
          ? const CustomerServiceDirectoryScreen()
          : const CustomerStationDirectoryScreen();
}

class CustomerPlaceDetailScreen extends StatefulWidget {
  const CustomerPlaceDetailScreen(
      {super.key,
      required this.title,
      required this.kind,
      this.isGuest = false,
      this.latitude,
      this.longitude,
      this.stationId,
      this.facilityId,
      this.providerId});
  final String title, kind;
  final bool isGuest;
  final double? latitude, longitude;
  final int? stationId, facilityId, providerId;
  @override
  State<CustomerPlaceDetailScreen> createState() =>
      _CustomerPlaceDetailScreenState();
}

class _CustomerPlaceDetailScreenState extends State<CustomerPlaceDetailScreen> {
  Map<String, dynamic> _detail = {};
  List<Map<String, dynamic>> _ratings = [];
  bool _loading = false;
  String? _error;
  int? _ratingProviderId;

  @override
  void initState() {
    super.initState();
    if (widget.stationId != null ||
        widget.facilityId != null ||
        widget.providerId != null) {
      _loadDetails();
    }
  }

  Future<void> _loadDetails() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      if (!widget.isGuest && widget.stationId != null) {
        try {
          await CustomerApiService.instance.refreshFavorites();
        } catch (_) {}
      }
      final api = CustomerApiService.instance;
      final detail = widget.stationId != null
          ? await api.stationDetails(widget.stationId!)
          : widget.facilityId != null
              ? await api.facilityDetails(widget.facilityId!)
              : await api.serviceProviderDetails(widget.providerId!);
      final facilityProvider =
          _customerMap(detail['service_provider'] ?? detail['serviceProvider']);
      final providerId = widget.providerId ??
          (widget.facilityId != null
              ? _customerInt(facilityProvider['user_id'])
              : null);
      Map<String, dynamic> ratingsResponse = {};
      if (!widget.isGuest && widget.stationId != null) {
        ratingsResponse = await api.ratings(
            targetType: 'station', targetId: widget.stationId);
      } else if (!widget.isGuest && providerId != null && providerId > 0) {
        ratingsResponse = await api.ratings(
            targetType: 'service_provider', targetId: providerId);
      }
      final ratingData = ratingsResponse['data'];
      final rows = ratingData is Map ? ratingData['data'] : ratingData;
      if (!mounted) return;
      setState(() {
        _detail = detail;
        _ratingProviderId = providerId;
        _ratings = rows is List
            ? rows.whereType<Map>().map(Map<String, dynamic>.from).toList()
            : <Map<String, dynamic>>[];
        _loading = false;
      });
    } on CustomerApiException catch (error) {
      if (mounted)
        setState(() {
          _loading = false;
          _error = error.message;
        });
    }
  }

  String get _displayTitle =>
      (widget.stationId != null
              ? _detail['station_name']
              : widget.facilityId != null
                  ? _detail['facility_name']
                  : null)
          ?.toString() ??
      widget.title;

  String get _address =>
      (widget.stationId != null
              ? _detail['address']
              : widget.facilityId != null
                  ? _detail['facility_address'] ?? _detail['facility_location']
                  : _primaryFacility['facility_address'] ??
                      _primaryFacility['facility_location'])
          ?.toString() ??
      'الموقع غير متاح';

  Map<String, dynamic> get _primaryFacility {
    final facilities = _detail['facilities'];
    return facilities is List && facilities.isNotEmpty
        ? _customerMap(facilities.first)
        : const <String, dynamic>{};
  }

  String get _ownerName {
    if (widget.stationId != null) {
      final owner = _customerMap(_detail['owner']);
      final verified =
          _customerMap(owner['verified_user'] ?? owner['verifiedUser']);
      final user = _customerMap(verified['user']);
      return (user['name'] ?? 'بيانات المالك غير متاحة').toString();
    }
    final provider =
        _customerMap(_detail['service_provider'] ?? _detail['serviceProvider']);
    final verified =
        _customerMap(provider['verified_user'] ?? provider['verifiedUser']);
    final user = _customerMap(verified['user']);
    return (user['name'] ?? 'بيانات مزود الخدمة غير متاحة').toString();
  }

  String get _ratingAverage {
    if (_ratings.isEmpty) return '—';
    final values = _ratings
        .map((rating) => _customerInt(rating['number_of_stars']))
        .where((stars) => stars > 0)
        .toList();
    if (values.isEmpty) return '—';
    return (values.reduce((left, right) => left + right) / values.length)
        .toStringAsFixed(1);
  }

  String get _contactPhone {
    if (widget.stationId != null) {
      final stationPhone = (_detail['contact_number'] ?? '').toString().trim();
      if (stationPhone.isNotEmpty) return stationPhone;
    }
    final parent = widget.stationId != null
        ? _customerMap(_detail['owner'])
        : _customerMap(
            _detail['service_provider'] ?? _detail['serviceProvider']);
    final verified =
        _customerMap(parent['verified_user'] ?? parent['verifiedUser']);
    final user = _customerMap(verified['user']);
    return (user['phone'] ?? '').toString();
  }

  Widget _stationCover() {
    final imageUrl = (_detail['station_image_url'] ?? '').toString().trim();
    if (imageUrl.isNotEmpty) {
      return Image.network(
        imageUrl,
        height: 185,
        width: double.infinity,
        fit: BoxFit.cover,
        errorBuilder: (_, __, ___) => Image.asset(
          'assets/customer_station_detail.jpeg',
          height: 185,
          width: double.infinity,
          fit: BoxFit.cover,
        ),
      );
    }
    return Image.asset(
      'assets/customer_station_detail.jpeg',
      height: 185,
      width: double.infinity,
      fit: BoxFit.cover,
    );
  }

  Widget _serviceCover() {
    final imageUrl =
        (_detail['image_url'] ?? _primaryFacility['image_url'] ?? '')
            .toString()
            .trim();
    if (imageUrl.isEmpty) {
      return Container(
        height: 185,
        color: AppColors.mint,
        child: const Icon(Icons.store_mall_directory_outlined,
            size: 60, color: AppColors.brand),
      );
    }
    return Image.network(
      imageUrl,
      height: 185,
      width: double.infinity,
      fit: BoxFit.cover,
      errorBuilder: (_, __, ___) => Container(
        height: 185,
        color: AppColors.mint,
        child: const Icon(Icons.store_mall_directory_outlined,
            size: 60, color: AppColors.brand),
      ),
    );
  }

  (double, double) get _coordinates => _coordinatesFor(null);

  (double, double) _coordinatesFor(Map<String, dynamic>? facility) {
    if (facility == null &&
        widget.latitude != null &&
        widget.longitude != null) {
      return (widget.latitude!, widget.longitude!);
    }
    final source = facility ??
        (widget.stationId != null || widget.facilityId != null
            ? _detail
            : _primaryFacility);
    final location = (source['facility_location'] ?? '').toString();
    final coordinates = location.split(',');
    final latitude = double.tryParse(
        (source['latitude'] ?? (coordinates.isNotEmpty ? coordinates[0] : ''))
            .toString()
            .trim());
    final longitude = double.tryParse(
        (source['longitude'] ?? (coordinates.length > 1 ? coordinates[1] : ''))
            .toString()
            .trim());
    if (latitude == null ||
        longitude == null ||
        latitude < -90 ||
        latitude > 90 ||
        longitude < -180 ||
        longitude > 180 ||
        (latitude == 0 && longitude == 0)) {
      return (0, 0);
    }
    return (latitude, longitude);
  }

  Future<void> _navigateToLocation({Map<String, dynamic>? facility}) async {
    if (widget.isGuest) {
      await _requireSignup(context);
      return;
    }
    final coordinates = _coordinatesFor(facility);
    if (coordinates.$1 == 0 && coordinates.$2 == 0) {
      final address = (facility?['facility_address'] ?? _address).toString();
      _message(
          context,
          address.trim().isEmpty || address == 'الموقع غير متاح'
              ? 'لا توجد إحداثيات أو عنوان مسجل لهذا الموقع.'
              : 'لا توجد إحداثيات دقيقة لهذا العنوان: $address');
      return;
    }
    if (!mounted) return;
    await Navigator.push(
        context,
        MaterialPageRoute<void>(
            builder: (_) => CustomerTripScreen(
                destinationName:
                    (facility?['facility_name'] ?? _displayTitle).toString(),
                latitude: coordinates.$1,
                longitude: coordinates.$2,
                address:
                    (facility?['facility_address'] ?? _address).toString())));
  }

  bool get _favorite =>
      widget.stationId != null &&
      CustomerApiService.instance.isFavorite('station', widget.stationId!);
  Future<void> _toggle() async {
    if (widget.isGuest) {
      await _requireSignup(context);
      return;
    }
    if (widget.stationId == null) {
      _message(context, 'تدعم المفضلة حفظ السيارات ومحطات الشحن فقط.');
      return;
    }
    try {
      await CustomerApiService.instance
          .toggleFavorite('station', widget.stationId!);
      if (mounted) setState(() {});
    } on CustomerApiException catch (error) {
      if (mounted) _message(context, error.message);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(
            automaticallyImplyLeading: false,
            title: const Text('التفاصيل'),
            actions: [
              if (widget.stationId != null)
                IconButton(
                    onPressed: _toggle,
                    icon: Icon(
                        _favorite ? Icons.favorite : Icons.favorite_border,
                        color: _favorite ? AppColors.error : AppColors.brand)),
              OwnerBackAction(onPressed: () => Navigator.pop(context))
            ]),
        body: _loading
            ? const Center(child: CircularProgressIndicator())
            : _error != null
                ? Center(child: Text(_error!, textAlign: TextAlign.center))
                : ListView(padding: const EdgeInsets.all(18), children: [
                    ClipRRect(
                        borderRadius: BorderRadius.circular(14),
                        child: widget.kind == 'محطة شحن'
                            ? _stationCover()
                            : _serviceCover()),
                    const SizedBox(height: 15),
                    Text(_displayTitle,
                        textAlign: TextAlign.right, style: AppTextStyles.h2),
                    Text(widget.kind,
                        textAlign: TextAlign.right, style: AppTextStyles.body),
                    const SizedBox(height: 10),
                    AppCard(
                        child: Column(
                            crossAxisAlignment: CrossAxisAlignment.stretch,
                            children: [
                          Text(_address, textAlign: TextAlign.right),
                          if (widget.stationId != null &&
                              (_detail['city'] ?? '')
                                  .toString()
                                  .trim()
                                  .isNotEmpty) ...[
                            const SizedBox(height: 6),
                            Text('المدينة: ${_detail['city']}',
                                textAlign: TextAlign.right),
                          ],
                          const SizedBox(height: 8),
                          Directionality(
                              textDirection: TextDirection.ltr,
                              child: Text(
                                  _coordinates.$1 == 0 && _coordinates.$2 == 0
                                      ? 'الإحداثيات غير متاحة'
                                      : '${_coordinates.$1.toStringAsFixed(4)}, ${_coordinates.$2.toStringAsFixed(4)}',
                                  textAlign: TextAlign.right)),
                          const SizedBox(height: 8),
                          Directionality(
                              textDirection: TextDirection.ltr,
                              child: Text(
                                  '★ $_ratingAverage  •  ${_ratings.length}',
                                  textAlign: TextAlign.right))
                        ])),
                    if (widget.stationId != null)
                      Padding(
                        padding: const EdgeInsets.only(top: 12),
                        child: AppCard(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.stretch,
                            children: [
                              Text('مالك المحطة: $_ownerName',
                                  textAlign: TextAlign.right,
                                  style: AppTextStyles.bodyMedium),
                              if (_contactPhone.isNotEmpty)
                                Text('الهاتف: $_contactPhone',
                                    textAlign: TextAlign.right),
                              Text(
                                  'الحالة: ${_detail['station_status'] ?? 'غير محددة'}',
                                  textAlign: TextAlign.right),
                              Text(
                                  'ساعات العمل: ${_detail['opening_time'] ?? '—'} - ${_detail['closing_time'] ?? '—'}',
                                  textAlign: TextAlign.right),
                              Text(
                                  (_detail['pricing_note'] ??
                                          'سعر الشحن غير متوفر في أعمدة قاعدة البيانات الحالية.')
                                      .toString(),
                                  textAlign: TextAlign.right,
                                  style: AppTextStyles.caption),
                              const SizedBox(height: 8),
                              Text('الشواحن',
                                  textAlign: TextAlign.right,
                                  style: AppTextStyles.bodyMedium),
                              if (_detail['chargers'] is List &&
                                  (_detail['chargers'] as List).isNotEmpty)
                                for (final rawCharger
                                    in _detail['chargers'] as List)
                                  Builder(builder: (context) {
                                    final charger = _customerMap(rawCharger);
                                    return Text(
                                        '${charger['charger_type'] ?? 'نوع غير محدد'} • ${charger['charger_capacity'] ?? 'القدرة غير متاحة'} • ${charger['charger_status'] ?? 'الحالة غير محددة'} • ${charger['price_per_kwh'] ?? charger['price'] ?? 'السعر غير متاح'}',
                                        textAlign: TextAlign.right);
                                  })
                              else
                                const Text('لا توجد بيانات شواحن مسجلة.',
                                    textAlign: TextAlign.right),
                            ],
                          ),
                        ),
                      ),
                    if (widget.facilityId != null || widget.providerId != null)
                      Padding(
                        padding: const EdgeInsets.only(top: 12),
                        child: AppCard(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.stretch,
                            children: [
                              Text('مزود الخدمة: $_ownerName',
                                  textAlign: TextAlign.right,
                                  style: AppTextStyles.bodyMedium),
                              Builder(builder: (context) {
                                final provider = _customerMap(
                                    _detail['service_provider'] ??
                                        _detail['serviceProvider']);
                                final subtype = (provider['provider_subtype'] ??
                                        provider['service_type'] ??
                                        'غير محدد')
                                    .toString();
                                return Text('نوع الخدمة: $subtype',
                                    textAlign: TextAlign.right);
                              }),
                              if (_contactPhone.isNotEmpty)
                                Text('الهاتف: $_contactPhone',
                                    textAlign: TextAlign.right),
                              if (widget.providerId != null &&
                                  _detail['facilities'] is List)
                                for (final rawFacility
                                    in _detail['facilities'] as List)
                                  Builder(builder: (context) {
                                    final facility = _customerMap(rawFacility);
                                    final address =
                                        (facility['facility_address'] ??
                                                facility['facility_location'] ??
                                                'الموقع غير محدد')
                                            .toString();
                                    final category =
                                        (facility['business_category'] ?? '')
                                            .toString()
                                            .trim();
                                    return Padding(
                                      padding: const EdgeInsets.only(top: 8),
                                      child: Row(children: [
                                        Expanded(
                                          child: Text(
                                            '${facility['facility_name'] ?? 'فرع معتمد'}${category.isEmpty ? '' : ' • $category'} • $address',
                                            textAlign: TextAlign.right,
                                          ),
                                        ),
                                        IconButton(
                                          tooltip: 'عرض موقع الفرع',
                                          onPressed: () => _navigateToLocation(
                                              facility: facility),
                                          icon: const Icon(Icons.map_outlined),
                                        ),
                                      ]),
                                    );
                                  }),
                            ],
                          ),
                        ),
                      ),
                    const SizedBox(height: 15),
                    const _SectionHeading(title: 'التقييمات'),
                    if (_ratings.isEmpty)
                      const _EmptyHint(
                          text: 'لا توجد تقييمات منشورة لهذا العنصر.'),
                    for (final rating in _ratings.take(5))
                      Padding(
                        padding: const EdgeInsets.only(bottom: 8),
                        child: AppCard(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.stretch,
                            children: [
                              Directionality(
                                textDirection: TextDirection.ltr,
                                child: Text(
                                    '★ ${rating['number_of_stars'] ?? '—'}',
                                    textAlign: TextAlign.right),
                              ),
                              Text((rating['comment'] ?? '').toString(),
                                  textAlign: TextAlign.right),
                              if ((rating['owner_reply'] ?? '')
                                  .toString()
                                  .trim()
                                  .isNotEmpty) ...[
                                const SizedBox(height: 8),
                                Container(
                                  padding: const EdgeInsets.all(10),
                                  decoration: BoxDecoration(
                                    color: AppColors.mint,
                                    borderRadius: BorderRadius.circular(10),
                                  ),
                                  child: Text(
                                    'رد المحطة: ${rating['owner_reply']}',
                                    textAlign: TextAlign.right,
                                    style: AppTextStyles.caption,
                                  ),
                                ),
                              ],
                            ],
                          ),
                        ),
                      ),
                    if (widget.stationId != null ||
                        _ratingProviderId != null) ...[
                      OutlinedButton.icon(
                        onPressed: () => _openReviewForm(
                          context,
                          _displayTitle,
                          targetType: widget.stationId != null
                              ? 'station'
                              : 'service_provider',
                          targetId: widget.stationId ?? _ratingProviderId,
                        ),
                        icon: const Icon(Icons.rate_review_outlined),
                        label: const Text('أضف تقييماً'),
                      ),
                    ],
                    const SizedBox(height: 14),
                    if (widget.stationId != null ||
                        widget.facilityId != null ||
                        widget.providerId != null) ...[
                      AppButton(
                          label: 'توجه للموقع', onPressed: _navigateToLocation),
                      const SizedBox(height: 8),
                    ],
                    if (widget.stationId != null)
                      AppButton(
                          label: 'توجه إلى المحطة',
                          onPressed: _navigateToLocation),
                    if (widget.stationId != null || _ratingProviderId != null)
                      const SizedBox(height: 8),
                  ]),
      );
}

class CustomerVehicleScreen extends StatefulWidget {
  const CustomerVehicleScreen({super.key, this.selectionMode = false});
  final bool selectionMode;

  @override
  State<CustomerVehicleScreen> createState() => _CustomerVehicleScreenState();
}

class _CustomerVehicleScreenState extends State<CustomerVehicleScreen> {
  final _api = CustomerApiService.instance;
  List<Map<String, dynamic>> _manufacturers = [];
  List<Map<String, dynamic>> _models = [];
  List<Map<String, dynamic>> _customerCars = [];
  int? _manufacturerId;
  int? _modelId;
  String selected = '';
  bool _loading = true;
  bool _busy = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    selected = CustomerLocalStore.instance.profile.vehicle;
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final results = await Future.wait<Object>([
        _api.manufacturers(),
        _api.customerCars(),
      ]);
      final manufacturers = results[0] as List<Map<String, dynamic>>;
      final cars = results[1] as List<Map<String, dynamic>>;
      final firstManufacturerId = manufacturers.isEmpty
          ? null
          : _customerInt(manufacturers.first['manufacturer_id']);
      final models = await _api.models(manufacturerId: firstManufacturerId);
      if (!mounted) return;
      final registeredNames = cars.map(_vehicleName).toSet();
      setState(() {
        _manufacturers = manufacturers;
        _customerCars = cars;
        _manufacturerId = firstManufacturerId;
        _models = models;
        _modelId =
            models.isEmpty ? null : _customerInt(models.first['model_id']);
        if (!registeredNames.contains(selected)) selected = '';
        _loading = false;
      });
    } on CustomerApiException catch (error) {
      if (mounted)
        setState(() {
          _loading = false;
          _error = error.message;
        });
    } catch (_) {
      if (mounted)
        setState(() {
          _loading = false;
          _error = 'تعذر تحميل بيانات السيارات.';
        });
    }
  }

  String _vehicleName(Map<String, dynamic> value) {
    final manufacturer = _customerMap(value['manufacturer']);
    final manufacturerName =
        (manufacturer['manufacturer_name'] ?? '').toString();
    final modelName = (value['model_name'] ?? 'سيارة كهربائية').toString();
    return [manufacturerName, modelName]
        .where((part) => part.trim().isNotEmpty)
        .join(' ');
  }

  String _modelName(Map<String, dynamic> model) {
    final manufacturerId = _customerInt(model['manufacturer_id']);
    final matching = _manufacturers.where((manufacturer) =>
        _customerInt(manufacturer['manufacturer_id']) == manufacturerId);
    final manufacturerName = matching.isEmpty
        ? ''
        : (matching.first['manufacturer_name'] ?? '').toString();
    final modelName = (model['model_name'] ?? 'سيارة كهربائية').toString();
    return [manufacturerName, modelName]
        .where((part) => part.trim().isNotEmpty)
        .join(' ');
  }

  Future<void> _changeManufacturer(int? id) async {
    if (id == null) return;
    setState(() {
      _manufacturerId = id;
      _models = [];
      _modelId = null;
      _busy = true;
      _error = null;
    });
    try {
      final models = await _api.models(manufacturerId: id);
      if (!mounted) return;
      setState(() {
        _models = models;
        _modelId =
            models.isEmpty ? null : _customerInt(models.first['model_id']);
        _busy = false;
      });
    } on CustomerApiException catch (error) {
      if (mounted)
        setState(() {
          _busy = false;
          _error = error.message;
        });
    } catch (_) {
      if (mounted)
        setState(() {
          _busy = false;
          _error = 'تعذر تحميل موديلات الشركة.';
        });
    }
  }

  Future<void> _addVehicle() async {
    final modelId = _modelId;
    if (modelId == null || _busy) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final car = await _api.addCustomerCar(modelId);
      if (mounted)
        setState(() {
          _customerCars = [..._customerCars, car];
          _busy = false;
        });
    } on CustomerApiException catch (error) {
      if (mounted)
        setState(() {
          _busy = false;
          _error = error.message;
        });
    } catch (_) {
      if (mounted)
        setState(() {
          _busy = false;
          _error = 'تعذر إضافة السيارة.';
        });
    }
  }

  Future<void> _removeVehicle(Map<String, dynamic> car) async {
    final modelId = _customerInt(car['model_id']);
    final yes = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('حذف السيارة'),
        content: Text('هل تريد حذف ' + _vehicleName(car) + ' من سياراتك؟',
            textAlign: TextAlign.right),
        actions: [
          TextButton(
              onPressed: () => Navigator.pop(context, false),
              child: const Text('إلغاء')),
          FilledButton(
              onPressed: () => Navigator.pop(context, true),
              child: const Text('حذف')),
        ],
      ),
    );
    if (yes != true || !mounted) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await _api.removeCustomerCar(modelId);
      if (selected == _vehicleName(car)) {
        final store = CustomerLocalStore.instance;
        await store.saveProfile(store.profile.copyWith(vehicle: ''));
      }
      if (mounted)
        setState(() {
          if (selected == _vehicleName(car)) selected = '';
          _customerCars = [
            for (final item in _customerCars)
              if (_customerInt(item['model_id']) != modelId) item,
          ];
          _busy = false;
        });
    } on CustomerApiException catch (error) {
      if (mounted)
        setState(() {
          _busy = false;
          _error = error.message;
        });
    } catch (_) {
      if (mounted)
        setState(() {
          _busy = false;
          _error = 'تعذر حذف السيارة.';
        });
    }
  }

  Future<void> _saveCurrentVehicle() async {
    final selectedCar = _customerCars.where(
      (car) => _vehicleName(car) == selected,
    );
    if (selectedCar.isEmpty) return;
    final modelId = _customerInt(selectedCar.first['model_id']);
    setState(() => _busy = true);
    try {
      if (await _api.hasCustomerSession) {
        await _api.setCurrentCustomerVehicle(modelId);
      }
      final store = CustomerLocalStore.instance;
      await store.saveProfile(store.profile.copyWith(vehicle: selected));
      if (mounted) Navigator.pop(context);
    } on CustomerApiException catch (error) {
      if (mounted) {
        setState(() => _error = error.message);
      }
    } catch (_) {
      if (mounted) setState(() => _error = 'تعذر حفظ السيارة الحالية.');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: widget.selectionMode
            ? AppBar(
                automaticallyImplyLeading: false,
                title: const Text('اختر سيارة مسجلة'),
                actions: [
                  OwnerBackAction(onPressed: () => Navigator.pop(context))
                ],
              )
            : null,
        body: _loading
            ? const Center(child: CircularProgressIndicator())
            : ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  Text(
                    widget.selectionMode ? 'سياراتك المسجلة' : 'سياراتي',
                    textAlign: TextAlign.right,
                    style: AppTextStyles.h2,
                  ),
                  if (!widget.selectionMode) ...[
                    const SizedBox(height: 12),
                    AppCard(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          const Text('إضافة سيارة إلى ملفك',
                              textAlign: TextAlign.right,
                              style: AppTextStyles.bodyMedium),
                          const SizedBox(height: 8),
                          if (_manufacturers.isEmpty)
                            const _EmptyHint(
                                text: 'لا توجد شركات مصنعة متاحة.'),
                          if (_manufacturers.isNotEmpty)
                            DropdownButtonFormField<int>(
                              value: _manufacturerId,
                              isExpanded: true,
                              decoration: const InputDecoration(
                                  labelText: 'الشركة المصنعة'),
                              items: [
                                for (final manufacturer in _manufacturers)
                                  DropdownMenuItem(
                                    value: _customerInt(
                                        manufacturer['manufacturer_id']),
                                    child: Text(
                                        (manufacturer['manufacturer_name'] ??
                                                '')
                                            .toString()),
                                  ),
                              ],
                              onChanged: _busy ? null : _changeManufacturer,
                            ),
                          const SizedBox(height: 8),
                          if (_manufacturerId != null && _models.isNotEmpty)
                            DropdownButtonFormField<int>(
                              value: _modelId,
                              isExpanded: true,
                              decoration:
                                  const InputDecoration(labelText: 'الموديل'),
                              items: [
                                for (final model in _models)
                                  DropdownMenuItem(
                                    value: _customerInt(model['model_id']),
                                    child: Text(_modelName(model)),
                                  ),
                              ],
                              onChanged: _busy
                                  ? null
                                  : (value) => setState(() => _modelId = value),
                            ),
                          const SizedBox(height: 8),
                          AppButton(
                            label: _busy ? 'جارٍ الحفظ…' : 'إضافة السيارة',
                            onPressed:
                                _busy || _modelId == null ? null : _addVehicle,
                          ),
                        ],
                      ),
                    ),
                  ],
                  if (_error != null)
                    Padding(
                      padding: const EdgeInsets.symmetric(vertical: 10),
                      child: Text(_error!,
                          textAlign: TextAlign.right,
                          style: const TextStyle(color: AppColors.error)),
                    ),
                  const SizedBox(height: 12),
                  if (_customerCars.isEmpty)
                    const _EmptyHint(text: 'لا توجد سيارات مسجلة في ملفك.'),
                  for (final car in _customerCars)
                    Padding(
                      padding: const EdgeInsets.only(bottom: 10),
                      child: AppCard(
                        child: ListTile(
                          onTap: widget.selectionMode
                              ? () =>
                                  setState(() => selected = _vehicleName(car))
                              : null,
                          leading: Icon(
                            widget.selectionMode &&
                                    selected == _vehicleName(car)
                                ? Icons.radio_button_checked
                                : Icons.directions_car_outlined,
                            color: AppColors.brand,
                          ),
                          title: Text(_vehicleName(car),
                              textAlign: TextAlign.right),
                          subtitle: Text(
                            [
                              (car['manufacturing_year'] ?? '').toString(),
                              (car['battery_capacity'] ?? '').toString() +
                                  ' kWh',
                              (car['charger_type'] ?? '').toString(),
                            ]
                                .where((value) => value.trim().isNotEmpty)
                                .join(' • '),
                            textAlign: TextAlign.right,
                          ),
                          trailing: widget.selectionMode
                              ? null
                              : IconButton(
                                  tooltip: 'حذف السيارة',
                                  onPressed:
                                      _busy ? null : () => _removeVehicle(car),
                                  icon: const Icon(Icons.delete_outline,
                                      color: AppColors.error),
                                ),
                        ),
                      ),
                    ),
                ],
              ),
        bottomNavigationBar: widget.selectionMode
            ? OwnerStickyAction(
                child: AppButton(
                  label: _busy ? 'جارٍ الحفظ…' : 'تعيين السيارة',
                  onPressed:
                      _busy || selected.isEmpty ? null : _saveCurrentVehicle,
                ),
              )
            : null,
      );
}

class CustomerChatsScreen extends StatefulWidget {
  const CustomerChatsScreen({super.key, required this.onOpen});
  final ValueChanged<Widget> onOpen;
  @override
  State<CustomerChatsScreen> createState() => _CustomerChatsScreenState();
}

class _CustomerChatsScreenState extends State<CustomerChatsScreen> {
  String _query = '';
  List<Map<String, dynamic>> _rooms = [];
  bool _loading = true;
  String? _error;
  Timer? _roomsRefreshTimer;

  @override
  void initState() {
    super.initState();
    _load();
    _roomsRefreshTimer = Timer.periodic(
        const Duration(seconds: 12), (_) => _refreshRoomsSilently());
  }

  @override
  void dispose() {
    _roomsRefreshTimer?.cancel();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final rooms = await CustomerApiService.instance.chatRooms(query: _query);
      if (mounted)
        setState(() {
          _rooms = rooms;
          _loading = false;
        });
    } on CustomerApiException catch (error) {
      if (mounted)
        setState(() {
          _loading = false;
          _error = error.message;
        });
    }
  }

  Future<void> _refreshRoomsSilently() async {
    if (_loading) return;
    try {
      final rooms = await CustomerApiService.instance.chatRooms(query: _query);
      if (mounted) {
        setState(() {
          _rooms = rooms;
          _error = null;
        });
      }
    } on CustomerApiException catch (error) {
      if (mounted && _rooms.isEmpty) setState(() => _error = error.message);
    }
  }

  @override
  Widget build(BuildContext context) =>
      ListView(padding: const EdgeInsets.all(16), children: [
        const Text('المحادثات',
            textAlign: TextAlign.right, style: AppTextStyles.heading),
        const SizedBox(height: 12),
        TextField(
          onChanged: (value) => _query = value.trim(),
          onSubmitted: (_) => _load(),
          decoration: InputDecoration(
            hintText: 'ابحث في المحادثات',
            prefixIcon: const Icon(Icons.search),
            suffixIcon:
                IconButton(onPressed: _load, icon: const Icon(Icons.search)),
            filled: true,
            fillColor: AppColors.white,
            border: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
                borderSide: const BorderSide(color: AppColors.border)),
          ),
        ),
        const SizedBox(height: 14),
        if (_loading) const Center(child: CircularProgressIndicator()),
        if (_error != null) ...[
          Text(_error!, textAlign: TextAlign.center),
          TextButton(onPressed: _load, child: const Text('إعادة المحاولة')),
        ],
        if (!_loading && _error == null && _rooms.isEmpty)
          const _EmptyHint(
              text:
                  'لا توجد محادثات بعد. ابدأ استفساراً من صفحة سيارة لدى وكيل.'),
        if (!_loading && _error == null)
          for (final room in _rooms)
            Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: AppCard(
                child: ListTile(
                  leading: const CircleAvatar(
                      backgroundColor: AppColors.mint,
                      child: Icon(Icons.storefront_outlined,
                          color: AppColors.brand)),
                  title: Text((room['dealer_name'] ?? 'وكيل سيارات').toString(),
                      textAlign: TextAlign.right,
                      style: AppTextStyles.bodyMedium),
                  subtitle: Text(
                      (_customerMap(room['last_message'])['content'] ??
                              'لا توجد رسائل بعد')
                          .toString(),
                      textAlign: TextAlign.right,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: AppTextStyles.caption),
                  trailing: Directionality(
                      textDirection: TextDirection.ltr,
                      child: Text(
                          (_customerMap(room['last_message'])['date_time'] ??
                                  '')
                              .toString(),
                          style: AppTextStyles.caption)),
                  onTap: () =>
                      widget.onOpen(CustomerConversationScreen(room: room)),
                ),
              ),
            ),
      ]);
}

class CustomerConversationScreen extends StatefulWidget {
  const CustomerConversationScreen({super.key, required this.room});
  final Map<String, dynamic> room;
  @override
  State<CustomerConversationScreen> createState() =>
      _CustomerConversationScreenState();
}

class _CustomerConversationScreenState
    extends State<CustomerConversationScreen> {
  final _input = TextEditingController();
  List<Map<String, dynamic>> _messages = [];
  bool _loading = true;
  bool _sending = false;
  bool _refreshingMessages = false;
  Timer? _messagesRefreshTimer;
  String? _error;
  int get _roomId => _customerInt(widget.room['room_id']);
  String get _dealerName =>
      (widget.room['dealer_name'] ?? 'وكيل سيارات').toString();

  @override
  void initState() {
    super.initState();
    _loadMessages();
    _messagesRefreshTimer =
        Timer.periodic(const Duration(seconds: 8), (_) => _refreshMessages());
  }

  Future<void> _loadMessages() async {
    if (_roomId <= 0) return;
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final messages = await CustomerApiService.instance.chatMessages(_roomId);
      if (mounted)
        setState(() {
          _messages = messages;
          _loading = false;
        });
    } on CustomerApiException catch (error) {
      if (mounted)
        setState(() {
          _loading = false;
          _error = error.message;
        });
    }
  }

  @override
  void dispose() {
    _messagesRefreshTimer?.cancel();
    _input.dispose();
    super.dispose();
  }

  Future<void> _refreshMessages() async {
    if (_loading || _sending || _refreshingMessages || _roomId <= 0) return;
    _refreshingMessages = true;
    try {
      final messages = await CustomerApiService.instance.chatMessages(_roomId);
      if (mounted) {
        setState(() {
          _messages = messages;
          _error = null;
        });
      }
    } on CustomerApiException catch (error) {
      if (mounted && _messages.isEmpty) setState(() => _error = error.message);
    } finally {
      _refreshingMessages = false;
    }
  }

  Future<void> _send() async {
    final text = _input.text.trim();
    if (text.isEmpty || _sending) return;
    setState(() => _sending = true);
    try {
      await CustomerApiService.instance.sendChatMessage(_roomId, text);
      _input.clear();
      await _loadMessages();
    } on CustomerApiException catch (error) {
      if (mounted) _message(context, error.message);
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
      appBar: AppBar(
          automaticallyImplyLeading: false,
          title: Text(_dealerName),
          actions: [OwnerBackAction(onPressed: () => Navigator.pop(context))]),
      body: Column(children: [
        Expanded(
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : _error != null
                    ? Center(child: Text(_error!, textAlign: TextAlign.center))
                    : _messages.isEmpty
                        ? const _EmptyHint(
                            text:
                                'لا توجد رسائل بعد. اكتب استفسارك لبدء المحادثة.')
                        : ListView(
                            padding: const EdgeInsets.all(14),
                            children: [
                                for (final message in _messages)
                                  Builder(builder: (context) {
                                    final senderId = message['sender_id'];
                                    final currentUserId = CustomerLocalStore
                                        .instance.profile.userId;
                                    final fromCurrentUser = senderId != null
                                        ? senderId.toString() == currentUserId
                                        : message['from_customer'] == true;
                                    final content =
                                        (message['content'] ?? '').toString();
                                    final dateTime =
                                        (message['date_time'] ?? '').toString();
                                    return Align(
                                        alignment: fromCurrentUser
                                            ? Alignment.centerLeft
                                            : Alignment.centerRight,
                                        child: Container(
                                            margin: const EdgeInsets.only(
                                                bottom: 10),
                                            padding: const EdgeInsets.all(12),
                                            constraints: const BoxConstraints(
                                                maxWidth: 290),
                                            decoration: BoxDecoration(
                                                color: fromCurrentUser
                                                    ? AppColors.brand
                                                    : AppColors.white,
                                                borderRadius:
                                                    BorderRadius.circular(12),
                                                border: Border.all(
                                                    color: fromCurrentUser
                                                        ? AppColors.brand
                                                        : AppColors.border)),
                                            child: Column(
                                                crossAxisAlignment:
                                                    CrossAxisAlignment.stretch,
                                                children: [
                                                  Text(content,
                                                      textAlign:
                                                          TextAlign.right,
                                                      style: AppTextStyles.body
                                                          .copyWith(
                                                              color: fromCurrentUser
                                                                  ? AppColors
                                                                      .white
                                                                  : AppColors
                                                                      .secondary)),
                                                  Directionality(
                                                      textDirection:
                                                          TextDirection.ltr,
                                                      child: Text(dateTime,
                                                          textAlign:
                                                              TextAlign.left,
                                                          style: AppTextStyles.caption.copyWith(
                                                              color: fromCurrentUser
                                                                  ? AppColors
                                                                      .white
                                                                      .withValues(
                                                                          alpha:
                                                                              .8)
                                                                  : AppColors
                                                                      .secondary)))
                                                ])));
                                  })
                              ])),
        SafeArea(
            top: false,
            child: Padding(
                padding: const EdgeInsets.all(12),
                child: Row(children: [
                  Expanded(
                      child: TextField(
                          controller: _input,
                          decoration:
                              const InputDecoration(hintText: 'اكتب رسالتك'))),
                  IconButton(
                      onPressed: _sending ? null : _send,
                      icon: const Icon(Icons.send, color: AppColors.brand))
                ])))
      ]));
}

class CustomerProfileScreen extends StatefulWidget {
  const CustomerProfileScreen(
      {super.key, required this.onOpen, required this.onLogout});
  final ValueChanged<Widget> onOpen;
  final VoidCallback onLogout;
  @override
  State<CustomerProfileScreen> createState() => _CustomerProfileScreenState();
}

class _CustomerProfileScreenState extends State<CustomerProfileScreen> {
  @override
  Widget build(BuildContext context) =>
      ListView(padding: const EdgeInsets.all(16), children: [
        AccountProfileHeader(
            name: CustomerLocalStore.instance.profile.name.isEmpty
                ? 'حساب العميل'
                : CustomerLocalStore.instance.profile.name),
        const SizedBox(height: 16),
        _VehicleBanner(),
        const SizedBox(height: 14),
        AccountMenuCard(children: [
          AccountMenuRow(
              title: 'المفضلة',
              icon: Icons.favorite_border,
              onTap: () => widget.onOpen(const CustomerFavoritesScreen())),
          AccountMenuRow(
              title: 'مزودو الخدمات',
              icon: Icons.store_mall_directory_outlined,
              onTap: () =>
                  widget.onOpen(const CustomerServiceDirectoryScreen())),
          AccountMenuRow(
              title: 'الإشعارات',
              icon: Icons.notifications_none,
              onTap: () => widget.onOpen(const CustomerNotificationsScreen())),
          AccountMenuRow(
              title: 'تقييماتي ومراجعاتي',
              icon: Icons.rate_review_outlined,
              onTap: () => widget.onOpen(const CustomerReviewsScreen())),
          AccountMenuRow(
              title: 'محفظتي وحجوزاتي',
              subtitle: 'الرصيد والحجوزات التجريبية',
              icon: Icons.account_balance_wallet_outlined,
              onTap: () => widget.onOpen(const CustomerBookingsScreen())),
          AccountMenuRow(
              title: 'إعدادات الحساب',
              icon: Icons.settings_outlined,
              onTap: () => widget.onOpen(const CustomerSettingsScreen())),
          AccountMenuRow(
              title: 'الدعم والخصوصية',
              icon: Icons.support_agent_outlined,
              onTap: () => widget.onOpen(const CustomerSupportScreen())),
          AccountMenuRow(
              title: 'تسجيل الخروج',
              icon: Icons.logout_rounded,
              danger: true,
              onTap: widget.onLogout),
        ]),
      ]);
}

class CustomerEditAccountScreen extends StatefulWidget {
  const CustomerEditAccountScreen({super.key});
  @override
  State<CustomerEditAccountScreen> createState() =>
      _CustomerEditAccountScreenState();
}

class _CustomerEditAccountScreenState extends State<CustomerEditAccountScreen> {
  final _name = TextEditingController();
  final _phone = TextEditingController();
  final _email = TextEditingController();
  String? _error;
  bool _saving = false;
  @override
  void initState() {
    super.initState();
    final p = CustomerLocalStore.instance.profile;
    _name.text = p.name;
    _phone.text = p.phone;
    _email.text = p.email;
  }

  @override
  void dispose() {
    _name.dispose();
    _phone.dispose();
    _email.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    if (_saving) return;
    if (_name.text.trim().isEmpty || !_email.text.trim().contains('@')) {
      setState(() => _error = 'أدخل الاسم والبريد الإلكتروني بشكل صحيح.');
      return;
    }
    setState(() {
      _saving = true;
      _error = null;
    });
    try {
      final user = await CustomerApiService.instance.updateProfile(
        name: _name.text.trim(),
        phone: _phone.text.trim(),
        email: _email.text.trim(),
      );
      final current = CustomerLocalStore.instance.profile;
      await CustomerLocalStore.instance.saveProfile(current.copyWith(
        name: user['name'] as String? ?? _name.text.trim(),
        phone: user['phone'] as String? ?? _phone.text.trim(),
        email: user['email'] as String? ?? _email.text.trim(),
      ));
      if (mounted) {
        setState(() => _saving = false);
        _message(context, 'تم حفظ تعديلات الحساب.');
      }
    } on CustomerApiException catch (error) {
      if (mounted) {
        setState(() {
          _saving = false;
          _error = error.message;
        });
      }
    } catch (_) {
      if (mounted) {
        setState(() {
          _saving = false;
          _error = 'تعذر حفظ تعديلات الحساب حالياً.';
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: const Text('تعديل الحساب')),
        body: ListView(padding: const EdgeInsets.all(16), children: [
          const _SectionHeading(title: 'بيانات الحساب'),
          CustomLabeledTextField(label: 'الاسم الكامل', controller: _name),
          const SizedBox(height: 10),
          CustomLabeledTextField(
              label: 'رقم الهاتف',
              controller: _phone,
              keyboardType: TextInputType.phone,
              textDirection: TextDirection.ltr,
              textAlign: TextAlign.left),
          const SizedBox(height: 10),
          CustomLabeledTextField(
              label: 'البريد الإلكتروني',
              controller: _email,
              keyboardType: TextInputType.emailAddress,
              textDirection: TextDirection.ltr,
              textAlign: TextAlign.left),
          if (_error != null)
            Padding(
                padding: const EdgeInsets.symmetric(vertical: 8),
                child: Text(_error!,
                    style: const TextStyle(color: AppColors.error))),
          const SizedBox(height: 12),
          AppButton(
              label: _saving ? 'جارٍ الحفظ…' : 'حفظ التعديلات',
              onPressed: _saving ? null : _save),
        ]),
      );
}

class CustomerBookingsScreen extends StatefulWidget {
  const CustomerBookingsScreen({super.key});
  @override
  State<CustomerBookingsScreen> createState() => _CustomerBookingsScreenState();
}

class _CustomerBookingsScreenState extends State<CustomerBookingsScreen> {
  bool _loading = true;
  String? _error;
  Map<String, dynamic> _wallet = {};
  List<Map<String, dynamic>> _bookings = [];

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
      final result = await Future.wait([
        CustomerApiService.instance.demoWallet(),
        CustomerApiService.instance.customerBookings(),
      ]);
      if (!mounted) return;
      setState(() {
        _wallet = result[0] as Map<String, dynamic>;
        _bookings = result[1] as List<Map<String, dynamic>>;
        _loading = false;
      });
    } on CustomerApiException catch (e) {
      if (mounted) {
        setState(() {
          _error = e.message;
          _loading = false;
        });
      }
    }
  }

  String _money(dynamic value) =>
      CurrencyDisplay.instance.format(_customerAmount(value), from: 'USD');

  String _status(String value) => switch (value) {
        'pending_deposit' => 'بانتظار دفع العربون',
        'confirmed' => 'مؤكد',
        'completed' => 'مكتمل',
        'cancelled' => 'ملغي',
        _ => value,
      };

  Future<void> _verify(Map<String, dynamic> booking) async {
    final id = int.tryParse('${booking['id']}') ?? 0;
    final controller = TextEditingController();
    final code = await showDialog<String>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('تأكيد العربون التجريبي'),
        content: TextField(
          controller: controller,
          keyboardType: TextInputType.number,
          maxLength: 6,
          textAlign: TextAlign.center,
          decoration: const InputDecoration(labelText: 'رمز البريد الإلكتروني'),
        ),
        actions: [
          TextButton(
            onPressed: () async {
              try {
                await CustomerApiService.instance.resendCarBookingOtp(id);
                if (dialogContext.mounted) {
                  _message(dialogContext, 'تم إرسال رمز جديد.');
                }
              } on CustomerApiException catch (e) {
                if (dialogContext.mounted) _message(dialogContext, e.message);
              }
            },
            child: const Text('إعادة الإرسال'),
          ),
          TextButton(
              onPressed: () => Navigator.pop(dialogContext),
              child: const Text('إغلاق')),
          FilledButton(
              onPressed: () =>
                  Navigator.pop(dialogContext, controller.text.trim()),
              child: const Text('تحقق')),
        ],
      ),
    );
    controller.dispose();
    if (code == null || !mounted) return;
    try {
      await CustomerApiService.instance.verifyCarBookingPayment(id, code);
      if (!mounted) return;
      _message(context, 'تم تأكيد الحجز التجريبي.');
      await _load();
    } on CustomerApiException catch (e) {
      if (mounted) _message(context, e.message);
    }
  }

  Future<void> _cancel(Map<String, dynamic> booking) async {
    final id = int.tryParse('${booking['id']}') ?? 0;
    final paid = booking['status'] == 'confirmed';
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('إلغاء الحجز'),
        content: Text(paid
            ? 'سيُلغى الحجز ويُرد العربون إلى المحفظة التجريبية. لا توجد أموال حقيقية.'
            : 'سيُلغى الحجز ويُحرر العربون المحجوز دون خصمه.'),
        actions: [
          TextButton(
              onPressed: () => Navigator.pop(dialogContext, false),
              child: const Text('رجوع')),
          FilledButton(
              onPressed: () => Navigator.pop(dialogContext, true),
              child: const Text('تأكيد الإلغاء')),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;
    try {
      await CustomerApiService.instance.cancelCarBooking(id);
      await _load();
    } on CustomerApiException catch (e) {
      if (mounted) _message(context, e.message);
    }
  }

  Future<void> _topUp() async {
    final amountController = TextEditingController();
    final amount = await showDialog<double>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('شحن تجريبي'),
        content: TextField(
          controller: amountController,
          keyboardType: const TextInputType.numberWithOptions(decimal: true),
          decoration: InputDecoration(
            labelText: 'المبلغ ${CurrencyDisplay.instance.code}',
            helperText: 'الحد لكل عملية: ${_money(_wallet['demo_topup_max'])}',
          ),
        ),
        actions: [
          TextButton(
              onPressed: () => Navigator.pop(dialogContext),
              child: const Text('إلغاء')),
          FilledButton(
            onPressed: () => Navigator.pop(
                dialogContext, double.tryParse(amountController.text.trim())),
            child: const Text('شحن'),
          ),
        ],
      ),
    );
    amountController.dispose();
    if (amount == null || !mounted) return;
    try {
      await CustomerApiService.instance.demoWalletTopUp(CurrencyDisplay.instance
          .convert(amount, CurrencyDisplay.instance.code, 'USD'));
      if (!mounted) return;
      _message(context, 'تمت إضافة رصيد تجريبي محدود.');
      await _load();
    } on CustomerApiException catch (e) {
      if (mounted) _message(context, e.message);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(
          title: const Text('محفظتي وحجوزاتي'),
          leading: IconButton(
            onPressed: () => Navigator.pop(context),
            icon: const Icon(Icons.arrow_back),
          ),
        ),
        body: _loading
            ? const Center(child: CircularProgressIndicator())
            : _error != null
                ? Center(
                    child: Column(mainAxisSize: MainAxisSize.min, children: [
                      Text(_error!),
                      TextButton(
                          onPressed: _load,
                          child: const Text('إعادة المحاولة')),
                    ]),
                  )
                : RefreshIndicator(
                    onRefresh: _load,
                    child: ListView(
                      padding: const EdgeInsets.all(16),
                      children: [
                        const CurrencySelector(),
                        const SizedBox(height: 12),
                        AppCard(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.stretch,
                            children: [
                              const Text('المحفظة الإلكترونية التجريبية',
                                  style: AppTextStyles.bodyMedium,
                                  textAlign: TextAlign.right),
                              const SizedBox(height: 8),
                              Text(
                                  '${_money(_wallet['available_balance'])} متاح',
                                  textAlign: TextAlign.right,
                                  style: AppTextStyles.h2),
                              Text(
                                  'محجوز: ${_money(_wallet['reserved_balance'])}',
                                  textAlign: TextAlign.right),
                              const Text('لا توجد أموال حقيقية في هذه المحفظة.',
                                  textAlign: TextAlign.right),
                              if (_wallet['demo_topup_enabled'] == true)
                                Align(
                                  alignment: Alignment.centerRight,
                                  child: TextButton.icon(
                                    onPressed: _topUp,
                                    icon: const Icon(Icons.add),
                                    label: const Text('شحن تجريبي للتطوير'),
                                  ),
                                ),
                            ],
                          ),
                        ),
                        const SizedBox(height: 16),
                        const _SectionHeading(title: 'حجوزاتي'),
                        if (_bookings.isEmpty)
                          const Padding(
                            padding: EdgeInsets.all(24),
                            child: Text('لا توجد حجوزات حتى الآن.',
                                textAlign: TextAlign.center),
                          ),
                        ..._bookings.map((booking) {
                          final payment = booking['payment'] is Map
                              ? Map<String, dynamic>.from(
                                  booking['payment'] as Map)
                              : <String, dynamic>{};
                          final car = booking['car'] is Map
                              ? Map<String, dynamic>.from(booking['car'] as Map)
                              : <String, dynamic>{};
                          final status = '${booking['status'] ?? ''}';
                          return Padding(
                            padding: const EdgeInsets.only(bottom: 10),
                            child: AppCard(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.stretch,
                                children: [
                                  Text(
                                      '${car['manufacturer'] ?? ''} ${car['model'] ?? 'حجز سيارة'}',
                                      textAlign: TextAlign.right,
                                      style: AppTextStyles.bodyMedium),
                                  Text('الحالة: ${_status(status)}',
                                      textAlign: TextAlign.right),
                                  Text(
                                      'العربون: ${_money(booking['deposit_amount'])} · تجريبي',
                                      textAlign: TextAlign.right),
                                  if (payment['reference'] != null)
                                    Text('المرجع: ${payment['reference']}',
                                        textAlign: TextAlign.right),
                                  if (payment['commission'] != null)
                                    Text(
                                        'العمولة: ${_money(payment['commission'])} · تجريبية/غير محصلة',
                                        textAlign: TextAlign.right),
                                  if (status == 'pending_deposit')
                                    Wrap(
                                      alignment: WrapAlignment.end,
                                      spacing: 8,
                                      children: [
                                        TextButton(
                                            onPressed: () => _cancel(booking),
                                            child: const Text(
                                                'إلغاء وتحرير العربون')),
                                        FilledButton(
                                            onPressed: () => _verify(booking),
                                            child: const Text('أدخل رمز OTP')),
                                      ],
                                    ),
                                  if (status == 'confirmed')
                                    TextButton.icon(
                                      onPressed: () => _cancel(booking),
                                      icon: const Icon(Icons.cancel_outlined),
                                      label: const Text(
                                          'إلغاء واسترداد العربون التجريبي'),
                                    ),
                                ],
                              ),
                            ),
                          );
                        }),
                      ],
                    ),
                  ),
      );
}

class CustomerFavoritesScreen extends StatefulWidget {
  const CustomerFavoritesScreen({super.key});

  @override
  State<CustomerFavoritesScreen> createState() =>
      _CustomerFavoritesScreenState();
}

class _CustomerFavoritesScreenState extends State<CustomerFavoritesScreen> {
  final _api = CustomerApiService.instance;
  List<Map<String, dynamic>> _favorites = [];
  bool _loading = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _api.addListener(_onFavoritesChanged);
    _loadFavorites();
  }

  @override
  void dispose() {
    _api.removeListener(_onFavoritesChanged);
    super.dispose();
  }

  void _onFavoritesChanged() {
    if (!_loading) _loadFavorites();
  }

  Future<void> _loadFavorites() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final records = await _api.refreshFavorites();
      if (!mounted) return;
      setState(() {
        _favorites = records;
        _loading = false;
      });
    } on CustomerApiException catch (error) {
      if (!mounted) return;
      setState(() {
        _loading = false;
        _error = error.message;
      });
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: const Text('المفضلة')),
        body: _body(),
      );

  Widget _body() {
    if (_loading) return const Center(child: CircularProgressIndicator());
    if (_error != null) {
      return Center(
        child: Column(mainAxisSize: MainAxisSize.min, children: [
          Text(_error!, textAlign: TextAlign.center),
          TextButton(
              onPressed: _loadFavorites, child: const Text('إعادة المحاولة')),
        ]),
      );
    }
    if (_favorites.isEmpty) {
      return const _EmptyHint(text: 'لم تحفظ سيارات أو محطات في المفضلة بعد.');
    }
    return RefreshIndicator(
      onRefresh: _loadFavorites,
      child: ListView.builder(
        padding: const EdgeInsets.all(16),
        itemCount: _favorites.length,
        itemBuilder: (context, index) {
          final record = _favorites[index];
          return _FavoriteItem(
            record: record,
            onRemove: () async {
              final id = _customerInt(record['favorite_id']);
              if (id <= 0) return;
              try {
                await _api.removeFavorite(id);
                await _loadFavorites();
              } on CustomerApiException catch (error) {
                if (mounted) _message(context, error.message);
              }
            },
          );
        },
      ),
    );
  }
}

class _FavoriteItem extends StatelessWidget {
  const _FavoriteItem({required this.record, required this.onRemove});
  final Map<String, dynamic> record;
  final VoidCallback onRemove;

  @override
  Widget build(BuildContext context) {
    final car = _customerMap(record['car']);
    final station = _customerMap(record['station']);
    final isCar = car.isNotEmpty;
    final model = _customerMap(car['car_model'] ?? car['carModel']);
    final manufacturer = _customerMap(model['manufacturer']);
    final carTitle =
        '${manufacturer['manufacturer_name'] ?? ''} ${model['model_name'] ?? 'سيارة كهربائية'}'
            .trim();
    final title =
        isCar ? carTitle : (station['station_name'] ?? 'محطة شحن').toString();
    final subtitle = isCar
        ? 'سيارة • ${car['price'] ?? 'السعر غير متاح'}'
        : (station['address'] ?? 'الموقع غير محدد').toString();
    final targetId =
        _customerInt(isCar ? car['car_id'] : station['station_id']);
    return Padding(
        padding: const EdgeInsets.only(bottom: 10),
        child: AppCard(
            child: Row(children: [
          Icon(isCar ? Icons.directions_car_outlined : Icons.ev_station,
              color: AppColors.brand),
          const SizedBox(width: 10),
          Expanded(
              child: InkWell(
                  onTap: () {
                    if (targetId <= 0) return;
                    Navigator.push(
                      context,
                      MaterialPageRoute<void>(
                        builder: (_) => isCar
                            ? CustomerCarDetailScreen(
                                car: CustomerCatalogCar.fromApi(car))
                            : CustomerPlaceDetailScreen(
                                title: title,
                                kind: 'محطة شحن',
                                stationId: targetId,
                              ),
                      ),
                    );
                  },
                  child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Text(title,
                            textAlign: TextAlign.right,
                            style: AppTextStyles.bodyMedium),
                        Text(subtitle,
                            textAlign: TextAlign.right,
                            style: AppTextStyles.caption),
                      ]))),
          IconButton(
              tooltip: 'إزالة من المفضلة',
              onPressed: onRemove,
              icon: const Icon(Icons.favorite, color: AppColors.error))
        ])));
  }
}

class CustomerServiceDirectoryScreen extends StatefulWidget {
  const CustomerServiceDirectoryScreen({super.key, this.isGuest = false});
  final bool isGuest;
  @override
  State<CustomerServiceDirectoryScreen> createState() =>
      _CustomerServiceDirectoryScreenState();
}

class _CustomerServiceDirectoryScreenState
    extends State<CustomerServiceDirectoryScreen> {
  final _search = TextEditingController();
  final _location = TextEditingController();
  final _serviceType = TextEditingController();
  List<Map<String, dynamic>> _records = [];
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _search.dispose();
    _location.dispose();
    _serviceType.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final api = CustomerApiService.instance;
      final records = await api.serviceProviders(
        query: _search.text,
        location: _location.text,
        serviceType: _serviceType.text,
      );
      if (!mounted) return;
      setState(() {
        _records = records;
        _loading = false;
      });
    } on CustomerApiException catch (error) {
      if (mounted)
        setState(() {
          _loading = false;
          _error = error.message;
        });
    }
  }

  String _name(Map<String, dynamic> record) {
    final verified =
        _customerMap(record['verified_user'] ?? record['verifiedUser']);
    final user = _customerMap(verified['user']);
    return (user['name'] ?? 'مزود خدمة').toString();
  }

  String _service(Map<String, dynamic> record) {
    final subtype = (record['provider_subtype'] ?? '').toString().trim();
    return subtype.isNotEmpty
        ? subtype
        : (record['service_type'] ?? '').toString().trim();
  }

  String _locationText(Map<String, dynamic> record) {
    final facilities = record['facilities'];
    if (facilities is List && facilities.isNotEmpty) {
      final facility = _customerMap(facilities.first);
      return (facility['facility_address'] ??
              facility['facility_location'] ??
              '')
          .toString();
    }
    return 'الموقع غير متاح';
  }

  String _categoryLabel(String type) {
    final value = type.toLowerCase().trim();
    if (value.contains('workshop') ||
        value.contains('workshop_owner') ||
        value.contains('maintenance') ||
        value.contains('ورشة')) {
      return 'ورشة صيانة';
    }
    if (value.contains('spare') ||
        value.contains('parts') ||
        value.contains('قطع')) {
      return 'قطع غيار';
    }
    return type.isEmpty ? 'مزود خدمة' : type;
  }

  String _ratingText(Map<String, dynamic> record) {
    final count = _customerInt(record['ratings_count']);
    final average = double.tryParse('${record['rating_average'] ?? ''}');
    if (count == 0 || average == null) return 'لا توجد تقييمات';
    return '★ ${average.toStringAsFixed(1)} ($count)';
  }

  Widget _providerImage(Map<String, dynamic> record) {
    final facilities = record['facilities'];
    final first = facilities is List && facilities.isNotEmpty
        ? _customerMap(facilities.first)
        : const <String, dynamic>{};
    final url = (first['image_url'] ?? '').toString().trim();
    if (url.isNotEmpty) {
      return ClipRRect(
        borderRadius: BorderRadius.circular(10),
        child: Image.network(url,
            width: 66,
            height: 66,
            fit: BoxFit.cover,
            errorBuilder: (_, __, ___) => _providerImageFallback()),
      );
    }
    return _providerImageFallback();
  }

  Widget _providerImageFallback() => Container(
        width: 66,
        height: 66,
        decoration: BoxDecoration(
          color: AppColors.mint,
          borderRadius: BorderRadius.circular(10),
        ),
        child: const Icon(Icons.storefront_outlined, color: AppColors.brand),
      );

  @override
  Widget build(BuildContext context) {
    return Scaffold(
        appBar: AppBar(
            automaticallyImplyLeading: false,
            title: const Text('مزودو الخدمات'),
            actions: [
              OwnerBackAction(onPressed: () => Navigator.pop(context))
            ]),
        body: Column(children: [
          Padding(
              padding: const EdgeInsets.all(16),
              child: Column(children: [
                TextField(
                    controller: _search,
                    textInputAction: TextInputAction.search,
                    onSubmitted: (_) => _load(),
                    decoration: InputDecoration(
                        hintText: 'ابحث عن مزود خدمة',
                        prefixIcon: const Icon(Icons.search),
                        border: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(12)),
                        suffixIcon: IconButton(
                            onPressed: _load, icon: const Icon(Icons.search)))),
                const SizedBox(height: 10),
                const SizedBox(height: 8),
                TextField(
                  controller: _location,
                  textInputAction: TextInputAction.search,
                  onSubmitted: (_) => _load(),
                  decoration: const InputDecoration(
                      labelText: 'المدينة أو الموقع',
                      prefixIcon: Icon(Icons.location_on_outlined)),
                ),
                const SizedBox(height: 8),
                TextField(
                  controller: _serviceType,
                  textInputAction: TextInputAction.search,
                  onSubmitted: (_) => _load(),
                  decoration: const InputDecoration(
                      labelText: 'نوع الخدمة',
                      prefixIcon: Icon(Icons.build_outlined)),
                ),
                const SizedBox(height: 8),
                Align(
                  alignment: AlignmentDirectional.centerEnd,
                  child: TextButton.icon(
                    onPressed: _load,
                    icon: const Icon(Icons.search),
                    label: const Text('تطبيق البحث والفلترة'),
                  ),
                ),
              ])),
          Expanded(
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : _error != null
                    ? Center(child: Text(_error!, textAlign: TextAlign.center))
                    : _records.isEmpty
                        ? const _EmptyHint(text: 'لا يوجد مزودو خدمات مطابقون.')
                        : RefreshIndicator(
                            onRefresh: _load,
                            child: ListView.builder(
                              padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
                              itemCount: _records.length,
                              itemBuilder: (context, index) {
                                final record = _records[index];
                                final name = _name(record);
                                final serviceType = _service(record);
                                final id = _customerInt(record['user_id']);
                                final detailRoute = id > 0
                                    ? () => Navigator.push(
                                          context,
                                          MaterialPageRoute<void>(
                                            builder: (_) =>
                                                CustomerPlaceDetailScreen(
                                              title: name,
                                              kind: _categoryLabel(serviceType),
                                              providerId: id,
                                              isGuest: widget.isGuest,
                                            ),
                                          ),
                                        )
                                    : null;
                                return Padding(
                                  padding: const EdgeInsets.only(bottom: 10),
                                  child: AppCard(
                                    child: Row(
                                      children: [
                                        _providerImage(record),
                                        const SizedBox(width: 12),
                                        Expanded(
                                          child: Column(
                                            crossAxisAlignment:
                                                CrossAxisAlignment.stretch,
                                            children: [
                                              Text(name,
                                                  textAlign: TextAlign.right,
                                                  style:
                                                      AppTextStyles.bodyMedium),
                                              Text(_categoryLabel(serviceType),
                                                  textAlign: TextAlign.right,
                                                  style: AppTextStyles.caption),
                                              Text(_locationText(record),
                                                  textAlign: TextAlign.right,
                                                  maxLines: 2,
                                                  overflow:
                                                      TextOverflow.ellipsis),
                                              Text(_ratingText(record),
                                                  textAlign: TextAlign.right,
                                                  style: AppTextStyles.caption),
                                            ],
                                          ),
                                        ),
                                        TextButton(
                                          onPressed: detailRoute,
                                          child: const Text('التفاصيل'),
                                        ),
                                      ],
                                    ),
                                  ),
                                );
                              },
                            ),
                          ),
          ),
        ]));
  }
}

class CustomerReviewsScreen extends StatefulWidget {
  const CustomerReviewsScreen({super.key});

  @override
  State<CustomerReviewsScreen> createState() => _CustomerReviewsScreenState();
}

class _CustomerReviewsScreenState extends State<CustomerReviewsScreen> {
  List<Map<String, dynamic>> _ratings = [];
  bool _loading = true;
  String? _error;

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
      final response = await CustomerApiService.instance.ratings();
      final data = response['data'];
      final rows = data is Map ? data['data'] : data;
      if (!mounted) return;
      setState(() {
        _ratings = rows is List
            ? rows.whereType<Map>().map(Map<String, dynamic>.from).toList()
            : <Map<String, dynamic>>[];
        _loading = false;
      });
    } on CustomerApiException catch (error) {
      if (mounted)
        setState(() {
          _loading = false;
          _error = error.message;
        });
    }
  }

  Future<void> _ratePlatform() async {
    await _openReviewForm(context, 'المنصة', targetType: 'platform');
    if (mounted) _load();
  }

  Future<void> _editRating(Map<String, dynamic> rating) async {
    final targetType = (rating['rating_type'] ?? 'platform').toString();
    final targetId = switch (targetType) {
      'station' => _customerInt(rating['station_id']),
      'car' => _customerInt(rating['car_id']),
      'service_provider' => _customerInt(rating['service_provider_id']),
      _ => 0,
    };
    await _openReviewForm(
      context,
      _ratingTarget(rating),
      targetType: targetType,
      targetId: targetId > 0 ? targetId : null,
      ratingId: _customerInt(rating['rating_id']),
      initialStars: _customerInt(rating['number_of_stars']),
      initialComment: (rating['comment'] ?? '').toString(),
    );
    if (mounted) _load();
  }

  String _ratingTarget(Map<String, dynamic> rating) {
    final station = _customerMap(rating['station']);
    final provider =
        _customerMap(rating['service_provider'] ?? rating['serviceProvider']);
    final user = _customerMap(_customerMap(
        provider['verified_user'] ?? provider['verifiedUser'])['user']);
    final car = _customerMap(rating['car']);
    final model = _customerMap(car['car_model'] ?? car['carModel']);
    return switch (rating['rating_type']) {
      'station' => (station['station_name'] ?? 'محطة شحن').toString(),
      'service_provider' => (user['name'] ?? 'مزود خدمة').toString(),
      'car' => (model['model_name'] ?? 'سيارة').toString(),
      _ => 'المنصة',
    };
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(
            automaticallyImplyLeading: false,
            title: const Text('تقييماتي ومراجعاتي'),
            actions: [
              OwnerBackAction(onPressed: () => Navigator.pop(context))
            ]),
        bottomNavigationBar: SafeArea(
            top: false, child: PlatformRatingAction(onPressed: _ratePlatform)),
        body: _loading
            ? const Center(child: CircularProgressIndicator())
            : _error != null
                ? Center(child: Text(_error!, textAlign: TextAlign.center))
                : _ratings.isEmpty
                    ? const _EmptyHint(text: 'لم ترسل تقييماً بعد.')
                    : RefreshIndicator(
                        onRefresh: _load,
                        child: ListView(
                            padding: const EdgeInsets.all(16),
                            children: [
                              for (final rating in _ratings)
                                Padding(
                                  padding: const EdgeInsets.only(bottom: 10),
                                  child: ReviewEntryCard(
                                    title: _ratingTarget(rating),
                                    stars:
                                        '${rating['number_of_stars'] ?? '—'}',
                                    comment:
                                        (rating['comment'] ?? '').toString(),
                                    onEdit: () => _editRating(rating),
                                  ),
                                ),
                            ]),
                      ),
      );
}

Future<void> _openReviewForm(BuildContext context, String target,
    {required String targetType,
    int? targetId,
    int? ratingId,
    int initialStars = 5,
    String initialComment = ''}) async {
  await showDialog<void>(
      context: context,
      builder: (_) => _ReviewFormDialog(
          target: target,
          targetType: targetType,
          targetId: targetId,
          ratingId: ratingId,
          initialStars: initialStars,
          initialComment: initialComment));
}

class _ReviewFormDialog extends StatefulWidget {
  const _ReviewFormDialog(
      {required this.target,
      required this.targetType,
      this.targetId,
      this.ratingId,
      this.initialStars = 5,
      this.initialComment = ''});
  final String target;
  final String targetType;
  final int? targetId, ratingId;
  final int initialStars;
  final String initialComment;

  @override
  State<_ReviewFormDialog> createState() => _ReviewFormDialogState();
}

class _ReviewFormDialogState extends State<_ReviewFormDialog> {
  final _comment = TextEditingController();
  int _score = 5;
  bool _submitting = false;

  @override
  void initState() {
    super.initState();
    _score = widget.initialStars.clamp(1, 5);
    _comment.text = widget.initialComment;
  }

  @override
  void dispose() {
    _comment.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    final comment = _comment.text.trim();
    if (comment.isEmpty || _submitting) return;
    setState(() => _submitting = true);
    try {
      final api = CustomerApiService.instance;
      final response = widget.ratingId == null
          ? await api.submitRating(
              targetType: widget.targetType,
              targetId: widget.targetId,
              stars: _score,
              comment: comment,
            )
          : await api.updateRating(
              ratingId: widget.ratingId!, stars: _score, comment: comment);
      if (!mounted) return;
      Navigator.of(context).pop();
      _message(
          context, (response['message'] ?? 'تم إرسال التقييم.').toString());
    } on CustomerApiException catch (error) {
      if (mounted) _message(context, error.message);
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) => AlertDialog(
        title: const Text('أضف تقييماً'),
        content: Column(mainAxisSize: MainAxisSize.min, children: [
          Text(widget.target, textAlign: TextAlign.right),
          DropdownButton<int>(
              value: _score,
              items: [
                for (var i = 5; i >= 1; i--)
                  DropdownMenuItem(
                      value: i,
                      child: Directionality(
                          textDirection: TextDirection.ltr,
                          child: Text('$i ★')))
              ],
              onChanged: _submitting
                  ? null
                  : (value) => setState(() => _score = value ?? _score)),
          TextField(
              controller: _comment,
              maxLines: 3,
              decoration: const InputDecoration(hintText: 'اكتب تعليقك'))
        ]),
        actions: [
          TextButton(
              onPressed: _submitting ? null : () => Navigator.of(context).pop(),
              child: const Text('إلغاء')),
          FilledButton(
              onPressed: _submitting ? null : _submit,
              child: Text(_submitting
                  ? 'جارٍ الحفظ…'
                  : widget.ratingId == null
                      ? 'إرسال'
                      : 'حفظ التعديل'))
        ],
      );
}

class CustomerSettingsScreen extends StatefulWidget {
  const CustomerSettingsScreen({super.key});
  @override
  State<CustomerSettingsScreen> createState() => _CustomerSettingsScreenState();
}

class _CustomerSettingsScreenState extends State<CustomerSettingsScreen> {
  final store = CustomerLocalStore.instance;
  Future<void> _notify(bool value, bool offers) async {
    await store.saveNotifications(enabled: value, offers: offers);
    if (mounted) setState(() {});
  }

  @override
  Widget build(BuildContext context) => Scaffold(
      appBar: AppBar(
          automaticallyImplyLeading: false,
          title: const Text('إعدادات الحساب'),
          actions: [OwnerBackAction(onPressed: () => Navigator.pop(context))]),
      body: ListView(padding: const EdgeInsets.all(16), children: [
        AppCard(
            child: ListTile(
          leading: const Icon(Icons.manage_accounts_outlined,
              color: AppColors.brand),
          title: const Text('تعديل الحساب', textAlign: TextAlign.right),
          trailing: const Icon(Icons.chevron_left),
          onTap: () => Navigator.push(
              context,
              MaterialPageRoute<void>(
                  builder: (_) => const CustomerEditAccountScreen())),
        )),
        const SizedBox(height: 16),
        const _SectionHeading(title: 'الإشعارات'),
        AppCard(
            child: Column(children: [
          SwitchListTile(
              title: const Text('الإشعارات', textAlign: TextAlign.right),
              subtitle: const Text('تنبيهات الطلبات والمحادثات',
                  textAlign: TextAlign.right),
              value: store.notificationsEnabled,
              activeTrackColor: AppColors.brand,
              onChanged: (v) => _notify(v, store.offersEnabled)),
          const Divider(height: 1),
          SwitchListTile(
              title:
                  const Text('العروض والتحديثات', textAlign: TextAlign.right),
              subtitle: const Text('استقبل آخر العروض والأخبار',
                  textAlign: TextAlign.right),
              value: store.offersEnabled,
              activeTrackColor: AppColors.brand,
              onChanged: (v) => _notify(store.notificationsEnabled, v))
        ])),
        const SizedBox(height: 16),
        const _SectionHeading(title: 'اللغة'),
        AppCard(
            child: ListTile(
                title: const Text('لغة التطبيق', textAlign: TextAlign.right),
                subtitle: Text(store.language, textAlign: TextAlign.right),
                trailing: const Icon(Icons.language),
                onTap: () async {
                  final lang = await showModalBottomSheet<String>(
                      context: context,
                      builder: (_) => SafeArea(
                              child: Column(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                ListTile(
                                    title: const Text('العربية'),
                                    onTap: () =>
                                        Navigator.pop(context, 'العربية')),
                                ListTile(
                                    title: const Text('English'),
                                    onTap: () =>
                                        Navigator.pop(context, 'English'))
                              ])));
                  if (lang != null) {
                    await store.saveLanguage(lang);
                    setState(() {});
                  }
                })),
        const SizedBox(height: 16),
        const _SectionHeading(title: 'الأمان والدعم'),
        AppCard(
            child: Column(children: [
          ListTile(
              title:
                  const Text('تغيير كلمة المرور', textAlign: TextAlign.right),
              trailing: const Icon(Icons.chevron_right),
              onTap: () => Navigator.push(
                  context,
                  MaterialPageRoute<void>(
                      builder: (_) => const CustomerChangePasswordScreen()))),
          const Divider(height: 1),
          ListTile(
              title: const Text('الخصوصية والدعم', textAlign: TextAlign.right),
              trailing: const Icon(Icons.chevron_right),
              onTap: () => Navigator.push(
                  context,
                  MaterialPageRoute<void>(
                      builder: (_) => const CustomerSupportScreen())))
        ]))
      ]));
}

class CustomerChangePasswordScreen extends StatefulWidget {
  const CustomerChangePasswordScreen({super.key});
  @override
  State<CustomerChangePasswordScreen> createState() =>
      _CustomerChangePasswordScreenState();
}

class _CustomerChangePasswordScreenState
    extends State<CustomerChangePasswordScreen> {
  final current = TextEditingController();
  final a = TextEditingController();
  final b = TextEditingController();
  String? _error;
  bool _saving = false;
  @override
  void dispose() {
    current.dispose();
    a.dispose();
    b.dispose();
    super.dispose();
  }

  Future<void> _changePassword() async {
    if (_saving) return;
    if (current.text.isEmpty || a.text.length < 8 || a.text != b.text) {
      setState(() => _error =
          'أدخل كلمة المرور الحالية، واجعل الجديدة 8 أحرف على الأقل مع تأكيد مطابق.');
      return;
    }
    setState(() {
      _saving = true;
      _error = null;
    });
    try {
      await CustomerApiService.instance.changePassword(
        currentPassword: current.text,
        password: a.text,
        passwordConfirmation: b.text,
      );
      if (!mounted) return;
      Navigator.pop(context);
      _message(context, 'تم تحديث كلمة المرور.');
    } on CustomerApiException catch (error) {
      if (mounted) {
        setState(() {
          _saving = false;
          _error = error.message;
        });
      }
    } catch (_) {
      if (mounted) {
        setState(() {
          _saving = false;
          _error = 'تعذر تحديث كلمة المرور حالياً.';
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
      resizeToAvoidBottomInset: true,
      appBar: AppBar(
          automaticallyImplyLeading: false,
          title: const Text('تغيير كلمة المرور'),
          actions: [OwnerBackAction(onPressed: () => Navigator.pop(context))]),
      body: SingleChildScrollView(
          padding: const EdgeInsets.all(18),
          child: Column(children: [
            OwnerPasswordField(
                label: 'كلمة المرور الحالية', controller: current),
            const SizedBox(height: 12),
            OwnerPasswordField(label: 'كلمة المرور الجديدة', controller: a),
            const SizedBox(height: 12),
            OwnerPasswordField(label: 'تأكيد كلمة المرور', controller: b),
            if (_error != null)
              Padding(
                  padding: const EdgeInsets.only(top: 10),
                  child: Text(_error!,
                      textAlign: TextAlign.right,
                      style: const TextStyle(color: AppColors.error)))
          ])),
      bottomNavigationBar: OwnerStickyAction(
          keyboardAware: true,
          child: AppButton(
              label: _saving ? 'جارٍ الحفظ…' : 'حفظ',
              onPressed: _saving ? null : _changePassword)));
}

class CustomerSupportScreen extends StatelessWidget {
  const CustomerSupportScreen({super.key});
  @override
  Widget build(BuildContext context) => Scaffold(
      appBar: AppBar(
          automaticallyImplyLeading: false,
          title: const Text('الدعم والخصوصية'),
          actions: [OwnerBackAction(onPressed: () => Navigator.pop(context))]),
      body: ListView(padding: const EdgeInsets.all(16), children: [
        const AppCard(
            child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
              Text('كيف يمكننا مساعدتك؟',
                  textAlign: TextAlign.right, style: AppTextStyles.heading),
              SizedBox(height: 8),
              Text('يسعد فريق EV Yemen بمساعدتك في أي استفسار.',
                  textAlign: TextAlign.right, style: AppTextStyles.body)
            ])),
        const SizedBox(height: 14),
        AppCard(
            child: ListTile(
                leading:
                    const Icon(Icons.phone_outlined, color: AppColors.brand),
                title: const Text('اتصل بالدعم'),
                subtitle: const Directionality(
                    textDirection: TextDirection.ltr,
                    child: Text('+967 1 234 567')),
                onTap: () =>
                    _message(context, 'سيتم فتح قناة التواصل قريباً.'))),
        const SizedBox(height: 10),
        const AppCard(
            child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
              Text('سياسة الخصوصية',
                  textAlign: TextAlign.right, style: AppTextStyles.heading),
              SizedBox(height: 8),
              Text(
                  'نحافظ على بياناتك ونستخدمها لتقديم خدمات EV Yemen وتحسين تجربتك.',
                  textAlign: TextAlign.right,
                  style: AppTextStyles.body)
            ]))
      ]));
}

class _EmptyHint extends StatelessWidget {
  const _EmptyHint({required this.text});
  final String text;
  @override
  Widget build(BuildContext context) => Center(
      child: Padding(
          padding: const EdgeInsets.all(28),
          child: Column(mainAxisSize: MainAxisSize.min, children: [
            const Icon(Icons.inbox_outlined,
                size: 42, color: AppColors.disabled),
            const SizedBox(height: 8),
            Text(text, textAlign: TextAlign.center, style: AppTextStyles.body)
          ])));
}

class _RetryState extends StatelessWidget {
  const _RetryState({required this.message, required this.onRetry});
  final String message;
  final VoidCallback onRetry;
  @override
  Widget build(BuildContext context) => Center(
          child: Column(mainAxisSize: MainAxisSize.min, children: [
        Text(message, style: AppTextStyles.body),
        TextButton.icon(
            onPressed: onRetry,
            icon: const Icon(Icons.refresh),
            label: const Text('إعادة المحاولة'))
      ]));
}

void _message(BuildContext context, String message) =>
    ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(message, textAlign: TextAlign.right)));
