import 'package:flutter/material.dart';

enum AttendanceStatus {
  fullDay('Full Day', Colors.green),
  partialDay('Partial Day', Colors.orange),
  shortDay('Short Day', Colors.red),
  absent('Absent', Colors.grey),
  holiday('Holiday', Colors.blue);

  final String displayName;
  final Color color;

  const AttendanceStatus(this.displayName, this.color);

  static AttendanceStatus fromWorkedTime(String workedTime) {
    if (workedTime.toLowerCase().contains('absent')) return absent;
    if (workedTime.toLowerCase().contains('holiday')) return holiday;

    final parts = workedTime.split('h');
    if (parts.length == 2) {
      final hours = int.tryParse(parts[0].trim());
      if (hours != null) {
        if (hours >= 8) return fullDay;
        if (hours >= 4) return partialDay;
        if (hours < 4) return shortDay;
      }
    }
    return shortDay; // Default or unknown status
  }
}

class AttendanceReportModel {
  final bool success;
  final String message;
  final AttendanceReportData data;

  AttendanceReportModel({
    required this.success,
    required this.message,
    required this.data,
  });

  factory AttendanceReportModel.fromJson(Map<String, dynamic> json) {
    return AttendanceReportModel(
      success: json['success'] ?? false,
      message: json['message'] ?? '',
      data: AttendanceReportData.fromJson(json['data'] ?? {}),
    );
  }
}

class AttendanceReportData {
  final List<AttendanceItem> items;
  final PaginationInfo paginate;

  AttendanceReportData({required this.items, required this.paginate});

  factory AttendanceReportData.fromJson(Map<String, dynamic> json) {
    return AttendanceReportData(
      items:
          (json['items'] as List<dynamic>?)
              ?.map((e) => AttendanceItem.fromJson(e as Map<String, dynamic>))
              .toList() ??
          [],
      paginate: PaginationInfo.fromJson(json['paginate'] ?? {}),
    );
  }
}

class AttendanceItem {
  final int id;
  final String name;
  final String date;
  final String startTime;
  final String endTime;
  final String workedTime;
  final AttendanceStatus status;

  AttendanceItem({
    required this.id,
    required this.name,
    required this.date,
    required this.startTime,
    required this.endTime,
    required this.workedTime,
    required this.status,
  });

  factory AttendanceItem.fromJson(Map<String, dynamic> json) {
    final workedTime = json['worked_time'] ?? '0h 0m';
    return AttendanceItem(
      id: json['id'] ?? 0,
      name: json['name'] ?? '',
      date: json['date'] ?? '',
      startTime: json['start_time'] ?? '',
      endTime: json['end_time'] ?? '',
      workedTime: workedTime,
      status: AttendanceStatus.fromWorkedTime(workedTime),
    );
  }
}

class PaginationInfo {
  final int currentPage;
  final int lastPage;
  final int perPage;
  final int totalItems;
  final int totalPages;

  PaginationInfo({
    required this.currentPage,
    required this.lastPage,
    required this.perPage,
    required this.totalItems,
    required this.totalPages,
  });

  factory PaginationInfo.fromJson(Map<String, dynamic> json) {
    return PaginationInfo(
      currentPage: json['current_page'] ?? 1,
      lastPage: json['last_page'] ?? 1,
      perPage: json['per_page'] ?? 15,
      totalItems: json['total_items'] ?? 0,
      totalPages: json['total_pages'] ?? 1,
    );
  }
}

// Monthly Report Models
class MonthlyAttendanceReportModel {
  final bool success;
  final String message;
  final MonthlyAttendanceData data;

  MonthlyAttendanceReportModel({
    required this.success,
    required this.message,
    required this.data,
  });

  factory MonthlyAttendanceReportModel.fromJson(Map<String, dynamic> json) {
    return MonthlyAttendanceReportModel(
      success: json['success'] ?? false,
      message: json['message'] ?? '',
      data: MonthlyAttendanceData.fromJson(json['data'] ?? {}),
    );
  }
}

class MonthlyAttendanceData {
  final int workingDays;
  final int onTime;
  final int late;
  final int leftTimely;
  final int leftEarly;
  final int leftLater;
  final int onLeave;
  final int absent;

  MonthlyAttendanceData({
    required this.workingDays,
    required this.onTime,
    required this.late,
    required this.leftTimely,
    required this.leftEarly,
    required this.leftLater,
    required this.onLeave,
    required this.absent,
  });

  factory MonthlyAttendanceData.fromJson(Map<String, dynamic> json) {
    return MonthlyAttendanceData(
      workingDays: json['working_days'] ?? 0,
      onTime: json['on_time'] ?? 0,
      late: json['late'] ?? 0,
      leftTimely: json['left_timely'] ?? 0,
      leftEarly: json['left_early'] ?? 0,
      leftLater: json['left_later'] ?? 0,
      onLeave: json['on_leave'] ?? 0,
      absent: json['absent'] ?? 0,
    );
  }
}
