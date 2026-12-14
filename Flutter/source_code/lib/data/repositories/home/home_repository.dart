import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import 'package:on_hrm/configs/api_configs.dart';
import 'package:on_hrm/core/models/dashboard/dashboard_response.dart';
import 'package:on_hrm/data/service/api_response.dart';

class HomeRepository {
  /// Home API -----------------
  static Future<ApiResponse<HomeResponse>> getHomeData() async {
    try {
      var response = await ApiConfig.getDio()!.get("/dashboard");

      if (kDebugMode) {
        debugPrint('=== HOME RESPONSE ===');
        debugPrint('Status Code: ${response.statusCode}');
        debugPrint('Response Data: ${response.data}');
      }

      // Handle successful response
      if (response.statusCode == 200 || response.statusCode == 201) {
        try {
          // Parse the response - response.data is already a Map
          HomeResponse obj;
          if (response.data is String) {
            obj = homeResponseFromJson(response.data);
          } else {
            obj = HomeResponse.fromJson(response.data as Map<String, dynamic>);
          }

          if (kDebugMode) {
            debugPrint('Parsed Response - Success: ${obj.success}');
            debugPrint('Parsed Response - Message: ${obj.message}');
            debugPrint('Check-in Info: ${obj.data?.checkInInfo?.toJson()}');
            debugPrint('Today Log: ${obj.data?.todayTimeLog?.toJson()}');
            debugPrint(
              'Month Report: ${obj.data?.currentMonthReport?.toJson()}',
            );
          }

          return ApiResponse(
            httpCode: response.statusCode,
            result: obj.success ?? false,
            message: obj.message ?? 'Dashboard data loaded successfully',
            data: obj,
          );
        } catch (parseError, stackTrace) {
          if (kDebugMode) {
            debugPrint('Parse Error: $parseError');
            debugPrint('Stack Trace: $stackTrace');
            debugPrint('Raw Response Data: ${response.data}');
          }
          return ApiResponse(
            httpCode: response.statusCode,
            result: false,
            message: 'Error parsing response: ${parseError.toString()}',
          );
        }
      } else {
        // Handle non-200 responses
        try {
          HomeResponse obj;
          if (response.data is String) {
            obj = homeResponseFromJson(response.data);
          } else {
            obj = HomeResponse.fromJson(response.data as Map<String, dynamic>);
          }
          return ApiResponse(
            httpCode: response.statusCode,
            result: false,
            message: obj.message ?? 'Failed to load dashboard',
            data: obj,
          );
        } catch (e) {
          return ApiResponse(
            httpCode: response.statusCode,
            result: false,
            message: 'Failed to load dashboard',
          );
        }
      }
    } on DioException catch (e) {
      if (kDebugMode) {
        debugPrint('=== DIO EXCEPTION ===');
        debugPrint('Type: ${e.type.name}');
        debugPrint('Message: ${e.message}');
        debugPrint('Response: ${e.response?.data}');
        debugPrint('Status Code: ${e.response?.statusCode}');
      }

      // Handle bad response (4xx, 5xx)
      if (e.type == DioExceptionType.badResponse && e.response != null) {
        try {
          if (kDebugMode) {
            debugPrint('Bad Response Data: ${e.response!.data}');
          }

          // Check if response is HTML (server error page)
          if (e.response!.data is String &&
              ((e.response!.data as String).contains('<html') ||
                  (e.response!.data as String).contains('<script'))) {
            String errorMessage;
            if (e.response!.statusCode == 500) {
              errorMessage =
                  'Server error. Please contact support or try again later.';
            } else if (e.response!.statusCode == 401) {
              errorMessage = 'Unauthorized. Please login again.';
            } else if (e.response!.statusCode == 404) {
              errorMessage = 'Service not found. Please check your connection.';
            } else {
              errorMessage =
                  'Server error (${e.response!.statusCode}). Please try again.';
            }

            return ApiResponse(
              httpCode: e.response!.statusCode,
              result: false,
              message: errorMessage,
            );
          }

          // Try to parse JSON error response
          var errorData = e.response!.data;
          String errorMessage = 'Failed to load dashboard';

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
          if (kDebugMode) {
            debugPrint('Error Parse Failed: $parseError');
          }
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

      // Handle other network errors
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
