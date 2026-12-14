import 'package:easy_localization/easy_localization.dart';
import 'package:flutter/foundation.dart';
import 'package:on_hrm/core/utils/logger.dart';
import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:fluttertoast/fluttertoast.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/constants/app_images.dart';
import 'package:on_hrm/core/constants/app_spacing.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';

enum EmployeeStatus { checkIn, leave, late, breakTime }

class EmployeeAttendanceWidget extends StatelessWidget {
  final EmployeeStatus status;
  final String name;
  final String designation;
  final String? imagePath;
  final String? imageUrl;
  final String? time;
  final bool showStatusBadge;
  final Color? statusPrimaryColorOverride;
  final String? phone;
  final String? email;

  const EmployeeAttendanceWidget({
    super.key,
    required this.status,
    required this.name,
    required this.designation,
    this.imagePath,
    this.imageUrl,
    this.time,
    this.showStatusBadge = true,
    this.statusPrimaryColorOverride,
    this.phone,
    this.email,
  });

  Future<void> _openPhoneDialer(String phoneNumber) async {
    if (kDebugMode) {
      Logger.d('Opening phone dialer with number: $phoneNumber');
    }

    try {
      final Uri phoneUri = Uri(scheme: 'tel', path: phoneNumber);
      if (kDebugMode) {
        Logger.d('Phone URI: $phoneUri');
      }

      // Check if the URL can be launched
      if (await canLaunchUrl(phoneUri)) {
        // iOS doesn't require phone permissions, Android handles it at OS level
        await launchUrl(phoneUri, mode: LaunchMode.externalApplication);
        if (kDebugMode) {
          Logger.d('Phone dialer opened successfully');
        }
      } else {
        if (kDebugMode) {
          Logger.d('Cannot launch phone dialer');
        }
        Fluttertoast.showToast(
          msg: 'unable_to_open_phone_dialer'.tr(),
          toastLength: Toast.LENGTH_SHORT,
          gravity: ToastGravity.BOTTOM,
        );
      }
    } catch (e) {
      if (kDebugMode) {
        Logger.d('Error opening phone dialer: $e');
      }
      // Show user-friendly error message
      Fluttertoast.showToast(
        msg: 'unable_to_open_phone_dialer'.tr(),
        toastLength: Toast.LENGTH_SHORT,
        gravity: ToastGravity.BOTTOM,
      );
    }
  }

  Future<void> _sendEmail(String emailAddress) async {
    if (kDebugMode) {
      Logger.d('Attempting to send email to: $emailAddress');
    }
    try {
      final Uri emailUri = Uri(scheme: 'mailto', path: emailAddress);
      if (kDebugMode) {
        Logger.d('Email URI: $emailUri');
      }

      // Try direct launch first (more reliable)
      await launchUrl(emailUri, mode: LaunchMode.externalApplication);
      if (kDebugMode) {
        Logger.d('Email launched successfully');
      }
    } catch (e) {
      if (kDebugMode) {
        Logger.d('Error launching email: $e');
      }
      // Show user-friendly error message
      Fluttertoast.showToast(
        msg: 'unable_to_open_email_app'.tr(),
        toastLength: Toast.LENGTH_SHORT,
        gravity: ToastGravity.BOTTOM,
      );
    }
  }

