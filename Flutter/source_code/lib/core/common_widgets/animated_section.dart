import 'package:flutter/material.dart';

/// A reusable animated section widget that provides professional
/// fade-in and slide-up animations for home screen components
class AnimatedSection extends StatefulWidget {
  final Widget child;
  final int delay;
  final Duration duration;
  final Curve curve;
  final double slideOffset;
  final bool skipAnimation;

  const AnimatedSection({
    super.key,
    required this.child,
    this.delay = 0,
    this.duration = const Duration(milliseconds: 600),
    this.curve = Curves.easeOutCubic,
    this.slideOffset = 30.0,
    this.skipAnimation = false,
  });

  @override
  State<AnimatedSection> createState() => _AnimatedSectionState();
}

class _AnimatedSectionState extends State<AnimatedSection>
    with SingleTickerProviderStateMixin {
  late AnimationController _controller;
  late Animation<double> _fadeAnimation;
  late Animation<double> _slideAnimation;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(vsync: this, duration: widget.duration);

    _fadeAnimation = Tween<double>(
      begin: 0.0,
      end: 1.0,
    ).animate(CurvedAnimation(parent: _controller, curve: widget.curve));

    _slideAnimation = Tween<double>(
      begin: widget.slideOffset,
      end: 0.0,
    ).animate(CurvedAnimation(parent: _controller, curve: widget.curve));

    // If skipAnimation is true, show immediately
    if (widget.skipAnimation) {
      _controller.value = 1.0;
    } else {
      // Start animation from 0 for smooth fade-in effect
      _controller.value = 0.0;
      // Start animation with delay
      final delay = widget.delay > 0 ? widget.delay : 0;
      WidgetsBinding.instance.addPostFrameCallback((_) {
        Future.delayed(Duration(milliseconds: delay), () {
          if (mounted && !widget.skipAnimation) {
            _controller.forward();
          }
        });
      });
    }
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: _controller,
      builder: (context, child) {
        return Opacity(
          opacity: _fadeAnimation.value,
          child: Transform.translate(
            offset: Offset(0, _slideAnimation.value),
            child: widget.child,
          ),
        );
      },
    );
  }
}

/// A specialized animated section for the home screen top bar
/// with a subtle scale effect in addition to fade and slide
class AnimatedHomeTopBar extends StatefulWidget {
  final Widget child;
  final int delay;
  final bool skipAnimation;

  const AnimatedHomeTopBar({
    super.key,
    required this.child,
    this.delay = 0,
    this.skipAnimation = false,
  });

  @override
  State<AnimatedHomeTopBar> createState() => _AnimatedHomeTopBarState();
}

class _AnimatedHomeTopBarState extends State<AnimatedHomeTopBar>
    with SingleTickerProviderStateMixin {
  late AnimationController _controller;
  late Animation<double> _fadeAnimation;
  late Animation<double> _slideAnimation;
  late Animation<double> _scaleAnimation;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 700),
    );

    _fadeAnimation = Tween<double>(begin: 0.0, end: 1.0).animate(
      CurvedAnimation(
        parent: _controller,
        curve: const Interval(0.0, 0.6, curve: Curves.easeOut),
      ),
    );

    _slideAnimation = Tween<double>(
      begin: -20.0,
      end: 0.0,
    ).animate(CurvedAnimation(parent: _controller, curve: Curves.easeOutCubic));

    _scaleAnimation = Tween<double>(
      begin: 0.95,
      end: 1.0,
    ).animate(CurvedAnimation(parent: _controller, curve: Curves.easeOutBack));

    // If skipAnimation is true, show immediately
    if (widget.skipAnimation) {
      _controller.value = 1.0;
    } else {
      // Start animation from 0 for smooth fade-in effect
      _controller.value = 0.0;
      // Start animation with delay
      final totalDelay = widget.delay > 0 ? widget.delay : 0;
      WidgetsBinding.instance.addPostFrameCallback((_) {
        Future.delayed(Duration(milliseconds: totalDelay), () {
          if (mounted && !widget.skipAnimation) {
            _controller.forward();
          }
        });
      });
    }
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: _controller,
      builder: (context, child) {
        return Opacity(
          opacity: _fadeAnimation.value,
          child: Transform.translate(
            offset: Offset(0, _slideAnimation.value),
            child: Transform.scale(
              scale: _scaleAnimation.value,
              child: widget.child,
            ),
          ),
        );
      },
    );
  }
}
