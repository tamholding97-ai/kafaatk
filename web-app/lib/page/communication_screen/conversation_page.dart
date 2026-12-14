import 'package:flutter/material.dart';
import 'package:on_hrm/core/common_widgets/background_image.dart';
import 'package:on_hrm/page/communication_screen/widgets/chat_top_bar.dart';
import 'package:on_hrm/page/communication_screen/widgets/send_messges_widget.dart';
import 'package:on_hrm/core/responsive/adaptive_scaffold.dart';
import 'package:on_hrm/core/responsive/breakpoints.dart';

class ConversationPage extends StatelessWidget {
  final String? senderName;
  final String? activity;
  final String? receiverName;

  const ConversationPage({
    super.key,
    this.senderName,
    this.receiverName,
    this.activity,
  });

  @override
  Widget build(BuildContext context) {
    return Stack(
      children: [
        BackgroundImage(),
        AdaptiveScaffold(
      contentWidth: ContentWidth.fill,
          backgroundColor: Colors.transparent,
          body: SafeArea(
            child: Column(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              spacing: 16,
              children: [
                ChatTopBar(
                  receiverName: "Jenny Wilson",
                  isActive: true,
                  audioCallTap: () {},
                  videoCAllTap: () {},
                ),
                SizedBox(
                  child: Column(
                    mainAxisAlignment: MainAxisAlignment.end,
                    crossAxisAlignment: CrossAxisAlignment.end,
                    children: [],
                  ),
                ),
                SendMessages(
                  attachmentOnTap: () {},
                  imageOnTap: () {},
                  sendOnTap: () {},
                ),
              ],
            ),
          ),
        ),
      ],
    );
  }
}
