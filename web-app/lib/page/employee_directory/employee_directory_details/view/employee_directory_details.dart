import 'package:flutter/material.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/common_widgets/background_image.dart';
import 'package:on_hrm/core/common_widgets/professional_header.dart';
import 'package:on_hrm/core/common_widgets/profile_avatar_widget.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/core.dart';
import 'package:on_hrm/core/models/employee_directory/employee_directory_list_model.dart';
import 'package:on_hrm/page/employee_directory/employee_directory_details/view/widgets/employee_information_widget.dart';
import 'package:on_hrm/core/responsive/adaptive_scaffold.dart';
import 'package:on_hrm/core/responsive/breakpoints.dart';

class EmployeeDirectoryDetails extends StatelessWidget {
  final EmployeeDirectory? employeeDirectory;

  const EmployeeDirectoryDetails({super.key, required this.employeeDirectory});

  @override
  Widget build(BuildContext context) {
    return Stack(
      children: [
        BackgroundImage(),
        AdaptiveScaffold(
      contentWidth: ContentWidth.fill,
          backgroundColor: Colors.transparent,
          body: SafeArea(
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 20),
              child: Column(
                // spacing: 8,
                children: [
                  SizedBox(height: 10),
                  ProfessionalHeader(title: 'employee_details'.tr()),
                  SizedBox(height: 10),
                  AppCard(
                    padding: EdgeInsets.all(20),
                    child: Column(
                      spacing: 16,
                      children: [
                        Column(
                          spacing: 12,
                          children: [
                            ProfileAvatarWidget(
                              name: employeeDirectory?.name ?? "N/A",
                              designation:
                                  employeeDirectory?.designation ?? "N/A",
                              imageUrl: employeeDirectory?.avatar,
                            ),
                          ],
                        ),
                        EmployeeInformationWidget(
                          imagePath: AppImages.phone,
                          title: 'phone'.tr(),
                          subtitle: employeeDirectory?.phone ?? "N/A",
                        ),
                        EmployeeInformationWidget(
                          imagePath: AppImages.smsBlack,
                          title: 'mail'.tr(),
                          subtitle: employeeDirectory?.email ?? "N/A",
                        ),

                        EmployeeInformationWidget(
                          imagePath: AppImages.designation,
                          title: 'designation'.tr(),
                          subtitle: employeeDirectory?.designation ?? "N/A",
                        ),

                        EmployeeInformationWidget(
                          imagePath: AppImages.gender,
                          title: 'employee_id'.tr(),
                          subtitle: employeeDirectory?.employeeId ?? "N/A",
                        ),

                        EmployeeInformationWidget(
                          imagePath: AppImages.blood,
                          title: 'status'.tr(),
                          subtitle: employeeDirectory?.statusTitle ?? "N/A",
                          subtitleColor: _parseColor(
                            employeeDirectory?.statusColor,
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ],
    );
  }

  Color? _parseColor(String? apiColor) {
    if (apiColor == null) return null;
    final input = apiColor.trim();

    // Handle formats: "0xffRRGGBB", "#RRGGBB", "RRGGBB", "AARRGGBB"
    String value = input.toLowerCase();
    if (value.startsWith('0x')) {
      value = value.substring(2);
    }
    value = value.replaceAll('#', '');

    if (value.length == 6) {
      value = 'ff$value';
    }
    if (value.length != 8) return null;

    try {
      return Color(int.parse(value, radix: 16));
    } catch (_) {
      return null;
    }
  }
}
