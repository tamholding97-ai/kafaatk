import 'package:flutter/material.dart';
import 'package:on_hrm/core/models/api_body/auth_body_login/body_login.dart';
import 'package:on_hrm/core/tenant/tenant_store.dart';
import 'package:on_hrm/data/local/shared_pref.dart';
import 'package:on_hrm/data/repositories/auth/auth_repository.dart';
import 'package:on_hrm/page/bottom_nav/view/bottom_navigation_bar.dart';
import 'dart:async';
import 'package:on_hrm/core/services/push_notification_service.dart';

class AuthProvider extends ChangeNotifier {
  final TextEditingController emailController = TextEditingController();
  final TextEditingController passwordController = TextEditingController();

  bool _isLoading = false;
  bool get isLoading => _isLoading;

  String? _errorMessage;
  String? get errorMessage => _errorMessage;

  bool _isAuthenticated = false;
  bool get isAuthenticated => _isAuthenticated;

  String? _authToken;
  String? get authToken => _authToken;

  Future<void> login(BuildContext context) async {
    // Clear previous error
    _errorMessage = null;

    // Validation
    if (emailController.text.trim().isEmpty) {
      _errorMessage = 'Email is required';
      notifyListeners();
      return;
    }

    if (!_isValidEmail(emailController.text.trim())) {
      _errorMessage = 'Please enter a valid email';
      notifyListeners();
      return;
    }

    if (passwordController.text.trim().isEmpty) {
      _errorMessage = 'Password is required';
      notifyListeners();
      return;
    }

    if (passwordController.text.length < 6) {
      _errorMessage = 'Password must be at least 6 characters';
      notifyListeners();
      return;
    }

    _isLoading = true;
    notifyListeners();

    try {
      var bodyLogin = BodyLogin(
        email: emailController.text.trim(),
        password: passwordController.text.trim(),
      );

      debugPrint('Attempting login for: ${bodyLogin.email}');

      var apiResponse = await AuthRepository.getLogin(bodyLogin);

      debugPrint('API Response - Result: ${apiResponse.result}');
      debugPrint('API Response - Message: ${apiResponse.message}');
      debugPrint('API Response - HTTP Code: ${apiResponse.httpCode}');

      if (apiResponse.result == true && apiResponse.data != null) {
        _authToken = apiResponse.data?.data?.token;

        if (_authToken != null && _authToken!.isNotEmpty) {
          _isAuthenticated = true;

          // Save token to shared preferences
          await SharedPref.setValue(SharedPref.keyAuthToken, _authToken);

          /*
           * Record WHO signed in, before anything else can queue a punch.
           *
           * Offline records are stamped with this at queue time and refused at
           * sync time if it does not match the current session, which is what
           * stops one employee's punches - with their GPS and selfie - going up
           * under the next person to use a shared device.
           *
           * Nothing was calling this, so TenantStore.userId was always null and
           * OfflineModeProvider.syncPendingRecords() returned immediately on its
           * null check: offline attendance never synced at all.
           */
          await TenantStore.setUserId(apiResponse.data?.data?.id);

          // Save user avatar URL
          if (apiResponse.data?.data?.avatar != null) {
            await SharedPref.setValue(
              SharedPref.keyUserAvatar,
              apiResponse.data!.data!.avatar,
            );
            debugPrint('Avatar URL saved: ${apiResponse.data!.data!.avatar}');
          }

          // Save user name
          if (apiResponse.data?.data?.name != null) {
            await SharedPref.setValue(
              SharedPref.keyUserName,
              apiResponse.data!.data!.name,
            );
          }

          // Save user email
          if (apiResponse.data?.data?.email != null) {
            await SharedPref.setValue(
              SharedPref.keyUserEmail,
              apiResponse.data!.data!.email,
            );
          }

          // Save user time zone information (if provided)
          final userTimeZone = apiResponse.data?.data?.timeZone;
          if (userTimeZone != null && userTimeZone.isNotEmpty) {
            await SharedPref.setValue(SharedPref.keyUserTimeZone, userTimeZone);
          }

          // Persist the current device offset as fallback for offline usage
          final offsetMinutes = DateTime.now().timeZoneOffset.inMinutes;
          await SharedPref.setIntValue(
            SharedPref.keyUserTimeZoneOffsetMinutes,
            offsetMinutes,
          );

          // Check if this is the first login (no tooltip flag exists)
          final hasSeenTooltip = await SharedPref.getBoolValue(
            SharedPref.keyHasSeenCheckInTooltip,
          );
          if (!hasSeenTooltip) {
            // This is the first login, tooltip will be shown
            debugPrint(
              'First time login detected - will show check-in tooltip',
            );
          }

          debugPrint('Login successful! User data saved.');

          /*
           * Register this device for push, now that there is a workspace bound
           * AND somebody signed in.
           *
           * Not awaited: a slow or failing FCM round trip must not hold up the
           * navigation the user is waiting on, and push is an enhancement -
           * a device with no Play Services still gets a working app.
           */
          unawaited(PushNotificationService.registerForCurrentUser());

          // Clear email and password fields after successful login
          emailController.clear();
          passwordController.clear();

          // Navigate on success
          if (context.mounted) {
            Navigator.of(context).pushReplacement(
              MaterialPageRoute(
                builder: (context) => const CustomBottomNavigationBar(),
              ),
            );
          }
        } else {
          _errorMessage = 'Login failed: No token received';
          _isAuthenticated = false;
          debugPrint('Error: No token in response');
        }
      } else {
        _errorMessage =
            apiResponse.message ?? 'Login failed. Please try again.';
        _isAuthenticated = false;
        debugPrint('Login failed: $_errorMessage');
      }
    } catch (e) {
      _errorMessage =
          'Connection error. Please check your internet and try again.';
      _isAuthenticated = false;
      debugPrint('Login exception: $e');
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  bool _isValidEmail(String email) {
    return RegExp(r'^[\w-\.]+@([\w-]+\.)+[\w-]{2,4}$').hasMatch(email);
  }

  Future<void> logout() async {
    _isAuthenticated = false;
    _authToken = null;
    await SharedPref.removeValue(SharedPref.keyAuthToken);
    await SharedPref.removeValue(SharedPref.keyUserAvatar);
    await SharedPref.removeValue(SharedPref.keyUserName);
    await SharedPref.removeValue(SharedPref.keyUserEmail);
    await SharedPref.removeValue(SharedPref.keyUserTimeZone);
    await SharedPref.removeValue(SharedPref.keyUserTimeZoneOffsetMinutes);
    emailController.clear();
    passwordController.clear();
    _errorMessage = null;
    notifyListeners();
  }

  void clearError() {
    _errorMessage = null;
    notifyListeners();
  }

  @override
  void dispose() {
    emailController.dispose();
    passwordController.dispose();
    super.dispose();
  }
}
