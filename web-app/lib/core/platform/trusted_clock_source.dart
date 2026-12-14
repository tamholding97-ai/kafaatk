/// Where a trusted UTC reading and a monotonic tick come from, per platform.
///
/// The "monotonic anchor" design in TrustedTimeService needs two primitives:
/// an authoritative UTC reading, and a counter that only ever moves forward
/// and cannot be reset by changing the system clock. Neither native primitive
/// exists in a browser:
///
///   * `NTP.now()` is UDP. A browser cannot open a UDP socket.
///   * The uptime MethodChannel (`SystemClock.elapsedRealtime()`) is Android
///     native code.
///
/// So on web the authoritative reading comes from the server we are already
/// talking to, and the monotonic tick from `Stopwatch`, which dart2js
/// implements on `performance.now()`.
library;

export 'trusted_clock_source_native.dart'
    if (dart.library.js_interop) 'trusted_clock_source_web.dart';
