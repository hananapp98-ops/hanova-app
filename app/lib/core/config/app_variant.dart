class AppVariant {
  const AppVariant._();

  static const bool isBeautyPlay = bool.fromEnvironment(
    'HANOVA_PLAY_BEAUTY',
    defaultValue: false,
  );
}
