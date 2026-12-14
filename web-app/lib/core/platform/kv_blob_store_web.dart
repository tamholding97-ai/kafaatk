import 'package:shared_preferences/shared_preferences.dart';

/// Web implementation, on `shared_preferences` rather than raw localStorage.
///
/// shared_preferences_web is already localStorage underneath, and the app
/// already depends on it for the auth token and the bound workspace - so this
/// adds no dependency and no JS interop. Keys carry the package's `flutter.`
/// prefix in the browser's storage, which is worth knowing when inspecting it
/// in devtools.
///
/// Sizing: ~700 bytes per queued record, capped at 100 records per queue, two
/// queues - so ~140 KB worst case against a ~5 MB origin quota. Ample.
///
/// TODO(web-selfie-queue): this stops being adequate the moment a selfie is
/// queued offline. A q85 JPEG is 200-500 KB and base64 adds a third, so ~8
/// would exhaust the quota - and the blob: URL in `selfiePath` dies with the
/// document anyway, so the BYTES would have to be stored, not the path. That
/// combination needs IndexedDB, not this.
Future<String?> kvRead(String key) async {
  final prefs = await SharedPreferences.getInstance();
  return prefs.getString(key);
}

Future<void> kvWrite(String key, String value) async {
  final prefs = await SharedPreferences.getInstance();
  await prefs.setString(key, value);
}

Future<void> kvDelete(String key) async {
  final prefs = await SharedPreferences.getInstance();
  await prefs.remove(key);
}
