import 'package:flutter/material.dart';
import 'package:on_hrm/core/constants/app_spacing.dart';

import 'dart:ui';

class BottomNavAppCard extends StatelessWidget {
  final Widget child;
  final double? height;
  final double? width;
  final EdgeInsetsGeometry? padding;
  final EdgeInsetsGeometry? margin;
  final bool showBorder;
  final BorderRadius? radiuss;
  final BoxShape? shape;
  final double? blurX;
  final double? blurY;
  final double? xAxisMove;
  final double? yAxisMove;
  final Color? colors;
  final double? opacity; // Should be between 0.0 and 1.0

  const BottomNavAppCard({
    super.key,
    required this.child,
    this.padding,
    this.radiuss,
    this.margin,
    this.height,
    this.width,
    this.showBorder = true,
    this.shape,
    this.blurX,
    this.blurY,
    this.xAxisMove,
    this.yAxisMove,
    this.colors,
    this.opacity,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;
    final Matrix4 scale = Matrix4.diagonal3Values(
      xAxisMove ?? 1.95,
      yAxisMove ?? 1.4,
      1,
    ); //(x axis,y axis,dont know) this will shift the background image
    final Matrix4 skew = Matrix4.identity()..setEntry(0, 2, 1);
    final Matrix4 rotate = Matrix4.rotationZ(0.03);
    final Matrix4 combinedMatrix = scale * skew * rotate;
    final borderRadius = radiuss ?? BorderRadius.circular(AppSpacing.radiusLg);

    return Container(
      margin: margin ?? EdgeInsets.zero,
      height: height,
      width: width,
      decoration: BoxDecoration(
        color: colors?.withValues(alpha: opacity ?? 1.0) ?? Colors.transparent,
        shape: shape ?? BoxShape.rectangle,
        borderRadius: shape == BoxShape.circle ? null : borderRadius,
      ),
      child: ClipRRect(
        borderRadius:
            shape == BoxShape.circle ? BorderRadius.zero : borderRadius,
        child: BackdropFilter(
          filter: ImageFilter.compose(
            outer: ImageFilter.blur(sigmaX: blurX ?? 4, sigmaY: blurY ?? 12),
            inner: ImageFilter.matrix(combinedMatrix.storage),
          ),
          child: Container(
            padding: padding ?? EdgeInsets.zero,
            decoration: BoxDecoration(
              shape: shape ?? BoxShape.rectangle,
              color: Colors.transparent,
              borderRadius: shape == BoxShape.circle ? null : borderRadius,
              border:
                  showBorder
                      ? Border.all(
                        color: Colors.white.withAlpha(
                          isDarkMode == true ? 30 : 150,
                        ),
                        width: 1,
                      )
                      : null,
              gradient:
                  showBorder
                      ? LinearGradient(
                        colors: [
                          Colors.white.withAlpha(102),
                          Colors.white.withAlpha(26),
                          Colors.white.withAlpha(102),
                        ],
                      )
                      : null,
            ),
            child: child,
          ),
        ),
      ),
    );
  }
}
