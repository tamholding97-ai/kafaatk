import 'package:dio/dio.dart';
import 'package:on_hrm/configs/api_configs.dart';
import 'package:on_hrm/core/models/content_pages/privacy_policy_model.dart';
import 'package:on_hrm/data/service/api_response.dart';

/// Repository for fetching privacy policy data
class PrivacyPolicyRepository {
  /// Get Privacy Policy
  static Future<ApiResponse<PrivacyPolicyModel>> getPrivacyPolicy() async {
    try {
      var response = await ApiConfig.getDio()!.get("/pages/privacy-policy");

      if (response.statusCode == 200 || response.statusCode == 201) {
        try {
          PrivacyPolicyModel obj;
          if (response.data is String) {
            obj = privacyPolicyModelFromJson(response.data);
          } else {
            obj = PrivacyPolicyModel.fromJson(
              response.data as Map<String, dynamic>,
            );
          }
          return ApiResponse(
            httpCode: response.statusCode,
            result: obj.success ?? false,
            message: obj.message ?? 'Privacy policy loaded successfully',
            data: obj,
          );
        } catch (parseError) {
          return ApiResponse(
            httpCode: response.statusCode,
            result: false,
            message: 'Error parsing response: ${parseError.toString()}',
          );
        }
      } else {
        return ApiResponse(
          httpCode: response.statusCode,
          result: false,
          message: 'Failed to load privacy policy',
        );
      }
    } on DioException catch (e) {
      if (e.type == DioExceptionType.badResponse && e.response != null) {
        try {
          var errorData = e.response!.data;
          String errorMessage = 'Failed to load privacy policy';
          if (errorData is Map<String, dynamic>) {
            if (errorData.containsKey('message')) {
              errorMessage = errorData['message'];
            } else if (errorData.containsKey('error')) {
              errorMessage = errorData['error'];
            }
          }
          return ApiResponse(
            httpCode: e.response!.statusCode,
            result: false,
            message: errorMessage,
          );
        } catch (parseError) {
          return ApiResponse(
            httpCode: e.response?.statusCode,
            result: false,
            message: 'Server error. Please try again later.',
          );
        }
      }
      if (e.type == DioExceptionType.connectionTimeout ||
          e.type == DioExceptionType.receiveTimeout ||
          e.type == DioExceptionType.sendTimeout) {
        return ApiResponse(
          httpCode: -1,
          result: false,
          message: 'Connection timeout. Please try again.',
        );
      }
      if (e.type == DioExceptionType.connectionError) {
        return ApiResponse(
          httpCode: -1,
          result: false,
          message: 'No internet connection. Please check your network.',
        );
      }
      return ApiResponse(
        httpCode: -1,
        result: false,
        message: e.message ?? 'Connection error. Please try again.',
      );
    } catch (e) {
      return ApiResponse(
        httpCode: -1,
        result: false,
        message: 'An unexpected error occurred: ${e.toString()}',
      );
    }
  }

