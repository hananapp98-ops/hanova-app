import '../../../../core/network/dio_client.dart';
import '../../../../core/constants/api_constants.dart';
import '../../../../core/utils/syrian_phone_number.dart';
import '../models/auth_response_model.dart';
import '../models/user_model.dart';

class AuthRemoteDataSource {
  final DioClient _dioClient;

  AuthRemoteDataSource(this._dioClient);

  Future<AuthResponseModel> login(String identifier, String password) async {
    final response = await _dioClient.post(
      ApiConstants.login,
      data: {
        'identifier': identifier.contains('@')
            ? identifier.trim().toLowerCase()
            : SyrianPhoneNumber.international(identifier),
        'password': password,
      },
    );
    return AuthResponseModel.fromJson(response.data);
  }

  Future<AuthResponseModel> register(
    String name,
    String? email,
    String phone,
    String password,
    String phoneConfirmation,
  ) async {
    final response = await _dioClient.post(
      ApiConstants.register,
      data: {
        'name': name,
        if (email != null && email.trim().isNotEmpty) 'email': email.trim().toLowerCase(),
        'phone': SyrianPhoneNumber.international(phone),
        'phone_confirmation': SyrianPhoneNumber.international(phoneConfirmation),
        'password': password,
      },
    );
    return AuthResponseModel.fromJson(response.data);
  }

  Future<AuthResponseModel> verifyRegistrationOtp(
    String phone,
    String otp, {
    String? requestId,
  }) async {
    final response = await _dioClient.post(
      ApiConstants.verifyRegistrationOtp,
      data: {
        'phone': SyrianPhoneNumber.storedInternational(phone),
        'otp': otp,
        if (requestId != null && requestId.isNotEmpty)
          'request_id': requestId,
      },
    );
    return AuthResponseModel.fromJson(response.data);
  }

  Future<AuthResponseModel> resendRegistrationOtp(String phone) async {
    final response = await _dioClient.post(
      ApiConstants.resendRegistrationOtp,
      data: {'phone': SyrianPhoneNumber.storedInternational(phone)},
    );
    return AuthResponseModel.fromJson(response.data);
  }

  Future<UserModel> updateProfile(UserModel user) async {
    final response = await _dioClient.put(
      ApiConstants.updateProfile,
      data: {
        ...user.toJson(),
        'phone': SyrianPhoneNumber.storedInternational(user.phone),
      },
    );
    final payload = response.data['data'] ?? response.data;
    return UserModel.fromJson(payload);
  }

  Future<AuthResponseModel> forgotPassword(String phone) async {
    final response = await _dioClient.post(
      ApiConstants.forgotPassword,
      data: {'phone': SyrianPhoneNumber.international(phone)},
    );
    return AuthResponseModel.fromJson(response.data);
  }

  Future<AuthResponseModel> resetPassword(
    String phone,
    String otp,
    String requestId,
    String password,
    String passwordConfirmation,
  ) async {
    final response = await _dioClient.post(
      ApiConstants.resetPassword,
      data: {
        'phone': SyrianPhoneNumber.international(phone),
        'otp': otp,
        'request_id': requestId,
        'password': password,
        'password_confirmation': passwordConfirmation,
      },
    );
    return AuthResponseModel.fromJson(response.data);
  }

  Future<UserModel> getProfile() async {
    final response = await _dioClient.get(ApiConstants.profile);
    final payload = response.data['data'] ?? response.data;
    return UserModel.fromJson(payload);
  }

  Future<void> logout() async {
    await _dioClient.post(ApiConstants.logout);
  }

  Future<void> deleteAccount(String password) async {
    await _dioClient.delete(
      ApiConstants.deleteAccount,
      data: {'password': password},
    );
  }
}
