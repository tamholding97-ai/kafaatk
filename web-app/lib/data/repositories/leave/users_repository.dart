import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import 'package:on_hrm/configs/api_configs.dart';
import 'package:on_hrm/core/models/leave/users_response.dart';
import 'package:on_hrm/data/service/api_response.dart';

/// Repository for fetching users/employees data
class UsersRepository {
  /// Get Users/Employees List for Substitute Selection
  static Future<ApiResponse<UsersResponse>> getUsers() async {
    try {
      if (kDebugMode) {
        debugPrint('=== USERS REQUEST ===');
      }

      var response = await ApiConfig.getDio()!.get("/users");

      if (kDebugMode) {
        debugPrint('=== USERS RESPONSE ===');
        debugPrint('Status Code: ${response.statusCode}');
        debugPrint('Response Data: ${response.data}');
      }

      // Handle successful response
      if (response.statusCode == 200 || response.statusCode == 201) {
        try {
          // Parse the response
          UsersResponse obj;
          if (response.data is String) {
            obj = usersResponseFromJson(response.data);
          } else {
            obj = UsersResponse.fromJson(response.data as Map<String, dynamic>);
          }

          if (kDebugMode) {
            debugPrint('Parsed Response - Success: ${obj.success}');
            debugPrint('Parsed Response - Message: ${obj.message}');
            debugPrint('Users Count: ${obj.data?.length ?? 0}');
          }

          return ApiResponse(
            httpCode: response.statusCode,
            result: obj.success ?? false,
            message: obj.message ?? 'Users loaded successfully',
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
          message: 'Failed to load users',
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
          String errorMessage = 'Failed to load users';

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