  /// Get Support Policy
  static Future<ApiResponse<PrivacyPolicyModel>> getSupportPolicy() async {
    try {
      var response = await ApiConfig.getDio()!.get("/pages/247-support");

      if (response.statusCode == 200 || response.statusCode == 201) {
        try {
          PrivacyPolicyModel obj;
          if (response.data is String) {
            obj = privacyPolicyModelFromJson(response.data);
          } else {
            obj = PrivacyPolicyModel.fromJson(
              response.data as Map<String, dynamic>,
            );
          }
          return ApiResponse(
            httpCode: response.statusCode,
            result: obj.success ?? false,
            message: obj.message ?? 'Support policy loaded successfully',
            data: obj,
          );
        } catch (parseError) {
          return ApiResponse(
            httpCode: response.statusCode,
            result: false,
            message: 'Error parsing response: ${parseError.toString()}',
          );
        }
      } else {
        return ApiResponse(
          httpCode: response.statusCode,
          result: false,
          message: 'Failed to load Support policy',
        );
      }
    } on DioException catch (e) {
      if (e.type == DioExceptionType.badResponse && e.response != null) {
        try {
          var errorData = e.response!.data;
          String errorMessage = 'Failed to load Support policy';
          if (errorData is Map<String, dynamic>) {
            if (errorData.containsKey('message')) {
              errorMessage = errorData['message'];
            } else if (errorData.containsKey('error')) {
              errorMessage = errorData['error'];
            }
          }
          return ApiResponse(
            httpCode: e.response!.statusCode,
            result: false,
            message: errorMessage,
          );
        } catch (parseError) {
          return ApiResponse(
            httpCode: e.response?.statusCode,
            result: false,
            message: 'Server error. Please try again later.',
          );
        }
      }
      if (e.type == DioExceptionType.connectionTimeout ||
          e.type == DioExceptionType.receiveTimeout ||
          e.type == DioExceptionType.sendTimeout) {
        return ApiResponse(
          httpCode: -1,
          result: false,
          message: 'Connection timeout. Please try again.',
        );
      }
      if (e.type == DioExceptionType.connectionError) {
        return ApiResponse(
          httpCode: -1,
          result: false,
          message: 'No internet connection. Please check your network.',
        );
      }
      return ApiResponse(
        httpCode: -1,
        result: false,
        message: e.message ?? 'Connection error. Please try again.',
      );
    } catch (e) {
      return ApiResponse(
        httpCode: -1,
        result: false,
        message: 'An unexpected error occurred: ${e.toString()}',
      );
    }
  }

  /// Get terms and condition
  static Future<ApiResponse<PrivacyPolicyModel>>
  getTermsAndConditionPolicy() async {
    try {
      var response = await ApiConfig.getDio()!.get("/pages/terms-conditions");

      if (response.statusCode == 200 || response.statusCode == 201) {
        try {
          PrivacyPolicyModel obj;
          if (response.data is String) {
            obj = privacyPolicyModelFromJson(response.data);
          } else {
            obj = PrivacyPolicyModel.fromJson(
              response.data as Map<String, dynamic>,
            );
          }
          return ApiResponse(
            httpCode: response.statusCode,
            result: obj.success ?? false,
            message: obj.message ?? 'Terms amd condition loaded successfully',
            data: obj,
          );
        } catch (parseError) {
          return ApiResponse(
            httpCode: response.statusCode,
            result: false,
            message: 'Error parsing response: ${parseError.toString()}',
          );
        }
      } else {
        return ApiResponse(
          httpCode: response.statusCode,
          result: false,
          message: 'Failed to load Terms amd condition',
        );
      }
    } on DioException catch (e) {
      if (e.type == DioExceptionType.badResponse && e.response != null) {
        try {
          var errorData = e.response!.data;
          String errorMessage = 'Failed to load Terms amd condition';
          if (errorData is Map<String, dynamic>) {
            if (errorData.containsKey('message')) {
              errorMessage = errorData['message'];
            } else if (errorData.containsKey('error')) {
              errorMessage = errorData['error'];
            }
          }
          return ApiResponse(
            httpCode: e.response!.statusCode,
            result: false,
            message: errorMessage,
          );
        } catch (parseError) {
          return ApiResponse(
            httpCode: e.response?.statusCode,
            result: false,
            message: 'Server error. Please try again later.',
          );
        }
      }
      if (e.type == DioExceptionType.connectionTimeout ||
          e.type == DioExceptionType.receiveTimeout ||
          e.type == DioExceptionType.sendTimeout) {
        return ApiResponse(
          httpCode: -1,
          result: false,
          message: 'Connection timeout. Please try again.',
        );
      }
      if (e.type == DioExceptionType.connectionError) {
        return ApiResponse(
          httpCode: -1,
          result: false,
          message: 'No internet connection. Please check your network.',
        );
      }
      return ApiResponse(
        httpCode: -1,
        result: false,
        message: e.message ?? 'Connection error. Please try again.',
      );
    } catch (e) {
      return ApiResponse(
        httpCode: -1,
        result: false,
        message: 'An unexpected error occurred: ${e.toString()}',
      );
    }
  }
}
