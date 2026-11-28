import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:go_router/go_router.dart';
import 'package:pinput/pinput.dart';

import '../../../../core/theme/app_colors.dart';
import '../../../../core/utils/syrian_phone_number.dart';
import '../../../../core/widgets/hanova_auth_shell.dart';
import '../bloc/auth_bloc.dart';
import '../bloc/auth_event.dart';
import '../bloc/auth_state.dart';

class ResetPasswordScreen extends StatefulWidget {
  const ResetPasswordScreen({super.key});

  @override
  State<ResetPasswordScreen> createState() => _ResetPasswordScreenState();
}

class _ResetPasswordScreenState extends State<ResetPasswordScreen> {
  final _formKey = GlobalKey<FormState>();
  final _pinController = TextEditingController();
  final _passwordController = TextEditingController();
  final _confirmationController = TextEditingController();
  String? _requestId;
  bool _obscurePassword = true;
  bool _obscureConfirmation = true;

  bool get _isArabic => Localizations.localeOf(context).languageCode == 'ar';
  String _label(String ar, String en) => _isArabic ? ar : en;

  @override
  void dispose() {
    _pinController.dispose();
    _passwordController.dispose();
    _confirmationController.dispose();
    super.dispose();
  }

  void _submit(String phone) {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    if (_pinController.text.length != 5 || _requestId == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            _label(
              'أدخلي رمز التحقق الكامل',
              'Enter the complete verification code',
            ),
          ),
        ),
      );
      return;
    }
    context.read<AuthBloc>().add(
      AuthResetPasswordRequested(
        phone,
        _pinController.text,
        _requestId!,
        _passwordController.text,
        _confirmationController.text,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final extra = GoRouterState.of(context).extra;
    final payload = extra is Map<String, dynamic> ? extra : <String, dynamic>{};
    final phone = (payload['phone'] ?? '').toString();
    _requestId ??= payload['request_id']?.toString();

    final pinTheme = PinTheme(
      width: 56,
      height: 58,
      textStyle: const TextStyle(fontSize: 21, fontWeight: FontWeight.w800),
      decoration: BoxDecoration(
        color: AppColors.surfaceMuted,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.divider),
      ),
    );

    return BlocConsumer<AuthBloc, AuthState>(
      listener: (context, state) {
        if (state is AuthAuthenticated) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(
                _label(
                  'تم تغيير كلمة المرور وتسجيل الدخول',
                  'Password changed and signed in',
                ),
              ),
            ),
          );
          context.go('/home');
        } else if (state is AuthPasswordResetSuccess) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(
                _label('تم تغيير كلمة المرور بنجاح', state.message),
              ),
            ),
          );
          context.go('/login');
        } else if (state is AuthPasswordResetOtpSent) {
          setState(() => _requestId = state.requestId);
          _pinController.clear();
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(
                _label(
                  'تم إرسال رمز جديد عبر واتساب',
                  'A new WhatsApp code was sent',
                ),
              ),
            ),
          );
        } else if (state is AuthFailure) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(state.message),
              backgroundColor: AppColors.danger,
            ),
          );
        }
      },
      builder: (context, state) {
        final isLoading = state is AuthLoading;
        return HanovaAuthShell(
          title: _label('تعيين كلمة مرور جديدة', 'Set a new password'),
          subtitle: _label(
            'أدخلي الرمز المرسل إلى ${SyrianPhoneNumber.display(phone)} ثم كلمة المرور الجديدة',
            'Enter the code sent to ${SyrianPhoneNumber.display(phone)}, then choose a new password',
          ),
          child: Form(
            key: _formKey,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Center(
                  child: Directionality(
                    textDirection: TextDirection.ltr,
                    child: Pinput(
                      length: 5,
                      controller: _pinController,
                      defaultPinTheme: pinTheme,
                      focusedPinTheme: pinTheme.copyWith(
                        decoration: pinTheme.decoration?.copyWith(
                          color: Colors.white,
                          border: Border.all(
                            color: AppColors.primary,
                            width: 2,
                          ),
                        ),
                      ),
                    ),
                  ),
                ),
                const SizedBox(height: 22),
                HanovaFieldLabel(_label('كلمة المرور الجديدة', 'New password')),
                TextFormField(
                  controller: _passwordController,
                  obscureText: _obscurePassword,
                  decoration: InputDecoration(
                    prefixIcon: const Icon(Icons.lock_outline_rounded),
                    suffixIcon: IconButton(
                      onPressed: () =>
                          setState(() => _obscurePassword = !_obscurePassword),
                      icon: Icon(
                        _obscurePassword
                            ? Icons.visibility_off_outlined
                            : Icons.visibility_outlined,
                      ),
                    ),
                  ),
                  validator: (value) => (value?.length ?? 0) < 8
                      ? _label(
                          'يجب أن تكون 8 أحرف على الأقل',
                          'Use at least 8 characters',
                        )
                      : null,
                ),
                const SizedBox(height: 18),
                HanovaFieldLabel(
                  _label('تأكيد كلمة المرور', 'Confirm password'),
                ),
                TextFormField(
                  controller: _confirmationController,
                  obscureText: _obscureConfirmation,
                  decoration: InputDecoration(
                    prefixIcon: const Icon(Icons.lock_reset_rounded),
                    suffixIcon: IconButton(
                      onPressed: () => setState(
                        () => _obscureConfirmation = !_obscureConfirmation,
                      ),
                      icon: Icon(
                        _obscureConfirmation
                            ? Icons.visibility_off_outlined
                            : Icons.visibility_outlined,
                      ),
                    ),
                  ),
                  validator: (value) => value != _passwordController.text
                      ? _label(
                          'كلمتا المرور غير متطابقتين',
                          'Passwords do not match',
                        )
                      : null,
                ),
                const SizedBox(height: 10),
                Align(
                  alignment: AlignmentDirectional.centerEnd,
                  child: TextButton(
                    onPressed: isLoading || phone.isEmpty
                        ? null
                        : () => context.read<AuthBloc>().add(
                            AuthForgotPasswordRequested(phone),
                          ),
                    child: Text(_label('إعادة إرسال الرمز', 'Resend code')),
                  ),
                ),
                const SizedBox(height: 12),
                ElevatedButton(
                  onPressed: isLoading || phone.isEmpty
                      ? null
                      : () => _submit(phone),
                  child: isLoading
                      ? const SizedBox.square(
                          dimension: 20,
                          child: CircularProgressIndicator(
                            strokeWidth: 2,
                            color: Colors.white,
                          ),
                        )
                      : Text(_label('حفظ كلمة المرور', 'Save password')),
                ),
              ],
            ),
          ),
        );
      },
    );
  }
}
