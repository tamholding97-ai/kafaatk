import 'dart:async';
import 'package:on_hrm/core/utils/logger.dart';
import 'package:flutter/services.dart';
import 'package:geolocator/geolocator.dart';
import 'package:on_hrm/core/platform/platform_flags.dart';

/// Service responsible for detecting potential GPS spoofing indicators.
///
/// This class performs a series of heuristic checks (mock location, accuracy,
/// unrealistic speed/altitude, and suspicious stationary patterns) to infer
/// whether a provided `Position` may be fabricated. The goal is to surface
/// strong signals without being overly aggressive, so multiple weak signals
/// must accumulate before flagging as fake.
class GpsSpoofingDetectionService {
  static const MethodChannel _channel = MethodChannel(
    'com.sayndtech.kafaatk/gps_detection',
  );

  // Result identifiers (kept for potential external references)
  static const String fakeGpsDetected = 'fake_gps_detected';
  static const String realGpsDetected = 'real_gps_detected';
  static const String uncertainGps = 'uncertain_gps';

  // Heuristic thresholds
  static const double _maxPlausibleSpeedKmh = 500.0; // > commercial jet speeds
  static const double _maxReasonableAccuracyMeters =
      1000.0; // very coarse accuracy
  static const int _stationarySecondsSuspicious =
      300; // 5 minutes with no movement
  static const double _minAltitudeMeters = -500.0; // Dead Sea vicinity
  static const double _maxAltitudeMeters =
      20000.0; // Above typical commercial cruise

  /// Returns true if we infer the position is likely fake based on heuristics.
  static Future<bool> detectFakeGps({
    required Position position,
    Position? previousPosition,
  }) async {
    try {
      Logger.d('🔍 Starting GPS spoofing detection...');

      final indicators = <bool>[];

      /*
       * Android-only mock-location check. Previously `Platform.isAndroid`,
       * which THREW on web - and the catch at the bottom of this method
       * swallowed it and returned false, so the five platform-neutral
       * heuristics below never ran either. Spoof detection was not degraded on
       * web, it was absent. isAndroidNative simply returns false there, so the
       * rest of the checks now execute.
       */
      if (isAndroidNative) {
        final hasMockLocation = await _isAndroidMockLocationEnabled();
        indicators.add(hasMockLocation);
        Logger.d('📱 Android Mock Location Check: $hasMockLocation');
        if (hasMockLocation) {
          Logger.d('⚠️ Mock location detected on Android');
          return true;
        }
      }

      final hasSuspiciousAccuracy = _hasSuspiciousAccuracy(position);
      indicators.add(hasSuspiciousAccuracy);
      Logger.d('🎯 Location Accuracy Check: $hasSuspiciousAccuracy');

      if (previousPosition != null) {
        final hasSuspiciousStationaryPattern = _hasSuspiciousStationaryPattern(
          position,
          previousPosition,
        );
        indicators.add(hasSuspiciousStationaryPattern);
        Logger.d(
          '📊 Stationary Pattern Check: $hasSuspiciousStationaryPattern',
        );

        final hasUnrealisticSpeed = _hasUnrealisticSpeed(
          position,
          previousPosition,
        );
        indicators.add(hasUnrealisticSpeed);
        Logger.d('⚡ Speed Check: $hasUnrealisticSpeed');
      }

      final hasUnrealisticAltitude = _hasUnrealisticAltitude(position);
      indicators.add(hasUnrealisticAltitude);
      Logger.d('🏔️ Altitude Check: $hasUnrealisticAltitude');

      final hasUnreliableSource = _isFromUnreliableSource(position);
      indicators.add(hasUnreliableSource);
      Logger.d('📡 Location Source Check: $hasUnreliableSource');

      final suspiciousCount = indicators.where((v) => v).length;
      final isFake = suspiciousCount >= 2; // require multiple weak signals
      Logger.d(
        '🔍 GPS Detection Result: $suspiciousCount suspicious indicators out of ${indicators.length}',
      );

      return isFake;
    } catch (e) {
      Logger.d('❌ Error in GPS spoofing detection: $e');
      return false;
    }
  }

  /// Checks if Android reports that mock locations are enabled via platform channel.
  static Future<bool> _isAndroidMockLocationEnabled() async {
    try {
      if (!isAndroidNative) return false;
      final result = await _channel.invokeMethod<bool>('isMockLocationEnabled');
      return result ?? false;
    } catch (e) {
      Logger.d('❌ Error checking Android mock location: $e');
      return await _fallbackMockLocationCheck();
    }
  }

  /// Fallback path for mock detection if the platform call fails.
  static Future<bool> _fallbackMockLocationCheck() async {
    try {
      return false;
    } catch (e) {
      Logger.d('❌ Error in alternative mock location check: $e');
      return false;
    }
  }

  /// Flags clearly suspicious accuracy values.
  static bool _hasSuspiciousAccuracy(Position position) {
    if (position.accuracy == 0.0) return true; // typically invalid
    if (position.accuracy > _maxReasonableAccuracyMeters &&
        position.altitude == 0.0) {
      return true;
    }
    return false;
  }

