import '../../data/models/auth_response_model.dart';
import '../../data/models/user_model.dart';

abstract class AuthRepository {
  Future<AuthResponseModel> login(String phone, String password);
  Future<AuthResponseModel> register(
    String name,
    String? email,
    String phone,
    String password,
    String phoneConfirmation,
  );
  Future<AuthResponseModel> verifyRegistrationOtp(
    String phone,
    String otp, {
    String? requestId,
  });
  Future<AuthResponseModel> resendRegistrationOtp(String phone);
  Future<UserModel> updateProfile(UserModel user);
  Future<AuthResponseModel> forgotPassword(String phone);
  Future<AuthResponseModel> resetPassword(
    String phone,
    String otp,
    String requestId,
    String password,
    String passwordConfirmation,
  );
  Future<void> logout();
  Future<void> deleteAccount(String password);
  Future<UserModel?> getProfile();
}
