/// A single named string blob, persisted per platform.
///
/// The offline queues serialise to one JSON string each, so this is all they
/// need from storage - and keeping the interface this narrow is what lets the
/// native side stay on files.
///
/// Native stays file-backed deliberately. Employees may already have unsynced
/// punches sitting in those files, and swapping the backend would orphan them
/// (the reason legacy_queue_migration.dart exists at all). Only web changes.
library;

export 'kv_blob_store_native.dart'
    if (dart.library.js_interop) 'kv_blob_store_web.dart';
