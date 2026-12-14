import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import 'package:on_hrm/configs/api_configs.dart';
import 'package:on_hrm/core/models/profile_info/profile_info_model.dart';
import 'package:on_hrm/data/service/api_response.dart';

/// Repository for fetching profile info data
class ProfileInfoRepository {
  /// Get Profile Info
  static Future<ApiResponse<ProfileInfoModel>> getProfileInfo() async {
    try {
      if (kDebugMode) {
        debugPrint('=== PROFILE INFO REQUEST ===');
      }

      var response = await ApiConfig.getDio()!.get("/profile-info");

      if (kDebugMode) {
        debugPrint('=== PROFILE INFO RESPONSE ===');
        debugPrint('Status Code: ${response.statusCode}');
        debugPrint('Response Data: ${response.data}');
      }

      // Handle successful response
      if (response.statusCode == 200 || response.statusCode == 201) {
        try {
          // Parse the response
          ProfileInfoModel obj;
          if (response.data is String) {
            obj = profileInfoModelFromJson(response.data);
          } else {
            obj = ProfileInfoModel.fromJson(
              response.data as Map<String, dynamic>,
            );
          }

          if (kDebugMode) {
            debugPrint('Parsed Response - Success: ${obj.success}');
            debugPrint('Parsed Response - Message: ${obj.message}');
            debugPrint('Profile Name: ${obj.data?.profileInfo?.name ?? 'N/A'}');
            debugPrint(
              'Profile Percentage: ${obj.data?.profileInfo?.profilePercentage ?? 0}%',
            );
            debugPrint('Award Count: ${obj.data?.awardCount ?? 0}');
          }

          return ApiResponse(
            httpCode: response.statusCode,
            result: obj.success ?? false,
            message: obj.message ?? 'Profile info loaded successfully',
            data: obj,
          );
        } catch (parseError, stackTrace) {
          if (kDebugMode) {
            debugPrint('Parse Error: $parseError');
            debugPrint('Stack Trace: $stackTrace');
          }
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
          message: 'Failed to load profile info',
        );
      }
    } on DioException catch (e) {
      if (kDebugMode) {
        debugPrint('=== DIO EXCEPTION ===');
        debugPrint('Type: ${e.type.name}');
        debugPrint('Message: ${e.message}');
        debugPrint('Response: ${e.response?.data}');
      }

      // Handle bad response (4xx, 5xx)
      if (e.type == DioExceptionType.badResponse && e.response != null) {
        try {
          var errorData = e.response!.data;
          String errorMessage = 'Failed to load profile info';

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

      // Handle connection timeout
      if (e.type == DioExceptionType.connectionTimeout ||
          e.type == DioExceptionType.receiveTimeout ||
          e.type == DioExceptionType.sendTimeout) {
        return ApiResponse(
          httpCode: -1,
          result: false,
          message: 'Connection timeout. Please try again.',
        );
      }

      // Handle connection error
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
      if (kDebugMode) {
        debugPrint('=== UNEXPECTED ERROR ===');
        debugPrint('Error: $e');
      }
      return ApiResponse(
        httpCode: -1,
        result: false,
        message: 'An unexpected error occurred: ${e.toString()}',
      );
    }
  }
}
