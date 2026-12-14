/// Platform predicates that are safe to evaluate in a browser.
///
/// `Platform.isAndroid` from `dart:io` throws on web, and the call sites that
/// used it were all wrapped in try/catch that swallowed the throw - which meant
/// a whole block of unrelated logic silently stopped running (see
/// GpsSpoofingDetectionService, where losing `Platform.isAndroid` also lost the
/// five platform-neutral heuristics that follow it).
///
/// `defaultTargetPlatform` works everywhere, so these are total functions.
library;

import 'package:flutter/foundation.dart';

/// True only on a native Android app.
///
/// Deliberately false in Chrome on Android: everything gated on this is an
/// Android *app* capability with no browser equivalent (WorkManager, exact
/// alarms, the mock-location MethodChannel, battery-optimisation exemption).
bool get isAndroidNative =>
    !kIsWeb && defaultTargetPlatform == TargetPlatform.android;

/// True only on a native iOS app. False in Safari on iOS, for the same reason.
bool get isIOSNative => !kIsWeb && defaultTargetPlatform == TargetPlatform.iOS;

/// A mobile browser, where an `<input capture>` actually opens a camera.
///
/// Desktop browsers ignore the `capture` attribute entirely, so an
/// `ImageSource.camera` pick there is an ordinary "choose a file" dialog. That
/// distinction decides whether a selfie is evidence or a formality, so it gets
/// a name rather than being inferred at the call site.
bool get isMobileBrowser =>
    kIsWeb &&
    (defaultTargetPlatform == TargetPlatform.android ||
        defaultTargetPlatform == TargetPlatform.iOS);

/// What the server should record about where a punch came from.
///
/// Sent with every check-in/out and stored in the attendance row's audit JSON,
/// so an auditor can tell a browser punch from a hardened Android one. The
/// server whitelists these values, so keep them in step with
/// LogAttendance::attestationInfo().
String get attestationPlatform {
  if (kIsWeb) return 'browser';
  if (isAndroidNative) return 'android';
  if (isIOSNative) return 'ios';
  return 'unknown';
}

/// The attestation pair sent with every check-in/out.
///
/// `mock_location_checked` is true only where the app actually performed the
/// Android mock-location and fake-GPS-package checks. In a browser those APIs
/// do not exist, and the platform-neutral heuristics that remain (accuracy,
/// stationary pattern, implausible speed/altitude) are not a substitute - so
/// claiming otherwise would make the audit record misleading.
Map<String, dynamic> attestationFields() => <String, dynamic>{
  'attestation_platform': attestationPlatform,
  'mock_location_checked': isAndroidNative,
};
