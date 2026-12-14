/// Notification response model for API responses
class NotificationResponse {
  final bool success;
  final String message;
  final NotificationData? data;

  NotificationResponse({
    required this.success,
    required this.message,
    this.data,
  });

  factory NotificationResponse.fromJson(Map<String, dynamic> json) {
    return NotificationResponse(
      success: json["success"] ?? false,
      message: json["message"] ?? "",
      data:
          json["data"] != null ? NotificationData.fromJson(json["data"]) : null,
    );
  }

  Map<String, dynamic> toJson() {
    return {"success": success, "message": message, "data": data?.toJson()};
  }
}

/// Notification data containing items and pagination
class NotificationData {
  final List<NotificationItem> items;
  final NotificationPagination pagination;

  NotificationData({required this.items, required this.pagination});

  factory NotificationData.fromJson(Map<String, dynamic> json) {
    return NotificationData(
      items:
          json["items"] != null
              ? List<NotificationItem>.from(
                json["items"].map((x) => NotificationItem.fromJson(x)),
              )
              : [],
      pagination:
          json["paginate"] != null
              ? NotificationPagination.fromJson(json["paginate"])
              : NotificationPagination.empty(),
    );
  }

  Map<String, dynamic> toJson() {
    return {
      "items": items.map((x) => x.toJson()).toList(),
      "paginate": pagination.toJson(),
    };
  }
}

/// Individual notification item
class NotificationItem {
  final int id;
  final String title;
  final String message;
  final bool isSeen;
  final String createdAt;

  NotificationItem({
    required this.id,
    required this.title,
    required this.message,
    required this.isSeen,
    required this.createdAt,
  });

  factory NotificationItem.fromJson(Map<String, dynamic> json) {
    return NotificationItem(
      id: json["id"] ?? 0,
      title: json["title"] ?? "",
      message: json["message"] ?? "",
      isSeen: (json["is_seen"] ?? 0) == 1,
      createdAt: json["created_at"] ?? "",
    );
  }

  Map<String, dynamic> toJson() {
    return {
      "id": id,
      "title": title,
      "message": message,
      "is_seen": isSeen ? 1 : 0,
      "created_at": createdAt,
    };
  }

  /// Creates a copy with updated seen status
  NotificationItem copyWith({
    int? id,
    String? title,
    String? message,
    bool? isSeen,
    String? createdAt,
  }) {
    return NotificationItem(
      id: id ?? this.id,
      title: title ?? this.title,
      message: message ?? this.message,
      isSeen: isSeen ?? this.isSeen,
      createdAt: createdAt ?? this.createdAt,
    );
  }
}

/// Pagination information for notifications
class NotificationPagination {
  final int currentPage;
  final int lastPage;
  final int perPage;
  final int totalItems;
  final int totalPages;

  NotificationPagination({
    required this.currentPage,
    required this.lastPage,
    required this.perPage,
    required this.totalItems,
    required this.totalPages,
  });

  factory NotificationPagination.fromJson(Map<String, dynamic> json) {
    return NotificationPagination(
      currentPage: json["current_page"] ?? 1,
      lastPage: json["last_page"] ?? 1,
      perPage: json["per_page"] ?? 15,
      totalItems: json["total_items"] ?? 0,
      totalPages: json["total_pages"] ?? 1,
    );
  }

  factory NotificationPagination.empty() {
    return NotificationPagination(
      currentPage: 1,
      lastPage: 1,
      perPage: 15,
      totalItems: 0,
      totalPages: 1,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      "current_page": currentPage,
      "last_page": lastPage,
      "per_page": perPage,
      "total_items": totalItems,
      "total_pages": totalPages,
    };
  }
}
