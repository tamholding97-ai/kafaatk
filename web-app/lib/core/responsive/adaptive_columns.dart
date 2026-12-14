import 'package:flutter/material.dart';


/// Reflows a vertical stack of sections into multiple columns when there is
/// room.
///
/// This is the half of "use the full width" that actually matters. Removing
/// the width cap alone just makes a single-column list into a very wide
/// single-column list - each card a 2400px strip with a few words in it, which
/// looks worse than the capped version, not better. The width has to be spent
/// on more content per row, not on wider rows.
///
/// Items are distributed by index across N columns (round-robin), which keeps
/// source order readable down each column and needs no measurement pass. For
/// content where relative height varies wildly a masonry layout would balance
/// better, but it would also reorder things unpredictably - not worth it for
/// dashboard cards.
///
/// On a compact viewport this is exactly a Column, so the phone layout is
/// untouched.
class AdaptiveColumns extends StatelessWidget {
  const AdaptiveColumns({
    super.key,
    required this.children,
    this.spacing = 16,
    this.minColumnWidth = 380,
    this.maxColumns = 3,
    this.crossAxisAlignment = CrossAxisAlignment.stretch,
  });

  final List<Widget> children;
  final double spacing;

  /// A column narrower than this is worse than fewer columns - cards start
  /// wrapping their own content awkwardly.
  final double minColumnWidth;

  final int maxColumns;
  final CrossAxisAlignment crossAxisAlignment;

  @override
  Widget build(BuildContext context) {
    if (children.isEmpty) return const SizedBox.shrink();

    return LayoutBuilder(
      builder: (context, constraints) {
        final width = constraints.maxWidth;

        var columns = ((width + spacing) / (minColumnWidth + spacing)).floor();
        columns = columns.clamp(1, maxColumns);
        // Never more columns than items, or the last row leaves a hole.
        columns = columns > children.length ? children.length : columns;

        if (columns <= 1) {
          return Column(
            crossAxisAlignment: crossAxisAlignment,
            children: _withSpacing(children),
          );
        }

        final buckets = List.generate(columns, (_) => <Widget>[]);
        for (var i = 0; i < children.length; i++) {
          buckets[i % columns].add(children[i]);
        }

        return Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            for (var c = 0; c < columns; c++) ...[
              if (c > 0) SizedBox(width: spacing),
              Expanded(
                child: Column(
                  crossAxisAlignment: crossAxisAlignment,
                  children: _withSpacing(buckets[c]),
                ),
              ),
            ],
          ],
        );
      },
    );
  }

  List<Widget> _withSpacing(List<Widget> items) {
    final out = <Widget>[];
    for (var i = 0; i < items.length; i++) {
      if (i > 0) out.add(SizedBox(height: spacing));
      out.add(items[i]);
    }
    return out;
  }
}

/// How many columns [AdaptiveColumns] would use. Exposed for tests and for
/// callers that need to know before building children.
int adaptiveColumnCount({
  required double width,
  double spacing = 16,
  double minColumnWidth = 380,
  int maxColumns = 3,
  int itemCount = 1 << 30,
}) {
  var columns = ((width + spacing) / (minColumnWidth + spacing)).floor();
  columns = columns.clamp(1, maxColumns);
  return columns > itemCount ? itemCount : columns;
}
