/// Response model for marking notification as seen
class NotificationSeenResponse {
  final bool success;
  final String message;

  NotificationSeenResponse({required this.success, required this.message});

  factory NotificationSeenResponse.fromJson(Map<String, dynamic> json) {
    return NotificationSeenResponse(
      success: json["success"] ?? false,
      message: json["message"] ?? "",
    );
  }

  Map<String, dynamic> toJson() {
    return {"success": success, "message": message};
  }
}
