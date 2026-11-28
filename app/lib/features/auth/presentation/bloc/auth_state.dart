import '../../data/models/user_model.dart';

abstract class AuthState {}

class AuthInitial extends AuthState {}

class AuthLoading extends AuthState {}

class AuthAuthenticated extends AuthState {
  final UserModel user;
  AuthAuthenticated(this.user);
}

class AuthOtpRequired extends AuthState {
  final String phone;
  final String? otpSimulated;
  final String? message;
  final String? deliveryStatus;
  final String? requestId;

  AuthOtpRequired({
    required this.phone,
    this.otpSimulated,
    this.message,
    this.deliveryStatus,
    this.requestId,
  });
}

class AuthUnauthenticated extends AuthState {}

class AuthAccountDeletionInProgress extends AuthState {
  final UserModel user;
  AuthAccountDeletionInProgress(this.user);
}

class AuthAccountDeletionFailure extends AuthState {
  final UserModel user;
  final String message;
  AuthAccountDeletionFailure(this.user, this.message);
}

class AuthAccountDeletionSuccess extends AuthState {}

class AuthActionSuccess extends AuthState {
  final String message;
  AuthActionSuccess(this.message);
}

class AuthPasswordResetOtpSent extends AuthState {
  final String phone;
  final String requestId;
  final String? deliveryStatus;

  AuthPasswordResetOtpSent({
    required this.phone,
    required this.requestId,
    this.deliveryStatus,
  });
}

class AuthPasswordResetSuccess extends AuthState {
  final String message;
  AuthPasswordResetSuccess(this.message);
}

class AuthPasswordResetRequestFailure extends AuthState {
  final String message;
  AuthPasswordResetRequestFailure(this.message);
}

class AuthOtpResent extends AuthState {
  final String? requestId;
  final String? deliveryStatus;

  AuthOtpResent({this.requestId, this.deliveryStatus});
}

class AuthFailure extends AuthState {
  final String message;
  AuthFailure(this.message);
}
