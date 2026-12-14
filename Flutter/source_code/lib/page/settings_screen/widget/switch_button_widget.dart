import 'package:flutter/material.dart';

class SwitchButtonWidget extends StatefulWidget {
  final void Function(bool isToggled) onToggled;

  const SwitchButtonWidget({super.key, required this.onToggled});

  @override
  State<SwitchButtonWidget> createState() => _SwitchButtonWidgetState();
}

class _SwitchButtonWidgetState extends State<SwitchButtonWidget> {
  bool isToggled = false;
  final double width = 35;
  final double height = 18;
  final double thumbSize = 16;

  @override
  Widget build(BuildContext context) {
    final double innerPadding = (height - thumbSize) / 2;

    return GestureDetector(
      onTap: () {
        setState(() => isToggled = !isToggled);
        widget.onToggled(isToggled);
      },
      child: AnimatedContainer(
        height: height,
        width: width,
        padding: EdgeInsets.all(innerPadding),
        alignment: isToggled ? Alignment.centerRight : Alignment.centerLeft,
        duration: const Duration(milliseconds: 300),
        curve: Curves.easeOut,
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(height / 2),
          color: isToggled ? Colors.white : Color(0xFF7A63FF),
        ),
        child: Container(
          width: thumbSize,
          height: thumbSize,
          decoration: BoxDecoration(
            shape: BoxShape.circle,
            color: isToggled ? Color(0xFF7A63FF) : Colors.white,
          ),
        ),
      ),
    );
  }
}
