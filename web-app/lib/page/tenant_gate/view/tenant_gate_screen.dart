import 'package:easy_localization/easy_localization.dart';
import 'package:flutter/material.dart';
import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:mobile_scanner/mobile_scanner.dart';

import '../../../configs/api_configs.dart';
import '../../../core/constants/app_colors.dart';
import '../../../core/constants/app_images.dart';
import '../../../core/tenant/tenant_store.dart';
import '../../../core/tenant/workspace_code.dart';
import 'package:on_hrm/core/responsive/adaptive_scaffold.dart';
import 'package:on_hrm/core/responsive/breakpoints.dart';
import 'package:go_router/go_router.dart';
import 'package:on_hrm/core/router/routes.dart';

/// The first screen on a fresh install: which workspace is this app for?
///
/// One published build serves every customer, so until this is answered there is
/// no server to talk to - which is why the gate comes BEFORE the login form
/// rather than after it. Asking for an email and password first would mean
/// collecting a credential with nowhere to send it.
///
/// The scanned code carries only a workspace label. [WorkspaceCode.parse] throws
/// away everything else, and [TenantStore.baseUrlFor] rebuilds the host from a
/// root domain compiled into the app, so a tampered QR cannot redirect this
/// installation - or the password typed on the next screen - to another server.
class TenantGateScreen extends StatefulWidget {
  const TenantGateScreen({super.key});

  @override
  State<TenantGateScreen> createState() => _TenantGateScreenState();
}

class _TenantGateScreenState extends State<TenantGateScreen> {
  final MobileScannerController _scanner = MobileScannerController(
    detectionSpeed: DetectionSpeed.noDuplicates,
    formats: const [BarcodeFormat.qrCode],
  );
  final TextEditingController _manual = TextEditingController();

  /// Manual entry is the default on web.
  ///
  /// A desktop browser has no useful camera for scanning a sticker, and
  /// opening on the scanner means the very first interaction is a camera
  /// permission prompt. mobile_scanner on web also falls back to fetching
  /// zxing-wasm from a third-party CDN on Firefox and older Safari, which is
  /// worth not triggering by default.
  bool _manualMode = kIsWeb;
  bool _binding = false;
  String? _error;

  @override
  void dispose() {
    _scanner.dispose();
    _manual.dispose();
    super.dispose();
  }

  void _onDetect(BarcodeCapture capture) {
    // The camera keeps firing while an earlier code is still being handled.
    if (_binding) return;

    for (final barcode in capture.barcodes) {
      final label = WorkspaceCode.parse(barcode.rawValue);

      if (label != null) {
        _bind(label);
        return;
      }
    }

    // A QR that is not one of ours. Say so rather than appearing to ignore it -
    // otherwise the employee keeps holding the phone up to the same sticker.
    if (mounted && capture.barcodes.isNotEmpty) {
      setState(() => _error = 'gate_error_not_workspace'.tr());
    }
  }

  Future<void> _bind(String label) async {
    setState(() {
      _binding = true;
      _error = null;
    });

    final stored = await TenantStore.setTenant(label);

    if (!stored) {
      if (mounted) {
        setState(() {
          _binding = false;
          _error = 'gate_error_invalid'.tr();
        });
      }
      return;
    }

    // Dio caches its base URL at construction, so it must be rebuilt before the
    // first request goes out - otherwise login would be posted to the fallback
    // host and simply fail.
    ApiConfig.resetDio();

    await _scanner.stop();

    if (mounted) {
      context.go(AppRoute.welcome);
    }
  }

