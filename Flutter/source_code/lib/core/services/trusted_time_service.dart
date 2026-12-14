import 'dart:async';
import 'dart:convert';
import 'package:flutter/services.dart';
import 'package:ntp/ntp.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:on_hrm/core/utils/logger.dart';

/// Service that provides a trusted timeline independent of the device's wall clock.
///
/// It uses a "Monotonic Anchor" strategy:
/// 1. Syncs with an NTP server to get the true UTC time.
/// 2. Records the device's monotonic "Uptime" (time since boot) at that moment.
/// 3. Calculates the current time as: `AnchorNtpTime + (CurrentUptime - AnchorUptime)`.
///
/// This ensures that even if the user changes the system date/time while offline,
/// the calculated time remains correct because "Uptime" counts steadily forward
/// and cannot be skipped/rewound by standard settings changes.
class TrustedTimeService {
  static final TrustedTimeService _instance = TrustedTimeService._internal();
  factory TrustedTimeService() => _instance;
  TrustedTimeService._internal();

  static const MethodChannel _channel = MethodChannel('com.sayndtech.kafaatk/clock');
  static const String _storageKey = 'trusted_time_anchor';

  TimeAnchor? _anchor;
  bool _isInitializing = true;

  /// Returns true if we have a valid monotonic anchor.
  bool get isTrusted => _anchor != null;

  /// Returns the current trusted time.
  ///
  /// If a trusted anchor is established, it calculates the time based on monotonic uptime.
  /// If not (first run offline), it falls back to the system wall clock (best effort).
  Future<DateTime> get now async {
    if (_isInitializing) {
      await _loadAnchor();
      _isInitializing = false;
    }

    // 1. Try to use the robust monotonic anchor
    if (_anchor != null) {
      try {
        final currentUptime = await _getNativeUptime();
        final elapsedSinceAnchor = currentUptime - _anchor!.uptimeAtSync;
        
        // Sanity Check: If elapsed is negative (reboot?), we might need to reset/fallback
        if (elapsedSinceAnchor < 0) {
           Logger.d('⚠️ TrustedTime: Uptime reset detected (Device rebooted?). Invalidating anchor.');
           _anchor = null; // Fallback to system time until next sync
        } else {
          return _anchor!.ntpTime.add(Duration(milliseconds: elapsedSinceAnchor));
        }
      } catch (e) {
        Logger.e('❌ TrustedTime: Failed to get native uptime: $e');
        // Fallthrough to system time
      }
    }

    // 2. Fallback to system time (e.g. cold start offline, or native text failed)
    Logger.d('⚠️ TrustedTime: Using System Time (Unverified)');
    return DateTime.now();
  }

  /// Returns trusted time or throws [TimeNotTrustedException] if currently unverified.
  /// Use this for critical operations like Check-In/Out.
  Future<DateTime> get requiredTrustedNow async {
    if (!isTrusted) {
      // Try one last-ditch sync if we have connectivity?
      // For now, fail fast so UI can prompt user.
       Logger.e('❌ TrustedTime: Access denied. Time is not trusted.');
       throw TimeNotTrustedException();
    }
    return now;
  }

  /// Forces a sync with the NTP server.
  /// Should be called on app start and when connectivity is restored.
  Future<void> sync() async {
    try {
      Logger.d('🔄 TrustedTime: Starting NTP sync...');
      
      // 1. Get NTP Time
      final ntpTime = await NTP.now();
      
      // 2. Get Monotonic Uptime (Reference point)
      final uptime = await _getNativeUptime();

      // 3. Create and Save Anchor
      _anchor = TimeAnchor(
        ntpTime: ntpTime,
        uptimeAtSync: uptime,
      );
      
      await _saveAnchor(_anchor!);
      Logger.d('✅ TrustedTime: Sync Successful. Anchor: $_anchor');
      
    } catch (e) {
      Logger.e('❌ TrustedTime: Sync failed: $e');
      // Keep using old anchor if available, otherwise we are stuck with system time
    }
  }

  /// Getting uptime from native channel (milliseconds)
  Future<int> _getNativeUptime() async {
    final int? uptime = await _channel.invokeMethod<int>('getUptime');
    if (uptime == null) throw Exception('Native uptime returned null');
    return uptime;
  }

  Future<void> _saveAnchor(TimeAnchor anchor) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_storageKey, jsonEncode(anchor.toJson()));
  }

  Future<void> _loadAnchor() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final String? jsonStr = prefs.getString(_storageKey);
      if (jsonStr != null) {
        _anchor = TimeAnchor.fromJson(jsonDecode(jsonStr));
        Logger.d('📂 TrustedTime: Loaded persistent anchor: $_anchor');
      }
    } catch (e) {
      Logger.e('❌ TrustedTime: Failed to load anchor: $e');
    }
  }
}

class TimeAnchor {
  final DateTime ntpTime;
  final int uptimeAtSync; // In milliseconds

  TimeAnchor({required this.ntpTime, required this.uptimeAtSync});

  Map<String, dynamic> toJson() => {
        'ntpTime': ntpTime.toIso8601String(),
        'uptimeAtSync': uptimeAtSync,
      };

  factory TimeAnchor.fromJson(Map<String, dynamic> json) {
    return TimeAnchor(
      ntpTime: DateTime.parse(json['ntpTime']),
      uptimeAtSync: json['uptimeAtSync'],
    );
  }

  @override
  String toString() => 'TimeAnchor(ntp: $ntpTime, uptime: $uptimeAtSync)';
}

class TimeNotTrustedException implements Exception {
  final String message = "Device time is not trusted. Please enable internet to sync time.";
  @override
  String toString() => message;
}
