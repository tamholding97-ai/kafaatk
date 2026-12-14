import 'package:flutter/material.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';
import 'package:on_hrm/core/providers/leave/leave_provider.dart';
import 'package:provider/provider.dart';

class ReasonWidget extends StatefulWidget {
  const ReasonWidget({super.key});

  @override
  State<ReasonWidget> createState() => _ReasonWidgetState();
}

class _ReasonWidgetState extends State<ReasonWidget> {
  final TextEditingController _controller = TextEditingController();
  final FocusNode _focusNode = FocusNode();
  bool _isFocused = false;

  @override
  void initState() {
    super.initState();
    _focusNode.addListener(() {
      setState(() {
        _isFocused = _focusNode.hasFocus;
      });
    });
  }

  @override
  void dispose() {
    _controller.dispose();
    _focusNode.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final leaveProvider = Provider.of<LeaveProvider>(context);
    final currentReason = leaveProvider.reason ?? '';
    final characterCount = currentReason.length;
    final maxCharacters = 500;
    final isNearLimit = characterCount > maxCharacters * 0.8;

    return Column(
      spacing: 12,
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Row(
              children: [
                Text("reason".tr(), style: AppTextStyles.heading3),
                const SizedBox(width: 8),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 6,
                    vertical: 2,
                  ),
                  decoration: BoxDecoration(
                    color: Colors.red.withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(4),
                  ),
                  child: Text(
                    'required'.tr(),
                    style: TextStyle(
                      fontSize: 10,
                      fontWeight: FontWeight.w600,
                      color: Colors.red,
                    ),
                  ),
                ),
              ],
            ),
            if (characterCount > 0)
              Text(
                '$characterCount/$maxCharacters',
                style: AppTextStyles.caption.copyWith(
                  color: isNearLimit ? Colors.orange : AppColors.grey,
                  fontWeight: FontWeight.w500,
                ),
              ),
          ],
        ),
        AppCard(
          radiuss: BorderRadius.circular(8),
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              TextField(
                controller: _controller,
                focusNode: _focusNode,
                maxLines: 4,
                maxLength: maxCharacters,
                style: AppTextStyles.body2,
                decoration: InputDecoration(
                  hintText: 'provide_reason_hint'.tr(),
                  hintStyle: AppTextStyles.body2.copyWith(
                    color: AppColors.grey.withValues(alpha: 0.6),
                  ),
                  enabledBorder: InputBorder.none,
                  focusedBorder: InputBorder.none,
                  counterText: '', // Hide default counter
                  contentPadding: EdgeInsets.all(12),
                ),
                onChanged: (value) {
                  leaveProvider.setReason(value);
                  setState(() {}); // Update character count
                },
                textInputAction: TextInputAction.done,
                textCapitalization: TextCapitalization.sentences,
              ),

              // Character count and validation
              if (characterCount > 0) ...[
                const SizedBox(height: 8),
                Row(
                  children: [
                    Icon(
                      characterCount >= maxCharacters
                          ? Icons.warning_amber_rounded
                          : characterCount > 0
                          ? Icons.check_circle_outline
                          : null,
                      size: 16,
                      color:
                          characterCount >= maxCharacters
                              ? Colors.red
                              : Colors.green,
                    ),
                    const SizedBox(width: 6),
                    Expanded(
                      child: Text(
                        characterCount >= maxCharacters
                            ? 'character_limit_reached'.tr()
                            : characterCount > 0
                            ? 'reason_added'.tr()
                            : '',
                        style: AppTextStyles.caption.copyWith(
                          color:
                              characterCount >= maxCharacters
                                  ? Colors.red
                                  : Colors.green,
                          fontWeight: FontWeight.w500,
                        ),
                      ),
                    ),
                  ],
                ),
              ],
            ],
          ),
        ),

        // Optional: Add helpful tips
        if (!_isFocused && characterCount == 0)
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: AppColors.blue.withValues(alpha: 0.05),
              borderRadius: BorderRadius.circular(6),
              border: Border.all(
                color: AppColors.blue.withValues(alpha: 0.2),
                width: 1,
              ),
            ),
            child: Row(
              children: [
                Icon(Icons.lightbulb_outline, size: 16, color: AppColors.blue),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    'tip_provide_clear_reason'.tr(),
                    style: AppTextStyles.caption.copyWith(
                      color: AppColors.blue,
                      fontWeight: FontWeight.w500,
                    ),
                  ),
                ),
              ],
            ),
          ),
      ],
    );
  }
}
