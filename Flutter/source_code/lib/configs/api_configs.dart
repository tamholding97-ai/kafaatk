import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import 'package:on_hrm/core/constants/app_constants.dart';
import 'package:on_hrm/core/tenant/tenant_store.dart';
import 'package:on_hrm/data/local/shared_pref.dart';
import 'package:on_hrm/core/services/auth_error_handler.dart';
import '../core/services/workspace_suspended_handler.dart';

class ApiConfig {
  static Dio? _dio;

  static Dio? getDio() {
    if (_dio == null) {
      BaseOptions options = BaseOptions(
        // Per-workspace, not a single compile-time host.
        //
        // The base URL is captured ONCE into BaseOptions, so anything that
        // changes the bound workspace - scanning a company QR, switching
        // company, logging out - must call resetDio() or requests keep going
        // to the previous tenant's server while carrying the new tenant's
        // bearer token. That combination is exactly how offline punches used
        // to sync to the wrong company.
        baseUrl: TenantStore.apiBaseUrl ?? AppConstants.apiBaseUrl,
        headers: {
          Headers.contentTypeHeader: Headers.jsonContentType,
          Headers.acceptHeader: Headers.jsonContentType,
        },
        connectTimeout: const Duration(
          seconds: 15,
        ), // 15 seconds for connection
        receiveTimeout: const Duration(
          seconds: 20,
        ), // 20 seconds for receiving data
        sendTimeout: const Duration(seconds: 15), // 15 seconds for sending data
      );

      _dio = Dio(options);

      _dio!.interceptors.add(
        InterceptorsWrapper(
          onRequest: (options, handler) async {
            if (kDebugMode) {
              debugPrint('=== API REQUEST ===');
              debugPrint('Base Url : ${options.baseUrl}');
              debugPrint('End Point : ${options.path}');
              debugPrint('Full URL : ${options.baseUrl}${options.path}');
              debugPrint('Method : ${options.method}');
              debugPrint('Headers : ${options.headers}');
              debugPrint('Data : ${options.data}');
              debugPrint('==================');
            }

            var token = await SharedPref.getValue(SharedPref.keyAuthToken);
            if (token != null && token.isNotEmpty) {
              if (kDebugMode) {
                debugPrint("Token found: $token");
              }
              options.headers['Authorization'] = "Bearer $token";
            }
            return handler.next(options);
          },
          onResponse: (response, handler) {
            if (kDebugMode) {
              debugPrint('=== API RESPONSE ===');
              debugPrint('Status Code: ${response.statusCode}');
              debugPrint('Response data : ${response.data}');
              debugPrint('====================');
            }
            return handler.next(response);
          },
          onError: (DioException e, handler) async {
            if (kDebugMode) {
              debugPrint('=== API ERROR ===');
              debugPrint('Error Type : ${e.type.name}');
              debugPrint('Error Message : ${e.message}');
              debugPrint('Status Code : ${e.response?.statusCode}');
              debugPrint('Error Response : ${e.response?.data}');
              debugPrint(
                'Request URL : ${e.requestOptions.baseUrl}${e.requestOptions.path}',
              );
              debugPrint('=================');
            }

            // Handle 402 - the company's subscription has lapsed.
            //
            // Checked BEFORE 401 and handled entirely separately. A 401 means
            // "we do not know who you are" and ends the session; a 402 means
            // "we know exactly who you are, and your company has not paid".
            // Ending the session here would send the user to a login screen
            // that is itself blocked on a suspended workspace - a loop with no
            // exit - and would discard offline punches that are the employee's
            // own record of hours worked.
            if (WorkspaceSuspendedHandler.matches(
              e.response?.statusCode,
              e.response?.data,
            )) {
              await WorkspaceSuspendedHandler.handle(
                message: WorkspaceSuspendedHandler.messageFrom(
                  e.response?.data,
                ),
              );

              return handler.next(e);
            }

            /*
             * Handle 401 Unauthorized errors.
             *
             * `/device-token` is deliberately exempt. That endpoint is called
             * during session teardown to tell the server to stop pushing to
             * this handset, and on the teardown-caused-by-401 path its bearer
             * token is already dead - so it 401s by design. Feeding that back
             * into handleUnauthorized() re-entered the teardown and looped:
             * 333 such calls in one day, and an employee who could not stay
             * signed in because each new session was wiped by the cascade left
             * running from the previous one.
             *
             * Three independent guards now stop this - endSession's
             * notifyServer flag, handleUnauthorized's re-entrancy flag, and
             * this exemption. Any one suffices; together a change to one
             * cannot quietly reopen the hole.
             */
            final isTeardownCall =
                e.requestOptions.path.contains('/device-token');

            if (e.response?.statusCode == 401 && !isTeardownCall) {
              if (kDebugMode) {
                debugPrint('🚨 401 UNAUTHORIZED - Triggering auto-logout');
              }

              // Get error message from response
              final errorMessage = AuthErrorHandler.getAuthErrorMessage(
                e.response?.data,
              );

              // Handle unauthorized error (clear session & navigate to login)
              await AuthErrorHandler.handleUnauthorized(message: errorMessage);
            }

            return handler.next(e);
          },
        ),
      );
    }
    return _dio;
  }

  // Reset Dio instance (useful for logout or testing)
  static void resetDio() {
    _dio?.close();
    _dio = null;
  }
}
