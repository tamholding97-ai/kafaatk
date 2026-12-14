class Validators {
  static String? validateEmail(String? value) {
    if (value == null || value.isEmpty) {
      return 'email_required'; // Use translation keys
    }

    final emailRegex = RegExp(r'^[\w-\.]+@([\w-]+\.)+[\w-]{2,4}$');
    if (!emailRegex.hasMatch(value)) {
      return 'email_invalid';
    }

    return null;
  }

  static String? validatePassword(String? value) {
    if (value == null || value.isEmpty) {
      return 'password_required';
    }

    if (value.length < 8) {
      return 'password_too_short';
    }

    if (!RegExp(r'^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)').hasMatch(value)) {
      return 'password_weak';
    }

    return null;
  }

  static String? validateRequired(String? value, String fieldName) {
    if (value == null || value.trim().isEmpty) {
      return '${fieldName}_required';
    }
    return null;
  }

  static String? validateOTP(String? value) {
    if (value == null || value.isEmpty) {
      return 'otp_required';
    }

    if (value.length != 5) {
      return 'otp_invalid_length';
    }

    if (!RegExp(r'^\d+$').hasMatch(value)) {
      return 'otp_invalid_format';
    }

    return null;
  }
}
