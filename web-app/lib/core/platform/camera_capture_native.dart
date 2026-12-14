import 'package:flutter/widgets.dart';

import 'camera_capture_picker.dart';

/// Native always uses image_picker: the OS camera app is a real camera, and
/// `preferredCameraDevice` is honoured.
Future<String?> capturePhoto(BuildContext context) => capturePhotoWithPicker();

/// Whether this platform can offer a live in-page camera preview. Native does
/// not need one - the OS provides the capture UI.
bool get hasLiveCameraPreview => false;
