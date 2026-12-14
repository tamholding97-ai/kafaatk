import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:on_hrm/core/models/profile_info/profile_info_model.dart';
import 'package:on_hrm/data/repositories/profile/profile_info_repository.dart';
import 'package:on_hrm/data/repositories/profile/update_profile_image_repository.dart';
import 'package:on_hrm/data/local/shared_pref.dart';
import 'package:on_hrm/core/providers/home/home_provider.dart';
import 'package:provider/provider.dart';

/// Provider for managing profile info data
class ProfileProvider extends ChangeNotifier {
  // State variables
  bool _isLoading = false;
  String? _errorMessage;
  ProfileInfo? _profileInfo;
  List<Award>? _awards;
  int? _awardCount;

  // Image upload state
  bool _isUploadingImage = false;
  String? _uploadErrorMessage;

  // Getters
  bool get isLoading => _isLoading;
  String? get errorMessage => _errorMessage;
  ProfileInfo? get profileInfo => _profileInfo;
  List<Award>? get awards => _awards;
  int get awardCount => _awardCount ?? 0;
  bool get isUploadingImage => _isUploadingImage;
  String? get uploadErrorMessage => _uploadErrorMessage;

  ProfileProvider() {
    // Fetch profile info when provider is initialized
    fetchProfileInfo();
  }

  /// Fetch profile info from API
  Future<void> fetchProfileInfo() async {
    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      final response = await ProfileInfoRepository.getProfileInfo();

      if (response.result == true && response.data != null) {
        _profileInfo = response.data!.data?.profileInfo;
        _awards = response.data!.data?.awards;
        _awardCount = response.data!.data?.awardCount;
        _errorMessage = null;
      } else {
        _errorMessage = response.message ?? 'Failed to load profile info';
        _profileInfo = null;
        _awards = null;
        _awardCount = null;
      }
    } catch (e) {
      _errorMessage = 'An error occurred: ${e.toString()}';
      _profileInfo = null;
      _awards = null;
      _awardCount = null;
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  /// Refresh profile info
  Future<void> refreshProfileInfo() async {
    await fetchProfileInfo();
  }

  /// Clear profile data
  void clearProfile() {
    _profileInfo = null;
    _awards = null;
    _awardCount = null;
    _errorMessage = null;
    notifyListeners();
  }

  /// Update profile image
  Future<bool> updateProfileImage(
    String imagePath,
    BuildContext context,
  ) async {
    _isUploadingImage = true;
    _uploadErrorMessage = null;
    notifyListeners();

    try {
      final response = await UpdateProfileImageRepository.updateProfileImage(
        imagePath: imagePath,
      );

      if (response.result == true) {
        // Refresh profile info to get latest data including new avatar
        await fetchProfileInfo();

        // Get avatar from updated profile info and save to SharedPreferences
        if (_profileInfo?.avatar != null && _profileInfo!.avatar!.isNotEmpty) {
          await SharedPref.setValue(
            SharedPref.keyUserAvatar,
            _profileInfo!.avatar,
          );

          if (kDebugMode) {
            debugPrint(
              '✅ Avatar from profile info saved to SharedPreferences: ${_profileInfo!.avatar}',
            );
          }

          // Reload avatar in HomeProvider to update dashboard
          if (context.mounted) {
            try {
              final homeProvider = Provider.of<HomeProvider>(
                context,
                listen: false,
              );
              await homeProvider.reloadUserAvatar();
              if (kDebugMode) {
                debugPrint('✅ Avatar reloaded in HomeProvider');
              }
            } catch (e) {
              if (kDebugMode) {
                debugPrint('❌ Error reloading avatar in HomeProvider: $e');
              }
            }
          }
        }

        _uploadErrorMessage = null;
        _isUploadingImage = false;
        notifyListeners();

        return true;
      } else {
        _uploadErrorMessage = response.message ?? 'Failed to upload image';
        _isUploadingImage = false;
        notifyListeners();
        return false;
      }
    } catch (e) {
      _uploadErrorMessage = 'An error occurred: ${e.toString()}';
      _isUploadingImage = false;
      notifyListeners();
      return false;
    }
  }

  /// Clear upload error message
  void clearUploadError() {
    _uploadErrorMessage = null;
    notifyListeners();
  }

  @override
  void dispose() {
    // Clean up any resources if needed in the future
    super.dispose();
  }
}
