import 'package:flutter/foundation.dart';
import 'package:dio/dio.dart';
import 'package:on_hrm/configs/api_configs.dart';
import 'package:on_hrm/core/models/break_start_end/break_start_request.dart';
import 'package:on_hrm/core/models/break_start_end/break_start_response.dart';
import 'package:on_hrm/core/models/break_start_end/break_end_request.dart';
import 'package:on_hrm/core/models/break_start_end/break_end_response.dart';
import 'package:on_hrm/data/service/api_response.dart';

class BreakStartEndRepository {
  /// Break Start API -----------------
  static Future<ApiResponse<BreakStartResponse>> breakStartAPI({
    String? remark,
    String? utcDate,
    String? utcTime,
    String? timeZone,
    String? timeZoneOffset,
    int? timeZoneOffsetMinutes,
  }) async {
    try {
      final requestData = BreakStartRequest(
        remark: remark ?? "",
        utcDate: utcDate,
        utcTime: utcTime,
        timeZone: timeZone,
        timeZoneOffset: timeZoneOffset,
        timeZoneOffsetMinutes: timeZoneOffsetMinutes,
      );

      if (kDebugMode) {
        debugPrint('=== BREAK START REQUEST ===');
        debugPrint('Request Data: ${requestData.toJson()}');
      }

      var response = await ApiConfig.getDio()!.post(
        "/attendance/break-start",
        data: requestData.toJson(),
      );

      if (kDebugMode) {
        debugPrint('=== BREAK START RESPONSE ===');
        debugPrint('Status Code: ${response.statusCode}');
        debugPrint('Response Data: ${response.data}');
      }

      // Handle successful response
      if (response.statusCode == 200 || response.statusCode == 201) {
        try {
          // Parse the response
          BreakStartResponse obj;
          if (response.data is String) {
            obj = breakStartResponseFromJson(response.data);
          } else {
            obj = BreakStartResponse.fromJson(
              response.data as Map<String, dynamic>,
            );
          }

          if (kDebugMode) {
            debugPrint('Parsed Response - Success: ${obj.success}');
            debugPrint('Parsed Response - Message: ${obj.message}');
            debugPrint('Break Start Time: ${obj.data?.startTime}');
          }

          return ApiResponse(
            httpCode: response.statusCode,
            result: obj.success ?? false,
            message: obj.message ?? 'Break started successfully',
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
            message: 'Error parsing break start response',
          );
        }
      } else {
        // Handle non-200 responses
        if (kDebugMode) {
          debugPrint('Break Start failed with status: ${response.statusCode}');
          debugPrint('Response: ${response.data}');
        }

        // Try to parse error response to get the actual error message
        String errorMessage = 'Break start failed';
        try {
          if (response.data is Map<String, dynamic>) {
            final errorData = response.data as Map<String, dynamic>;
            if (errorData.containsKey('message')) {
              errorMessage = errorData['message'];
            }
          }
        } catch (e) {
          if (kDebugMode) {
            debugPrint('Error parsing break start error response: $e');
          }
        }

        return ApiResponse(
          httpCode: response.statusCode,
          result: false,
          message: errorMessage,
        );
      }
    } on DioException catch (e) {
      if (kDebugMode) {
        debugPrint('=== BREAK START DIO EXCEPTION ===');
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

          // Try to parse JSON error response
          var errorData = e.response!.data;
          String errorMessage = 'Break start failed';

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
            message: 'Break start failed',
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
    } catch (e, stackTrace) {
      if (kDebugMode) {
        debugPrint('Exception in breakStartAPI: $e');
        debugPrint('Stack Trace: $stackTrace');
      }
      return ApiResponse(
        httpCode: 0,
        result: false,
        message: 'Network error: ${e.toString()}',
      );
    }
  }

  /// Break End API -----------------
  static Future<ApiResponse<BreakEndResponse>> breakEndAPI({
    String? remark,
    String? utcDate,
    String? utcTime,
    String? timeZone,
    String? timeZoneOffset,
    int? timeZoneOffsetMinutes,
  }) async {
    try {
      final requestData = BreakEndRequest(
        remark: remark ?? "",
        utcDate: utcDate,
        utcTime: utcTime,
        timeZone: timeZone,
        timeZoneOffset: timeZoneOffset,
        timeZoneOffsetMinutes: timeZoneOffsetMinutes,
      );

      if (kDebugMode) {
        debugPrint('=== BREAK END REQUEST ===');
        debugPrint('Request Data: ${requestData.toJson()}');
      }

      var response = await ApiConfig.getDio()!.post(
        "/attendance/break-end",
        data: requestData.toJson(),
      );

      if (kDebugMode) {
        debugPrint('=== BREAK END RESPONSE ===');
        debugPrint('Status Code: ${response.statusCode}');
        debugPrint('Response Data: ${response.data}');
      }

      // Handle successful response
      if (response.statusCode == 200 || response.statusCode == 201) {
        try {
          // Parse the response
          BreakEndResponse obj;
          if (response.data is String) {
            obj = breakEndResponseFromJson(response.data);
          } else {
            obj = BreakEndResponse.fromJson(
              response.data as Map<String, dynamic>,
            );
          }

          if (kDebugMode) {
            debugPrint('Parsed Response - Success: ${obj.success}');
            debugPrint('Parsed Response - Message: ${obj.message}');
            debugPrint('Break End Time: ${obj.data?.endTime}');
            debugPrint('Total Break Time: ${obj.data?.totalBreakTime}');
          }

          return ApiResponse(
            httpCode: response.statusCode,
            result: obj.success ?? false,
            message: obj.message ?? 'Break ended successfully',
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
            message: 'Error parsing break end response',
          );
        }
      } else {
        // Handle non-200 responses
        if (kDebugMode) {
          debugPrint('Break End failed with status: ${response.statusCode}');
          debugPrint('Response: ${response.data}');
        }

        // Try to parse error response to get the actual error message
        String errorMessage = 'Break end failed';
        try {
          if (response.data is Map<String, dynamic>) {
            final errorData = response.data as Map<String, dynamic>;
            if (errorData.containsKey('message')) {
              errorMessage = errorData['message'];
            }
          }
        } catch (e) {
          if (kDebugMode) {
            debugPrint('Error parsing break end error response: $e');
          }
        }

        return ApiResponse(
          httpCode: response.statusCode,
          result: false,
          message: errorMessage,
        );
      }
    } on DioException catch (e) {
      if (kDebugMode) {
        debugPrint('=== BREAK END DIO EXCEPTION ===');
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

          // Try to parse JSON error response
          var errorData = e.response!.data;
          String errorMessage = 'Break end failed';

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
            message: 'Break end failed',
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
    } catch (e, stackTrace) {
      if (kDebugMode) {
        debugPrint('Exception in breakEndAPI: $e');
        debugPrint('Stack Trace: $stackTrace');
      }
      return ApiResponse(
        httpCode: 0,
        result: false,
        message: 'Network error: ${e.toString()}',
      );
    }
  }
}
