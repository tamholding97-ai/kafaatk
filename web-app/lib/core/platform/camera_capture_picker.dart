import 'package:image_picker/image_picker.dart';

/// The image_picker path, shared by every platform that can use it.
///
/// Returns a filesystem path natively and a `blob:` object URL on web; both
/// are consumed downstream by local_image() and multipartFromPickedFile().
Future<String?> capturePhotoWithPicker() async {
  final XFile? image = await ImagePicker().pickImage(
    source: ImageSource.camera,
    preferredCameraDevice: CameraDevice.front,
    imageQuality: 85,
    maxWidth: 1920,
    maxHeight: 1920,
  );

  return image?.path;
}
