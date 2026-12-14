import 'package:flutter/foundation.dart';
import 'package:on_hrm/data/repositories/content_pages/privacy_policy_repository.dart';

class SupportProvider extends ChangeNotifier {
  bool _isLoading = false;
  String? _errorMessage;
  String? _htmlContent;

  // Getters
  bool get isLoading => _isLoading;
  String? get errorMessage => _errorMessage;
  String? get htmlContent => _htmlContent;

  SupportProvider() {
    fetchSupportPolicy();
  }

  /// Fetch privacy policy from API
  Future<void> fetchSupportPolicy() async {
    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      final response = await PrivacyPolicyRepository.getSupportPolicy();

      if (response.result == true && response.data != null) {
        _htmlContent = response.data!.data;
        _errorMessage = null;

        if (kDebugMode) {
          debugPrint('Support policy loaded successfully');
        }
      } else {
        _errorMessage = response.message ?? 'Failed to load Support policy';
        _htmlContent = null;

        if (kDebugMode) {
          debugPrint(' Failed to load Support policy: $_errorMessage');
        }
      }
    } catch (e, stackTrace) {
      _errorMessage = 'An error occurred: ${e.toString()}';
      _htmlContent = null;

      if (kDebugMode) {
        debugPrint('❌ Exception in fetchSupportPolicy: $e');
        debugPrint('Stack trace: $stackTrace');
      }
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  /// Refresh privacy policy
  Future<void> refreshSupportPolicy() async {
    await fetchSupportPolicy();
  }

  @override
  void dispose() {
    // Clean up any resources if needed in the future
    super.dispose();
  }
}
