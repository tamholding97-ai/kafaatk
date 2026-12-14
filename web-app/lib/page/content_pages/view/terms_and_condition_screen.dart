import 'package:flutter/material.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:flutter_html/flutter_html.dart';
import 'package:on_hrm/core/common_widgets/professional_header.dart';
import 'package:on_hrm/core/providers/content_pages_provider/terms_and_condition_provider.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:on_hrm/core/common_widgets/background_image.dart';
import 'package:on_hrm/core/common_widgets/error_screen.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/constants/app_spacing.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';
import 'package:on_hrm/core/responsive/adaptive_scaffold.dart';
import 'package:on_hrm/core/responsive/breakpoints.dart';

class TermsAndConditionScreen extends StatelessWidget {
  const TermsAndConditionScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return Stack(
      children: [
        BackgroundImage(),
        AdaptiveScaffold(
      contentWidth: ContentWidth.fill,
          backgroundColor: Colors.transparent,
          body: SafeArea(
            child: Consumer<TermsAndConditionProvider>(
              builder: (context, provider, child) {
                // Show loading indicator
                if (provider.isLoading) {
                  return Center(
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        CircularProgressIndicator(
                          valueColor: AlwaysStoppedAnimation<Color>(
                            AppColors.primaryColor,
                          ),
                        ),
                        SizedBox(height: AppSpacing.lg),
                        Text(
                          'Loading Terms and condition...',
                          style: AppTextStyles.body2.copyWith(
                            color:
                                Theme.of(context).textTheme.bodyMedium?.color,
                          ),
                        ),
                      ],
                    ),
                  );
                }

                // Show error screen
                if (provider.errorMessage != null) {
                  return ErrorScreen(
                    title: 'unable_to_load_terms_and_condition'.tr(),
                    message: provider.errorMessage!,
                    buttonText: 'try_again'.tr(),
                    onRetry: () => provider.fetchTermsAndCondition(),
                    icon: Icons.error_outline,
                    iconColor: Colors.orange,
                  );
                }

                // Show HTML content
                if (provider.htmlContent != null &&
                    provider.htmlContent!.isNotEmpty) {
                  return RefreshIndicator(
                    onRefresh: () async {
                      await provider.refreshTermsAndCondition();
                    },
                    color: AppColors.containerColor,
                    backgroundColor: Theme.of(context).cardColor,
                    child: Builder(
                      builder: (context) {
                        final theme = Theme.of(context);
                        final isDarkMode = theme.brightness == Brightness.dark;
                        return SingleChildScrollView(
                          physics: const AlwaysScrollableScrollPhysics(),
                          padding: EdgeInsets.all(AppSpacing.lg),
                          child: Column(
                            children: [
                              ProfessionalHeader(title: 'Terms And Condition'),
                              SizedBox(height: 20),
                              Container(
                                padding: EdgeInsets.all(AppSpacing.lg),
                                decoration: BoxDecoration(
                                  color:
                                      isDarkMode
                                          ? theme.cardColor
                                          : Colors.white.withValues(alpha: 0.9),
                                  borderRadius: BorderRadius.circular(16),
                                  boxShadow: [
                                    BoxShadow(
                                      color: Colors.black.withValues(
                                        alpha: isDarkMode ? 0.3 : 0.05,
                                      ),
                                      blurRadius: 10,
                                      offset: Offset(0, 4),
                                    ),
                                  ],
                                ),
                                child: Html(
                                  data: provider.htmlContent!,
                                  style: {
                                    "body": Style(
                                      margin: Margins.zero,
                                      padding: HtmlPaddings.zero,
                                      fontSize: FontSize(16),
                                      lineHeight: LineHeight(1.6),
                                      color:
                                          isDarkMode
                                              ? theme.textTheme.bodyLarge?.color
                                              : Colors.black87,
                                    ),
                                    "h1": Style(
                                      fontSize: FontSize(24),
                                      fontWeight: FontWeight.bold,
                                      color: AppColors.primaryColor,
                                      margin: Margins.only(bottom: 16, top: 8),
                                    ),
                                    "h2": Style(
                                      fontSize: FontSize(20),
                                      fontWeight: FontWeight.bold,
                                      color: AppColors.primaryColor,
                                      margin: Margins.only(bottom: 12, top: 12),
                                    ),
                                    "h3": Style(
                                      fontSize: FontSize(18),
                                      fontWeight: FontWeight.w600,
                                      color: AppColors.primaryColor,
                                      margin: Margins.only(bottom: 10, top: 10),
                                    ),
                                    "p": Style(
                                      fontSize: FontSize(16),
                                      margin: Margins.only(bottom: 12),
                                      textAlign: TextAlign.justify,
                                    ),
                                    "ul": Style(
                                      margin: Margins.only(bottom: 12, left: 8),
                                    ),
                                    "ol": Style(
                                      margin: Margins.only(bottom: 12, left: 8),
                                    ),
                                    "li": Style(
                                      margin: Margins.only(bottom: 6),
                                    ),
                                    "a": Style(
                                      color: AppColors.containerColor,
                                      textDecoration: TextDecoration.underline,
                                    ),
                                    "strong": Style(
                                      fontWeight: FontWeight.bold,
                                    ),
                                    "em": Style(fontStyle: FontStyle.italic),
                                  },
                                  onLinkTap: (url, attributes, element) async {
                                    if (url != null) {
                                      final uri = Uri.parse(url);
                                      if (await canLaunchUrl(uri)) {
                                        await launchUrl(
                                          uri,
                                          mode: LaunchMode.externalApplication,
                                        );
                                      } else {
                                        if (context.mounted) {
                                          final theme = Theme.of(context);
                                          final isDarkMode =
                                              theme.brightness ==
                                              Brightness.dark;
                                          ScaffoldMessenger.of(
                                            context,
                                          ).showSnackBar(
                                            SnackBar(
                                              content: Text(
                                                'Could not open link: $url',
                                              ),
                                              backgroundColor:
                                                  isDarkMode
                                                      ? Colors.red[300]
                                                      : Colors.red,
                                            ),
                                          );
                                        }
                                      }
                                    }
                                  },
                                ),
                              ),
                            ],
                          ),
                        );
                      },
                    ),
                  );
                }

                // Empty state
                return Center(
                  child: Column(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      Icon(
                        Icons.description_outlined,
                        size: 80,
                        color: Theme.of(
                          context,
                        ).iconTheme.color?.withValues(alpha: 0.5),
                      ),
                      SizedBox(height: AppSpacing.lg),
                      Text(
                        'no_terms_and_condition_available'.tr(),
                        style: AppTextStyles.body1.copyWith(
                          color: Theme.of(context).textTheme.bodyMedium?.color,
                        ),
                      ),
                      SizedBox(height: AppSpacing.md),
                      TextButton(
                        onPressed: () => provider.fetchTermsAndCondition(),
                        child: Text(
                          'reload'.tr(),
                          style: TextStyle(color: AppColors.containerColor),
                        ),
                      ),
                    ],
                  ),
                );
              },
            ),
          ),
        ),
      ],
    );
  }
}
