import 'package:flutter/material.dart';
import 'package:easy_localization/easy_localization.dart';

class AttendanceReasonDialog extends StatefulWidget {
  final bool isLate; // true for late check-in, false for early check-out

  const AttendanceReasonDialog({
    super.key,
    required this.isLate,
  });

  static Future<String?> show(BuildContext context, {required bool isLate}) {
    return showDialog<String>(
      context: context,
      barrierDismissible: false,
      builder: (context) => AttendanceReasonDialog(isLate: isLate),
    );
  }

  @override
  State<AttendanceReasonDialog> createState() => _AttendanceReasonDialogState();
}

class _AttendanceReasonDialogState extends State<AttendanceReasonDialog> {
  final TextEditingController _reasonController = TextEditingController();
  final _formKey = GlobalKey<FormState>();
  bool _isSubmitting = false;

  @override
  void dispose() {
    _reasonController.dispose();
    super.dispose();
  }

  void _handleSubmit() {
    if (_formKey.currentState?.validate() ?? false) {
      setState(() => _isSubmitting = true);
      Navigator.pop(context, _reasonController.text.trim());
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    final title = widget.isLate
        ? 'late_check_in_title'
        : 'early_check_out_title';
    final subtitle = widget.isLate
        ? 'late_check_in_subtitle'
        : 'early_check_out_subtitle';
    final hintKey = widget.isLate
        ? 'reason_hint_late'
        : 'reason_hint_early';
    final icon = widget.isLate ? Icons.schedule : Icons.exit_to_app;
    final iconColor = widget.isLate
        ? (isDarkMode ? Colors.orangeAccent : Colors.orange.shade700)
        : (isDarkMode ? Colors.blueAccent : Colors.blue.shade700);

    // Theme-aware colors
    final backgroundColor = isDarkMode ? theme.cardColor : Colors.white;
    final headerBgColor = iconColor.withValues(alpha: isDarkMode ? 0.15 : 0.08);
    final iconBgColor = iconColor.withValues(alpha: isDarkMode ? 0.25 : 0.15);
    final textColor = isDarkMode ? Colors.white : Colors.black87;
    final subtitleColor = isDarkMode ? Colors.white70 : Colors.grey.shade700;
    final hintColor = isDarkMode ? Colors.grey.shade500 : Colors.grey.shade400;
    final borderColor = isDarkMode ? Colors.grey.shade700 : Colors.grey.shade300;
    final infoBgColor = isDarkMode ? Colors.grey.shade800 : Colors.grey.shade100;
    final infoTextColor = isDarkMode ? Colors.grey.shade400 : Colors.grey.shade700;

    return PopScope(
      canPop: false,
      child: AlertDialog(
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(20),
        ),
        backgroundColor: backgroundColor,
        contentPadding: EdgeInsets.zero,
        content: Container(
          width: MediaQuery.of(context).size.width * 0.9,
          constraints: const BoxConstraints(maxWidth: 420),
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
              // Header with icon
              Container(
                width: double.infinity,
                padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 28),
                decoration: BoxDecoration(
                  color: headerBgColor,
                  borderRadius: const BorderRadius.only(
                    topLeft: Radius.circular(20),
                    topRight: Radius.circular(20),
                  ),
                ),
                child: Column(
                  children: [
                    Container(
                      padding: const EdgeInsets.all(14),
                      decoration: BoxDecoration(
                        color: iconBgColor,
                        shape: BoxShape.circle,
                        boxShadow: [
                          BoxShadow(
                            color: iconColor.withValues(alpha: 0.3),
                            blurRadius: 12,
                            offset: const Offset(0, 4),
                          ),
                        ],
                      ),
                      child: Icon(
                        icon,
                        size: 36,
                        color: iconColor,
                      ),
                    ),
                    const SizedBox(height: 18),
                    Text(
                      title.tr(),
                      style: TextStyle(
                        fontSize: 22,
                        fontWeight: FontWeight.bold,
                        color: textColor,
                        letterSpacing: 0.3,
                      ),
                      textAlign: TextAlign.center,
                    ),
                    const SizedBox(height: 10),
                    Text(
                      subtitle.tr(),
                      style: TextStyle(
                        fontSize: 15,
                        color: subtitleColor,
                        height: 1.4,
                      ),
                      textAlign: TextAlign.center,
                    ),
                  ],
                ),
              ),

              // Form content
              Padding(
                padding: const EdgeInsets.fromLTRB(24, 24, 24, 16),
                child: Form(
                  key: _formKey,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'reason_label'.tr(),
                        style: TextStyle(
                          fontSize: 15,
                          fontWeight: FontWeight.w600,
                          color: textColor,
                        ),
                      ),
                      const SizedBox(height: 12),
                      TextFormField(
                        controller: _reasonController,
                        maxLines: 4,
                        minLines: 3,
                        maxLength: 200,
                        enabled: !_isSubmitting,
                        style: TextStyle(
                          fontSize: 15,
                          color: textColor,
                          height: 1.5,
                        ),
                        decoration: InputDecoration(
                          hintText: hintKey.tr(),
                          hintStyle: TextStyle(
                            fontSize: 14,
                            color: hintColor,
                            height: 1.5,
                          ),
                          filled: true,
                          fillColor: isDarkMode
                              ? Colors.grey.shade900
                              : Colors.grey.shade50,
                          border: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(14),
                            borderSide: BorderSide(color: borderColor),
                          ),
                          enabledBorder: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(14),
                            borderSide: BorderSide(color: borderColor, width: 1.5),
                          ),
                          focusedBorder: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(14),
                            borderSide: BorderSide(
                              color: iconColor,
                              width: 2,
                            ),
                          ),
                          errorBorder: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(14),
                            borderSide: BorderSide(
                              color: isDarkMode
                                  ? Colors.redAccent
                                  : Colors.red.shade700,
                              width: 1.5,
                            ),
                          ),
                          focusedErrorBorder: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(14),
                            borderSide: BorderSide(
                              color: isDarkMode
                                  ? Colors.redAccent
                                  : Colors.red.shade700,
                              width: 2,
                            ),
                          ),
                          contentPadding: const EdgeInsets.all(18),
                          counterStyle: TextStyle(
                            fontSize: 12,
                            color: infoTextColor,
                          ),
                        ),
                        validator: (value) {
                          if (value == null || value.trim().isEmpty) {
                            return 'reason_required_error'.tr();
                          }
                          if (value.trim().length < 5) {
                            return 'reason_min_length_error'.tr();
                          }
                          return null;
                        },
                        autofocus: true,
                        textCapitalization: TextCapitalization.sentences,
                        onFieldSubmitted: (_) => _handleSubmit(),
                      ),
                      const SizedBox(height: 14),
                      Container(
                        padding: const EdgeInsets.all(14),
                        decoration: BoxDecoration(
                          color: infoBgColor,
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(
                            color: isDarkMode
                                ? Colors.grey.shade800
                                : Colors.grey.shade200,
                          ),
                        ),
                        child: Row(
                          children: [
                            Icon(
                              Icons.info_outline_rounded,
                              size: 20,
                              color: iconColor,
                            ),
                            const SizedBox(width: 12),
                            Expanded(
                              child: Text(
                                'reason_info_message'.tr(),
                                style: TextStyle(
                                  fontSize: 13,
                                  color: infoTextColor,
                                  height: 1.4,
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
              ),

              // Actions
              Container(
                padding: const EdgeInsets.fromLTRB(24, 8, 24, 28),
                child: Row(
                  children: [
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: _isSubmitting
                            ? null
                            : () {
                                Navigator.pop(context, null);
                              },
                        style: OutlinedButton.styleFrom(
                          padding: const EdgeInsets.symmetric(vertical: 16),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(14),
                          ),
                          side: BorderSide(
                            color: borderColor,
                            width: 1.5,
                          ),
                          foregroundColor: isDarkMode
                              ? Colors.white70
                              : Colors.grey.shade700,
                        ),
                        icon: const Icon(Icons.close, size: 20),
                        label: Text(
                          'cancel_button'.tr(),
                          style: const TextStyle(
                            fontSize: 15,
                            fontWeight: FontWeight.w600,
                            letterSpacing: 0.3,
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(width: 14),
                    Expanded(
                      child: ElevatedButton.icon(
                        onPressed: _isSubmitting ? null : _handleSubmit,
                        style: ElevatedButton.styleFrom(
                          backgroundColor: iconColor,
                          foregroundColor: Colors.white,
                          padding: const EdgeInsets.symmetric(vertical: 16),
                          elevation: isDarkMode ? 2 : 3,
                          shadowColor: iconColor.withValues(alpha: 0.4),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(14),
                          ),
                        ),
                        icon: _isSubmitting
                            ? const SizedBox(
                                height: 20,
                                width: 20,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2.5,
                                  valueColor: AlwaysStoppedAnimation<Color>(
                                    Colors.white,
                                  ),
                                ),
                              )
                            : const Icon(Icons.check_circle, size: 20),
                        label: Text(
                          _isSubmitting
                              ? 'submitting_button'.tr()
                              : 'submit_button'.tr(),
                          style: const TextStyle(
                            fontSize: 15,
                            fontWeight: FontWeight.w600,
                            color: Colors.white,
                            letterSpacing: 0.3,
                          ),
                        ),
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
    );
  }
}
