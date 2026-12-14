/// Displays a just-picked local file, wherever it came from.
///
/// `Image.file(File(path))` cannot work on web: there is no filesystem, and an
/// `XFile.path` there is a `blob:` object URL. The blob is owned by this
/// document, so `Image.network` fetches it same-origin with no CORS involved.
///
/// Note the lifetime difference this implies - a blob URL dies with the
/// document, so it is only valid for a picker result being previewed now, and
/// must never be persisted. See the offline queue's TODO(web-selfie-queue).
library;

export 'local_image_native.dart'
    if (dart.library.js_interop) 'local_image_web.dart';
