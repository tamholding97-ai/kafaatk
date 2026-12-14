import 'dart:convert';

import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import 'package:on_hrm/configs/api_configs.dart';
import 'package:on_hrm/core/models/employee_directory/employee_directory_list_model.dart';
import 'package:on_hrm/core/models/employee_directory/designation_list_model.dart';
import 'package:on_hrm/data/service/api_response.dart';

class EmployeeDirectoryRepository {
  /// Employee Directory -----------------
  static Future<ApiResponse<EmployeeDirectoryListModel>> getEmployeeDirectory({
    int page = 1,
    int perPage = 20,
    String? search,
    int? designationId,
    String? department,
    String? status,
  }) async {
    try {
      // Build query parameters
      Map<String, dynamic> queryParams = {'page': page, 'per_page': perPage};

      if (search != null && search.isNotEmpty) {
        queryParams['search'] = search;
      }
      if (designationId != null) {
        queryParams['designation_id'] = designationId;
      }
      if (department != null && department.isNotEmpty) {
        queryParams['department'] = department;
      }
      if (status != null && status.isNotEmpty) {
        queryParams['status'] = status;
      }

      if (kDebugMode) {
        debugPrint('=== Employee Directory REQUEST ===');
        debugPrint('Query Parameters: $queryParams');
      }

      var response = await ApiConfig.getDio()!.get(
        "/employee-directorie",
        queryParameters: queryParams,
      );
      if (kDebugMode) {
        debugPrint('=== Employee Directory RESPONSE ===');
        debugPrint('Status Code: ${response.statusCode}');
        debugPrint('Response Data: ${response.data}');
      }

      // Handle successful response
      if (response.statusCode == 200 || response.statusCode == 201) {
        try {
          // Parse the response
          var obj = employeeDirectoryListModelFromJson(
            jsonEncode(response.data),
          );

          if (kDebugMode) {
            debugPrint('Parsed Response - Success: ${obj.success}');
            debugPrint('Parsed Response - Message: ${obj.message}');
            debugPrint('Parsed Response - Data: ${obj.data}');
          }

          return ApiResponse(
            httpCode: response.statusCode,
            result: obj.success ?? false,
            message: obj.message ?? '',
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
        var obj = employeeDirectoryListModelFromJson(jsonEncode(response.data));
        return ApiResponse(
          httpCode: response.statusCode,
          result: false,
          message: obj.message ?? 'Login failed',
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
          String errorMessage = 'Data Failed';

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

  /// Designation List -----------------
  static Future<ApiResponse<DesignationListModel>> getDesignationList() async {
    try {
      if (kDebugMode) {
        debugPrint('=== Designation List REQUEST ===');
      }

      var response = await ApiConfig.getDio()!.get("/designations");

      if (kDebugMode) {
        debugPrint('=== Designation List RESPONSE ===');
        debugPrint('Status Code: ${response.statusCode}');
        debugPrint('Response Data: ${response.data}');
      }

      // Handle successful response
      if (response.statusCode == 200 || response.statusCode == 201) {
        try {
          // Parse the response
          var obj = designationListModelFromJson(jsonEncode(response.data));

          if (kDebugMode) {
            debugPrint('Parsed Response - Success: ${obj.success}');
            debugPrint('Parsed Response - Message: ${obj.message}');
            debugPrint('Parsed Response - Data Count: ${obj.data?.length}');
          }

          return ApiResponse(
            httpCode: response.statusCode,
            result: obj.success ?? false,
            message: obj.message ?? '',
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
        var obj = designationListModelFromJson(jsonEncode(response.data));
        return ApiResponse(
          httpCode: response.statusCode,
          result: false,
          message: obj.message ?? 'Failed to fetch designation list',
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
          String errorMessage = 'Failed to fetch designation list';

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
