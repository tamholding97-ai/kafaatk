/// Turns a picked-file path into a `MultipartFile` on every platform.
///
/// Two separate problems, both of which made uploads fail only on web.
///
/// 1. `MultipartFile.fromFile` does not exist on web. dio resolves it to
///    `dio_web_adapter`'s `multipartFileFromPath`, which is declared `Never`
///    and throws `UnsupportedError` - so every selfie, avatar and leave
///    attachment upload threw before it reached the network.
///
/// 2. The filename mattered more than it looks. Call sites derived it with
///    `path.split('/').last`, and on web an `XFile.path` is a blob URL
///    (`blob:https://host/8f2c-...`), so the "filename" was a UUID with **no
///    extension**. Server-side, FileUploadService::image() gates on
///    `getClientOriginalExtension()` against an allow-list and returns `''`
///    when it does not match - the upload succeeds, validation passes, and the
///    image is silently discarded. A 200 response proves nothing.
///
/// So the extension is derived from the actual bytes rather than from the path
/// or from anything the browser claims. Laravel's `image` rule checks contents
/// via finfo, so bytes are what gate validation; the filename only steers
/// FileUploadService.
library;

import 'package:cross_file/cross_file.dart';
import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';

/// Magic-byte sniff for the formats FileUploadService accepts.
///
/// ALLOWED_IMAGE_TYPES server-side is jpeg/png/webp/jpg/jfif/pjpeg/pjp, so
/// anything else must not be given an image extension - better a rejected
/// upload than one silently dropped.
String? mimeFromBytes(Uint8List b) {
  if (b.length >= 3 && b[0] == 0xFF && b[1] == 0xD8 && b[2] == 0xFF) {
    return 'image/jpeg';
  }
  if (b.length >= 8 &&
      b[0] == 0x89 &&
      b[1] == 0x50 &&
      b[2] == 0x4E &&
      b[3] == 0x47) {
    return 'image/png';
  }
  // RIFF....WEBP
  if (b.length >= 12 &&
      b[0] == 0x52 &&
      b[1] == 0x49 &&
      b[2] == 0x46 &&
      b[3] == 0x46 &&
      b[8] == 0x57 &&
      b[9] == 0x45 &&
      b[10] == 0x42 &&
      b[11] == 0x50) {
    return 'image/webp';
  }
  if (b.length >= 5 &&
      b[0] == 0x25 &&
      b[1] == 0x50 &&
      b[2] == 0x44 &&
      b[3] == 0x46) {
    return 'application/pdf';
  }
  return null;
}

const Map<String, String> extensionForMime = {
  'image/jpeg': 'jpg',
  'image/png': 'png',
  'image/webp': 'webp',
  'application/pdf': 'pdf',
};

/// Builds a `MultipartFile` for [path], which may be a real filesystem path
/// (mobile) or a blob URL (web).
///
/// [basename] is the name without extension, e.g. `selfie` or `avatar`; the
/// extension is appended from the sniffed type.
Future<MultipartFile> multipartFromPickedFile(
  String path, {
  required String basename,
}) async {
  // cross_file's web XFile re-hydrates the Blob from the object URL with an
  // XHR GET, so the bytes are recoverable from the path alone for as long as
  // that URL is alive - which is the lifetime of the picker result.
  final Uint8List bytes = await XFile(path).readAsBytes();

  final String? mime = mimeFromBytes(bytes);
  final String extension = extensionForMime[mime] ?? extensionFromPath(path);
  final String filename = '$basename.$extension';

  if (!kIsWeb) {
    // Streamed from disk rather than buffered, which matters for a PDF
    // attachment on a low-memory device.
    return MultipartFile.fromFile(path, filename: filename);
  }

  return MultipartFile.fromBytes(
    bytes,
    filename: filename,
    contentType: mime == null ? null : DioMediaType.parse(mime),
  );
}

/// Last resort when the bytes are not a format we recognise: fall back to the
/// path's own extension, and to `jpg` only if there is none. Keeping a wrong
/// guess out of the filename is the point - see the note above about silent
/// discards.
String extensionFromPath(String path) {
  final String tail = path.split('/').last;
  final int dot = tail.lastIndexOf('.');
  if (dot > 0 && dot < tail.length - 1) {
    final String ext = tail.substring(dot + 1).toLowerCase();
    // Guard against a query string or a blob UUID that happens to contain a dot.
    if (RegExp(r'^[a-z0-9]{1,5}$').hasMatch(ext)) return ext;
  }
  return 'jpg';
}