  void _submitManual() {
    final label = WorkspaceCode.parse(_manual.text);

    if (label == null) {
      setState(() => _error = 'gate_error_manual'.tr());
      return;
    }

    _bind(label);
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      // There is nowhere to go back to: this is the first screen, and nothing
      // else in the app can function until a workspace is chosen.
      canPop: false,
      child: AdaptiveScaffold(
      contentWidth: ContentWidth.form,
        backgroundColor: AppColors.white,
        body: SafeArea(
          child: SingleChildScrollView(
            padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 28),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Image.asset(
                  AppImages.appLogo,
                  height: 42,
                  errorBuilder:
                      (context, error, stack) => const SizedBox.shrink(),
                ),
                const SizedBox(height: 30),

                Text(
                  'gate_title'.tr(),
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                    fontSize: 21,
                    fontWeight: FontWeight.w700,
                    color: AppColors.textPrimary,
                  ),
                ),
                const SizedBox(height: 8),
                Text(
                  'gate_subtitle'.tr(),
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                    fontSize: 14.5,
                    height: 1.5,
                    color: AppColors.textSecondary,
                  ),
                ),
                const SizedBox(height: 24),

                if (_manualMode) _buildManualEntry() else _buildScanner(),

                if (_error != null) ...[
                  const SizedBox(height: 16),
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 14,
                      vertical: 12,
                    ),
                    decoration: BoxDecoration(
                      color: const Color(0xFFFDECEC),
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Icon(
                          Icons.error_outline,
                          size: 19,
                          color: Color(0xFFC0392B),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: Text(
                            _error!,
                            style: const TextStyle(
                              fontSize: 13.5,
                              height: 1.4,
                              color: Color(0xFFC0392B),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],

                const SizedBox(height: 20),

                // Always available, never hidden behind a camera failure: a
                // denied permission or a broken lens must not be a dead end.
                TextButton(
                  onPressed:
                      _binding
                          ? null
                          : () => setState(() {
                            _manualMode = !_manualMode;
                            _error = null;
                          }),
                  child: Text(
                    _manualMode
                        ? 'gate_scan_toggle'.tr()
                        : 'gate_manual_toggle'.tr(),
                    style: const TextStyle(
                      fontSize: 14,
                      color: AppColors.brandPrimary,
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildScanner() {
    return Column(
      children: [
        ClipRRect(
          borderRadius: BorderRadius.circular(16),
          child: SizedBox(
            height: 300,
            child: Stack(
              fit: StackFit.expand,
              children: [
                MobileScanner(
                  controller: _scanner,
                  onDetect: _onDetect,
                  // A camera that cannot start is a normal situation - denied
                  // permission, no hardware, an emulator. Explain it and point
                  // at manual entry rather than showing a red framework error.
                  errorBuilder:
                      (context, error) => Container(
                        color: const Color(0xFFF3F5F4),
                        padding: const EdgeInsets.all(24),
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            const Icon(
                              Icons.no_photography_outlined,
                              size: 38,
                              color: AppColors.textSecondary,
                            ),
                            const SizedBox(height: 14),
                            Text(
                              'gate_camera_unavailable'.tr(),
                              style: const TextStyle(
                                fontSize: 15,
                                fontWeight: FontWeight.w600,
                                color: AppColors.textPrimary,
                              ),
                            ),
                            const SizedBox(height: 6),
                            Text(
                              'gate_camera_unavailable_hint'.tr(),
                              textAlign: TextAlign.center,
                              style: const TextStyle(
                                fontSize: 13.5,
                                color: AppColors.textSecondary,
                              ),
                            ),
                          ],
                        ),
                      ),
                ),
                if (_binding)
                  Container(
                    color: Colors.black45,
                    child: const Center(
                      child: CircularProgressIndicator(color: Colors.white),
                    ),
                  ),
              ],
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildManualEntry() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        TextField(
          controller: _manual,
          autocorrect: false,
          enableSuggestions: false,
          textCapitalization: TextCapitalization.none,
          decoration: InputDecoration(
            labelText: 'gate_code_label'.tr(),
            hintText: 'gate_code_hint'.tr(),
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(11)),
          ),
          onSubmitted: (_) => _submitManual(),
        ),
        const SizedBox(height: 14),
        ElevatedButton(
          style: ElevatedButton.styleFrom(
            backgroundColor: AppColors.primaryColor,
            foregroundColor: AppColors.white,
            padding: const EdgeInsets.symmetric(vertical: 15),
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(11),
            ),
          ),
          onPressed: _binding ? null : _submitManual,
          child:
              _binding
                  ? const SizedBox(
                    height: 19,
                    width: 19,
                    child: CircularProgressIndicator(
                      strokeWidth: 2,
                      color: Colors.white,
                    ),
                  )
                  : Text(
                    'gate_connect'.tr(),
                    style: TextStyle(
                      fontSize: 15.5,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
        ),
      ],
    );
  }
}
