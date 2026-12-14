import 'package:flutter/material.dart';

import '../../core/constants/app_colors.dart';
import '../../core/constants/app_images.dart';
import '../../core/services/session_manager.dart';
import '../../core/services/workspace_suspended_handler.dart';
import 'package:on_hrm/core/responsive/adaptive_scaffold.dart';
import 'package:on_hrm/core/responsive/breakpoints.dart';

/// Shown when the workspace's subscription has lapsed (HTTP 402).
///
/// The employee has done nothing wrong and can do nothing to fix it, so the
/// screen is informational rather than a dead end that looks like a bug. It
/// says plainly that no data has been lost, because the obvious fear on seeing
/// this is that a month of clock-ins has evaporated.
///
/// There is deliberately no "retry payment" action: paying is the company
/// administrator's job, on the web, and putting a payment button in an
/// employee's app would be misleading.
class WorkspaceSuspendedScreen extends StatelessWidget {
  const WorkspaceSuspendedScreen({super.key, this.message});

  final String? message;

  @override
  Widget build(BuildContext context) {
    final text =
        message ??
        'This workspace is suspended because the subscription is not active. '
            'No data has been deleted. Please contact your administrator.';

    return PopScope(
      // Backing out would land on a screen whose every request is refused.
      canPop: false,
      child: AdaptiveScaffold(
      contentWidth: ContentWidth.form,
        backgroundColor: AppColors.white,
        body: SafeArea(
          child: Center(
            child: SingleChildScrollView(
              padding: const EdgeInsets.symmetric(horizontal: 28, vertical: 32),
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Image.asset(
                    AppImages.appLogo,
                    height: 46,
                    errorBuilder:
                        (context, error, stack) => const SizedBox.shrink(),
                  ),
                  const SizedBox(height: 44),

                  Container(
                    width: 92,
                    height: 92,
                    decoration: BoxDecoration(
                      color: AppColors.brandPaleMint,
                      shape: BoxShape.circle,
                    ),
                    child: const Icon(
                      Icons.lock_clock_outlined,
                      size: 44,
                      color: AppColors.brandPrimary,
                    ),
                  ),
                  const SizedBox(height: 26),

                  const Text(
                    'Workspace suspended',
                    textAlign: TextAlign.center,
                    style: TextStyle(
                      fontSize: 21,
                      fontWeight: FontWeight.w700,
                      color: AppColors.textPrimary,
                    ),
                  ),
                  const SizedBox(height: 12),

                  Text(
                    text,
                    textAlign: TextAlign.center,
                    style: const TextStyle(
                      fontSize: 15,
                      height: 1.5,
                      color: AppColors.textSecondary,
                    ),
                  ),
                  const SizedBox(height: 22),

                  // The reassurance that matters most to the person holding the
                  // phone: their recorded hours are safe.
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 16,
                      vertical: 14,
                    ),
                    decoration: BoxDecoration(
                      color: AppColors.brandPaleMint,
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: const Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Icon(
                          Icons.shield_outlined,
                          size: 20,
                          color: AppColors.brandPrimary,
                        ),
                        SizedBox(width: 12),
                        Expanded(
                          child: Text(
                            'Your attendance records are safe, including anything '
                            'recorded while you were offline. Everything returns '
                            'when the account is settled.',
                            style: TextStyle(
                              fontSize: 13.5,
                              height: 1.45,
                              color: AppColors.brandPrimary,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 32),

                  SizedBox(
                    width: double.infinity,
                    child: ElevatedButton(
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AppColors.primaryColor,
                        foregroundColor: AppColors.white,
                        padding: const EdgeInsets.symmetric(vertical: 15),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(11),
                        ),
                      ),
                      onPressed: () {
                        // Simply retry: if the account has been settled the
                        // next request succeeds and the app carries on.
                        WorkspaceSuspendedHandler.reset();
                        Navigator.of(
                          context,
                        ).pushNamedAndRemoveUntil('/', (route) => false);
                      },
                      child: const Text(
                        'Try again',
                        style: TextStyle(
                          fontSize: 15.5,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ),
                  ),
                  const SizedBox(height: 10),

                  TextButton(
                    onPressed: () async {
                      // An explicit choice, unlike the 401 path which ends the
                      // session automatically. Signing out here also clears the
                      // offline queue, so it is offered rather than imposed.
                      await SessionManager.endSession();
                      WorkspaceSuspendedHandler.reset();

                      if (context.mounted) {
                        Navigator.of(
                          context,
                        ).pushNamedAndRemoveUntil('/', (route) => false);
                      }
                    },
                    child: const Text(
                      'Sign out',
                      style: TextStyle(
                        fontSize: 14,
                        color: AppColors.textSecondary,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}
