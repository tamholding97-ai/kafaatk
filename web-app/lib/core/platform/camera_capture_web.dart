import 'dart:async';
import 'dart:js_interop';
import 'dart:ui_web' as ui_web;

import 'package:flutter/material.dart';
import 'package:web/web.dart' as web;

import 'camera_capture_picker.dart';
import 'platform_flags.dart';

/// Web capture.
///
/// A mobile browser honours `<input capture="user">`, so image_picker there is
/// a genuine camera and there is no reason to reimplement it. A desktop
/// browser ignores `capture`, so we drive getUserMedia ourselves - otherwise
/// the "selfie" is just a file the employee chose.
Future<String?> capturePhoto(BuildContext context) {
  if (isMobileBrowser) return capturePhotoWithPicker();
  return Navigator.of(context).push<String>(
    MaterialPageRoute<String>(
      fullscreenDialog: true,
      builder: (_) => const _WebCameraScreen(),
    ),
  );
}

bool get hasLiveCameraPreview => !isMobileBrowser;

/// Live preview + shutter, backed by getUserMedia.
///
/// Returns a `blob:` object URL, deliberately the same shape image_picker
/// produces on web - so everything downstream (local_image, and
/// multipartFromPickedFile re-reading the bytes) works unchanged.
class _WebCameraScreen extends StatefulWidget {
  const _WebCameraScreen();

  @override
  State<_WebCameraScreen> createState() => _WebCameraScreenState();
}

class _WebCameraScreenState extends State<_WebCameraScreen> {
  // Unique per instance: registerViewFactory refuses to re-register a type,
  // and a reused id would show a stale <video> from a previous open.
  final String _viewType =
      'web-camera-${DateTime.now().microsecondsSinceEpoch}';

  web.MediaStream? _stream;
  web.HTMLVideoElement? _video;
  String? _error;
  bool _busy = false;
  bool _ready = false;

  @override
  void initState() {
    super.initState();
    _start();
  }

  Future<void> _start() async {
    try {
      final video = web.HTMLVideoElement()
        ..autoplay = true
        ..muted = true
        // Mirrored, because an un-mirrored self-view reads as "wrong" to
        // everyone who has ever used a front camera.
        ..style.transform = 'scaleX(-1)'
        ..style.width = '100%'
        ..style.height = '100%'
        ..style.objectFit = 'cover';
      // iOS Safari refuses to play inline without this.
      video.setAttribute('playsinline', 'true');

      final stream = await web.window.navigator.mediaDevices
          .getUserMedia(
            web.MediaStreamConstraints(
              video: {'facingMode': 'user'}.jsify()!,
              audio: false.toJS,
            ),
          )
          .toDart;

      video.srcObject = stream;

      ui_web.platformViewRegistry
          .registerViewFactory(_viewType, (int _) => video);

      if (!mounted) {
        _stopTracks(stream);
        return;
      }

      setState(() {
        _stream = stream;
        _video = video;
        _ready = true;
      });
    } catch (e) {
      if (!mounted) return;
      // Overwhelmingly this is the user declining the permission prompt, or
      // there being no camera at all. Neither is exceptional.
      setState(() => _error = e.toString());
    }
  }

  void _stopTracks(web.MediaStream stream) {
    final tracks = stream.getTracks().toDart;
    for (final track in tracks) {
      track.stop();
    }
  }

  Future<void> _shoot() async {
    final video = _video;
    if (video == null || _busy) return;
    setState(() => _busy = true);

    try {
      final int w = video.videoWidth;
      final int h = video.videoHeight;
      if (w == 0 || h == 0) {
        setState(() => _busy = false);
        return;
      }

      final canvas = web.HTMLCanvasElement()
        ..width = w
        ..height = h;
      final ctx = canvas.getContext('2d')! as web.CanvasRenderingContext2D;

      // Mirror on the way out too, so the saved image matches the preview the
      // employee was looking at.
      ctx.translate(w.toDouble(), 0);
      ctx.scale(-1, 1);
      ctx.drawImage(video, 0, 0);

      final completer = Completer<web.Blob?>();
      canvas.toBlob(
        (web.Blob? blob) {
          if (!completer.isCompleted) completer.complete(blob);
        }.toJS,
        'image/jpeg',
        // Matches the imageQuality: 85 used on the image_picker path.
        0.85.toJS,
      );

      final blob = await completer.future;
      if (blob == null) {
        setState(() => _busy = false);
        return;
      }

      // NOT revoked here: the URL has to outlive this screen so the upload can
      // read the bytes back. It dies with the document, which is the
      // documented lifetime downstream relies on.
      final url = web.URL.createObjectURL(blob);

      if (!mounted) return;
      Navigator.of(context).pop(url);
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _busy = false;
        _error = e.toString();
      });
    }
  }

  @override
  void dispose() {
    final stream = _stream;
    if (stream != null) _stopTracks(stream);
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.black,
      appBar: AppBar(
        backgroundColor: Colors.black,
        foregroundColor: Colors.white,
        elevation: 0,
        leading: IconButton(
          icon: const Icon(Icons.close),
          onPressed: () => Navigator.of(context).pop(),
        ),
      ),
      body: SafeArea(
        child: _error != null
            ? _buildError()
            : Stack(
                fit: StackFit.expand,
                children: [
                  if (_ready)
                    HtmlElementView(viewType: _viewType)
                  else
                    const Center(
                      child: CircularProgressIndicator(color: Colors.white),
                    ),
                  if (_ready)
                    Align(
                      alignment: Alignment.bottomCenter,
                      child: Padding(
                        padding: const EdgeInsets.only(bottom: 32),
                        child: _buildShutter(),
                      ),
                    ),
                ],
              ),
      ),
    );
  }

  Widget _buildShutter() {
    return GestureDetector(
      onTap: _busy ? null : _shoot,
      child: Container(
        width: 72,
        height: 72,
        decoration: BoxDecoration(
          shape: BoxShape.circle,
          color: Colors.white,
          border: Border.all(color: Colors.white54, width: 4),
        ),
        child: _busy
            ? const Padding(
                padding: EdgeInsets.all(20),
                child: CircularProgressIndicator(strokeWidth: 3),
              )
            : const Icon(Icons.camera_alt, color: Colors.black87, size: 32),
      ),
    );
  }

  Widget _buildError() {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(32),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            const Icon(Icons.no_photography_outlined,
                size: 56, color: Colors.white70),
            const SizedBox(height: 16),
            const Text(
              'Camera unavailable',
              style: TextStyle(color: Colors.white, fontSize: 18),
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: 8),
            const Text(
              'Allow camera access in your browser, then try again.',
              style: TextStyle(color: Colors.white70),
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: 24),
            TextButton(
              onPressed: () => Navigator.of(context).pop(),
              child: const Text('Close'),
            ),
          ],
        ),
      ),
    );
  }
}
