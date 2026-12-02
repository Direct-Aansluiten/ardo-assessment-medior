import 'package:flutter/material.dart';

/// The few colours the app uses outside the generated colour scheme.
abstract class AppColors {
  static const brand = Color(0xFF0E6B5C);
  static const online = Color(0xFF1E8E3E);
  static const offline = Color(0xFF9AA0A6);
}

/// The app's Material 3 theme, generated from [AppColors.brand].
ThemeData buildAppTheme() {
  return ThemeData(
    colorScheme: ColorScheme.fromSeed(seedColor: AppColors.brand),
    useMaterial3: true,
  );
}
