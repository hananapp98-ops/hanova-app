import 'package:flutter_bloc/flutter_bloc.dart';
import '../../../../core/network/api_error_message.dart';
import '../../domain/repositories/auth_repository.dart';
import 'auth_event.dart';
import 'auth_state.dart';
import '../../data/models/user_model.dart';

class AuthBloc extends Bloc<AuthEvent, AuthState> {
  final AuthRepository _authRepository;

  AuthBloc(this._authRepository) : super(AuthInitial()) {
    on<AuthCheckStatus>(_onCheckStatus);
    on<AuthLoginRequested>(_onLoginRequested);
    on<AuthRegisterRequested>(_onRegisterRequested);
    on<AuthVerifyOtpRequested>(_onVerifyOtpRequested);
    on<AuthResendRegistrationOtpRequested>(_onResendRegistrationOtpRequested);
    on<AuthLogoutRequested>(_onLogoutRequested);
    on<AuthDeleteAccountRequested>(_onDeleteAccountRequested);
    on<AuthUpdateProfileRequested>(_onUpdateProfileRequested);
    on<AuthForgotPasswordRequested>(_onForgotPasswordRequested);
    on<AuthResetPasswordRequested>(_onResetPasswordRequested);
  }

  Future<void> _onCheckStatus(
    AuthCheckStatus event,
    Emitter<AuthState> emit,
  ) async {
    emit(AuthLoading());
    try {
      final user = await _authRepository.getProfile();
      if (user != null) {
        emit(AuthAuthenticated(user));
      } else {
        emit(AuthUnauthenticated());
      }
    } catch (e) {
      emit(AuthUnauthenticated());
    }
  }

  Future<void> _onLoginRequested(
    AuthLoginRequested event,
    Emitter<AuthState> emit,
  ) async {
    emit(AuthLoading());
    try {
      final response = await _authRepository.login(event.phone, event.password);
      if (response.user == null) {
        emit(AuthFailure('Login failed, please try again.'));
        return;
      }

      emit(AuthAuthenticated(response.user!));
    } catch (e) {
      emit(AuthFailure(ApiErrorMessage.from(e)));
    }
  }

  Future<void> _onRegisterRequested(
    AuthRegisterRequested event,
    Emitter<AuthState> emit,
  ) async {
    emit(AuthLoading());
    try {
      final response = await _authRepository.register(
        event.name,
        event.email,
        event.phone,
        event.password,
        event.phoneConfirmation,
      );
      emit(
        AuthOtpRequired(
          phone: response.phone ?? event.phone,
          otpSimulated: response.otpSimulated,
          message: response.message,
          deliveryStatus: response.deliveryStatus,
          requestId: response.requestId,
        ),
      );
    } catch (e) {
      emit(AuthFailure(ApiErrorMessage.from(e)));
    }
  }

  Future<void> _onVerifyOtpRequested(
    AuthVerifyOtpRequested event,
    Emitter<AuthState> emit,
  ) async {
    emit(AuthLoading());
    try {
      final response = await _authRepository.verifyRegistrationOtp(
        event.phone,
        event.otp,
        requestId: event.requestId,
      );
      if (response.user == null) {
        emit(AuthFailure('OTP verification failed.'));
        return;
      }

      emit(AuthAuthenticated(response.user!));
    } catch (e) {
      emit(AuthFailure(ApiErrorMessage.from(e)));
    }
  }

  Future<void> _onResendRegistrationOtpRequested(
    AuthResendRegistrationOtpRequested event,
    Emitter<AuthState> emit,
  ) async {
    emit(AuthLoading());
    try {
      final response = await _authRepository.resendRegistrationOtp(event.phone);
      emit(
        AuthOtpResent(
          requestId: response.requestId,
          deliveryStatus: response.deliveryStatus,
        ),
      );
    } catch (e) {
      emit(AuthFailure(ApiErrorMessage.from(e)));
    }
  }

  Future<void> _onLogoutRequested(
    AuthLogoutRequested event,
    Emitter<AuthState> emit,
  ) async {
    emit(AuthLoading());
    try {
      await _authRepository.logout();
      emit(AuthUnauthenticated());
    } catch (e) {
      emit(AuthFailure(ApiErrorMessage.from(e)));
    }
  }

  Future<void> _onDeleteAccountRequested(
    AuthDeleteAccountRequested event,
    Emitter<AuthState> emit,
  ) async {
    final currentState = state;
    final user = switch (currentState) {
      AuthAuthenticated(:final user) => user,
      AuthAccountDeletionFailure(:final user) => user,
      _ => null,
    };
    if (user == null) return;

    emit(AuthAccountDeletionInProgress(user));
    try {
      await _authRepository.deleteAccount(event.password);
      emit(AuthAccountDeletionSuccess());
    } catch (e) {
      emit(AuthAccountDeletionFailure(user, ApiErrorMessage.from(e)));
    }
  }

  Future<void> _onUpdateProfileRequested(
    AuthUpdateProfileRequested event,
    Emitter<AuthState> emit,
  ) async {
    final currentState = state;
    if (currentState is AuthAuthenticated) {
      emit(AuthLoading());
      try {
        final updatedUser = await _authRepository.updateProfile(
          UserModel(
            id: currentState.user.id,
            name: event.name,
            phone: currentState.user.phone,
            email: event.email,
          ),
        );
        emit(AuthAuthenticated(updatedUser));
      } catch (e) {
        emit(AuthFailure(ApiErrorMessage.from(e)));
      }
    }
  }

  Future<void> _onForgotPasswordRequested(
    AuthForgotPasswordRequested event,
    Emitter<AuthState> emit,
  ) async {
    emit(AuthLoading());
    try {
      final response = await _authRepository.forgotPassword(event.phone);
      if (response.requestId == null || response.requestId!.isEmpty) {
        emit(AuthFailure('Could not create a password reset request.'));
        return;
      }
      emit(
        AuthPasswordResetOtpSent(
          phone: response.phone ?? event.phone,
          requestId: response.requestId!,
          deliveryStatus: response.deliveryStatus,
        ),
      );
    } catch (e) {
      emit(AuthPasswordResetRequestFailure(ApiErrorMessage.from(e)));
    }
  }

  Future<void> _onResetPasswordRequested(
    AuthResetPasswordRequested event,
    Emitter<AuthState> emit,
  ) async {
    emit(AuthLoading());
    try {
      final response = await _authRepository.resetPassword(
        event.phone,
        event.otp,
        event.requestId,
        event.password,
        event.passwordConfirmation,
      );
      if (response.user != null && response.token != null) {
        emit(AuthAuthenticated(response.user!));
      } else {
        emit(
          AuthPasswordResetSuccess(
            response.message ?? 'Password reset successfully.',
          ),
        );
      }
    } catch (e) {
      emit(AuthFailure(ApiErrorMessage.from(e)));
    }
  }
}
