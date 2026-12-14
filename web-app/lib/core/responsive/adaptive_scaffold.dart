import 'package:flutter/material.dart';

import 'adaptive_body.dart';
import 'breakpoints.dart';

/// A `Scaffold` whose body is width-constrained on wide viewports.
///
/// A drop-in replacement: `Scaffold(` -> `AdaptiveScaffold(`, plus an optional
/// `contentWidth:`. Deliberately a swap at the constructor rather than
/// wrapping each `body:` expression by hand - the bodies here are large nested
/// trees, and a one-token change cannot accidentally reshape one.
///
/// On a compact viewport this is exactly a Scaffold, so the phone layout and
/// the Android/iOS builds are unchanged.
class AdaptiveScaffold extends StatelessWidget {
  const AdaptiveScaffold({
    super.key,
    this.body,
    this.contentWidth = ContentWidth.fill,
    this.appBar,
    this.backgroundColor,
    this.resizeToAvoidBottomInset,
    this.extendBodyBehindAppBar = false,
    this.extendBody = false,
    this.floatingActionButton,
    this.floatingActionButtonLocation,
    this.bottomNavigationBar,
    this.bottomSheet,
    this.drawer,
    this.endDrawer,
  });

  final Widget? body;

  /// How much room this page's content should take. See [ContentWidth].
  final ContentWidth contentWidth;

  final PreferredSizeWidget? appBar;
  final Color? backgroundColor;
  final bool? resizeToAvoidBottomInset;
  final bool extendBodyBehindAppBar;
  final bool extendBody;
  final Widget? floatingActionButton;
  final FloatingActionButtonLocation? floatingActionButtonLocation;
  final Widget? bottomNavigationBar;
  final Widget? bottomSheet;
  final Widget? drawer;
  final Widget? endDrawer;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: appBar,
      backgroundColor: backgroundColor,
      resizeToAvoidBottomInset: resizeToAvoidBottomInset,
      extendBodyBehindAppBar: extendBodyBehindAppBar,
      extendBody: extendBody,
      floatingActionButton: floatingActionButton,
      floatingActionButtonLocation: floatingActionButtonLocation,
      bottomNavigationBar: bottomNavigationBar,
      bottomSheet: bottomSheet,
      drawer: drawer,
      endDrawer: endDrawer,
      body: body == null
          ? null
          : AdaptiveBody(width: contentWidth, child: body!),
    );
  }
}
