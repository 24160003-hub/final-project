import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';
import 'dart:convert';

import '../config/api_config.dart';

class CurrencyDisplay extends ChangeNotifier {
  CurrencyDisplay._();
  static final CurrencyDisplay instance = CurrencyDisplay._();
  static const _key = 'ev_yemen.display_currency.v1';
  String _code = 'USD';
  double? _usdToYer;
  double? _sarToYer;
  Future<void>? _loading;
  bool _preferencesLoaded = false;
  String _preferredCode = 'USD';
  String get code => _code;
  bool get ratesAvailable => _usdToYer != null && _sarToYer != null;

  Future<void> load() => _loading ??= _refresh().whenComplete(() => _loading = null);

  Future<void> _refresh() async {
    if (!_preferencesLoaded) {
      final prefs = await SharedPreferences.getInstance();
      final saved = prefs.getString(_key);
      if (const ['USD', 'SAR', 'YER'].contains(saved)) _preferredCode = saved!;
      _preferencesLoaded = true;
    }
    try {
      final response = await http.get(
        Uri.parse('${ApiConfig.apiBaseUrl}/customer/v1/currency-rates'),
        headers: const {'Accept': 'application/json'},
      ).timeout(const Duration(seconds: 8));
      if (response.statusCode != 200) return;
      final data = (jsonDecode(response.body) as Map)['data'] as Map;
      final usd = double.tryParse('${data['usd_to_yer']}');
      final sar = double.tryParse('${data['sar_to_yer']}');
      if (usd == null || sar == null || !usd.isFinite || !sar.isFinite || usd <= 0 || sar <= 0) return;
      if (_usdToYer != usd || _sarToYer != sar) {
        _usdToYer = usd;
        _sarToYer = sar;
        _code = _preferredCode;
        notifyListeners();
      }
    } catch (_) {
      // Keep the last rates received from the server until the next refresh.
    } finally {
      notifyListeners();
    }
  }

  Future<void> select(String code) async {
    if (!const ['USD', 'SAR', 'YER'].contains(code)) return;
    if (code != 'USD' && !ratesAvailable) {
      await load();
      if (!ratesAvailable) return;
    }
    _code = code;
    _preferredCode = code;
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_key, code);
    notifyListeners();
  }

  double convert(double amount, String from, [String? to]) {
    final target = to ?? _code;
    if (from == target) return amount;
    if (!ratesAvailable) throw StateError('أسعار الصرف غير متاحة');
    final yer = switch (from) {
      'USD' => amount * _usdToYer!,
      'SAR' => amount * _sarToYer!,
      'YER' => amount,
      _ => amount,
    };
    final result = switch (target) {
      'USD' => yer / _usdToYer!,
      'SAR' => yer / _sarToYer!,
      _ => yer,
    };
    return (result * 100).roundToDouble() / 100;
  }

  String format(double amount, {String from = 'USD', String? to}) {
    final requested = to ?? _code;
    final target = !ratesAvailable && from != requested ? from : requested;
    final symbol = switch (target) {'USD' => r'$', 'SAR' => 'ر.س', _ => 'ر.ي'};
    final value = convert(amount, from, target);
    final formatted = value.toStringAsFixed(2).replaceAllMapped(RegExp(r'\B(?=(\d{3})+(?!\d))'), (_) => ',');
    return target == 'USD' ? '$symbol$formatted' : '$formatted $symbol';
  }
}

class CurrencySelector extends StatefulWidget {
  const CurrencySelector({super.key});
  @override
  State<CurrencySelector> createState() => _CurrencySelectorState();
}

class CurrencyMenuButton extends StatefulWidget {
  const CurrencyMenuButton({super.key});
  @override
  State<CurrencyMenuButton> createState() => _CurrencyMenuButtonState();
}

class _CurrencyMenuButtonState extends State<CurrencyMenuButton> {
  @override
  void initState() { super.initState(); CurrencyDisplay.instance.load(); }
  @override
  Widget build(BuildContext context) => ListenableBuilder(
    listenable: CurrencyDisplay.instance,
    builder: (context, _) => PopupMenuButton<String>(
      tooltip: 'عملة عرض الأسعار',
      initialValue: CurrencyDisplay.instance.code,
      onSelected: (value) => CurrencyDisplay.instance.select(value),
      itemBuilder: (_) => const [PopupMenuItem(value: 'USD', child: Text(r'USD  $')), PopupMenuItem(value: 'SAR', child: Text('SAR  ر.س')), PopupMenuItem(value: 'YER', child: Text('YER  ر.ي'))],
      child: Padding(padding: const EdgeInsets.symmetric(horizontal: 10), child: Center(child: Text(CurrencyDisplay.instance.code, style: const TextStyle(fontWeight: FontWeight.bold)))),
    ),
  );
}

class _CurrencySelectorState extends State<CurrencySelector> {
  @override
  void initState() { super.initState(); CurrencyDisplay.instance.load(); }
  @override
  Widget build(BuildContext context) => ListenableBuilder(
    listenable: CurrencyDisplay.instance,
    builder: (context, _) => DropdownButtonFormField<String>(
      value: CurrencyDisplay.instance.code,
      decoration: const InputDecoration(labelText: 'عملة عرض الأسعار'),
      items: const [DropdownMenuItem(value: 'USD', child: Text('USD — دولار أمريكي')), DropdownMenuItem(value: 'SAR', child: Text('SAR — ريال سعودي')), DropdownMenuItem(value: 'YER', child: Text('YER — ريال يمني'))],
      onChanged: (value) { if (value != null) CurrencyDisplay.instance.select(value); },
    ),
  );
}
