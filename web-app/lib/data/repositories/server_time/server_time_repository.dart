import 'package:flutter/foundation.dart';
import 'package:on_hrm/configs/api_configs.dart';

/// Reads the server's UTC clock.
///
/// Backs the web trusted-time anchor, since a browser has no NTP available.
/// Authenticated (it lives inside the `auth:sanctum` group), so it is only
/// usable after sign-in - which is also the only time a punch can happen.
class ServerTimeRepository {
  static Future<DateTime> fetchUtc() async {
    final response = await ApiConfig.getDio()!.get('/server-time');

    final data = response.data is Map ? response.data['data'] : null;
    final String? utc = data is Map ? data['utc'] as String? : null;

    if (utc == null || utc.isEmpty) {
      throw Exception('server-time returned no utc field');
    }

    final parsed = DateTime.parse(utc).toUtc();

    if (kDebugMode) {
      debugPrint('🕒 ServerTime: $parsed');
    }

    return parsed;
  }
}
