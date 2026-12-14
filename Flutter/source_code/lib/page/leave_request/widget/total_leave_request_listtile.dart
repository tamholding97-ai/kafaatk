import 'package:flutter/material.dart';

import 'total_leave_request_card.dart';

class TotalLeaveRequestListTile extends StatelessWidget {
  const TotalLeaveRequestListTile({super.key});

  @override
  Widget build(BuildContext context) {
    return ListView.builder(
      itemCount: TotalLeaveRequestCard.leaveRequestInfo.length,
      itemBuilder: (context, index) {
        final leave = TotalLeaveRequestCard.leaveRequestInfo[index];
        return Padding(
          padding: const EdgeInsets.only(bottom: 8),
          child: TotalLeaveRequestCard(
            title: leave.title,
            designation: leave.designation,
            applicationDays: leave.applicationDays,
          ),
        );
      },
    );
  }
}
