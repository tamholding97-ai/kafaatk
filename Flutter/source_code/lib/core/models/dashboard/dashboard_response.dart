// To parse this JSON data, do
//
//     final homeResponse = homeResponseFromJson(jsonString);

import 'dart:convert';

HomeResponse homeResponseFromJson(String str) => HomeResponse.fromJson(json.decode(str));

String homeResponseToJson(HomeResponse data) => json.encode(data.toJson());

class HomeResponse {
  bool? success;
  String? message;
  Data? data;

  HomeResponse({
    this.success,
    this.message,
    this.data,
  });

  factory HomeResponse.fromJson(Map<String, dynamic> json) => HomeResponse(
    success: json["success"],
    message: json["message"],
    data: json["data"] == null ? null : Data.fromJson(json["data"]),
  );

  Map<String, dynamic> toJson() => {
    "success": success,
    "message": message,
    "data": data?.toJson(),
  };
}

class Data {
  DutyScheduleInfo? dutyScheduleInfo;
  CheckInInfo? checkInInfo;
  BreakInfo? breakInfo;
  LeaveInfo? leaveInfo;
  TodayTimeLog? todayTimeLog;
  CurrentMonthReport? currentMonthReport;
  int? unreadNotificationCount;
  bool? selfieBasedAttendance;

  Data({
    this.dutyScheduleInfo,
    this.checkInInfo,
    this.breakInfo,
    this.leaveInfo,
    this.todayTimeLog,
    this.currentMonthReport,
    this.unreadNotificationCount,
    this.selfieBasedAttendance,
  });

  factory Data.fromJson(Map<String, dynamic> json) => Data(
    dutyScheduleInfo: json["duty_schedule_info"] == null ? null : DutyScheduleInfo.fromJson(json["duty_schedule_info"]),
    checkInInfo: json["check_in_info"] == null ? null : CheckInInfo.fromJson(json["check_in_info"]),
    breakInfo: json["break_info"] == null ? null : BreakInfo.fromJson(json["break_info"]),
    leaveInfo: json["leave_info"] == null ? null : LeaveInfo.fromJson(json["leave_info"]),
    todayTimeLog: json["today_time_log"] == null ? null : TodayTimeLog.fromJson(json["today_time_log"]),
    currentMonthReport: json["current_month_report"] == null ? null : CurrentMonthReport.fromJson(json["current_month_report"]),
    unreadNotificationCount: json["unread_notification_count"],
    selfieBasedAttendance: json["selfie_based_attendance"],
  );

  Map<String, dynamic> toJson() => {
    "duty_schedule_info": dutyScheduleInfo?.toJson(),
    "check_in_info": checkInInfo?.toJson(),
    "break_info": breakInfo?.toJson(),
    "leave_info": leaveInfo?.toJson(),
    "today_time_log": todayTimeLog?.toJson(),
    "current_month_report": currentMonthReport?.toJson(),
    "unread_notification_count": unreadNotificationCount,
    "selfie_based_attendance": selfieBasedAttendance,
  };
}

class BreakInfo {
  String? startTime;
  String? totalBreak;
  bool? isInBreak;

  BreakInfo({
    this.startTime,
    this.totalBreak,
    this.isInBreak,
  });

  factory BreakInfo.fromJson(Map<String, dynamic> json) => BreakInfo(
    startTime: json["start_time"],
    totalBreak: json["total_break"],
    isInBreak: json["is_in_break"],
  );

  Map<String, dynamic> toJson() => {
    "start_time": startTime,
    "total_break": totalBreak,
    "is_in_break": isInBreak,
  };
}

class CheckInInfo {
  String? checkInTime;
  String? workingTime;
  String? status;

  CheckInInfo({
    this.checkInTime,
    this.workingTime,
    this.status,
  });

  factory CheckInInfo.fromJson(Map<String, dynamic> json) => CheckInInfo(
    checkInTime: json["check_in_time"],
    workingTime: json["working_time"],
    status: json["status"],
  );

  Map<String, dynamic> toJson() => {
    "check_in_time": checkInTime,
    "working_time": workingTime,
    "status": status,
  };
}

