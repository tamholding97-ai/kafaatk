import 'package:on_hrm/core/models/notification/notification_seen_response.dart';
import 'package:on_hrm/configs/api_configs.dart';

/// Repository for handling notification seen status API calls using Dio
class NotificationSeenRepository {
  /// Mark notification as seen using GET method
  static Future<NotificationSeenResponse> notificationSeen(
    int notificationId,
  ) async {
    try {
      final dio = ApiConfig.getDio();
      final response = await dio!.get('/notification/seen/$notificationId');

      if (response.statusCode == 200) {
        return NotificationSeenResponse.fromJson(response.data);
      } else {
        throw Exception(
          'Failed to mark notification as seen: ${response.statusCode}',
        );
      }
    } catch (e) {
      throw Exception('Error marking notification as seen: $e');
    }
  }
}
