import 'package:flutter/material.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/constants/app_spacing.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';

class AuthFormField extends StatefulWidget {
  final Function()? onTap;
  final TextEditingController? controller;
  final String? title;
  final String? hintText;
  final IconButton? suffixIcon;
  final Icon? prefixIcon;
  final Function(String)? onChange;
  final Color? cursorColor;
  final bool isPassword;
  final String? Function(String?)? validator;

  const AuthFormField({
    super.key,
    this.hintText,
    this.title,
    this.suffixIcon,
    this.controller,
    this.prefixIcon,
    this.onChange,
    this.cursorColor,
    this.onTap,
    this.isPassword = false,
    this.validator,
  });

  @override
  State<AuthFormField> createState() => _AuthFormFieldState();
}

class _AuthFormFieldState extends State<AuthFormField> {
  bool _obscureText = true;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          '${widget.title}',
          style: AppTextStyles.buttonText2.copyWith(
            color: theme.textTheme.titleMedium?.color,
            fontSize: 12,
          ),
        ),
        const SizedBox(height: AppSpacing.sm),
        TextFormField(
          cursorColor: widget.cursorColor ?? AppColors.primaryColor,
          style: TextStyle(color: theme.textTheme.bodyLarge?.color),
          controller: widget.controller,
          onChanged: widget.onChange,
          validator:
              widget.validator ??
              (val) => val!.isEmpty ? 'field_must_be_filled'.tr() : null,
          obscureText: widget.isPassword ? _obscureText : false,
          decoration: InputDecoration(
            filled: true,
            fillColor:
                isDarkMode
                    ? theme.cardColor.withValues(alpha: 0.5)
                    : AppColors.formBackground,
            focusedBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(8),
              borderSide: const BorderSide(
                color: AppColors.primaryColor,
                width: 1.0,
              ),
            ),
            contentPadding: const EdgeInsets.symmetric(
              vertical: 12,
              horizontal: 16,
            ),
            hintText: '${widget.hintText}',
            enabledBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(8),
              borderSide: BorderSide(
                color: isDarkMode ? Colors.grey.shade700 : AppColors.white,
              ),
            ),
            errorBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(8),
              borderSide: BorderSide(
                color: AppColors.errorColor.withAlpha(128),
              ),
            ),
            suffixIcon:
                widget.isPassword
                    ? IconButton(
                      icon: Icon(
                        _obscureText ? Icons.visibility_off : Icons.visibility,
                        color: theme.iconTheme.color,
                      ),
                      onPressed: () {
                        setState(() {
                          _obscureText = !_obscureText;
                        });
                      },
                    )
                    : null,
            prefixIcon: widget.prefixIcon,
            hintStyle: AppTextStyles.body1.copyWith(
              color: theme.textTheme.bodySmall?.color,
              fontSize: 12,
            ),
            border: const OutlineInputBorder(),
          ),
        ),
      ],
    );
  }
}
