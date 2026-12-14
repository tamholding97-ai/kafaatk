import 'package:shared_preferences/shared_preferences.dart';

class SharedPref {
  static String keyAuthToken = 'keyAuthToken';
  static String keyUserAvatar = 'keyUserAvatar';
  static String keyUserName = 'keyUserName';
  static String keyUserEmail = 'keyUserEmail';
  static String keyUserTimeZone = 'keyUserTimeZone';
  static String keyUserTimeZoneOffsetMinutes = 'keyUserTimeZoneOffsetMinutes';
  static String keyHasSeenCheckInTooltip = 'keyHasSeenCheckInTooltip';

  static Future<void> setValue(String key, String? value) async {
    if (value == null) return;
    final SharedPreferences prefs = await SharedPreferences.getInstance();
    await prefs.setString(key, value);
  }

  static Future<void> setIntValue(String key, int? value) async {
    if (value == null) return;
    final SharedPreferences prefs = await SharedPreferences.getInstance();
    await prefs.setInt(key, value);
  }

  static Future<String?> getValue(String key) async {
    try {
      final SharedPreferences prefs = await SharedPreferences.getInstance();
      return prefs.getString(key);
    } catch (error) {
      return null;
    }
  }

  static Future<int?> getIntValue(String key) async {
    try {
      final SharedPreferences prefs = await SharedPreferences.getInstance();
      return prefs.getInt(key);
    } catch (error) {
      return null;
    }
  }

  static Future<bool> getBoolValue(String key) async {
    try {
      final SharedPreferences prefs = await SharedPreferences.getInstance();
      return prefs.getBool(key) ?? false;
    } catch (error) {
      return false;
    }
  }

  static Future<void> setBoolValue(String key, bool value) async {
    final SharedPreferences prefs = await SharedPreferences.getInstance();
    await prefs.setBool(key, value);
  }

  static Future<void> removeValue(String key) async {
    final SharedPreferences prefs = await SharedPreferences.getInstance();
    await prefs.remove(key);
  }
}
