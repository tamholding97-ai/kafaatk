import 'dart:async';
import 'dart:io';

import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:flutter/foundation.dart' show kIsWeb;

import 'package:on_hrm/core/constants/app_constants.dart';
import 'package:on_hrm/core/tenant/tenant_store.dart';

enum NetworkStatus { online, offline }

class ConnectivityService {
  ConnectivityService({Connectivity? connectivity})
    : _connectivity = connectivity ?? Connectivity();

  final Connectivity _connectivity;
  final StreamController<NetworkStatus> _statusController =
      StreamController<NetworkStatus>.broadcast();

  StreamSubscription<List<ConnectivityResult>>? _subscription;
  bool _isInitialized = false;

  Stream<NetworkStatus> get statusStream => _statusController.stream;

  Future<NetworkStatus> initialize() async {
    if (_isInitialized) {
      return currentStatus();
    }

    final initialResult = await _connectivity.checkConnectivity();
    final initialStatus = await _mapResultToStatus(initialResult);
    _statusController.add(initialStatus);

    _subscription = _connectivity.onConnectivityChanged.listen(
      (List<ConnectivityResult> results) async {
        final status = await _mapResultToStatus(results);
        if (!_statusController.isClosed) {
          _statusController.add(status);
        }
      },
      onError: (_) {
        if (!_statusController.isClosed) {
          _statusController.add(NetworkStatus.offline);
        }
      },
    );

    _isInitialized = true;
    return initialStatus;
  }

  Future<NetworkStatus> currentStatus() async {
    final result = await _connectivity.checkConnectivity();
    return _mapResultToStatus(result);
  }

  Future<void> dispose() async {
    await _subscription?.cancel();
    await _statusController.close();
  }

  Future<NetworkStatus> _mapResultToStatus(
    List<ConnectivityResult> results,
  ) async {
    final hasNetworkInterface = results.any(
      (ConnectivityResult result) => result != ConnectivityResult.none,
    );

    if (!hasNetworkInterface) {
      return NetworkStatus.offline;
    }

    // InternetAddress.lookup is dart:io - browsers do not expose raw DNS to
    // JS, so this throws on web and _hasInternetConnection() always returns
    // false, which permanently pinned the app to "offline" there (real API
    // calls worked fine via dio/XHR the whole time). connectivity_plus's own
    // web check above (navigator.onLine) already answered the only question
    // that's answerable from a browser sandbox; trust it instead of probing
    // a host we have no way to resolve here.
    if (kIsWeb) {
      return NetworkStatus.online;
    }

    final hasInternet = await _hasInternetConnection();
    return hasInternet ? NetworkStatus.online : NetworkStatus.offline;
  }

  /// Can we actually reach the API?
  ///
  /// This used to resolve `example.com`, which made the app's entire
  /// online/offline decision depend on a third-party domain that has nothing
  /// to do with this service. That decision is not cosmetic: every check-in,
  /// check-out, break start and break end consults it, and "offline" silently
  /// diverts the punch into a local queue instead of sending it.
  ///
  /// So on any network where example.com does not resolve - filtered corporate
  /// DNS, a captive portal, a regional block - the app declares itself offline
  /// while kafaatk.com is perfectly reachable, and every punch goes to the
  /// queue. A break end that goes to the queue never changes `is_in_break`, so
  /// the employee stays behind the break lock. That is the most likely reason
  /// two employees could not end a break they had successfully started.
  ///
  /// Resolving the host we actually talk to removes the unrelated dependency,
  /// and the timeout stops a hung DNS server from blocking a punch
  /// indefinitely - `InternetAddress.lookup` has no timeout of its own.
  Future<bool> _hasInternetConnection() async {
    try {
      final result = await InternetAddress.lookup(_apiHost())
          .timeout(const Duration(seconds: 5));

      return result.isNotEmpty && result.first.rawAddress.isNotEmpty;
    } catch (_) {
      // Broad on purpose: SocketException, TimeoutException and anything else
      // all mean the same thing here - we could not confirm reachability.
      return false;
    }
  }

  /// The host of whichever workspace this device is bound to, falling back to
  /// the root domain before a workspace has been chosen.
  String _apiHost() {
    final base = TenantStore.apiBaseUrl ?? AppConstants.apiBaseUrl;

    return Uri.tryParse(base)?.host ?? AppConstants.rootDomain;
  }
}
