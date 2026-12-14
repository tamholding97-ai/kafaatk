/// Takes a photo for attendance, using the best mechanism the platform has.
///
/// Why this is not simply `ImagePicker.pickImage(source: camera)` everywhere:
/// on web that renders `<input type="file" capture="user">`, and **desktop
/// browsers ignore the `capture` attribute entirely** - image_picker_for_web's
/// own source says "capture is only supported in mobile browsers". So on a
/// laptop it degrades from "a photo of you, right now" to "attach any JPEG on
/// your disk", which is precisely the bypass App\Support\SelfieAttendance
/// exists to close.
///
/// So: the mobile app and a mobile browser keep image_picker, where `capture`
/// is honoured. A desktop browser gets a real live-camera capture through
/// getUserMedia, which cannot be satisfied with a stored file.
///
/// Both paths return the same thing - a filesystem path natively, a `blob:`
/// object URL on web - so local_image() and multipartFromPickedFile() need no
/// knowledge of which was used.
library;

export 'camera_capture_native.dart'
    if (dart.library.js_interop) 'camera_capture_web.dart';
