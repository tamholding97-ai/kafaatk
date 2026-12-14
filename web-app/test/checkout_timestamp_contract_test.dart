/// Guards a client/server contract that a unit test cannot otherwise see.
///
/// An ONLINE punch must send no client timestamp, so LogAttendance falls
/// through to the server clock - the one value a device cannot forge. Only a
/// punch queued while offline sends one, because the server was not there to
/// witness it.
///
/// This once had to make an exception for check-out, because the deployed
/// CheckoutRequest still validated `required_without:date` and a client that
/// omitted the field got a 422. Shipping the client half of that change while
/// the server half was undeployed is exactly what broke production. The
/// backend has since shipped (utc_date/utc_time are `nullable`), so the
/// exception is gone and all four punches are consistent again.
@TestOn('vm')
library;

import 'dart:io';

import 'package:flutter_test/flutter_test.dart';


void main() {
  late String source;

  setUpAll(() {
    source = File('lib/core/providers/home/home_provider.dart').readAsStringSync();
  });

  /// The argument list of one repository call in home_provider.
  String callArgs(String method) {
    final start = source.indexOf('$method(');
    expect(start, greaterThan(-1), reason: '$method not found');
    // Far enough to cover the whole argument list, not the following calls.
    return source.substring(start, start + 1400);
  }

  test('check-out omits it, like every other online punch', () {
    final args = callArgs('checkOutAPI');
    expect(
      args.contains('utcDate: null'),
      isTrue,
      reason:
          'An online check-out must let the server timestamp it. Reintroducing '
          'a client timestamp here re-opens the forgery path that '
          'LogAttendance::resolveClientTimestamp now bounds.',
    );
  });

  test('check-in omits it, so the server clock is authoritative', () {
    final args = callArgs('checkInAPI');
    expect(
      args.contains('utcDate: null'),
      isTrue,
      reason:
          'CheckinRequest has utc_date nullable, so omitting it makes '
          'LogAttendance fall through to now() - a timestamp the device '
          'cannot forge. Do not reintroduce a client timestamp here.',
    );
  });

  test('breaks omit it too', () {
    for (final m in ['breakStartAPI', 'breakEndAPI']) {
      expect(callArgs(m).contains('utcDate: null'), isTrue, reason: '$m');
    }
  });

  test('no temporary workaround remains', () {
    // The backend has shipped; the exception must not linger and quietly
    // become permanent.
    expect(source.contains('TEMPORARY'), isFalse);
  });

  test('all four online punches agree', () {
    for (final m in ['checkInAPI', 'checkOutAPI', 'breakStartAPI', 'breakEndAPI']) {
      expect(callArgs(m).contains('utcDate: null'), isTrue, reason: m);
    }
  });
}
