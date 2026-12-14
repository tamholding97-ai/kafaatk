// Uses real files on disk for fixtures, so this suite is VM-only.
// The platform-agnostic logic it exercises is covered for BOTH platforms
// in byte_sniffing_test.dart, which runs under `flutter test --platform chrome`.
@TestOn('vm')
library;

import 'dart:io';
import 'dart:typed_data';

import 'package:flutter/foundation.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:on_hrm/core/platform/picked_file_upload.dart';
import 'package:on_hrm/core/platform/platform_flags.dart';

/// The filename handed to the server is not cosmetic.
///
/// FileUploadService::image() server-side gates on the CLIENT-SUPPLIED
/// extension against an allow-list and returns '' when it does not match - so
/// a wrong or missing extension means the upload returns 200 and the image is
/// silently discarded. Call sites used to derive the name from the path, which
/// on web is a blob URL with no extension at all.
void main() {
  late Directory tmp;

  setUp(() async {
    tmp = await Directory.systemTemp.createTemp('picked_file_upload_test');
  });

  tearDown(() async {
    if (tmp.existsSync()) await tmp.delete(recursive: true);
  });

  Future<String> writeBytes(String name, List<int> bytes) async {
    final f = File('${tmp.path}/$name');
    await f.writeAsBytes(Uint8List.fromList(bytes));
    return f.path;
  }

  // Real magic bytes, padded so the length checks pass.
  final jpeg = <int>[0xFF, 0xD8, 0xFF, 0xE0, ...List.filled(20, 0)];
  final png = <int>[0x89, 0x50, 0x4E, 0x47, 0x0D, 0x0A, 0x1A, 0x0A, ...List.filled(20, 0)];
  final webp = <int>[
    0x52, 0x49, 0x46, 0x46, 0, 0, 0, 0, 0x57, 0x45, 0x42, 0x50,
    ...List.filled(20, 0),
  ];
  final pdf = <int>[0x25, 0x50, 0x44, 0x46, 0x2D, ...List.filled(20, 0)];

  group('extension comes from the bytes, not the path', () {
    test('jpeg', () async {
      final part = await multipartFromPickedFile(
        await writeBytes('no-extension-here', jpeg),
        basename: 'selfie',
      );
      expect(part.filename, 'selfie.jpg');
    });

    test('png', () async {
      final part = await multipartFromPickedFile(
        await writeBytes('lying-name.jpg', png),
        basename: 'avatar',
      );
      // The path claims .jpg; the bytes say PNG. Bytes win, because the
      // server's `image` rule validates contents via finfo.
      expect(part.filename, 'avatar.png');
    });

    test('webp', () async {
      final part = await multipartFromPickedFile(
        await writeBytes('x', webp),
        basename: 'selfie',
      );
      expect(part.filename, 'selfie.webp');
    });

    test('pdf attachment', () async {
      final part = await multipartFromPickedFile(
        await writeBytes('x', pdf),
        basename: 'attachment',
      );
      expect(part.filename, 'attachment.pdf');
    });
  });

  test('a blob-style path with no extension never yields a bare basename', () async {
    // This is the exact shape of a web XFile.path. The old code produced
    // "8f2c-4d1e-...", i.e. no extension, which the server then discarded.
    final part = await multipartFromPickedFile(
      await writeBytes('8f2c-4d1e-9a77-000000000000', jpeg),
      basename: 'selfie',
    );
    expect(part.filename, isNotNull);
    expect(part.filename, contains('.'));
    expect(part.filename, 'selfie.jpg');
  });

  test('an unrecognised format falls back to the path extension', () async {
    final part = await multipartFromPickedFile(
      await writeBytes('scan.heic', List.filled(24, 0x11)),
      basename: 'attachment',
    );
    expect(part.filename, 'attachment.heic');
  });

  group('platform flags', () {
    tearDown(() => debugDefaultTargetPlatformOverride = null);

    test('native predicates are mutually exclusive', () {
      debugDefaultTargetPlatformOverride = TargetPlatform.android;
      expect(isAndroidNative, isTrue);
      expect(isIOSNative, isFalse);
      expect(attestationPlatform, 'android');

      debugDefaultTargetPlatformOverride = TargetPlatform.iOS;
      expect(isAndroidNative, isFalse);
      expect(isIOSNative, isTrue);
      expect(attestationPlatform, 'ios');
    });

    test('mock-location is only claimed where it was actually checked', () {
      // The audit record must not imply an Android mock-location check
      // happened on a platform that has no such API.
      debugDefaultTargetPlatformOverride = TargetPlatform.android;
      expect(attestationFields()['mock_location_checked'], isTrue);

      debugDefaultTargetPlatformOverride = TargetPlatform.iOS;
      expect(attestationFields()['mock_location_checked'], isFalse);
    });

    test('attestation platform is one the server whitelists', () {
      // Keep in step with LogAttendance::attestationInfo(), which normalises
      // anything else to "unknown".
      for (final p in [TargetPlatform.android, TargetPlatform.iOS, TargetPlatform.macOS]) {
        debugDefaultTargetPlatformOverride = p;
        expect(
          ['android', 'ios', 'browser', 'server', 'unknown'],
          contains(attestationPlatform),
        );
      }
    });
  });
}
