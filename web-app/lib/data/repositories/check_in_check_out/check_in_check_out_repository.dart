import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import 'package:on_hrm/configs/api_configs.dart';
import 'package:on_hrm/core/models/check_in_check_out/check_in_request.dart';
import 'package:on_hrm/core/models/check_in_check_out/check_in_response.dart';
import 'package:on_hrm/core/models/check_in_check_out/check_out_request.dart';
import 'package:on_hrm/core/models/check_in_check_out/check_out_response.dart';
import 'package:on_hrm/data/service/api_response.dart';
import 'package:on_hrm/core/platform/picked_file_upload.dart';
import 'package:on_hrm/core/platform/platform_flags.dart';

class CheckInCheckOutRepository {
  /// Check In API -----------------
  static Future<ApiResponse<CheckInResponse>> checkInAPI({
    required String latitude,
    required String longitude,
    String? reason,
    String? selfieImagePath,
    String? utcDate,
    String? utcTime,
    String? timeZone,
    String? timeZoneOffset,
    int? timeZoneOffsetMinutes,
  }) async {
    try {
      if (kDebugMode) {
        debugPrint('=== CHECK IN REQUEST ===');
        debugPrint('Latitude: $latitude');
        debugPrint('Longitude: $longitude');
        debugPrint('Reason: ${reason ?? ""}');
        debugPrint('Selfie Image Path: ${selfieImagePath ?? "None"}');
        debugPrint('UTC Date: ${utcDate ?? "Not provided"}');
        debugPrint('UTC Time: ${utcTime ?? "Not provided"}');
        debugPrint('Time Zone: ${timeZone ?? "Not provided"}');
        debugPrint('Time Zone Offset: ${timeZoneOffset ?? "Not provided"}');
        debugPrint(
          'Time Zone Offset Minutes: ${timeZoneOffsetMinutes?.toString() ?? "Not provided"}',
        );
      }

      dynamic requestData;

      // If selfie image is provided, use FormData
      if (selfieImagePath != null && selfieImagePath.isNotEmpty) {
        final Map<String, dynamic> payload = {
          'latitude': latitude,
          'longitude': longitude,
          'reason': reason ?? "",
          if (utcDate != null) 'utc_date': utcDate,
          if (utcTime != null) 'utc_time': utcTime,
          if (timeZone != null) 'time_zone': timeZone,
          if (timeZoneOffset != null) 'time_zone_offset': timeZoneOffset,
          if (timeZoneOffsetMinutes != null)
            'time_zone_offset_minutes': timeZoneOffsetMinutes,
          ...attestationFields(),
        };

        /*
         * `split('/').last` produced a bare UUID for a web blob: URL - no
         * extension - and FileUploadService gates on the client-supplied
         * extension, so the selfie was accepted and then silently discarded.
         * The extension now comes from the bytes. See picked_file_upload.dart.
         */
        payload['selfie_image'] = await multipartFromPickedFile(
          selfieImagePath,
          basename: 'selfie',
        );

        requestData = FormData.fromMap(payload);

        if (kDebugMode) {
          debugPrint('Using FormData with selfie image');
        }
      } else {
        // Normal JSON request
        requestData = <String, dynamic>{
          ...CheckInRequest(
            latitude: latitude,
            longitude: longitude,
            reason: reason ?? "",
            utcDate: utcDate,
            utcTime: utcTime,
            timeZone: timeZone,
            timeZoneOffset: timeZoneOffset,
            timeZoneOffsetMinutes: timeZoneOffsetMinutes,
          ).toJson(),
          ...attestationFields(),
        };

        if (kDebugMode) {
          debugPrint('Request Data: $requestData');
        }
      }

      var response = await ApiConfig.getDio()!.post(
        "/attendance/checkin",
        data: requestData,
        options:
            selfieImagePath != null && selfieImagePath.isNotEmpty
                ? Options(headers: {'Content-Type': 'multipart/form-data'})
                : null,
      );

      if (kDebugMode) {
        debugPrint('=== CHECK IN RESPONSE ===');
        debugPrint('Status Code: ${response.statusCode}');
        debugPrint('Response Data: ${response.data}');
      }

      // Handle successful response
      if (response.statusCode == 200 || response.statusCode == 201) {
        try {
          CheckInResponse obj;
          if (response.data is String) {
            obj = checkInResponseFromJson(response.data);
          } else {
            obj = CheckInResponse.fromJson(
              response.data as Map<String, dynamic>,
            );
          }

          return ApiResponse(
            httpCode: response.statusCode,
            result: obj.success ?? false,
            message: obj.message ?? 'Check-in successful',
            data: obj,
          );
        } catch (parseError, stackTrace) {
          if (kDebugMode) {
            debugPrint('Check-in Parse Error: $parseError');
            debugPrint('Stack Trace: $stackTrace');
          }
          return ApiResponse(
            httpCode: response.statusCode,
            result: false,
            message:
                'Error parsing check-in response: ${parseError.toString()}',
          );
        }
      } else {
        return ApiResponse(
          httpCode: response.statusCode,
          result: false,
          message: 'Check-in failed',
        );
      }
    } on DioException catch (e) {
      if (kDebugMode) {
        debugPrint('=== CHECK-IN DIO EXCEPTION ===');
        debugPrint('Type: ${e.type.name}');
        debugPrint('Message: ${e.message}');
        debugPrint('Response: ${e.response?.data}');
      }

      // Extract user-friendly message from API response
      String userMessage = 'Check-in failed. Please try again.';
      if (e.response?.data != null) {
        try {
          final responseData = e.response!.data;
          if (responseData is Map<String, dynamic> &&
              responseData.containsKey('message')) {
            userMessage = responseData['message'] ?? userMessage;
          }
        } catch (parseError) {
          if (kDebugMode) {
            debugPrint('Error parsing error response: $parseError');
          }
        }
      }

      return ApiResponse(
        httpCode: e.response?.statusCode ?? -1,
        result: false,
        message: userMessage,
      );
    } catch (e) {
      if (kDebugMode) {
        debugPrint('=== CHECK-IN UNEXPECTED ERROR ===');
        debugPrint('Error: $e');
      }
      return ApiResponse(
        httpCode: -1,
        result: false,
        message: 'An unexpected error occurred: ${e.toString()}',
      );
    }
  }

