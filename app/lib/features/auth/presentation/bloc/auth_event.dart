abstract class AuthEvent {}

class AuthLoginRequested extends AuthEvent {
  final String phone;
  final String password;
  AuthLoginRequested(this.phone, this.password);
}

class AuthRegisterRequested extends AuthEvent {
  final String name;
  final String? email;
  final String phone;
  final String password;
  final String phoneConfirmation;
  AuthRegisterRequested(
    this.name,
    this.email,
    this.phone,
    this.password,
    this.phoneConfirmation,
  );
}

class AuthVerifyOtpRequested extends AuthEvent {
  final String phone;
  final String otp;
  final String? requestId;
  AuthVerifyOtpRequested(this.phone, this.otp, {this.requestId});
}

class AuthResendRegistrationOtpRequested extends AuthEvent {
  final String phone;
  AuthResendRegistrationOtpRequested(this.phone);
}

class AuthLogoutRequested extends AuthEvent {}

class AuthDeleteAccountRequested extends AuthEvent {
  final String password;
  AuthDeleteAccountRequested(this.password);
}

class AuthCheckStatus extends AuthEvent {}

class AuthUpdateProfileRequested extends AuthEvent {
  final String name;
  final String email;
  AuthUpdateProfileRequested(this.name, this.email);
}

class AuthForgotPasswordRequested extends AuthEvent {
  final String phone;
  AuthForgotPasswordRequested(this.phone);
}

class AuthResetPasswordRequested extends AuthEvent {
  final String phone;
  final String otp;
  final String requestId;
  final String password;
  final String passwordConfirmation;

  AuthResetPasswordRequested(
    this.phone,
    this.otp,
    this.requestId,
    this.password,
    this.passwordConfirmation,
  );
}
