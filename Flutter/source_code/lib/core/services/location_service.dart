import 'package:flutter/material.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:geolocator/geolocator.dart';
import 'package:permission_handler/permission_handler.dart';

class LocationService {
  // Cache the last known location for faster access
  static Position? _lastKnownPosition;
  static DateTime? lastLocationTime;

  /// Check if location services are enabled
  static Future<bool> isLocationServiceEnabled() async {
    return await Geolocator.isLocationServiceEnabled();
  }

  /// Check location permission status
  static Future<LocationPermission> checkPermission() async {
    return await Geolocator.checkPermission();
  }

  /// Request location permission
  static Future<LocationPermission> requestPermission() async {
    return await Geolocator.requestPermission();
  }

  /// Get current location with error handling and caching
  static Future<Position?> getCurrentLocation() async {
    try {
      // Check if location services are enabled
      bool serviceEnabled = await Geolocator.isLocationServiceEnabled();
      if (!serviceEnabled) {
        debugPrint('❌ Location services are disabled');
        // Try to return last known position if available
        if (_lastKnownPosition != null) {
          debugPrint('📍 Using cached location');
          return _lastKnownPosition;
        }
        return null;
      }

      // Check permission
      LocationPermission permission = await Geolocator.checkPermission();

      if (permission == LocationPermission.denied) {
        // Request permission
        permission = await Geolocator.requestPermission();
        if (permission == LocationPermission.denied) {
          debugPrint('❌ Location permission denied');
          return null;
        }
      }

      if (permission == LocationPermission.deniedForever) {
        debugPrint('❌ Location permission denied forever');
        return null;
      }

      // Try to get last known position first for faster response
      Position? lastPosition = await Geolocator.getLastKnownPosition();
      if (lastPosition != null) {
        // Check if last position is recent (within 2 minutes for faster response)
        final timeDiff = DateTime.now().difference(lastPosition.timestamp);
        if (timeDiff.inMinutes < 2) {
          debugPrint(
            '✅ Using recent cached location (${timeDiff.inSeconds}s old): ${lastPosition.latitude}, ${lastPosition.longitude}',
          );
          _lastKnownPosition = lastPosition;
          lastLocationTime = lastPosition.timestamp;
          return lastPosition;
        }
      }

      // Get current position with optimized settings
      debugPrint('📍 Getting fresh location...');
      Position position = await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(
          accuracy: LocationAccuracy.high, // Use 'high' to allow network location fallback
          distanceFilter: 0,
        ),
      ).timeout(
        const Duration(seconds: 10), // Reduced from 15s to 10s for faster response
        onTimeout: () {
          throw Exception('GPS position timeout after 10s');
        },
      );

      // Cache the position
      _lastKnownPosition = position;
      lastLocationTime = position.timestamp;

      debugPrint(
        '✅ Fresh location obtained: ${position.latitude}, ${position.longitude}',
      );
      return position;
    } catch (e) {
      debugPrint('❌ Error getting location: $e');
      // Return cached location if available
      if (_lastKnownPosition != null) {
        debugPrint('📍 Falling back to cached location');
        return _lastKnownPosition;
      }
      return null;
    }
  }

  /// Get current location with timeout (faster for production)
  static Future<Position?> getCurrentLocationWithTimeout({
    Duration timeout = const Duration(seconds: 10), // Optimized to 10 seconds
  }) async {
    try {
      return await getCurrentLocation().timeout(
        timeout,
        onTimeout: () {
          debugPrint('⏰ Location request timed out, using cached location');
          // Return cached location on timeout
          return _lastKnownPosition;
        },
      );
    } catch (e) {
      debugPrint('❌ Error getting location with timeout: $e');
      return _lastKnownPosition;
    }
  }

  /// Open app settings for location permission
  static Future<void> openLocationSettings() async {
    await openAppSettings();
  }

  /// Get location permission status message
  static String getPermissionStatusMessage(LocationPermission permission) {
    switch (permission) {
      case LocationPermission.denied:
        return 'location_permission_denied'.tr();
      case LocationPermission.deniedForever:
        return 'location_permission_permanently_denied_message'.tr();
      case LocationPermission.whileInUse:
        return 'location_permission_while_in_use'.tr();
      case LocationPermission.always:
        return 'location_permission_always'.tr();
      default:
        return 'location_permission_status_unknown'.tr();
    }
  }

  /// Show location permission dialog
  static Future<bool> showLocationPermissionDialog(BuildContext context) async {
    final permission = await checkPermission();

    if (permission == LocationPermission.deniedForever) {
      if (context.mounted) {
        final result = await showDialog<bool>(
          context: context,
          builder:
              (context) => AlertDialog(
                title: Text('location_permission_required'.tr()),
                content: Text('location_permission_permanently_denied'.tr()),
                actions: [
                  TextButton(
                    onPressed: () => Navigator.pop(context, false),
                    child: Text('cancel'.tr()),
                  ),
                  TextButton(
                    onPressed: () async {
                      await openLocationSettings();
                      if (context.mounted) {
                        Navigator.pop(context, true);
                      }
                    },
                    child: Text('open_settings'.tr()),
                  ),
                ],
              ),
        );
        return result ?? false;
      }
    }

    return true;
  }

  /// Get location coordinates as strings
  static Future<Map<String, String>?> getLocationCoordinates() async {
    final position = await getCurrentLocationWithTimeout();
    if (position == null) return null;

    return {
      'latitude': position.latitude.toString(),
      'longitude': position.longitude.toString(),
    };
  }
}
