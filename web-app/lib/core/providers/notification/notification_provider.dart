import 'package:flutter/foundation.dart';
import 'package:on_hrm/core/models/notification/notification_response.dart';
import 'package:on_hrm/data/repositories/notification/notification_repository.dart';
import 'package:on_hrm/data/repositories/notification/notification_seen_repository.dart';

/// Provider for managing notification state and operations
class NotificationProvider extends ChangeNotifier {
  // State variables
  List<NotificationItem> _notifications = [];
  bool _isLoading = false;
  bool _isRefreshing = false;
  bool _isLoadingMore = false;
  String? _errorMessage;

  // Pagination
  int _currentPage = 1;
  final int _perPage = 15;
  bool _hasMoreData = true;

  // Statistics
  int _unreadCount = 0;

  // Getters
  List<NotificationItem> get notifications => _notifications;
  bool get isLoading => _isLoading;
  bool get isRefreshing => _isRefreshing;
  bool get isLoadingMore => _isLoadingMore;
  String? get errorMessage => _errorMessage;
  int get unreadCount => _unreadCount;
  bool get hasMoreData => _hasMoreData;
  int get currentPage => _currentPage;

  /// Fetch notifications from API
  Future<void> fetchNotifications({bool refresh = false}) async {
    if (refresh) {
      _isRefreshing = true;
      _currentPage = 1;
      _hasMoreData = true;
    } else {
      _isLoading = true;
    }

    _errorMessage = null;
    notifyListeners();

    try {
      final response = await NotificationRepository.getNotifications(
        page: _currentPage,
        perPage: _perPage,
      );

      if (response.success && response.data != null) {
        if (refresh || _currentPage == 1) {
          _notifications = response.data!.items;
        } else {
          // Append new items for pagination
          _notifications.addAll(response.data!.items);
        }

        _hasMoreData = _currentPage < response.data!.pagination.totalPages;
        _updateUnreadCount();
      } else {
        throw Exception(response.message);
      }
    } catch (e) {
      _errorMessage = e.toString();
      if (kDebugMode) {
        debugPrint('Error fetching notifications: $e');
      }
    } finally {
      _isLoading = false;
      _isRefreshing = false;
      notifyListeners();
    }
  }

  /// Load more notifications (pagination)
  Future<void> loadMoreNotifications() async {
    if (!_hasMoreData || _isLoadingMore) return;

    _isLoadingMore = true;
    _currentPage++;
    notifyListeners();

    try {
      final response = await NotificationRepository.loadMoreNotifications(
        _currentPage,
      );

      if (response.success && response.data != null) {
        _notifications.addAll(response.data!.items);
        _hasMoreData = _currentPage < response.data!.pagination.totalPages;
        _updateUnreadCount();
      } else {
        throw Exception(response.message);
      }
    } catch (e) {
      _errorMessage = e.toString();
      if (kDebugMode) {
        debugPrint('Error loading more notifications: $e');
      }
    } finally {
      _isLoadingMore = false;
      notifyListeners();
    }
  }

  /// Refresh notifications
  Future<void> refreshNotifications() async {
    await fetchNotifications(refresh: true);
  }

  /// Mark notification as seen
  Future<void> markAsSeen(int notificationId) async {
    try {
      final response = await NotificationSeenRepository.notificationSeen(
        notificationId,
      );

      if (response.success) {
        // Update local state
        final index = _notifications.indexWhere(
          (item) => item.id == notificationId,
        );
        if (index != -1) {
          _notifications[index] = _notifications[index].copyWith(isSeen: true);
          _updateUnreadCount();
          notifyListeners();
        }
      } else {
        throw Exception(response.message);
      }
    } catch (e) {
      _errorMessage = e.toString();
      if (kDebugMode) {
        debugPrint('Error marking notification as seen: $e');
      }
      notifyListeners();
    }
  }

  /// Clear error message
  void clearError() {
    _errorMessage = null;
    notifyListeners();
  }

  /// Reset all data
  void reset() {
    _notifications.clear();
    _isLoading = false;
    _isRefreshing = false;
    _isLoadingMore = false;
    _errorMessage = null;
    _currentPage = 1;
    _hasMoreData = true;
    _unreadCount = 0;
    notifyListeners();
  }

  /// Update unread count
  void _updateUnreadCount() {
    _unreadCount = _notifications.where((item) => !item.isSeen).length;
  }

  /// Get notification statistics
  Map<String, int> getNotificationStatistics() {
    final total = _notifications.length;
    final unread = _unreadCount;
    final read = total - unread;

    return {'total': total, 'unread': unread, 'read': read};
  }

  /// Check if notification is unread
  bool isUnread(int notificationId) {
    final notification = _notifications.firstWhere(
      (item) => item.id == notificationId,
      orElse:
          () => NotificationItem(
            id: 0,
            title: '',
            message: '',
            isSeen: true,
            createdAt: '',
          ),
    );
    return !notification.isSeen;
  }

  @override
  void dispose() {
    // Clean up any resources if needed in the future
    super.dispose();
  }
}
