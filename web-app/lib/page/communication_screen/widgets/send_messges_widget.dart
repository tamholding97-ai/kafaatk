import 'package:flutter/material.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/constants/app_images.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';

class SendMessages extends StatelessWidget {
  final VoidCallback? attachmentOnTap;
  final VoidCallback? imageOnTap;
  final VoidCallback? sendOnTap;
  final TextEditingController? controller;

  const SendMessages({
    super.key,
    this.attachmentOnTap,
    this.imageOnTap,
    this.sendOnTap,
    this.controller,
  });

  @override
  Widget build(BuildContext context) {
    return AppCard(
      margin: EdgeInsets.symmetric(horizontal: 20, vertical: 10),
      radiuss: BorderRadius.circular(140),
      padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 10),
      child: Row(
        children: [
          InkWell(
            onTap: attachmentOnTap,
            child: const Icon(Icons.attachment_outlined, size: 16),
          ),
          const SizedBox(width: 8),
          InkWell(
            onTap: imageOnTap,
            child: const Icon(Icons.image_outlined, size: 16),
          ),
          const SizedBox(width: 18),
          Expanded(
            child: TextField(
              controller: controller,
              maxLines: null,
              style: AppTextStyles.caption.copyWith(
                color: Theme.of(context).textTheme.bodyLarge?.color,
                fontSize: 14,
              ),
              decoration: InputDecoration(
                contentPadding: EdgeInsets.only(right: 15),
                hintText: 'Type your message...',
                hintStyle: AppTextStyles.caption,
                isDense: true,
                border: InputBorder.none,
              ),
            ),
          ),

          InkWell(
            onTap: sendOnTap,
            child: Image.asset(AppImages.sendButton, height: 34),
          ),
        ],
      ),
    );
  }
}
