import 'package:easy_localization/easy_localization.dart';
import 'package:flutter/material.dart';
import 'package:fluttertoast/fluttertoast.dart';
import 'package:provider/provider.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/constants/app_spacing.dart';
import 'package:on_hrm/core/providers/change_password/change_password_provider.dart';
import '../../../core/common_widgets/app_button.dart';
import '../../../core/common_widgets/auth_text_field.dart';

class PasswordChange extends StatefulWidget {
  const PasswordChange({super.key});

  @override
  State<PasswordChange> createState() => _PasswordChangeState();
}

class _PasswordChangeState extends State<PasswordChange>
    with SingleTickerProviderStateMixin {
  final _formKey = GlobalKey<FormState>();
  final _currentPasswordController = TextEditingController();
  final _newPasswordController = TextEditingController();
  final _confirmPasswordController = TextEditingController();
  late AnimationController _animationController;
  late List<Animation<double>> _fieldAnimations;

  @override
  void initState() {
    super.initState();
    _animationController = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 800),
    );

    // Create staggered animations for each field
    _fieldAnimations = List.generate(4, (index) {
      return Tween<double>(begin: 0.0, end: 1.0).animate(
        CurvedAnimation(
          parent: _animationController,
          curve: Interval(
            index * 0.2,
            (index * 0.2) + 0.3,
            curve: Curves.easeOutCubic,
          ),
        ),
      );
    });

    // Start animations when widget is built
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _animationController.forward();
    });
  }

  @override
  void dispose() {
    _animationController.dispose();
    _currentPasswordController.dispose();
    _newPasswordController.dispose();
    _confirmPasswordController.dispose();
    super.dispose();
  }

  Future<void> _changePassword() async {
    if (_formKey.currentState!.validate()) {
      final provider = Provider.of<ChangePasswordProvider>(
        context,
        listen: false,
      );

      final success = await provider.changePassword(
        currentPassword: _currentPasswordController.text.trim(),
        newPassword: _newPasswordController.text.trim(),
        confirmPassword: _confirmPasswordController.text.trim(),
      );

      if (success) {
        Fluttertoast.showToast(
          msg: provider.successMessage ?? 'password_changed_successfully'.tr(),
          toastLength: Toast.LENGTH_LONG,
          gravity: ToastGravity.BOTTOM,
          backgroundColor: Colors.green,
        );

        // Clear form
        _currentPasswordController.clear();
        _newPasswordController.clear();
        _confirmPasswordController.clear();

        // Reset provider state
        provider.reset();
      } else {
        Fluttertoast.showToast(
          msg: provider.errorMessage ?? 'failed_to_change_password'.tr(),
          toastLength: Toast.LENGTH_LONG,
          gravity: ToastGravity.BOTTOM,
          backgroundColor: Colors.red,
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Consumer<ChangePasswordProvider>(
      builder: (context, provider, child) {
        return Form(
          key: _formKey,
          child: AnimatedBuilder(
            animation: _animationController,
            builder: (context, child) {
              return Column(
                children: [
                  _buildAnimatedField(
                    animation: _fieldAnimations[0],
                    child: AuthFormField(
                      controller: _currentPasswordController,
                      hintText: 'old_password'.tr(),
                      title: 'old_password'.tr(),
                      cursorColor: AppColors.primaryColor,
                      onChange: (value) {},
                      isPassword: true,
                      validator: (value) {
                        if (value == null || value.isEmpty) {
                          return 'please_enter_current_password'.tr();
                        }
                        return null;
                      },
                    ),
                  ),
                  SizedBox(height: 16),
                  _buildAnimatedField(
                    animation: _fieldAnimations[1],
                    child: AuthFormField(
                      controller: _newPasswordController,
                      hintText: 'new_password'.tr(),
                      title: 'new_password'.tr(),
                      cursorColor: AppColors.primaryColor,
                      onChange: (value) {},
                      isPassword: true,
                      validator: (value) {
                        if (value == null || value.isEmpty) {
                          return 'please_enter_new_password'.tr();
                        }
                        if (value.length < 8) {
                          return 'password_must_be_at_least_8_characters'.tr();
                        }
                        if (value == _currentPasswordController.text) {
                          return 'new_password_must_be_different'.tr();
                        }
                        return null;
                      },
                    ),
                  ),
                  SizedBox(height: 16),
                  _buildAnimatedField(
                    animation: _fieldAnimations[2],
                    child: AuthFormField(
                      controller: _confirmPasswordController,
                      hintText: 'confirm_password'.tr(),
                      title: 'confirm_password'.tr(),
                      cursorColor: AppColors.primaryColor,
                      onChange: (value) {},
                      isPassword: true,
                      validator: (value) {
                        if (value == null || value.isEmpty) {
                          return 'please_confirm_new_password'.tr();
                        }
                        if (value != _newPasswordController.text) {
                          return 'passwords_do_not_match'.tr();
                        }
                        return null;
                      },
                    ),
                  ),
                  SizedBox(height: AppSpacing.iconMd),
                  _buildAnimatedField(
                    animation: _fieldAnimations[3],
                    child: AppButton(
                      title:
                          provider.isLoading
                              ? 'Changing...'
                              : 'saveNewPassword'.tr(),
                      onTap: provider.isLoading ? null : _changePassword,
                      leadIcon:
                          provider.isLoading
                              ? const SizedBox(
                                width: 20,
                                height: 20,
                                child: CircularProgressIndicator(
                                  color: AppColors.white,
                                  strokeWidth: 2,
                                ),
                              )
                              : null,
                    ),
                  ),
                ],
              );
            },
          ),
        );
      },
    );
  }

  Widget _buildAnimatedField({
    required Animation<double> animation,
    required Widget child,
  }) {
    return FadeTransition(
      opacity: animation,
      child: SlideTransition(
        position: Tween<Offset>(
          begin: const Offset(0, 0.2),
          end: Offset.zero,
        ).animate(
          CurvedAnimation(parent: animation, curve: Curves.easeOutCubic),
        ),
        child: child,
      ),
    );
  }
}
