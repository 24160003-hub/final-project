import 'package:flutter/material.dart';

import '../../core/api/api_client.dart';
import '../../core/services/active_role_session.dart';
import '../../core/services/auth_validators.dart';
import '../../core/services/business_approval_store.dart';
import '../../core/theme/app_colors.dart';
import '../../core/theme/app_text_styles.dart';
import '../../core/widgets/app_shared_components.dart';
import '../../core/widgets/business_approval_screen.dart';
import '../service_provider/auth/provider_signup_screen.dart';
import '../service_provider/provider_local_store.dart';
import '../../core/services/provider_auth_service.dart';
import '../service_provider/provider_app.dart';
import '../station_owner/screens/auth/login_screen.dart';
import '../station_owner/widgets/owner_widgets.dart'
    show
        CustomLabeledTextField,
        OwnerBackAction,
        OwnerPasswordField,
        OwnerStickyAction;
import '../customer/customer_screens.dart';
import '../car_dealer/dealer_app.dart';
import '../car_dealer/dealer_auth_service.dart';
import '../car_dealer/dealer_signup_screen.dart';

enum AccountType { customer, carDealer, serviceProvider, stationOwner }

extension AccountTypeLabels on AccountType {
  String get label => switch (this) {
        AccountType.customer => 'عميل',
        AccountType.carDealer => 'وكيل سيارات',
        AccountType.serviceProvider => 'مزود خدمة',
        AccountType.stationOwner => 'صاحب محطة',
      };

  IconData get icon => switch (this) {
        AccountType.customer => Icons.person_outline,
        AccountType.carDealer => Icons.directions_car,
        AccountType.serviceProvider => Icons.build,
        AccountType.stationOwner => Icons.ev_station,
      };
}

class AccountTypeSelectionScreen extends StatefulWidget {
  const AccountTypeSelectionScreen({super.key});

  @override
  State<AccountTypeSelectionScreen> createState() =>
      _AccountTypeSelectionScreenState();
}

