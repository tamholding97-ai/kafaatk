import 'package:flutter/widgets.dart';

/// Viewport size classes (Material 3 window classes).
enum FormFactor { compact, medium, expanded }

class Breakpoints {
  const Breakpoints._();

  static const double medium = 600;
  static const double expanded = 1024;

  /// Width of the navigation rail on medium/expanded viewports.
  static const double railWidth = 88;

  /// Horizontal gutter around page content, per size class.
  ///
  /// Content fills the width; these are breathing room, not a cap. Compact is
  /// zero because the screens already carry their own padding and changing it
  /// would alter the phone layout.
  static const double gutterCompact = 0;
  static const double gutterMedium = 20;
  static const double gutterExpanded = 32;

  /// The one place a width IS capped: a single-field form.
  ///
  /// A text input stretched across a 2560px monitor is not "using the space",
  /// it is unusable - the label ends up a metre from the field. This applies
  /// only to the five form screens (login, gate, welcome, suspended, splash);
  /// every other page fills the viewport.
  static const double formMax = 560;

  static FormFactor of(double width) {
    if (width < medium) return FormFactor.compact;
    if (width < expanded) return FormFactor.medium;
    return FormFactor.expanded;
  }
}

/// How a page uses the width it is given.
enum ContentWidth {
  /// Fills the viewport. The default, and what almost every page wants.
  fill,

  /// A centred form. See [Breakpoints.formMax] for why this exists.
  form,
}

extension ResponsiveContext on BuildContext {
  double get viewportWidth => MediaQuery.sizeOf(this).width;

  FormFactor get formFactor => Breakpoints.of(viewportWidth);

  bool get isCompact => formFactor == FormFactor.compact;
  bool get isMedium => formFactor == FormFactor.medium;
  bool get isExpanded => formFactor == FormFactor.expanded;

  /// Wider than a phone.
  bool get isWide => !isCompact;

  double get gutter => responsive(
        compact: Breakpoints.gutterCompact,
        medium: Breakpoints.gutterMedium,
        expanded: Breakpoints.gutterExpanded,
      );

  /// Pick a value per size class, falling back to the next narrower one.
  T responsive<T>({required T compact, T? medium, T? expanded}) {
    switch (formFactor) {
      case FormFactor.expanded:
        return expanded ?? medium ?? compact;
      case FormFactor.medium:
        return medium ?? compact;
      case FormFactor.compact:
        return compact;
    }
  }
}
