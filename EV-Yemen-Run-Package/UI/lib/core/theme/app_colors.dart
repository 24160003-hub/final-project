import 'package:flutter/material.dart';

/// Values transcribed from the EV Yemen Figma Tokens & Styles sheet.
abstract final class AppColors {
  static const brand = Color(0xFF1B5F51);
  static const primary = brand;
  static const ink = Color(0xFF0A240C);
  static const hover = Color(0xFF174E45);
  static const mint = Color(0xFFE8F5E9);
  static const white = Color(0xFFFFFFFF);
  static const surface = white;
  static const canvas = Color(0xFFF9FBF9);
  static const border = Color(0xFFE0E6E1);
  static const secondary = Color(0xFF4A5D4C);
  static const secondaryInk = secondary;
  static const disabled = Color(0xFFA0B0A2);
  static const error = Color(0xFFC62828);
  static const warning = Color(0xFFEF6C00);
  static const info = Color(0xFF1565C0);
  static const success = brand;
  static const accent = Color(0xFFEF6C00);
  static const black = Color(0xFF000000);
  static const primarySoft = mint;
}

/// Backwards-compatible alpha-only fallback for Flutter versions before
/// `Color.withValues` was added. On newer Flutter releases the Color instance
/// method takes precedence over this extension.
extension ColorValuesCompatibility on Color {
  Color withValues({double? alpha}) => alpha == null
      ? this
      : Color.fromARGB((alpha.clamp(0.0, 1.0) * 255).round(), red, green, blue);
}
