import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import 'package:on_hrm/configs/api_configs.dart';
import 'package:on_hrm/core/models/profile_info/update_profile_image_model.dart';
import 'package:on_hrm/data/service/api_response.dart';
import 'package:on_hrm/core/platform/picked_file_upload.dart';

/// Repository for updating profile image
class UpdateProfileImageRepository {
  /// Update Profile Image
  static Future<ApiResponse<UpdateProfileImageResponse>> updateProfileImage({
    required String imagePath,
  }) async {
    try {
      if (kDebugMode) {
        debugPrint('=== UPDATE PROFILE IMAGE REQUEST ===');
        debugPrint('Image Path: $imagePath');
      }

      // Create form data with the image file
      FormData formData = FormData.fromMap({
        /*
         * This one goes through FileUploadService::image(), which returns ''
         * when the client-supplied extension is not in its allow-list - so a
         * missing extension meant the avatar upload returned 200 and changed
         * nothing at all.
         */
        'avatar': await multipartFromPickedFile(imagePath, basename: 'avatar'),
      });

      var response = await ApiConfig.getDio()!.post(
        "/update-profile-image",
        data: formData,
        options: Options(headers: {'Content-Type': 'multipart/form-data'}),
      );

      if (kDebugMode) {
        debugPrint('=== UPDATE PROFILE IMAGE RESPONSE ===');
        debugPrint('Status Code: ${response.statusCode}');
        debugPrint('Response Data: ${response.data}');
      }

      // Handle successful response
      if (response.statusCode == 200 || response.statusCode == 201) {
        try {
          // Parse the response
          UpdateProfileImageResponse obj;
          if (response.data is String) {
            obj = updateProfileImageResponseFromJson(response.data);
          } else {
            obj = UpdateProfileImageResponse.fromJson(
              response.data as Map<String, dynamic>,
            );
          }

          if (kDebugMode) {
            debugPrint('Parsed Response - Success: ${obj.success}');
            debugPrint('Parsed Response - Message: ${obj.message}');
          }

          return ApiResponse(
            httpCode: response.statusCode,
            result: obj.success ?? false,
            message: obj.message ?? 'Profile image updated successfully',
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
          message: 'Failed to update profile image',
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
          String errorMessage = 'Failed to update profile image';

          if (errorData is Map<String, dynamic>) {
            if (errorData.containsKey('message')) {
              errorMessage = errorData['message'];
            } else if (errorData.containsKey('error')) {
              errorMessage = errorData['error'];
            } else if (errorData.containsKey('errors')) {
              // Handle validation errors
              var errors = errorData['errors'];
              if (errors is Map) {
                errorMessage = errors.values.first.toString();
              }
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
