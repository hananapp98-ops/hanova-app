import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:go_router/go_router.dart';
import 'package:country_code_picker/country_code_picker.dart';

import '../../../../core/config/app_variant.dart';
import '../../../../core/theme/app_colors.dart';
import '../../../../core/utils/syrian_phone_number.dart';
import '../../../../core/widgets/hanova_auth_shell.dart';
import '../bloc/auth_bloc.dart';
import '../bloc/auth_event.dart';
import '../bloc/auth_state.dart';

class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _formKey = GlobalKey<FormState>();
  final _phoneController = TextEditingController();
  final _passwordController = TextEditingController();
  bool _obscurePassword = true;
  bool _submitted = false;
  String _callingCode = AppVariant.isBeautyPlay ? '+971' : '+963';

  bool get _isArabic => Localizations.localeOf(context).languageCode == 'ar';
  String _label(String ar, String en) => _isArabic ? ar : en;

  @override
  void dispose() {
    _phoneController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  void _submit() {
    setState(() => _submitted = true);
    if (!(_formKey.currentState?.validate() ?? false)) return;

    final rawIdentifier = _phoneController.text.trim();
    final identifier = rawIdentifier.contains('@')
        ? rawIdentifier.toLowerCase()
        : SyrianPhoneNumber.tryInternational(
            rawIdentifier,
            callingCode: _callingCode,
          );
    if (identifier == null) return;

    FocusScope.of(context).unfocus();
    context.read<AuthBloc>().add(
      AuthLoginRequested(identifier, _passwordController.text),
    );
  }

  @override
  Widget build(BuildContext context) {
    return BlocConsumer<AuthBloc, AuthState>(
      listener: (context, state) {
        if (state is AuthAuthenticated) {
          context.go('/home');
        } else if (state is AuthPasswordResetOtpSent) {
          context.push(
            '/reset-password',
            extra: {
              'phone': state.phone,
              'request_id': state.requestId,
              'delivery_status': state.deliveryStatus,
            },
          );
        } else if (state is AuthPasswordResetRequestFailure) {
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
          title: _label('أهلاً بعودتك', 'Welcome back'),
          subtitle: _label(
            'سجلي الدخول لمتابعة مواعيدك وطلباتك',
            'Sign in to manage appointments and orders',
          ),
          showBack: false,
          topActionLabel: _label('الدخول كزائرة', 'Continue as guest'),
          onTopAction: () => context.go('/home'),
          child: AutofillGroup(
            child: Form(
              key: _formKey,
              autovalidateMode: _submitted
                  ? AutovalidateMode.onUserInteraction
                  : AutovalidateMode.disabled,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  if (state is AuthFailure) ...[
                    Container(
                      width: double.infinity,
                      margin: const EdgeInsets.only(bottom: 18),
                      padding: const EdgeInsets.all(13),
                      decoration: BoxDecoration(
                        color: AppColors.danger.withValues(alpha: 0.08),
                        border: Border.all(
                          color: AppColors.danger.withValues(alpha: 0.25),
                        ),
                        borderRadius: BorderRadius.circular(14),
                      ),
                      child: Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Icon(
                            Icons.error_outline_rounded,
                            color: AppColors.danger,
                            size: 20,
                          ),
                          const SizedBox(width: 9),
                          Expanded(
                            child: Text(
                              state.message,
                              style: const TextStyle(
                                color: AppColors.danger,
                                fontSize: 12.5,
                                height: 1.45,
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                  HanovaFieldLabel(
                    _label(
                      'رقم الموبايل أو البريد الإلكتروني',
                      'Phone number or email',
                    ),
                  ),
                  Directionality(
                    textDirection: TextDirection.ltr,
                    child: TextFormField(
                      controller: _phoneController,
                      keyboardType: TextInputType.emailAddress,
                      textInputAction: TextInputAction.next,
                      textDirection: TextDirection.ltr,
                      textAlign: TextAlign.left,
                      scrollPadding: const EdgeInsets.only(bottom: 150),
                      autofillHints: const [AutofillHints.username],
                      decoration: InputDecoration(
                        hintText: _label(
                          'رقم الموبايل أو البريد',
                          'Phone number or email',
                        ),
                        prefixIcon: CountryCodePicker(
                          initialSelection: AppVariant.isBeautyPlay
                              ? 'AE'
                              : 'SY',
                          favorite: const ['SY', 'AE', 'SA', 'LB'],
                          showCountryOnly: false,
                          showOnlyCountryWhenClosed: false,
                          headerText: _label('اختاري الدولة', 'Select country'),
                          searchDecoration: InputDecoration(
                            hintText: _label('ابحثي عن دولة', 'Search country'),
                          ),
                          onChanged: (country) => setState(
                            () => _callingCode =
                                country.dialCode ??
                                (AppVariant.isBeautyPlay ? '+971' : '+963'),
                          ),
                        ),
                        prefixIconConstraints: const BoxConstraints(
                          minWidth: 112,
                        ),
                      ),
                      validator: (value) {
                        final raw = value?.trim() ?? '';
                        final isEmail =
                            raw.contains('@') &&
                            RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$').hasMatch(raw);
                        if (!isEmail &&
                            SyrianPhoneNumber.tryInternational(
                                  raw,
                                  callingCode: _callingCode,
                                ) ==
                                null) {
                          return _label(
                            'أدخلي رقم موبايل صحيحاً أو بريداً إلكترونياً صحيحاً',
                            'Enter a valid phone number or email address',
                          );
                        }
                        return null;
                      },
                    ),
                  ),
                  const SizedBox(height: 18),
                  HanovaFieldLabel(_label('كلمة المرور', 'Password')),
                  TextFormField(
                    controller: _passwordController,
                    obscureText: _obscurePassword,
                    textInputAction: TextInputAction.done,
                    scrollPadding: const EdgeInsets.only(bottom: 150),
                    autofillHints: const [AutofillHints.password],
                    onFieldSubmitted: (_) {
                      if (!isLoading) _submit();
                    },
                    decoration: InputDecoration(
                      hintText: _label(
                        'أدخلي كلمة المرور',
                        'Enter your password',
                      ),
                      prefixIcon: const Icon(Icons.lock_outline_rounded),
                      suffixIcon: IconButton(
                        icon: Icon(
                          _obscurePassword
                              ? Icons.visibility_off_outlined
                              : Icons.visibility_outlined,
                        ),
                        onPressed: () => setState(
                          () => _obscurePassword = !_obscurePassword,
                        ),
                      ),
                    ),
                    validator: (value) {
                      if (value == null || value.isEmpty) {
                        return _label(
                          'أدخلي كلمة المرور',
                          'Enter your password',
                        );
                      }
                      return null;
                    },
                  ),
                  Align(
                    alignment: AlignmentDirectional.centerEnd,
                    child: TextButton(
                      onPressed: isLoading
                          ? null
                          : () {
                              final phone = SyrianPhoneNumber.tryInternational(
                                _phoneController.text,
                                callingCode: _callingCode,
                              );
                              if (phone == null) {
                                ScaffoldMessenger.of(context).showSnackBar(
                                  SnackBar(
                                    content: Text(
                                      _label(
                                        'أدخلي رقم الموبايل الصحيح أولاً',
                                        'Enter a valid phone number first',
                                      ),
                                    ),
                                  ),
                                );
                                return;
                              }
                              context.read<AuthBloc>().add(
                                AuthForgotPasswordRequested(phone),
                              );
                            },
                      child: Text(
                        _label('نسيت كلمة المرور؟', 'Forgot password?'),
                      ),
                    ),
                  ),
                  const SizedBox(height: 14),
                  ElevatedButton(
                    onPressed: isLoading ? null : _submit,
                    child: isLoading
                        ? const SizedBox.square(
                            dimension: 20,
                            child: CircularProgressIndicator(
                              strokeWidth: 2,
                              color: Colors.white,
                            ),
                          )
                        : Text(_label('تسجيل الدخول', 'Sign in')),
                  ),
                  const SizedBox(height: 16),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      Text(_label('ليس لديك حساب؟', 'No account yet?')),
                      TextButton(
                        onPressed: () => context.push('/register'),
                        child: Text(_label('إنشاء حساب', 'Create one')),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),
        );
      },
    );
  }
}
