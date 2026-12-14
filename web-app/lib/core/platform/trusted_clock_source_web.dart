import 'package:on_hrm/data/repositories/server_time/server_time_repository.dart';

/// Monotonic since this document started.
///
/// dart2js implements Stopwatch on `performance.now()`, which is monotonic and
/// unaffected by the user changing their system clock - the same property the
/// Android uptime channel provides.
final Stopwatch _mono = Stopwatch()..start();

Future<int> monotonicMillis() async => _mono.elapsedMilliseconds;

/// The server's own clock - the one reading a client cannot influence.
Future<DateTime> authoritativeUtc() => ServerTimeRepository.fetchUtc();

/// NOT persistable on web, and this is load-bearing.
///
/// `performance.now()` restarts at 0 on every document load, so a stored
/// `uptimeAtSync` from a previous page view is meaningless - and worse than
/// meaningless: comparing a fresh, small tick against a large stored one
/// yields a negative elapsed value, or a wildly wrong positive one, which
/// would let a user move the effective time backwards by reloading. So on web
/// there is simply no anchor until the first successful server reading in
/// THIS document.
bool get anchorIsPersistable => false;
