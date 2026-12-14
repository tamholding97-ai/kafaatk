// Runs on the VM *and* in a browser:
//   flutter test test/byte_sniffing_test.dart
//   flutter test --platform chrome test/byte_sniffing_test.dart
//
// No dart:io, no file fixtures - just the pure logic that decides the filename
// sent to the server. That filename is what FileUploadService::image() gates
// on, and a wrong or missing extension means the upload returns 200 and the
// image is silently discarded.
import 'dart:typed_data';

import 'package:flutter_test/flutter_test.dart';
import 'package:on_hrm/core/platform/picked_file_upload.dart';

Uint8List bytes(List<int> head, {int pad = 24}) =>
    Uint8List.fromList([...head, ...List.filled(pad, 0)]);

void main() {
  group('magic-byte sniffing', () {
    test('jpeg', () {
      expect(mimeFromBytes(bytes([0xFF, 0xD8, 0xFF, 0xE0])), 'image/jpeg');
    });

    test('png', () {
      expect(
        mimeFromBytes(bytes([0x89, 0x50, 0x4E, 0x47, 0x0D, 0x0A, 0x1A, 0x0A])),
        'image/png',
      );
    });

    test('webp needs both the RIFF header and the WEBP tag', () {
      expect(
        mimeFromBytes(bytes([
          0x52, 0x49, 0x46, 0x46, 0, 0, 0, 0, 0x57, 0x45, 0x42, 0x50,
        ])),
        'image/webp',
      );
      // RIFF but not WEBP (e.g. a WAV) must not be called an image.
      expect(
        mimeFromBytes(bytes([
          0x52, 0x49, 0x46, 0x46, 0, 0, 0, 0, 0x57, 0x41, 0x56, 0x45,
        ])),
        isNull,
      );
    });

    test('pdf', () {
      expect(mimeFromBytes(bytes([0x25, 0x50, 0x44, 0x46, 0x2D])), 'application/pdf');
    });

    test('an unknown format is not guessed at', () {
      // Returning a wrong image type would be worse than returning nothing:
      // the server would accept it and then discard it.
      expect(mimeFromBytes(bytes([0x11, 0x22, 0x33, 0x44])), isNull);
    });

    test('a truncated header does not throw', () {
      expect(mimeFromBytes(Uint8List.fromList([0xFF])), isNull);
      expect(mimeFromBytes(Uint8List(0)), isNull);
    });
  });

  group('every sniffable type maps to a server-accepted extension', () {
    // ALLOWED_IMAGE_TYPES server-side is jpeg/png/webp/jpg/jfif/pjpeg/pjp.
    test('image types are all in that list', () {
      for (final mime in ['image/jpeg', 'image/png', 'image/webp']) {
        expect(
          ['jpg', 'jpeg', 'png', 'webp'],
          contains(extensionForMime[mime]),
          reason: '$mime maps to ${extensionForMime[mime]}, which the server would reject',
        );
      }
    });
  });

  group('path fallback', () {
    test('uses a plausible extension from the path', () {
      expect(extensionFromPath('/tmp/scan.heic'), 'heic');
      expect(extensionFromPath('photo.PNG'), 'png');
    });

    test('a blob URL yields the safe default, never a UUID fragment', () {
      // This is the exact shape that produced an extension-less filename and
      // the silent server-side discard.
      expect(
        extensionFromPath('blob:https://app.kafaatk.com/8f2c-4d1e-9a77-000000000000'),
        'jpg',
      );
    });

    test('a long trailing segment after a dot is not treated as an extension', () {
      expect(extensionFromPath('blob:https://host/abc.0123456789abcdef'), 'jpg');
    });
  });
}
