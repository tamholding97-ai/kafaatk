import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import 'package:on_hrm/configs/api_configs.dart';
import 'package:on_hrm/core/models/attendance_report/attendance_report_model.dart';
import 'package:on_hrm/data/service/api_response.dart';

class MonthlyReportRepository {
  /// Fetch monthly attendance report
  static Future<ApiResponse<MonthlyAttendanceReportModel>>
  getMonthlyAttendanceReport({
    required String month,
    required String year,
    int page = 1,
    int perPage = 15,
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
}