  /// Check Out API -----------------
  static Future<ApiResponse<CheckOutResponse>> checkOutAPI({
    required String latitude,
    required String longitude,
    String? reason,
    String? selfieImagePath,
    String? utcDate,
    String? utcTime,
    String? timeZone,
    String? timeZoneOffset,
    int? timeZoneOffsetMinutes,
    bool? isAutoCheckout,
  }) async {
    try {
      if (kDebugMode) {
        debugPrint('=== CHECK OUT REQUEST ===');
        debugPrint('Latitude: $latitude');
        debugPrint('Longitude: $longitude');
        debugPrint('Reason: ${reason ?? ""}');
        debugPrint('Selfie Image Path: ${selfieImagePath ?? "None"}');
        debugPrint('UTC Date: ${utcDate ?? "Not provided"}');
        debugPrint('UTC Time: ${utcTime ?? "Not provided"}');
        debugPrint('Time Zone: ${timeZone ?? "Not provided"}');
        debugPrint('Time Zone Offset: ${timeZoneOffset ?? "Not provided"}');
        debugPrint(
          'Time Zone Offset Minutes: ${timeZoneOffsetMinutes?.toString() ?? "Not provided"}',
        );
        debugPrint(
          'Is Auto Checkout: ${isAutoCheckout?.toString() ?? "Not provided"}',
        );
      }
      dynamic requestData;

      // If selfie image is provided, use multipart/form-data like check-in
      if (selfieImagePath != null && selfieImagePath.isNotEmpty) {
        final Map<String, dynamic> payload = {
          'latitude': latitude,
          'longitude': longitude,
          'reason': reason ?? "",
          if (utcDate != null) 'utc_date': utcDate,
          if (utcTime != null) 'utc_time': utcTime,
          if (timeZone != null) 'time_zone': timeZone,
          if (timeZoneOffset != null) 'time_zone_offset': timeZoneOffset,
          if (timeZoneOffsetMinutes != null)
            'time_zone_offset_minutes': timeZoneOffsetMinutes,
          if (isAutoCheckout != null) 'is_auto_checkout': isAutoCheckout,
          ...attestationFields(),
        };

        // See the note on the check-in path above.
        payload['selfie_image'] = await multipartFromPickedFile(
          selfieImagePath,
          basename: 'selfie',
        );

        requestData = FormData.fromMap(payload);
      } else {
        // Fallback to JSON request when no selfie
        requestData = <String, dynamic>{
          ...CheckOutRequest(
            latitude: latitude,
            longitude: longitude,
            reason: reason ?? "",
            utcDate: utcDate,
            utcTime: utcTime,
            timeZone: timeZone,
            timeZoneOffset: timeZoneOffset,
            timeZoneOffsetMinutes: timeZoneOffsetMinutes,
            isAutoCheckout: isAutoCheckout,
          ).toJson(),
          ...attestationFields(),
        };
      }

      if (kDebugMode) {
        if (requestData is FormData) {
          debugPrint('Using FormData with selfie image');
        } else {
          debugPrint('Request Data: $requestData');
        }
      }

      var response = await ApiConfig.getDio()!.post(
        "/attendance/checkout",
        data: requestData,
        options:
            selfieImagePath != null && selfieImagePath.isNotEmpty
                ? Options(headers: {'Content-Type': 'multipart/form-data'})
                : null,
      );

      if (kDebugMode) {
        debugPrint('=== CHECK OUT RESPONSE ===');
        debugPrint('Status Code: ${response.statusCode}');
        debugPrint('Response Data: ${response.data}');
      }

      // Handle successful response
      if (response.statusCode == 200 || response.statusCode == 201) {
        try {
          CheckOutResponse obj;
          if (response.data is String) {
            obj = checkOutResponseFromJson(response.data);
          } else {
            obj = CheckOutResponse.fromJson(
              response.data as Map<String, dynamic>,
            );
          }

          return ApiResponse(
            httpCode: response.statusCode,
            result: obj.success ?? false,
            message: obj.message ?? 'Check-out successful',
            data: obj,
          );
        } catch (parseError, stackTrace) {
          if (kDebugMode) {
            debugPrint('Check-out Parse Error: $parseError');
            debugPrint('Stack Trace: $stackTrace');
          }
          return ApiResponse(
            httpCode: response.statusCode,
            result: false,
            message:
                'Error parsing check-out response: ${parseError.toString()}',
          );
        }
      } else {
        return ApiResponse(
          httpCode: response.statusCode,
          result: false,
          message: 'Check-out failed',
        );
      }
    } on DioException catch (e) {
      if (kDebugMode) {
        debugPrint('=== CHECK-OUT DIO EXCEPTION ===');
        debugPrint('Type: ${e.type.name}');
        debugPrint('Message: ${e.message}');
        debugPrint('Response: ${e.response?.data}');
      }

      // Extract user-friendly message from API response
      String userMessage = 'Check-out failed. Please try again.';
      if (e.response?.data != null) {
        try {
          final responseData = e.response!.data;
          if (responseData is Map<String, dynamic> &&
              responseData.containsKey('message')) {
            userMessage = responseData['message'] ?? userMessage;
          }
        } catch (parseError) {
          if (kDebugMode) {
            debugPrint('Error parsing error response: $parseError');
          }
        }
      }

      return ApiResponse(
        httpCode: e.response?.statusCode ?? -1,
        result: false,
        message: userMessage,
      );
    } catch (e) {
      if (kDebugMode) {
        debugPrint('=== CHECK-OUT UNEXPECTED ERROR ===');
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
