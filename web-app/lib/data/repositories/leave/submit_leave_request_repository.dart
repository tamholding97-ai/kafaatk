import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import 'package:on_hrm/configs/api_configs.dart';
import 'package:on_hrm/core/models/leave/leave_request_submission.dart';
import 'package:on_hrm/data/service/api_response.dart';
import 'package:on_hrm/core/platform/picked_file_upload.dart';

class SubmitLeaveRequestRepository {
  /// Submit Leave Request
  static Future<ApiResponse<LeaveRequestSubmissionResponse>>
  submitLeaveRequest({
    required int leaveAssignId,
    required String startDate,
    String? endDate,
    int? substituteId,
    String? reason,
    String? attachmentPath,
  }) async {
    try {
      final requestData = LeaveRequestSubmission(
        leaveAssignId: leaveAssignId,
        startDate: startDate,
        endDate: endDate ?? startDate,
        substituteId: substituteId,
        reason: reason,
        attachmentPath: attachmentPath,
      );

      if (kDebugMode) {
        debugPrint('=== LEAVE REQUEST SUBMISSION (FORM-DATA) ===');
        debugPrint('leave_assign_id: ${requestData.leaveAssignId}');
        debugPrint('leave_from: ${requestData.startDate}');
        debugPrint('leave_to: ${requestData.endDate}');
        debugPrint('substitute_id: ${requestData.substituteId}');
        debugPrint('reason: ${requestData.reason}');
        debugPrint('file: ${requestData.attachmentPath ?? 'none'}');
      }

      final formData = FormData.fromMap({
        'leave_assign_id': requestData.leaveAssignId,
        if (requestData.substituteId != null)
          'substitute_id': requestData.substituteId,
        'leave_from': requestData.startDate,
        'leave_to': requestData.endDate,
        if (requestData.reason != null && requestData.reason!.isNotEmpty)
          'reason': requestData.reason,
        if (requestData.attachmentPath != null &&
            requestData.attachmentPath!.isNotEmpty)
          // fromFile throws on web (dio_web_adapter declares it Never), and
          // a blob: URL has no basename to derive an extension from - which
          // FileUploadService needs. See picked_file_upload.dart.
          'file': await multipartFromPickedFile(
            requestData.attachmentPath!,
            basename: 'attachment',
          ),
      });

      var response = await ApiConfig.getDio()!.post(
        "/leave-request/store",
        data: formData,
      );

      if (kDebugMode) {
        debugPrint('=== LEAVE REQUEST SUBMISSION RESPONSE ===');
        debugPrint('Status Code: ${response.statusCode}');
        debugPrint('Response Data: ${response.data}');
      }

      // Handle successful response
      if (response.statusCode == 200 || response.statusCode == 201) {
        try {
          // Parse the response
          LeaveRequestSubmissionResponse obj;
          if (response.data is String) {
            obj = leaveRequestSubmissionResponseFromJson(response.data);
          } else {
            obj = LeaveRequestSubmissionResponse.fromJson(
              response.data as Map<String, dynamic>,
            );
          }

          if (kDebugMode) {
            debugPrint('Parsed Response - Success: ${obj.success}');
            debugPrint('Parsed Response - Message: ${obj.message}');
            debugPrint('Leave Request ID: ${obj.data?.id}');
          }

          return ApiResponse(
            httpCode: response.statusCode,
            result: obj.success ?? false,
            message: obj.message ?? 'Leave request submitted successfully',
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
          message: 'Failed to submit leave request',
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
          String errorMessage = 'Failed to submit leave request';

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
