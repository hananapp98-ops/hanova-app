import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:go_router/go_router.dart';
import '../../../../core/theme/app_colors.dart';
import '../../../../core/config/app_variant.dart';
import '../../../../core/widgets/hanova_auth_shell.dart';
import '../bloc/auth_bloc.dart';
import '../bloc/auth_state.dart';

class SplashScreen extends StatefulWidget {
  const SplashScreen({super.key});

  @override
  State<SplashScreen> createState() => _SplashScreenState();
}

class _SplashScreenState extends State<SplashScreen>
    with SingleTickerProviderStateMixin {
  late AnimationController _controller;
  late Animation<double> _fadeAnimation;
  late Animation<double> _scaleAnimation;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 2200),
    );

    _fadeAnimation = CurvedAnimation(
      parent: _controller,
      curve: Curves.easeOutCubic,
    );
    _scaleAnimation = Tween<double>(
      begin: 0.82,
      end: 1,
    ).animate(CurvedAnimation(parent: _controller, curve: Curves.elasticOut));

    _controller.forward();
    _navigateToNext();
  }

  void _navigateToNext() async {
    await Future.delayed(const Duration(milliseconds: 2450));
    if (!mounted) return;

    var authState = context.read<AuthBloc>().state;
    if (authState is AuthInitial || authState is AuthLoading) {
      await context
          .read<AuthBloc>()
          .stream
          .firstWhere((state) => state is! AuthInitial && state is! AuthLoading)
          .timeout(
            const Duration(seconds: 10),
            onTimeout: () => AuthUnauthenticated(),
          );
    }

    if (mounted) context.go('/home');
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: Container(
        decoration: const BoxDecoration(
          gradient: LinearGradient(
            begin: Alignment.topCenter,
            end: Alignment.bottomCenter,
            colors: [Color(0xFFFDF3F5), Color(0xFFFBECEF), Color(0xFFFFFFFF)],
          ),
        ),
        child: AnimatedBuilder(
          animation: _controller,
          builder: (context, child) {
            final progress = _controller.value;
            return Stack(
              children: [
                Positioned(
                  top: -90 + (progress * 20),
                  right: -85,
                  child: _GlowOrb(size: 250, opacity: 0.13),
                ),
                Positioned(
                  bottom: -115 + (progress * 26),
                  left: -95,
                  child: _GlowOrb(size: 290, opacity: 0.09),
                ),
                Center(
                  child: FadeTransition(
                    opacity: _fadeAnimation,
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        SizedBox(
                          width: 188,
                          height: 188,
                          child: Stack(
                            alignment: Alignment.center,
                            children: [
                              Transform.rotate(
                                angle: progress * 1.4,
                                child: Container(
                                  width: 174,
                                  height: 174,
                                  decoration: BoxDecoration(
                                    shape: BoxShape.circle,
                                    border: Border.all(
                                      color: AppColors.primary.withValues(
                                        alpha: 0.18,
                                      ),
                                    ),
                                  ),
                                ),
                              ),
                              Transform.rotate(
                                angle: -progress * 1.8,
                                child: Container(
                                  width: 150,
                                  height: 150,
                                  decoration: BoxDecoration(
                                    shape: BoxShape.circle,
                                    border: Border.all(
                                      color: AppColors.primary.withValues(
                                        alpha: 0.1,
                                      ),
                                      width: 5,
                                    ),
                                  ),
                                ),
                              ),
                              ScaleTransition(
                                scale: _scaleAnimation,
                                child: Container(
                                  width: 122,
                                  height: 122,
                                  decoration: BoxDecoration(
                                    borderRadius: BorderRadius.circular(34),
                                    color: Colors.white.withValues(alpha: 0.96),
                                    border: Border.all(
                                      color: Colors.white,
                                      width: 3,
                                    ),
                                    boxShadow: [
                                      BoxShadow(
                                        color: AppColors.primary.withValues(
                                          alpha: 0.2,
                                        ),
                                        blurRadius: 42,
                                        offset: const Offset(0, 16),
                                      ),
                                    ],
                                  ),
                                  child: const Padding(
                                    padding: EdgeInsets.all(20),
                                    child: HanovaBrandMark(size: 82),
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(height: 12),
                        const Text(
                          'Hanova',
                          style: TextStyle(
                            color: AppColors.textPrimary,
                            fontSize: 36,
                            fontWeight: FontWeight.w800,
                            letterSpacing: 2.2,
                          ),
                        ),
                        const SizedBox(height: 7),
                        Text(
                          AppVariant.isBeautyPlay
                              ? 'BEAUTY  •  CARE  •  SHOP'
                              : 'BEAUTY  •  CLINIC  •  CARE',
                          style: const TextStyle(
                            color: AppColors.textSecondary,
                            fontSize: 10.5,
                            fontWeight: FontWeight.w600,
                            letterSpacing: 1.45,
                          ),
                        ),
                        const SizedBox(height: 13),
                        Opacity(
                          opacity: ((progress - .2) / .8).clamp(0, 1),
                          child: const Text(
                            'عنايتك، أقرب إليكِ',
                            style: TextStyle(
                              color: AppColors.primary,
                              fontSize: 15,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        ),
                        const SizedBox(height: 25),
                        Opacity(
                          opacity: ((progress - .35) / .65).clamp(0, 1),
                          child: Transform.translate(
                            offset: Offset(0, (1 - progress) * 18),
                            child: const Row(
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                _FeaturePill(
                                  icon: AppVariant.isBeautyPlay
                                      ? Icons.spa_outlined
                                      : Icons.medical_services_outlined,
                                  label: AppVariant.isBeautyPlay
                                      ? 'جلسات'
                                      : 'عيادة',
                                ),
                                SizedBox(width: 8),
                                _FeaturePill(
                                  icon: Icons.auto_awesome_outlined,
                                  label: 'عناية',
                                ),
                                SizedBox(width: 8),
                                _FeaturePill(
                                  icon: Icons.shopping_bag_outlined,
                                  label: 'متجر',
                                ),
                              ],
                            ),
                          ),
                        ),
                        const SizedBox(height: 34),
                        SizedBox(
                          width: 118,
                          child: ClipRRect(
                            borderRadius: BorderRadius.circular(99),
                            child: LinearProgressIndicator(
                              value: progress,
                              minHeight: 3,
                              color: AppColors.primary,
                              backgroundColor: AppColors.primary.withValues(
                                alpha: 0.12,
                              ),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ],
            );
          },
        ),
      ),
    );
  }
}

class _GlowOrb extends StatelessWidget {
  final double size;
  final double opacity;

  const _GlowOrb({required this.size, required this.opacity});

  @override
  Widget build(BuildContext context) => Container(
    width: size,
    height: size,
    decoration: BoxDecoration(
      shape: BoxShape.circle,
      color: AppColors.primary.withValues(alpha: opacity),
      boxShadow: [
        BoxShadow(
          color: AppColors.primary.withValues(alpha: opacity),
          blurRadius: 70,
          spreadRadius: 18,
        ),
      ],
    ),
  );
}

class _FeaturePill extends StatelessWidget {
  final IconData icon;
  final String label;

  const _FeaturePill({required this.icon, required this.label});

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 8),
    decoration: BoxDecoration(
      color: Colors.white.withValues(alpha: 0.82),
      borderRadius: BorderRadius.circular(999),
      border: Border.all(color: AppColors.primary.withValues(alpha: 0.12)),
    ),
    child: Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(icon, size: 14, color: AppColors.primary),
        const SizedBox(width: 5),
        Text(
          label,
          style: const TextStyle(
            color: AppColors.textSecondary,
            fontSize: 11,
            fontWeight: FontWeight.w600,
          ),
        ),
      ],
    ),
  );
}