  /// Flags unrealistic lack of movement over a long period.
  static bool _hasSuspiciousStationaryPattern(
    Position current,
    Position previous,
  ) {
    final distanceMeters = Geolocator.distanceBetween(
      previous.latitude,
      previous.longitude,
      current.latitude,
      current.longitude,
    );
    final elapsedSeconds =
        current.timestamp.difference(previous.timestamp).inSeconds;
    if (elapsedSeconds <= 0) return false;
    if (distanceMeters == 0.0 &&
        elapsedSeconds > _stationarySecondsSuspicious) {
      return true;
    }
    return false;
  }

  /// Flags unrealistic ground speed between two fixes.
  static bool _hasUnrealisticSpeed(Position current, Position previous) {
    final distanceMeters = Geolocator.distanceBetween(
      previous.latitude,
      previous.longitude,
      current.latitude,
      current.longitude,
    );
    final elapsedSeconds =
        current.timestamp.difference(previous.timestamp).inSeconds;
    if (elapsedSeconds <= 0) return false;
    final speedKmh = (distanceMeters / elapsedSeconds) * 3.6;
    return speedKmh > _maxPlausibleSpeedKmh;
  }

  /// Flags altitude values far outside plausible ranges.
  static bool _hasUnrealisticAltitude(Position position) {
    if (position.altitude == 0.0) return false; // unknown
    return position.altitude < _minAltitudeMeters ||
        position.altitude > _maxAltitudeMeters;
  }

  /// Flags positions that indicate unreliable source characteristics.
  static bool _isFromUnreliableSource(Position position) {
    // Heuristic: exact zero accuracy often implies fabricated values.
    return position.accuracy == 0.0;
  }

  static String _getDetailedDetectionReason(
    Position position,
    Position? previousPosition,
  ) {
    return 'Our real-time security system has detected potential GPS spoofing. '
        'Please disable any fake GPS apps and use your real location services to mark attendance.';
  }

