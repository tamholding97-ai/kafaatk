import 'package:flutter/material.dart';

import 'breakpoints.dart';

/// Vertical navigation for medium and expanded viewports.
///
/// The app's own bottom bar is a phone design - a glass pill with a draggable
/// magnifier - and it does not translate to a desktop browser: it floats over
/// the content at the bottom of a 1400px-tall window, far from where a mouse
/// user looks, and its horizontal drag gesture has no meaning with a cursor.
///
/// This is intentionally plain Material. It is chrome, not a feature, and the
/// brand already lives in the content.
class AdaptiveNavRail extends StatelessWidget {
  const AdaptiveNavRail({
    super.key,
    required this.items,
    required this.selectedIndex,
    required this.onSelect,
  });

  final List<AdaptiveNavItem> items;
  final int selectedIndex;
  final ValueChanged<int> onSelect;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final scheme = theme.colorScheme;

    // Labels only where there is room for them; at medium width the rail stays
    // icon-only so the content column keeps its space.
    final showLabels = context.isExpanded;

    return SizedBox(
      width: Breakpoints.railWidth,
      child: Material(
        color: scheme.surface,
        elevation: 0,
        child: SafeArea(
          right: false,
          child: Column(
            children: [
              const SizedBox(height: 12),
              Expanded(
                child: ListView.builder(
                  padding: const EdgeInsets.symmetric(vertical: 8),
                  itemCount: items.length,
                  itemBuilder: (context, i) {
                    final item = items[i];
                    final selected = i == selectedIndex;

                    return Padding(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 8,
                        vertical: 4,
                      ),
                      child: Tooltip(
                        // The tooltip is the label when labels are hidden -
                        // an icon-only rail is otherwise unguessable.
                        message: showLabels ? '' : item.label,
                        child: InkWell(
                          onTap: () => onSelect(i),
                          borderRadius: BorderRadius.circular(16),
                          child: AnimatedContainer(
                            duration: const Duration(milliseconds: 180),
                            padding: const EdgeInsets.symmetric(vertical: 10),
                            decoration: BoxDecoration(
                              color: selected
                                  ? scheme.primary.withValues(alpha: 0.12)
                                  : Colors.transparent,
                              borderRadius: BorderRadius.circular(16),
                            ),
                            child: Column(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Icon(
                                  item.icon,
                                  size: 24,
                                  color: selected
                                      ? scheme.primary
                                      : scheme.onSurface.withValues(alpha: 0.6),
                                ),
                                if (showLabels) ...[
                                  const SizedBox(height: 4),
                                  Text(
                                    item.label,
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    textAlign: TextAlign.center,
                                    style: theme.textTheme.labelSmall?.copyWith(
                                      color: selected
                                          ? scheme.primary
                                          : scheme.onSurface
                                              .withValues(alpha: 0.6),
                                      fontWeight: selected
                                          ? FontWeight.w600
                                          : FontWeight.w400,
                                    ),
                                  ),
                                ],
                              ],
                            ),
                          ),
                        ),
                      ),
                    );
                  },
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class AdaptiveNavItem {
  const AdaptiveNavItem({required this.label, required this.icon});

  final String label;
  final IconData icon;
}
