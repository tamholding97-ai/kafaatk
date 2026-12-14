import 'package:flutter/foundation.dart';
import 'package:on_hrm/data/repositories/content_pages/privacy_policy_repository.dart';

class PrivacyPolicyProvider extends ChangeNotifier {
  bool _isLoading = false;
  String? _errorMessage;
  String? _htmlContent;

  bool get isLoading => _isLoading;
  String? get errorMessage => _errorMessage;
  String? get htmlContent => _htmlContent;

  PrivacyPolicyProvider() {
    fetchPrivacyPolicy();
  }

  Future<void> fetchPrivacyPolicy() async {
    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      final response = await PrivacyPolicyRepository.getPrivacyPolicy();

      if (response.result == true && response.data != null) {
        _htmlContent = response.data!.data;
        _errorMessage = null;

        if (kDebugMode) {
          debugPrint('✅ Privacy policy loaded successfully');
          debugPrint(
            'HTML content length: ${_htmlContent?.length ?? 0} characters',
          );
        }
      } else {
        _errorMessage = response.message ?? 'Failed to load privacy policy';
        _htmlContent = null;

        if (kDebugMode) {
          debugPrint('❌ Failed to load privacy policy: $_errorMessage');
        }
      }
    } catch (e, stackTrace) {
      _errorMessage = 'An error occurred: ${e.toString()}';
      _htmlContent = null;

      if (kDebugMode) {
        debugPrint('❌ Exception in fetchPrivacyPolicy: $e');
        debugPrint('Stack trace: $stackTrace');
      }
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<void> refreshPrivacyPolicy() async {
    await fetchPrivacyPolicy();
  }

  void clearPrivacyPolicy() {
    _htmlContent = null;
    _errorMessage = null;
    notifyListeners();
  }
}