  /// Performs an on-demand detection using the current and (if recent) last known position.
  /// Implements retry mechanism with progressive timeouts for better reliability.
  static Future<GpsDetectionResult> performRealTimeDetection({
    int maxRetries = 3,
  }) async {
    // Progressive timeouts for retries - balanced for speed and reliability
    final timeouts = [
      const Duration(seconds: 5),   // Quick first attempt (reasonable for most cases)
      const Duration(seconds: 10),  // Standard retry (good for slower GPS)
      const Duration(seconds: 20),  // Extended retry (fallback for difficult conditions)
    ];

    Position? position;

    // Check permissions FIRST (before checking if service is enabled)
    // This allows Android to prompt user to enable location when granting permission
    try {
      LocationPermission permission = await Geolocator.checkPermission();
      
      // If permission is denied, try to request it
      if (permission == LocationPermission.denied) {
        Logger.d('📍 Permission denied, requesting...');
        permission = await Geolocator.requestPermission();
      }
      
      // After requesting, check if still denied
      if (permission == LocationPermission.denied) {
        Logger.d('❌ Location permission denied after request');
        return GpsDetectionResult(
          isFake: false,
          position: null,
          reason: 'location_permission_denied',
          errorType: LocationErrorType.permissionDenied,
        );
      }

      // Check if permanently denied (can't request)
      if (permission == LocationPermission.deniedForever) {
        Logger.d('❌ Location permission permanently denied');
        return GpsDetectionResult(
          isFake: false,
          position: null,
          reason: 'location_permission_permanently_denied',
          errorType: LocationErrorType.permissionDeniedForever,
        );
      }
      
      Logger.d('✅ Location permission granted: $permission');
    } catch (e) {
      Logger.d('⚠️ Error checking permissions: $e');
    }

    // NOW check if location services are enabled (after permission is granted)
    // Using multiple checks due to Android API inconsistencies
    bool locationServiceEnabled = true;
    try {
      Logger.d('🔍 Checking location service status...');
      locationServiceEnabled = await Geolocator.isLocationServiceEnabled();
      Logger.d('🔍 isLocationServiceEnabled: $locationServiceEnabled');
      
      if (!locationServiceEnabled) {
        Logger.d('❌ Location services are disabled');
        return GpsDetectionResult(
          isFake: false,
          position: null,
          reason: 'location_service_disabled',
          errorType: LocationErrorType.serviceDisabled,
        );
      }
    } catch (e) {
      Logger.d('⚠️ Error checking location service: $e');
    }


    // Try to get last known position first - use it if recent enough
    Position? lastKnownPos;
    try {
      lastKnownPos = await Geolocator.getLastKnownPosition();
      if (lastKnownPos != null) {
        final age = DateTime.now().difference(lastKnownPos.timestamp);

        // If last known position is very recent (< 2 minutes), use it immediately!
        if (age.inMinutes < 2) {
          Logger.d('✅ Using recent last known position (${age.inSeconds} seconds old) - skipping fresh location request');
          position = lastKnownPos;
          // Skip the retry loop entirely since we have a recent position
        } else if (age.inMinutes > 10) {
          Logger.d('⚠️ Last known position is too old (${age.inMinutes} minutes)');
          lastKnownPos = null;
        } else {
          Logger.d('📍 Found last known position (${age.inMinutes} minutes old)');
        }
      }
    } catch (e) {
      Logger.d('⚠️ Could not get last known position: $e');
    }

    // Retry loop with progressive timeouts (skip if we already have a recent position)
    for (int attempt = 0; attempt < maxRetries && position == null; attempt++) {
      try {
        Logger.d('🔍 GPS detection attempt ${attempt + 1}/$maxRetries with ${timeouts[attempt].inSeconds}s timeout...');

        position = await Geolocator.getCurrentPosition(
          locationSettings: const LocationSettings(
            accuracy: LocationAccuracy.high, // Use 'high' to allow network location fallback
          ),
        ).timeout(
          timeouts[attempt],
          onTimeout: () {
            throw TimeoutException('GPS position timeout after ${timeouts[attempt].inSeconds}s');
          },
        );

        Logger.d('✅ Successfully obtained GPS position on attempt ${attempt + 1}');
        break; // Success, exit retry loop
      } on LocationServiceDisabledException {
        // Location services are actually disabled - return immediately
        Logger.d('❌ LocationServiceDisabledException caught - location services are disabled');
        return GpsDetectionResult(
          isFake: false,
          position: null,
          reason: 'location_service_disabled',
          errorType: LocationErrorType.serviceDisabled,
        );
      } catch (e) {
        Logger.d('❌ Attempt ${attempt + 1} failed: $e');
        
        // Check if error indicates location is disabled
        if (e.toString().toLowerCase().contains('location service') || 
            e.toString().toLowerCase().contains('disabled') ||
            e.toString().toLowerCase().contains('not enabled')) {
          Logger.d('❌ Location appears disabled based on error message');
          return GpsDetectionResult(
            isFake: false,
            position: null,
            reason: 'location_service_disabled',
            errorType: LocationErrorType.serviceDisabled,
          );
        }

        // If this is not the last attempt, wait a bit before retrying
        if (attempt < maxRetries - 1) {
          Logger.d('⏳ Waiting 1 second before retry...');
          await Future.delayed(const Duration(seconds: 1));
        }
      }
    }

    // If we still don't have a position, use last known position if available
    if (position == null && lastKnownPos != null) {
      Logger.d('📍 Using last known position as fallback');
      position = lastKnownPos;
    }

    // If we still don't have any position, return error
    if (position == null) {
      Logger.d('❌ Failed to get GPS position after $maxRetries attempts');
      return GpsDetectionResult(
        isFake: false,
        position: null,
        reason: 'gps_timeout',
        errorType: LocationErrorType.timeout,
      );
    }

    // Get previous position for spoofing detection
    Position? prevPos;
    try {
      prevPos = await Geolocator.getLastKnownPosition();
      if (prevPos != null && prevPos.timestamp == position.timestamp) {
        // Same position, try to get an older one
        prevPos = null;
      }
      if (prevPos != null) {
        final diff = position.timestamp.difference(prevPos.timestamp);
        if (diff.inHours > 1) prevPos = null; // discard stale fix
      }
    } catch (e) {
      Logger.d('⚠️ Could not get previous position: $e');
    }

    // Perform spoofing detection
    try {
      final isFake = await detectFakeGps(
        position: position,
        previousPosition: prevPos,
      );

      if (isFake) {
        Logger.d('⚠️ FAKE GPS DETECTED - Blocking check-in/check-out');
        return GpsDetectionResult(
          isFake: true,
          position: position,
          reason: _getDetailedDetectionReason(position, prevPos),
          errorType: LocationErrorType.spoofingDetected,
        );
      }

      Logger.d('✅ Real GPS detected - Allowing check-in/check-out');
      return GpsDetectionResult(
        isFake: false,
        position: position,
        reason: null,
        errorType: null,
      );
    } catch (e) {
      Logger.d('❌ Error in GPS spoofing detection: $e');
      // If spoofing detection fails but we have a valid position, allow it
      return GpsDetectionResult(
        isFake: false,
        position: position,
        reason: null,
        errorType: null,
      );
    }
  }
}

enum LocationErrorType {
  permissionDenied,
  permissionDeniedForever,
  serviceDisabled,
  timeout,
  spoofingDetected,
}

class GpsDetectionResult {
  final bool isFake;
  final Position? position;
  final String? reason;
  final LocationErrorType? errorType;

  const GpsDetectionResult({
    required this.isFake,
    this.position,
    this.reason,
    this.errorType,
  });

  Map<String, String>? get coordinates {
    if (position == null) return null;
    return {
      'latitude': position!.latitude.toString(),
      'longitude': position!.longitude.toString(),
    };
  }

  bool get hasError => position == null || isFake;
  
  bool get isPermissionError =>
      errorType == LocationErrorType.permissionDenied ||
      errorType == LocationErrorType.permissionDeniedForever;
  
  bool get isServiceDisabled => errorType == LocationErrorType.serviceDisabled;
  
  bool get isTimeout => errorType == LocationErrorType.timeout;
}
