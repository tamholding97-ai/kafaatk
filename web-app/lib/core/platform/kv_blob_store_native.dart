import 'dart:io';

import 'package:path/path.dart' as p;
import 'package:path_provider/path_provider.dart';

Future<File> _file(String key) async {
  final directory = await getApplicationDocumentsDirectory();
  return File(p.join(directory.path, key));
}

Future<String?> kvRead(String key) async {
  final file = await _file(key);
  if (!await file.exists()) return null;
  return file.readAsString();
}

Future<void> kvWrite(String key, String value) async {
  final file = await _file(key);
  await file.writeAsString(value);
}

Future<void> kvDelete(String key) async {
  final file = await _file(key);
  if (await file.exists()) await file.delete();
}
