import 'dart:convert';

import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import 'package:on_hrm/configs/api_configs.dart';
import 'package:on_hrm/core/models/leave_summary/leave_summary_response.dart';
import 'package:on_hrm/data/service/api_response.dart';

class LeaveSummaryRepository {
  /// Leave Request History API -----------------
  static Future<ApiResponse<LeaveSummaryResponse>> getLeaveHistory({
    int page = 1,
    int perPage = 10,
  }) async {
    try {
      // Build query parameters
      Map<String, dynamic> queryParams = {'page': page, 'per_page': perPage};

      if (kDebugMode) {
        debugPrint('=== Leave History REQUEST ===');
        debugPrint('Query Parameters: $queryParams');
      }

      var response = await ApiConfig.getDio()!.get(
        "/leave-request/history",
        queryParameters: queryParams,
      );

      if (kDebugMode) {
        debugPrint('=== Leave History RESPONSE ===');
        debugPrint('Status Code: ${response.statusCode}');
        debugPrint('Response Data: ${response.data}');
      }

      // Handle successful response
      if (response.statusCode == 200 || response.statusCode == 201) {
        try {
          // Parse the response
          var obj = leaveSummaryResponseFromJson(jsonEncode(response.data));

          if (kDebugMode) {
            debugPrint('Parsed Response - Success: ${obj.success}');
            debugPrint('Parsed Response - Message: ${obj.message}');
            debugPrint(
              'Parsed Response - Items Count: ${obj.data?.items?.length}',
            );
          }

          return ApiResponse(
            httpCode: response.statusCode,
            result: obj.success ?? false,
            message: obj.message ?? 'Leave request history',
            data: obj,
          );
        } catch (parseError) {
          if (kDebugMode) {
            debugPrint('Parse Error: $parseError');
          }
          return ApiResponse(
            httpCode: response.statusCode,
            result: false,
            message: 'Error parsing response',
          );
        }
      } else {
        // Handle non-200 responses
        var obj = leaveSummaryResponseFromJson(jsonEncode(response.data));
        return ApiResponse(
          httpCode: response.statusCode,
          result: false,
          message: obj.message ?? 'Failed to fetch leave history',
          data: obj,
        );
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
          // Try to parse error response
          var errorData = e.response!.data;
          String errorMessage = 'Failed to fetch leave history';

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
            message: 'Something Went Wrong',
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
