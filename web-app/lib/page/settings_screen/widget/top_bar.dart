import 'package:flutter/material.dart';

class TopBar extends StatelessWidget {
  final String? title;
  final String? trailingIconAsset;

  const TopBar({super.key, this.title, this.trailingIconAsset});

  @override
  Widget build(BuildContext context) {
    return AppBar(
      leadingWidth: 20,
      titleSpacing: 8,
      title: Text(
        title ?? "",
        style: TextStyle(fontSize: 16, fontWeight: FontWeight.w600),
      ),
      actions: [
        if (trailingIconAsset != null)
          Padding(
            padding: EdgeInsets.only(right: 16),
            child: Image.asset(trailingIconAsset!, height: 20, width: 20),
          ),
      ],
      backgroundColor: Colors.transparent,
      surfaceTintColor: Colors.transparent,
      elevation: 0,
    );
  }
}