class CurrentMonthReport {
  int? totalPresent;
  String? totalStayTime;
  String? totalBreakTime;
  String? totalWorkedTime;
  String? totalOvertime;
  String? totalLateTime;
  String? totalEarlyExitTime;
  int? totalLeaves;

  CurrentMonthReport({
    this.totalPresent,
    this.totalStayTime,
    this.totalBreakTime,
    this.totalWorkedTime,
    this.totalOvertime,
    this.totalLateTime,
    this.totalEarlyExitTime,
    this.totalLeaves,
  });

  factory CurrentMonthReport.fromJson(Map<String, dynamic> json) => CurrentMonthReport(
    totalPresent: json["total_present"],
    totalStayTime: json["total_stay_time"],
    totalBreakTime: json["total_break_time"],
    totalWorkedTime: json["total_worked_time"],
    totalOvertime: json["total_overtime"],
    totalLateTime: json["total_late_time"],
    totalEarlyExitTime: json["total_early_exit_time"],
    totalLeaves: json["total_leaves"],
  );

  Map<String, dynamic> toJson() => {
    "total_present": totalPresent,
    "total_stay_time": totalStayTime,
    "total_break_time": totalBreakTime,
    "total_worked_time": totalWorkedTime,
    "total_overtime": totalOvertime,
    "total_late_time": totalLateTime,
    "total_early_exit_time": totalEarlyExitTime,
    "total_leaves": totalLeaves,
  };
}

class LeaveInfo {
  int? totalLeave;
  int? totalLeaveTaken;

  LeaveInfo({
    this.totalLeave,
    this.totalLeaveTaken,
  });

  factory LeaveInfo.fromJson(Map<String, dynamic> json) => LeaveInfo(
    totalLeave: json["total_leave"],
    totalLeaveTaken: json["total_leave_taken"],
  );

  Map<String, dynamic> toJson() => {
    "total_leave": totalLeave,
    "total_leave_taken": totalLeaveTaken,
  };
}

class TodayTimeLog {
  String? lateInTime;
  String? earlyInTime;
  String? breakTime;
  String? totalWorkingTime;

  TodayTimeLog({
    this.lateInTime,
    this.earlyInTime,
    this.breakTime,
    this.totalWorkingTime,
  });

  factory TodayTimeLog.fromJson(Map<String, dynamic> json) => TodayTimeLog(
    lateInTime: json["late_in_time"],
    earlyInTime: json["early_in_time"],
    breakTime: json["break_time"],
    totalWorkingTime: json["total_working_time"],
  );

  Map<String, dynamic> toJson() => {
    "late_in_time": lateInTime,
    "early_in_time": earlyInTime,
    "break_time": breakTime,
    "total_working_time": totalWorkingTime,
  };
}

class DutyScheduleInfo {
  String? shift;
  String? startTime;
  String? endTime;
  String? checkinConsiderTime;
  int? earlyCheckinBuffer;
  String? checkoutConsiderTime;
  int? hour;
  int? maxOverTime;

  DutyScheduleInfo({
    this.shift,
    this.startTime,
    this.endTime,
    this.checkinConsiderTime,
    this.earlyCheckinBuffer,
    this.checkoutConsiderTime,
    this.hour,
    this.maxOverTime,
  });

  factory DutyScheduleInfo.fromJson(Map<String, dynamic> json) => DutyScheduleInfo(
    shift: json["shift"],
    startTime: json["start_time"],
    endTime: json["end_time"],
    checkinConsiderTime: json["checkin_consider_time"],
    earlyCheckinBuffer: json["early_checkin_buffer"],
    checkoutConsiderTime: json["checkout_consider_time"],
    hour: json["hour"],
    maxOverTime: json["max_over_time"],
  );

  Map<String, dynamic> toJson() => {
    "shift": shift,
    "start_time": startTime,
    "end_time": endTime,
    "checkin_consider_time": checkinConsiderTime,
    "early_checkin_buffer": earlyCheckinBuffer,
    "checkout_consider_time": checkoutConsiderTime,
    "hour": hour,
    "max_over_time": maxOverTime,
  };
}
