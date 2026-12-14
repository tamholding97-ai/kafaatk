import 'package:flutter/material.dart';

import 'breakpoints.dart';

/// Page content that fills the viewport, with gutters that scale.
///
/// This does NOT cap the width - see AdaptiveShell for why that approach was
/// abandoned. The only exception is [ContentWidth.form]: a single-field form
/// stretched across a monitor is unusable rather than spacious.
///
/// On a compact viewport it is a no-op, so the phone layout and the
/// Android/iOS builds are untouched.
class AdaptiveBody extends StatelessWidget {
  const AdaptiveBody({
    super.key,
    required this.child,
    this.width = ContentWidth.fill,
  });

  final Widget child;
  final ContentWidth width;

  @override
  Widget build(BuildContext context) {
    if (context.isCompact) return child;

    if (width == ContentWidth.form) {
      return Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: Breakpoints.formMax),
          child: child,
        ),
      );
    }

    return Padding(
      padding: EdgeInsets.symmetric(horizontal: context.gutter),
      child: child,
    );
  }
}
