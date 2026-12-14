import 'package:flutter/foundation.dart';
import 'package:on_hrm/data/repositories/content_pages/privacy_policy_repository.dart';

class TermsAndConditionProvider extends ChangeNotifier {
  bool _isLoading = false;
  String? _errorMessage;
  String? _htmlContent;

  // Getters
  bool get isLoading => _isLoading;
  String? get errorMessage => _errorMessage;
  String? get htmlContent => _htmlContent;

  TermsAndConditionProvider() {
    fetchTermsAndCondition();
  }

  /// Fetch Terms And condition from API
  Future<void> fetchTermsAndCondition() async {
    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      final response =
          await PrivacyPolicyRepository.getTermsAndConditionPolicy();

      if (response.result == true && response.data != null) {
        _htmlContent = response.data!.data;
        _errorMessage = null;

        if (kDebugMode) {
          debugPrint('TermsAndCondition loaded successfully');
        }
      } else {
        _errorMessage = response.message ?? 'Failed to load TermsAndCondition';
        _htmlContent = null;

        if (kDebugMode) {
          debugPrint(' Failed to load TermsAndCondition: $_errorMessage');
        }
      }
    } catch (e, stackTrace) {
      _errorMessage = 'An error occurred: ${e.toString()}';
      _htmlContent = null;

      if (kDebugMode) {
        debugPrint('❌ Exception in fetchTermsAndCondition: $e');
        debugPrint('Stack trace: $stackTrace');
      }
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  /// Refresh privacy policy
  Future<void> refreshTermsAndCondition() async {
    await fetchTermsAndCondition();
  }

  @override
  void dispose() {
    // Clean up any resources if needed in the future
    super.dispose();
  }
}
