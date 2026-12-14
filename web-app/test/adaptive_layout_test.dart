// Runs on the VM and in Chrome.
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:on_hrm/core/responsive/adaptive_body.dart';
import 'package:on_hrm/core/responsive/adaptive_columns.dart';
import 'package:on_hrm/core/responsive/adaptive_scaffold.dart';
import 'package:on_hrm/core/responsive/breakpoints.dart';
import 'package:on_hrm/core/responsive/directory_grid_metrics.dart';

void main() {
  group('size classes', () {
    test('follow the Material 3 window boundaries', () {
      expect(Breakpoints.of(360), FormFactor.compact);
      expect(Breakpoints.of(599.9), FormFactor.compact);
      expect(Breakpoints.of(600), FormFactor.medium);
      expect(Breakpoints.of(1023.9), FormFactor.medium);
      expect(Breakpoints.of(1024), FormFactor.expanded);
      expect(Breakpoints.of(2560), FormFactor.expanded);
    });
  });

  /// The width a child is actually handed, at a given viewport.
  Future<double> childWidth(
    WidgetTester tester,
    Widget Function(Widget probe) wrap,
    Size viewport,
  ) async {
    late double measured;
    tester.view.physicalSize = viewport;
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    await tester.pumpWidget(
      MaterialApp(
        home: wrap(
          LayoutBuilder(
            builder: (context, c) {
              measured = c.maxWidth;
              return const SizedBox.shrink();
            },
          ),
        ),
      ),
    );
    return measured;
  }

  group('AdaptiveBody fills the width', () {
    const desktop = Size(2560, 1440);
    const phone = Size(390, 844);

    testWidgets('content spans the viewport minus gutters', (tester) async {
      // The point of the whole exercise: a page is NOT capped into a narrow
      // centred column any more.
      final w = await childWidth(
        tester,
        (probe) => AdaptiveBody(child: probe),
        desktop,
      );
      expect(w, 2560 - (Breakpoints.gutterExpanded * 2));
      expect(w, greaterThan(2000));
    });

    testWidgets('gutters scale with the size class', (tester) async {
      final medium = await childWidth(
        tester,
        (probe) => AdaptiveBody(child: probe),
        const Size(800, 1000),
      );
      expect(medium, 800 - (Breakpoints.gutterMedium * 2));
    });

    testWidgets('a form is the one thing still capped', (tester) async {
      // A text field stretched across a monitor is unusable, not spacious.
      final w = await childWidth(
        tester,
        (probe) => AdaptiveBody(width: ContentWidth.form, child: probe),
        desktop,
      );
      expect(w, Breakpoints.formMax);
    });

    testWidgets('both variants are a no-op on a phone', (tester) async {
      for (final v in ContentWidth.values) {
        expect(
          await childWidth(
            tester,
            (probe) => AdaptiveBody(width: v, child: probe),
            phone,
          ),
          390,
          reason: '$v must not change the phone layout',
        );
      }
    });
  });

  group('AdaptiveScaffold', () {
    testWidgets('constrains only the body, never the chrome', (tester) async {
      tester.view.physicalSize = const Size(2560, 1440);
      tester.view.devicePixelRatio = 1.0;
      addTearDown(tester.view.reset);

      late double bodyWidth;
      await tester.pumpWidget(
        MaterialApp(
          home: AdaptiveScaffold(
            contentWidth: ContentWidth.form,
            appBar: AppBar(title: const Text('t')),
            body: LayoutBuilder(
              builder: (context, c) {
                bodyWidth = c.maxWidth;
                return const SizedBox.shrink();
              },
            ),
          ),
        ),
      );

      expect(bodyWidth, Breakpoints.formMax);
      expect(tester.getSize(find.byType(AppBar)).width, 2560);
    });

    testWidgets('a null body does not crash', (tester) async {
      await tester.pumpWidget(const MaterialApp(home: AdaptiveScaffold()));
      expect(find.byType(Scaffold), findsOneWidget);
    });
  });

  group('AdaptiveColumns reflow', () {
    // Removing the width cap only helps if the width is spent on MORE content
    // per row. This is the part that does that.
    test('one column on a phone', () {
      expect(adaptiveColumnCount(width: 390, minColumnWidth: 380), 1);
    });

    test('adds columns as room allows', () {
      expect(adaptiveColumnCount(width: 800, minColumnWidth: 380), 2);
      expect(adaptiveColumnCount(width: 1400, minColumnWidth: 380), 3);
    });

    test('never exceeds maxColumns', () {
      expect(
        adaptiveColumnCount(width: 4000, minColumnWidth: 380, maxColumns: 2),
        2,
      );
    });

    test('never leaves a hole by exceeding the item count', () {
      expect(
        adaptiveColumnCount(width: 4000, minColumnWidth: 380, itemCount: 1),
        1,
      );
    });

    testWidgets('is exactly a Column on a phone', (tester) async {
      tester.view.physicalSize = const Size(390, 844);
      tester.view.devicePixelRatio = 1.0;
      addTearDown(tester.view.reset);

      await tester.pumpWidget(
        const MaterialApp(
          home: AdaptiveColumns(
            children: [Text('a'), Text('b')],
          ),
        ),
      );

      expect(find.byType(Row), findsNothing);
      expect(find.text('a'), findsOneWidget);
      expect(find.text('b'), findsOneWidget);
    });

    testWidgets('splits into a Row when there is room', (tester) async {
      tester.view.physicalSize = const Size(1600, 1000);
      tester.view.devicePixelRatio = 1.0;
      addTearDown(tester.view.reset);

      await tester.pumpWidget(
        const MaterialApp(
          home: AdaptiveColumns(
            children: [Text('a'), Text('b')],
          ),
        ),
      );

      expect(find.byType(Row), findsWidgets);
      expect(find.text('a'), findsOneWidget);
      expect(find.text('b'), findsOneWidget);
    });
  });

  group('directory grid', () {
    // ceil(width / extent), matching SliverGridDelegateWithMaxCrossAxisExtent.
    // Pinned because the shimmer and the real grid must agree or the layout
    // jumps when loading finishes.
    int columns(double width) => (width / directoryCardExtent).ceil();

    test('keeps two columns on a phone', () {
      expect(columns(360), 2);
      expect(columns(430), 2);
    });

    test('gains columns with room', () {
      expect(columns(1200), 6);
      expect(columns(2400), 11);
    });
  });
}
