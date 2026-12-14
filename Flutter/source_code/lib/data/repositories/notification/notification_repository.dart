import 'package:on_hrm/core/models/notification/notification_response.dart';
import 'package:on_hrm/configs/api_configs.dart';

/// Repository for handling notification API calls using Dio
class NotificationRepository {
  /// Fetch notifications with pagination
  static Future<NotificationResponse> getNotifications({
    int page = 1,
    int perPage = 15,
  }) async {
    try {
      final dio = ApiConfig.getDio();
      final response = await dio!.get(
        '/notifications',
        queryParameters: {'page': page, 'per_page': perPage},
      );

      if (response.statusCode == 200) {
        return NotificationResponse.fromJson(response.data);
      } else {
        throw Exception('Failed to load notifications: ${response.statusCode}');
      }
    } catch (e) {
      throw Exception('Error fetching notifications: $e');
    }
  }

  /// Refresh notifications (first page)
  static Future<NotificationResponse> refreshNotifications() async {
    return getNotifications(page: 1);
  }

  /// Load more notifications (next page)
  static Future<NotificationResponse> loadMoreNotifications(int page) async {
    return getNotifications(page: page);
  }
}
