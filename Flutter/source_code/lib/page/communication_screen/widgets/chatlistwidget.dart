import 'package:flutter/material.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/constants/app_colors.dart';

class ChatListWidget extends StatelessWidget {
  final String? title;
  final String? subtitle;
  final String imagePath;
  final String? containerText;
  final String? colText;
  final bool isActive;
  final VoidCallback onTap;

  const ChatListWidget({
    super.key,
    required this.isActive,
    this.title,
    this.subtitle,
    required this.imagePath,
    this.containerText,
    this.colText,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: () {},
      child: AppCard(
        padding: EdgeInsets.all(16),
        width: double.infinity,
        radiuss: BorderRadius.circular(10),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Row(
              children: [
                Stack(
                  children: [
                    Builder(
                      builder: (context) {
                        final theme = Theme.of(context);
                        final isDarkMode = theme.brightness == Brightness.dark;
                        return CircleAvatar(
                          radius: 22,
                          backgroundColor:
                              isActive ? Colors.green : Colors.black26,
                          child: CircleAvatar(
                            radius: 20,
                            backgroundColor:
                                isDarkMode ? theme.cardColor : Colors.white,
                            child: ClipOval(
                              child: Image.asset(imagePath, fit: BoxFit.cover),
                            ),
                          ),
                        );
                      },
                    ),
                    Positioned(
                      right: 0,
                      bottom: 8,
                      child: Container(
                        height: 8,
                        width: 8,
                        decoration: BoxDecoration(
                          shape: BoxShape.circle,
                          color: isActive ? Colors.green : Colors.black26,
                        ),
                      ),
                    ),
                  ],
                ),
                SizedBox(width: 8),
                Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      title ?? "data",
                      style: TextStyle(
                        fontWeight: FontWeight.w700,
                        fontSize: 14,
                      ),
                    ),
                    Text(
                      subtitle ?? "data",
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w400,
                        color: Theme.of(context).textTheme.bodySmall?.color,
                      ),
                    ),
                  ],
                ),
              ],
            ),
            Column(
              crossAxisAlignment: CrossAxisAlignment.end,
              children: [
                Container(
                  padding: EdgeInsets.symmetric(horizontal: 8, vertical: 6),
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(20),
                    color: AppColors.containerColor,
                  ),
                  child: Text(
                    containerText ?? '2 Message',
                    style: TextStyle(
                      color: Colors.white,
                      fontSize: 10,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ),

                SizedBox(height: 8),
                Text(
                  colText ?? "Just Now",
                  style: TextStyle(
                    fontWeight: FontWeight.w400,
                    fontSize: 10,
                    color: Theme.of(context).textTheme.bodySmall?.color,
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
