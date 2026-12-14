import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import 'package:on_hrm/configs/api_configs.dart';
import 'package:on_hrm/core/models/attendance_report/attendance_report_model.dart';
import 'package:on_hrm/data/service/api_response.dart';

class AttendanceReportRepository {
  /// Fetch daily attendance report
  static Future<ApiResponse<AttendanceReportModel>> getDailyAttendanceReport({
    required String startDate,
    required String endDate,
    int page = 1,
    int perPage = 15,
  }) async {
    try {
      var response = await ApiConfig.getDio()!.get(
        "/attendance/daily-reports",
        queryParameters: {
          'start_date': startDate,
          'end_date': endDate,
          'page': page,
          'per_page': perPage,
        },
      );

      if (kDebugMode) {
        debugPrint('=== DAILY ATTENDANCE RESPONSE ===');
        debugPrint('Status Code: ${response.statusCode}');
        debugPrint('Response Data: ${response.data}');
      }

      // Handle successful response
      if (response.statusCode == 200 || response.statusCode == 201) {
        try {
          AttendanceReportModel obj;
          if (response.data is String) {
            // Handle string response if needed
            throw Exception(
              'String response not supported for attendance report',
            );
          } else {
            obj = AttendanceReportModel.fromJson(
              response.data as Map<String, dynamic>,
            );
          }

          if (kDebugMode) {
            debugPrint('Parsed Response - Success: ${obj.success}');
            debugPrint('Parsed Response - Message: ${obj.message}');
            debugPrint('Items Count: ${obj.data.items.length}');
          }

          return ApiResponse(
            httpCode: response.statusCode,
            result: obj.success,
            message: obj.message,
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
        return ApiResponse(
          httpCode: response.statusCode,
          result: false,
          message: 'Failed to fetch daily attendance report',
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

      return ApiResponse(
        httpCode: e.response?.statusCode ?? -1,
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

  /// Fetch monthly attendance report
  static Future<ApiResponse<MonthlyAttendanceReportModel>>
  getMonthlyAttendanceReport({
    required String month,
    required String year,
  }) async {
    try {
      var response = await ApiConfig.getDio()!.get(
        "/attendance/monthly-reports",
        queryParameters: {'month': '$month-$year'},
      );

      if (kDebugMode) {
        debugPrint('=== MONTHLY ATTENDANCE RESPONSE ===');
        debugPrint('Status Code: ${response.statusCode}');
        debugPrint('Response Data: ${response.data}');
      }

      // Handle successful response
      if (response.statusCode == 200 || response.statusCode == 201) {
        try {
          MonthlyAttendanceReportModel obj;
          if (response.data is String) {
            throw Exception(
              'String response not supported for monthly attendance report',
            );
          } else {
            obj = MonthlyAttendanceReportModel.fromJson(
              response.data as Map<String, dynamic>,
            );
          }

          return ApiResponse(
            httpCode: response.statusCode,
            result: obj.success,
            message: obj.message,
            data: obj,
          );
        } catch (parseError) {
          if (kDebugMode) {
            debugPrint('Parse Error: $parseError');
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
          message: 'Failed to fetch monthly attendance report',
        );
      }
    } on DioException catch (e) {
      if (kDebugMode) {
        debugPrint('=== DIO EXCEPTION ===');
        debugPrint('Type: ${e.type.name}');
        debugPrint('Message: ${e.message}');
      }

      return ApiResponse(
        httpCode: e.response?.statusCode ?? -1,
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

  /// Fetch attendance summary
  static Future<ApiResponse<Map<String, dynamic>>> getAttendanceSummary({
    required String startDate,
    required String endDate,
  }) async {
    try {
      var response = await ApiConfig.getDio()!.get(
        "/attendance/summary",
        queryParameters: {'start_date': startDate, 'end_date': endDate},
      );

      if (kDebugMode) {
        debugPrint('=== ATTENDANCE SUMMARY RESPONSE ===');
        debugPrint('Status Code: ${response.statusCode}');
        debugPrint('Response Data: ${response.data}');
      }

      // Handle successful response
      if (response.statusCode == 200 || response.statusCode == 201) {
        try {
          Map<String, dynamic> data;
          if (response.data is String) {
            throw Exception(
              'String response not supported for attendance summary',
            );
          } else {
            data = response.data as Map<String, dynamic>;
          }

          return ApiResponse(
            httpCode: response.statusCode,
            result: true,
            message: 'Attendance summary loaded successfully',
            data: data,
          );
        } catch (parseError) {
          if (kDebugMode) {
            debugPrint('Parse Error: $parseError');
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
          message: 'Failed to fetch attendance summary',
        );
      }
    } on DioException catch (e) {
      if (kDebugMode) {
        debugPrint('=== DIO EXCEPTION ===');
        debugPrint('Type: ${e.type.name}');
        debugPrint('Message: ${e.message}');
      }

      return ApiResponse(
        httpCode: e.response?.statusCode ?? -1,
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
