import 'package:flutter/material.dart';
import 'package:on_hrm/data/repositories/change_password/change_password_repository.dart';

/// Provider for managing password change functionality
class ChangePasswordProvider extends ChangeNotifier {
  // State variables
  bool _isLoading = false;
  String? _errorMessage;
  String? _successMessage;

  // Form state
  bool _isCurrentPasswordVisible = false;
  bool _isNewPasswordVisible = false;
  bool _isConfirmPasswordVisible = false;

  // Getters
  bool get isLoading => _isLoading;
  String? get errorMessage => _errorMessage;
  String? get successMessage => _successMessage;
  bool get isCurrentPasswordVisible => _isCurrentPasswordVisible;
  bool get isNewPasswordVisible => _isNewPasswordVisible;
  bool get isConfirmPasswordVisible => _isConfirmPasswordVisible;

  /// Toggle current password visibility
  void toggleCurrentPasswordVisibility() {
    _isCurrentPasswordVisible = !_isCurrentPasswordVisible;
    notifyListeners();
  }

  /// Toggle new password visibility
  void toggleNewPasswordVisibility() {
    _isNewPasswordVisible = !_isNewPasswordVisible;
    notifyListeners();
  }

  /// Toggle confirm password visibility
  void toggleConfirmPasswordVisibility() {
    _isConfirmPasswordVisible = !_isConfirmPasswordVisible;
    notifyListeners();
  }

  /// Change password
  Future<bool> changePassword({
    required String currentPassword,
    required String newPassword,
    required String confirmPassword,
  }) async {
    // Validate inputs
    if (currentPassword.isEmpty) {
      _errorMessage = 'Please enter your current password';
      _successMessage = null;
      notifyListeners();
      return false;
    }

    if (newPassword.isEmpty) {
      _errorMessage = 'Please enter a new password';
      _successMessage = null;
      notifyListeners();
      return false;
    }

    if (newPassword.length < 8) {
      _errorMessage = 'Password must be at least 8 characters';
      _successMessage = null;
      notifyListeners();
      return false;
    }

    if (confirmPassword.isEmpty) {
      _errorMessage = 'Please confirm your new password';
      _successMessage = null;
      notifyListeners();
      return false;
    }

    if (newPassword != confirmPassword) {
      _errorMessage = 'Passwords do not match';
      _successMessage = null;
      notifyListeners();
      return false;
    }

    if (currentPassword == newPassword) {
      _errorMessage = 'New password must be different from current password';
      _successMessage = null;
      notifyListeners();
      return false;
    }

    _isLoading = true;
    _errorMessage = null;
    _successMessage = null;
    notifyListeners();

    try {
      final response = await ChangePasswordRepository.changePassword(
        currentPassword: currentPassword,
        newPassword: newPassword,
        confirmPassword: confirmPassword,
      );

      if (response.result == true) {
        _successMessage = response.message ?? 'Password changed successfully';
        _errorMessage = null;
        _isLoading = false;
        notifyListeners();
        return true;
      } else {
        _errorMessage = response.message ?? 'Failed to change password';
        _successMessage = null;
        _isLoading = false;
        notifyListeners();
        return false;
      }
    } catch (e) {
      _errorMessage = 'An error occurred: ${e.toString()}';
      _successMessage = null;
      _isLoading = false;
      notifyListeners();
      return false;
    }
  }

  /// Clear messages
  void clearMessages() {
    _errorMessage = null;
    _successMessage = null;
    notifyListeners();
  }

  /// Reset provider state
  void reset() {
    _isLoading = false;
    _errorMessage = null;
    _successMessage = null;
    _isCurrentPasswordVisible = false;
    _isNewPasswordVisible = false;
    _isConfirmPasswordVisible = false;
    notifyListeners();
  }

  @override
  void dispose() {
    // Clean up any resources if needed in the future
    super.dispose();
  }
}
