import 'package:flutter/material.dart';
import 'package:on_hrm/core/models/leave/users_response.dart';
import 'package:on_hrm/data/repositories/leave/users_repository.dart';

/// Provider for managing users/employees list for substitute selection
class UsersProvider extends ChangeNotifier {
  // State variables
  bool _isLoading = false;
  String? _errorMessage;
  List<UserData>? _usersData;
  UserData? _selectedSubstitute;

  // Getters
  bool get isLoading => _isLoading;
  String? get errorMessage => _errorMessage;
  List<UserData>? get usersData => _usersData;
  UserData? get selectedSubstitute => _selectedSubstitute;
  int? get selectedSubstituteId => _selectedSubstitute?.id;

  UsersProvider() {
    // Fetch users when provider is initialized
    fetchUsers();
  }

  /// Fetch users from API
  Future<void> fetchUsers() async {
    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      final response = await UsersRepository.getUsers();

      if (response.result == true && response.data != null) {
        _usersData = response.data!.data;
        _errorMessage = null;
      } else {
        _errorMessage = response.message ?? 'Failed to load users';
        _usersData = null;
      }
    } catch (e) {
      _errorMessage = 'An error occurred: ${e.toString()}';
      _usersData = null;
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  /// Refresh users data
  Future<void> refreshUsers() async {
    await fetchUsers();
  }

  /// Set selected substitute
  void setSelectedSubstitute(UserData user) {
    _selectedSubstitute = user;
    notifyListeners();
  }

  /// Clear selected substitute
  void clearSelectedSubstitute() {
    _selectedSubstitute = null;
    notifyListeners();
  }

  /// Get user by ID
  UserData? getUserById(int id) {
    if (_usersData == null) return null;
    try {
      return _usersData!.firstWhere((user) => user.id == id);
    } catch (e) {
      return null;
    }
  }

  /// Check if a user is selected
  bool isUserSelected(int userId) {
    return _selectedSubstitute?.id == userId;
  }

  @override
  void dispose() {
    // Clean up any resources if needed in the future
    super.dispose();
  }
}
