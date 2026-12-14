// Enhanced form field with validation
import 'package:flutter/material.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';
import 'package:on_hrm/core/constants/app_spacing.dart';

class ValidatedTextField extends StatefulWidget {
  final String title;
  final String hintText;
  final String? Function(String?)? validator;
  final TextEditingController? controller;
  final bool isPassword;
  final TextInputType keyboardType;
  final void Function(String)? onChanged;
  final bool enabled;
  final Widget? suffixIcon;
  final int? maxLines;

  const ValidatedTextField({
    super.key,
    required this.title,
    required this.hintText,
    this.validator,
    this.controller,
    this.isPassword = false,
    this.keyboardType = TextInputType.text,
    this.onChanged,
    this.enabled = true,
    this.suffixIcon,
    this.maxLines = 1,
  });

  @override
  State<ValidatedTextField> createState() => _ValidatedTextFieldState();
}

class _ValidatedTextFieldState extends State<ValidatedTextField> {
  bool _obscureText = true;
  String? _errorMessage;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          widget.title.tr(),
          style: AppTextStyles.body2.copyWith(
            fontWeight: FontWeight.w600,
            color: AppColors.black,
          ),
        ),
        const SizedBox(height: AppSpacing.xs),
        TextFormField(
          controller: widget.controller,
          obscureText: widget.isPassword ? _obscureText : false,
          keyboardType: widget.keyboardType,
          enabled: widget.enabled,
          maxLines: widget.maxLines,
          style: AppTextStyles.body2,
          decoration: InputDecoration(
            hintText: widget.hintText.tr(),
            hintStyle: AppTextStyles.body2.copyWith(
              color: AppColors.lightBlack.withValues(alpha: 0.6),
            ),
            filled: true,
            fillColor: AppColors.formBackground,
            border: OutlineInputBorder(
              borderRadius: BorderRadius.circular(AppSpacing.radiusMd),
              borderSide: BorderSide(
                color:
                    _errorMessage != null
                        ? AppColors.errorColor
                        : AppColors.white,
              ),
            ),
            enabledBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(AppSpacing.radiusMd),
              borderSide: BorderSide(
                color:
                    _errorMessage != null
                        ? AppColors.errorColor
                        : AppColors.white,
              ),
            ),
            focusedBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(AppSpacing.radiusMd),
              borderSide: BorderSide(
                color:
                    _errorMessage != null
                        ? AppColors.errorColor
                        : AppColors.primaryColor,
                width: 2,
              ),
            ),
            errorBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(AppSpacing.radiusMd),
              borderSide: const BorderSide(color: AppColors.errorColor),
            ),
            suffixIcon:
                widget.isPassword
                    ? IconButton(
                      icon: Icon(
                        _obscureText ? Icons.visibility_off : Icons.visibility,
                        color: AppColors.lightBlack,
                      ),
                      onPressed:
                          () => setState(() => _obscureText = !_obscureText),
                    )
                    : widget.suffixIcon,
            contentPadding: const EdgeInsets.all(AppSpacing.md),
          ),
          validator: (value) {
            final error = widget.validator?.call(value);
            setState(() => _errorMessage = error);
            return error?.tr();
          },
          onChanged: widget.onChanged,
        ),
        if (_errorMessage != null) ...[
          const SizedBox(height: AppSpacing.xs),
          Text(
            _errorMessage!.tr(),
            style: AppTextStyles.caption.copyWith(color: AppColors.errorColor),
          ),
        ],
      ],
    );
  }
}
