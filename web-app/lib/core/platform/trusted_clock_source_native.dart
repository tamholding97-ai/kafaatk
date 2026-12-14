import 'package:flutter/services.dart';
import 'package:ntp/ntp.dart';

const MethodChannel _channel = MethodChannel('com.sayndtech.kafaatk/clock');

/// Milliseconds since boot. Survives a wall-clock change; resets on reboot,
/// which TrustedTimeService detects as a negative elapsed value.
Future<int> monotonicMillis() async {
  final int? uptime = await _channel.invokeMethod<int>('getUptime');
  if (uptime == null) throw Exception('Native uptime returned null');
  return uptime;
}

Future<DateTime> authoritativeUtc() async => (await NTP.now()).toUtc();

/// The native anchor is worth persisting: `elapsedRealtime()` is measured from
/// boot, so it stays comparable across app restarts within one boot.
bool get anchorIsPersistable => true;