  Future<void> _sendSMS(String phoneNumber) async {
    if (kDebugMode) {
      Logger.d('Attempting to send SMS to: $phoneNumber');
    }

    try {
      final Uri smsUri = Uri(scheme: 'sms', path: phoneNumber);
      if (kDebugMode) {
        Logger.d('SMS URI: $smsUri');
      }

      // Check if the URL can be launched
      if (await canLaunchUrl(smsUri)) {
        // iOS doesn't require SMS permissions, Android handles it at OS level
        await launchUrl(smsUri, mode: LaunchMode.externalApplication);
        if (kDebugMode) {
          Logger.d('SMS launched successfully');
        }
      } else {
        if (kDebugMode) {
          Logger.d('Cannot launch SMS app');
        }
        Fluttertoast.showToast(
          msg: 'unable_to_open_messaging_app'.tr(),
          toastLength: Toast.LENGTH_SHORT,
          gravity: ToastGravity.BOTTOM,
        );
      }
    } catch (e) {
      if (kDebugMode) {
        Logger.d('Error launching SMS: $e');
      }
      // Show user-friendly error message
      Fluttertoast.showToast(
        msg: 'unable_to_open_messaging_app'.tr(),
        toastLength: Toast.LENGTH_SHORT,
        gravity: ToastGravity.BOTTOM,
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    // Debug: Print the phone and email values
    if (kDebugMode) {
      Logger.d('EmployeeAttendanceWidget - Phone: $phone, Email: $email');
    }

    final Color primaryColor =
        statusPrimaryColorOverride ?? const Color(0xFF9E9E9E);
    final Color containerColor = primaryColor.withValues(alpha: 0.08);

    return AppCard(
      padding: EdgeInsets.all(16),
      radiuss: BorderRadius.circular(AppSpacing.radiusLg),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          Stack(
            children: [
              CircleAvatar(
                backgroundColor: primaryColor,
                maxRadius: 33,
                child: (imageUrl != null && imageUrl!.isNotEmpty)
                    ? CircleAvatar(
                        maxRadius: 30,
                        child: ClipOval(
                          child: Image.network(
                            imageUrl!,
                            fit: BoxFit.cover,
                            width: 60,
                            height: 60,
                            errorBuilder: (context, error, stackTrace) {
                              // Fallback to default image on 404 or any network error
                              return Image.asset(
                                'assets/background_image/man.webp',
                                fit: BoxFit.cover,
                                width: 60,
                                height: 60,
                              );
                            },
                            loadingBuilder: (context, child, loadingProgress) {
                              if (loadingProgress == null) return child;
                              return Center(
                                child: CircularProgressIndicator(
                                  value: loadingProgress.expectedTotalBytes != null
                                      ? loadingProgress.cumulativeBytesLoaded /
                                          loadingProgress.expectedTotalBytes!
                                      : null,
                                  strokeWidth: 2,
                                ),
                              );
                            },
                          ),
                        ),
                      )
                    : CircleAvatar(
                        maxRadius: 30,
                        child: Image.asset(imagePath ?? AppImages.logo),
                      ),
              ),
              Positioned(
                right: 2,
                bottom: 4,
                child: Container(
                  width: 15,
                  height: 15,
                  decoration: BoxDecoration(
                    color: primaryColor,
                    border: Border.all(color: Colors.white, width: 2),
                    shape: BoxShape.circle,
                  ),
                ),
              ),
            ],
          ),
          SizedBox(height: 6),
          if (showStatusBadge)
            Container(
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(4),
                color: containerColor,
              ),
              padding: EdgeInsets.symmetric(horizontal: 6, vertical: 3),
              child: Text(
                time ?? status.name.replaceAll('Time', ''),
                style: AppTextStyles.titleSm.copyWith(
                  color: primaryColor,
                  fontSize: 10,
                ),
              ),
            ),
          if (showStatusBadge) SizedBox(height: 6),
          Flexible(
            child: Text(
              name,
              maxLines: 1,
              textAlign: TextAlign.center,
              style: AppTextStyles.body2.copyWith(
                overflow: TextOverflow.ellipsis,
                fontSize: 12,
              ),
            ),
          ),
          SizedBox(height: 2),
          Flexible(
            child: Text(
              designation,
              maxLines: 1,
              textAlign: TextAlign.center,
              style: AppTextStyles.body3.copyWith(
                overflow: TextOverflow.ellipsis,
                fontSize: 10,
              ),
            ),
          ),
          SizedBox(height: 6),
          Divider(height: 1),
          SizedBox(height: 6),
          Row(
            spacing: 16,
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              // Phone call icon
              InkWell(
                onTap:
                    phone != null && phone!.isNotEmpty
                        ? () => _openPhoneDialer(phone!)
                        : null,
                child: Container(
                  padding: EdgeInsets.all(4),
                  child:
                      (phone != null && phone!.isNotEmpty)
                          ? ColorFiltered(
                            colorFilter: ColorFilter.mode(
                              Theme.of(context).brightness == Brightness.dark
                                  ? Colors.white
                                  : Colors.black,
                              BlendMode.srcIn,
                            ),
                            child: Image.asset(AppImages.phoneHr, height: 14),
                          )
                          : ColorFiltered(
                            colorFilter: ColorFilter.mode(
                              Colors.grey.withValues(alpha: 0.5),
                              BlendMode.srcIn,
                            ),
                            child: Image.asset(AppImages.phoneHr, height: 14),
                          ),
                ),
              ),
              // Email icon
              InkWell(
                onTap:
                    email != null && email!.isNotEmpty
                        ? () => _sendEmail(email!)
                        : null,
                child: Container(
                  padding: EdgeInsets.all(4),
                  child:
                      (email != null && email!.isNotEmpty)
                          ? ColorFiltered(
                            colorFilter: ColorFilter.mode(
                              Theme.of(context).brightness == Brightness.dark
                                  ? Colors.white
                                  : Colors.black,
                              BlendMode.srcIn,
                            ),
                            child: Image.asset(AppImages.mailHr, height: 14),
                          )
                          : ColorFiltered(
                            colorFilter: ColorFilter.mode(
                              Colors.grey.withValues(alpha: 0.5),
                              BlendMode.srcIn,
                            ),
                            child: Image.asset(AppImages.mailHr, height: 14),
                          ),
                ),
              ),
              // SMS icon
              InkWell(
                onTap:
                    phone != null && phone!.isNotEmpty
                        ? () => _sendSMS(phone!)
                        : null,
                child: Container(
                  padding: EdgeInsets.all(4),
                  child:
                      (phone != null && phone!.isNotEmpty)
                          ? ColorFiltered(
                            colorFilter: ColorFilter.mode(
                              Theme.of(context).brightness == Brightness.dark
                                  ? Colors.white
                                  : Colors.black,
                              BlendMode.srcIn,
                            ),
                            child: Image.asset(AppImages.messageHr, height: 14),
                          )
                          : ColorFiltered(
                            colorFilter: ColorFilter.mode(
                              Colors.grey.withValues(alpha: 0.5),
                              BlendMode.srcIn,
                            ),
                            child: Image.asset(AppImages.messageHr, height: 14),
                          ),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}