class _AccountTypeSelectionScreenState
    extends State<AccountTypeSelectionScreen> {
  AccountType selected = AccountType.customer;

  Future<void> _continue() async {
    final activeRole = switch (selected) {
      AccountType.customer => ActiveUserRole.customer,
      AccountType.carDealer => ActiveUserRole.carDealer,
      AccountType.serviceProvider => ActiveUserRole.serviceProvider,
      AccountType.stationOwner => ActiveUserRole.stationOwner,
    };
    await ActiveRoleSessionStore.instance.save(activeRole);
    if (!mounted) return;

    Navigator.of(context).push(MaterialPageRoute<void>(
      builder: (_) => selected == AccountType.stationOwner
          ? const LoginScreen()
          : selected == AccountType.customer
              ? const CustomerWelcomeScreen()
              : AccountLoginScreen(
                  accountType: selected,
                ),
    ));
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        backgroundColor: AppColors.white,
        appBar: AppBar(
          centerTitle: true,
          title: const Text('إنشاء حساب'),
        ),
        body: SafeArea(
          child: Column(
            children: [
              Expanded(
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(21, 16, 21, 20),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      const Text('اختر نوع الحساب المناسب',
                          textAlign: TextAlign.right,
                          style: AppTextStyles.body),
                      const SizedBox(height: 10),
                      GridView.count(
                        shrinkWrap: true,
                        crossAxisCount: 2,
                        mainAxisSpacing: 26,
                        crossAxisSpacing: 12,
                        childAspectRatio: 1.62,
                        physics: const NeverScrollableScrollPhysics(),
                        children: [
                          for (final type in AccountType.values)
                            _AccountTypeCard(
                              type: type,
                              selected: type == selected,
                              onTap: () => setState(() => selected = type),
                            ),
                        ],
                      ),
                      const SizedBox(height: 44),
                      SizedBox(
                        height: 46,
                        child: FilledButton(
                          onPressed: _continue,
                          style: FilledButton.styleFrom(
                            backgroundColor: AppColors.brand,
                            foregroundColor: AppColors.white,
                            shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(11)),
                            textStyle: AppTextStyles.button,
                          ),
                          child: const Text('متابعة'),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
        ),
      );
}

class _AccountTypeCard extends StatelessWidget {
  const _AccountTypeCard({
    required this.type,
    required this.selected,
    required this.onTap,
  });

  final AccountType type;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => AnimatedContainer(
        duration: const Duration(milliseconds: 190),
        curve: Curves.easeOut,
        decoration: BoxDecoration(
          color: selected ? AppColors.brand : AppColors.white,
          border: Border.all(
              color: selected ? AppColors.brand : const Color(0xFFD2DDD3),
              width: selected ? 1 : 2),
          borderRadius: BorderRadius.circular(24),
        ),
        child: Material(
          color: Colors.transparent,
          child: InkWell(
            onTap: onTap,
            borderRadius: BorderRadius.circular(24),
            child: Stack(
              children: [
                if (selected)
                  const Positioned(
                    top: 7,
                    left: 7,
                    child: CircleAvatar(
                      radius: 10,
                      backgroundColor: AppColors.white,
                      child: Icon(Icons.check_rounded,
                          size: 15, color: AppColors.brand),
                    ),
                  ),
                Center(
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(type.icon,
                          size: 25,
                          color: selected
                              ? AppColors.white
                              : const Color(0xFF7D877E)),
                      const SizedBox(height: 5),
                      Text(type.label,
                          textAlign: TextAlign.center,
                          style: AppTextStyles.body.copyWith(
                            color: selected
                                ? AppColors.white
                                : const Color(0xFF7D877E),
                            fontWeight:
                                selected ? FontWeight.w600 : FontWeight.w400,
                            fontVariations: selected
                                ? const [FontVariation('wght', 600)]
                                : null,
                          )),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
      );
}

class _SubtypeTile extends StatelessWidget {
  const _SubtypeTile(
      {required this.label, required this.icon, required this.onTap});
  final String label;
  final IconData icon;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => OutlinedButton.icon(
        onPressed: onTap,
        icon: Icon(icon),
        label: Text(label),
        style: OutlinedButton.styleFrom(
          foregroundColor: AppColors.brand,
          minimumSize: const Size.fromHeight(50),
          alignment: Alignment.centerRight,
          side: const BorderSide(color: AppColors.border),
          shape:
              RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        ),
      );
}

class AccountLoginScreen extends StatefulWidget {
  const AccountLoginScreen(
      {super.key, required this.accountType, this.providerSubtype});
  final AccountType accountType;
  final String? providerSubtype;

  @override
  State<AccountLoginScreen> createState() => _AccountLoginScreenState();
}

class _AccountLoginScreenState extends State<AccountLoginScreen> {
  final _identifier = TextEditingController();
  final _password = TextEditingController();
  bool _submitted = false;
  bool _busy = false;
  bool _invalidCredentials = false;
  bool _needsEmailVerification = false;
  bool _resendBusy = false;
  String? _loginError;

  bool get _isProviderLogin =>
      widget.accountType == AccountType.serviceProvider;
  bool get _isCarDealerLogin => widget.accountType == AccountType.carDealer;

  bool get _identifierIsValid => _isCarDealerLogin
      ? isValidEmail(_identifier.text)
      : _isProviderLogin
          ? isValidYemenPhone(_identifier.text) ||
              isValidEmail(_identifier.text)
          : isValidYemenPhone(_identifier.text);

  @override
  void dispose() {
    _identifier.dispose();
    _password.dispose();
    super.dispose();
  }

  Future<void> _resendDealerVerification() async {
    if (!_isCarDealerLogin || !_identifierIsValid || _resendBusy) return;
    setState(() => _resendBusy = true);
    try {
      await DealerAuthService.instance.resendVerification(_identifier.text);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text(
            'إذا كان البريد مرتبطًا بحساب وكيل غير مؤكد، فسيصلك رابط جديد.',
          ),
        ),
      );
    } on ApiException catch (error) {
      if (!mounted) return;
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(error.message)));
    } catch (_) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('تعذر الاتصال بالخادم. حاول مجددًا.')),
      );
    } finally {
      if (mounted) setState(() => _resendBusy = false);
    }
  }

  Future<void> _login() async {
    setState(() {
      _submitted = true;
      _invalidCredentials = false;
      _loginError = null;
      _needsEmailVerification = false;
    });
    if (!_identifierIsValid || !isValidPassword(_password.text)) return;

    setState(() => _busy = true);
    var authenticated = false;
    var subtype = widget.providerSubtype ?? 'مزود خدمة';
    if (_isProviderLogin) {
      try {
        final providerUser = await ProviderAuthService.instance.login(
          identifier: _identifier.text,
          password: _password.text,
        );
        subtype = switch (providerUser['provider_subtype']) {
          'workshop_owner' => 'صاحب ورشة',
          'spare_parts_provider' => 'صاحب قطع غيار',
          _ => 'مزود خدمة',
        };
        await ProviderLocalStore.instance.load(subtype);
        authenticated = true;
      } on ApiException catch (error) {
        _loginError = error.message;
      } catch (_) {
        _loginError = 'تعذر إكمال تسجيل الدخول. حاول مجدداً.';
      }
    } else if (_isCarDealerLogin) {
      try {
        await DealerAuthService.instance.login(
          identifier: _identifier.text,
          password: _password.text,
        );
        authenticated = true;
      } on ApiException catch (error) {
        _loginError = error.message;
        _needsEmailVerification = error.code == 'dealer_email_not_verified';
      } catch (_) {
        _loginError = 'تعذر إكمال تسجيل الدخول. تحقق من الاتصال وحاول مجدداً.';
      }
    }

    if (!mounted) return;
    setState(() => _busy = false);
    if (!authenticated) {
      setState(() => _invalidCredentials = _loginError == null);
      return;
    }

    final role = widget.accountType == AccountType.carDealer
        ? ActiveUserRole.carDealer
        : switch (subtype) {
            'صاحب ورشة' => ActiveUserRole.workshopOwner,
            'صاحب قطع غيار' => ActiveUserRole.sparePartsProvider,
            _ => ActiveUserRole.serviceProvider,
          };
    final approvalKey = widget.accountType == AccountType.carDealer
        ? 'car_dealer'
        : 'parts_provider';
    if (!_isProviderLogin && !_isCarDealerLogin) {
      final approval =
          await BusinessApprovalStore.instance.statusFor(approvalKey);
      if (!mounted) return;
      if (approval != BusinessApprovalStatus.approved) {
        Navigator.of(context).push(
          MaterialPageRoute<void>(
            builder: (_) => BusinessApprovalScreen(
              businessKey: approvalKey,
              businessTitle: 'وكيل السيارات',
            ),
          ),
        );
        return;
      }
    }

    await ActiveRoleSessionStore.instance.save(role, authenticated: true);
    if (!mounted) return;
    Navigator.of(context).pushAndRemoveUntil(
      MaterialPageRoute<void>(
        builder: (_) => widget.accountType == AccountType.carDealer
            ? const DealerApp()
            : ProviderApp(subtype: subtype),
      ),
      (_) => false,
    );
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        resizeToAvoidBottomInset: true,
        appBar: AppBar(
          automaticallyImplyLeading: false,
          centerTitle: true,
          title: const Text('تسجيل الدخول'),
          actions: [OwnerBackAction(onPressed: () => Navigator.pop(context))],
        ),
        body: SingleChildScrollView(
          padding: const EdgeInsets.fromLTRB(24, 24, 24, 24),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text('مرحباً بعودتك',
                  textAlign: TextAlign.right, style: AppTextStyles.h1),
              Text(
                _isCarDealerLogin
                    ? 'أدخل البريد الإلكتروني وكلمة مرور حساب وكيل السيارات.'
                    : 'أدخل بيانات حساب ${widget.providerSubtype ?? 'مزود الخدمة'} للمتابعة.',
                textAlign: TextAlign.right,
                style: AppTextStyles.body,
              ),
              const SizedBox(height: 22),
              Directionality(
                textDirection: TextDirection.ltr,
                child: CustomLabeledTextField(
                  label: _isCarDealerLogin
                      ? 'البريد الإلكتروني'
                      : _isProviderLogin
                          ? 'البريد الإلكتروني أو الهاتف'
                          : 'رقم الهاتف',
                  hint: _isCarDealerLogin
                      ? 'name@example.com'
                      : _isProviderLogin
                          ? 'name@example.com أو +967 7XX XXX XXX'
                          : '+967 7XX XXX XXX',
                  helperText: _submitted && !_identifierIsValid
                      ? _isCarDealerLogin
                          ? 'أدخل بريدًا إلكترونيًا صالحًا.'
                          : 'أدخل بريدًا إلكترونيًا أو رقم هاتف يمنيًا صالحًا.'
                      : 'أدخل بيانات الحساب المرتبط بالخادم.',
                  controller: _identifier,
                  onChanged: (_) => setState(() {
                    _invalidCredentials = false;
                    _loginError = null;
                    _needsEmailVerification = false;
                  }),
                  errorText: _submitted && !_identifierIsValid
                      ? _isCarDealerLogin
                          ? 'أدخل بريدًا إلكترونيًا صالحًا.'
                          : 'بيانات التعريف غير صالحة'
                      : _invalidCredentials
                          ? 'لا يوجد حساب مسجل بهذه البيانات.'
                          : null,
                  keyboardType: _isProviderLogin || _isCarDealerLogin
                      ? TextInputType.emailAddress
                      : TextInputType.phone,
                ),
              ),
              const SizedBox(height: 14),
              OwnerPasswordField(
                label: 'كلمة المرور',
                hint: 'أدخل كلمة المرور',
                helperText: _submitted && !isValidPassword(_password.text)
                    ? 'يجب أن تتكون كلمة المرور من 8 أحرف على الأقل.'
                    : 'استخدم كلمة مرور حسابك.',
                controller: _password,
                onChanged: (_) => setState(() {
                  _invalidCredentials = false;
                  _loginError = null;
                }),
                errorText: _submitted && !isValidPassword(_password.text)
                    ? 'كلمة المرور غير صالحة'
                    : _invalidCredentials
                        ? 'لا يوجد حساب مسجل بهذه البيانات.'
                        : null,
              ),
              if (_loginError != null) ...[
                const SizedBox(height: 8),
                Text(
                  _loginError!,
                  textAlign: TextAlign.right,
                  style: TextStyle(
                    color: Theme.of(context).colorScheme.error,
                  ),
                ),
              ],
              if (_isCarDealerLogin && _needsEmailVerification)
                TextButton(
                  onPressed: _resendBusy ? null : _resendDealerVerification,
                  child: Text(
                    _resendBusy
                        ? 'جارٍ طلب إعادة الإرسال...'
                        : 'إعادة إرسال رابط التأكيد',
                  ),
                ),
              const SizedBox(height: 16),
              if (widget.accountType == AccountType.serviceProvider ||
                  widget.accountType == AccountType.carDealer)
                TextButton(
                  onPressed: () => Navigator.of(context).push(
                    MaterialPageRoute<void>(
                      builder: (_) => widget.accountType ==
                              AccountType.carDealer
                          ? const DealerSignupScreen()
                          : ProviderSignupScreen(
                              subtype: widget.providerSubtype ?? 'مزود خدمة'),
                    ),
                  ),
                  child: const Text('ليس لديك حساب؟ إنشاء حساب جديد'),
                ),
            ],
          ),
        ),
        bottomNavigationBar: OwnerStickyAction(
          keyboardAware: true,
          child: AppButton(
            label: _busy ? 'جارٍ التحقق...' : 'تسجيل الدخول',
            onPressed: _busy ? null : _login,
          ),
        ),
      );
}
