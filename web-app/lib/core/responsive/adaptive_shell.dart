import 'package:flutter/material.dart';

/// Previously this centred the app in a bounded frame. It no longer does.
///
/// A capped, centred column stops a layout looking *stretched*, but it also
/// stops it ever using the screen - which on a 2560px monitor reads as a phone
/// app pasted into the middle of a browser. Filling the width is the ask, so
/// the width is now the page's to use, and density is handled where it
/// belongs: AdaptiveBody for gutters, AdaptiveColumns for reflow, and the
/// navigation rail for chrome.
///
/// Kept as a seam rather than deleted: it is the one place that wraps every
/// route, so app-wide layout concerns have somewhere to live.
class AdaptiveShell extends StatelessWidget {
  const AdaptiveShell({super.key, required this.child});

  final Widget child;

  @override
  Widget build(BuildContext context) => child;
}
