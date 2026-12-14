import 'package:easy_localization/easy_localization.dart';
import 'package:flutter/material.dart';
import 'package:on_hrm/core/common_widgets/background_image.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/models/offline/offline_break_record.dart';
import 'package:on_hrm/core/providers/offline/offline_break_provider.dart';
import 'package:provider/provider.dart';
import 'package:on_hrm/core/responsive/adaptive_scaffold.dart';
import 'package:on_hrm/core/responsive/breakpoints.dart';

class OfflineBreakScreen extends StatefulWidget {
  const OfflineBreakScreen({super.key});

  @override
  State<OfflineBreakScreen> createState() => _OfflineBreakScreenState();
}

class _OfflineBreakScreenState extends State<OfflineBreakScreen> {
  @override
  Widget build(BuildContext context) {
    return Stack(
      children: [
        const BackgroundImage(),
        AdaptiveScaffold(
      contentWidth: ContentWidth.fill,
          backgroundColor: Colors.transparent,
          appBar: AppBar(
            title: const Text('Offline Break Records'),
            backgroundColor: AppColors.containerColor,
          ),
          body: Consumer<OfflineBreakProvider>(
          builder: (context, provider, child) {
            final pendingRecords = provider.pendingRecords;
            final syncedRecords = provider.syncedRecords;

            return RefreshIndicator(
              onRefresh: () => provider.syncPendingRecords(),
              child: SingleChildScrollView(
                physics: const AlwaysScrollableScrollPhysics(),
                child: Padding(
                  padding: const EdgeInsets.all(16.0),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      // Online/Offline status
                      Card(
                        elevation: 4,
                        child: ListTile(
                          leading: Icon(
                            provider.isOnline
                                ? Icons.cloud_done
                                : Icons.cloud_off,
                            color: provider.isOnline
                                ? Colors.green
                                : Colors.orange,
                          ),
                          title: Text(
                            provider.isOnline ? 'Online' : 'Offline',
                            style: const TextStyle(fontWeight: FontWeight.bold),
                          ),
                          subtitle: Text(
                            provider.isOnline
                                ? 'Records will sync automatically'
                                : 'Connect to internet to sync records',
                          ),
                          trailing: provider.isSyncing
                              ? const SizedBox(
                                  width: 24,
                                  height: 24,
                                  child: CircularProgressIndicator(
                                    strokeWidth: 2,
                                  ),
                                )
                              : null,
                        ),
                      ),

                      const SizedBox(height: 24),

                      // Pending records section
                      if (pendingRecords.isNotEmpty) ...[
                        Text(
                          'Pending (${pendingRecords.length})',
                          style: const TextStyle(
                            fontSize: 18,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                        const SizedBox(height: 12),
                        ...pendingRecords.map(
                          (record) => _buildRecordCard(
                            record,
                            isPending: true,
                            onDelete: () async {
                              final confirmed = await _confirmDelete(context);
                              if (confirmed == true) {
                                await provider.removeRecord(record.id);
                              }
                            },
                          ),
                        ),
                        const SizedBox(height: 24),
                      ],

                      // Synced records section
                      if (syncedRecords.isNotEmpty) ...[
                        Text(
                          'Synced (${syncedRecords.length})',
                          style: const TextStyle(
                            fontSize: 18,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                        const SizedBox(height: 12),
                        ...syncedRecords.map(
                          (record) => _buildRecordCard(
                            record,
                            isPending: false,
                          ),
                        ),
                      ],

                      // Empty state
                      if (pendingRecords.isEmpty && syncedRecords.isEmpty)
                        Center(
                          child: Padding(
                            padding: const EdgeInsets.all(32.0),
                            child: Column(
                              children: [
                                Icon(
                                  Icons.coffee_outlined,
                                  size: 64,
                                  color: Colors.grey[400],
                                ),
                                const SizedBox(height: 16),
                                Text(
                                  'No offline break records',
                                  style: TextStyle(
                                    fontSize: 16,
                                    color: Colors.grey[600],
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                    ],
                  ),
                ),
              ),
            );
          },
        ),
      ),
      ],
    );
  }

  Widget _buildRecordCard(
    OfflineBreakRecord record, {
    required bool isPending,
    VoidCallback? onDelete,
  }) {
    final dateFormat = DateFormat('MMM dd, yyyy');
    final timeFormat = DateFormat('hh:mm a');

    return Card(
      elevation: 2,
      margin: const EdgeInsets.only(bottom: 12),
      child: Padding(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Action and status
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Row(
                  children: [
                    Icon(
                      record.action == OfflineBreakAction.breakIn
                          ? Icons.play_circle_outline
                          : Icons.stop_circle_outlined,
                      color: record.action == OfflineBreakAction.breakIn
                          ? Colors.green
                          : Colors.orange,
                    ),
                    const SizedBox(width: 8),
                    Text(
                      record.action == OfflineBreakAction.breakIn
                          ? 'Break In'
                          : 'Break End',
                      style: const TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                  ],
                ),
                if (isPending)
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 12,
                      vertical: 4,
                    ),
                    decoration: BoxDecoration(
                      color: Colors.orange.shade100,
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: const Text(
                      'Pending',
                      style: TextStyle(
                        color: Colors.orange,
                        fontSize: 12,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                  )
                else
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 12,
                      vertical: 4,
                    ),
                    decoration: BoxDecoration(
                      color: Colors.green.shade100,
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: const Text(
                      'Synced',
                      style: TextStyle(
                        color: Colors.green,
                        fontSize: 12,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                  ),
              ],
            ),

            const SizedBox(height: 12),

            // Time information
            Row(
              children: [
                const Icon(Icons.access_time, size: 16, color: Colors.grey),
                const SizedBox(width: 4),
                Text(
                  '${dateFormat.format(record.createdAt)} at ${timeFormat.format(record.createdAt)}',
                  style: const TextStyle(fontSize: 14),
                ),
              ],
            ),

            // UTC time and timezone
            if (record.utcDate != null && record.utcTime != null) ...[
              const SizedBox(height: 8),
              Row(
                children: [
                  const Icon(Icons.public, size: 16, color: Colors.grey),
                  const SizedBox(width: 4),
                  Text(
                    'UTC: ${record.utcDate} ${record.utcTime}',
                    style: TextStyle(fontSize: 12, color: Colors.grey[600]),
                  ),
                ],
              ),
            ],

            if (record.timeZone != null) ...[
              const SizedBox(height: 4),
              Row(
                children: [
                  const Icon(Icons.location_on, size: 16, color: Colors.grey),
                  const SizedBox(width: 4),
                  Text(
                    'Timezone: ${record.timeZone} (${record.timeZoneOffset ?? ""})',
                    style: TextStyle(fontSize: 12, color: Colors.grey[600]),
                  ),
                ],
              ),
            ],

            // Remark
            if (record.remark != null && record.remark!.isNotEmpty) ...[
              const SizedBox(height: 8),
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Icon(Icons.note, size: 16, color: Colors.grey),
                  const SizedBox(width: 4),
                  Expanded(
                    child: Text(
                      record.remark!,
                      style: TextStyle(fontSize: 12, color: Colors.grey[600]),
                    ),
                  ),
                ],
              ),
            ],

            // Failure reason
            if (record.failureReason != null) ...[
              const SizedBox(height: 8),
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: Colors.red.shade50,
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Icon(Icons.error_outline,
                        size: 16, color: Colors.red),
                    const SizedBox(width: 4),
                    Expanded(
                      child: Text(
                        record.failureReason!,
                        style: const TextStyle(
                          fontSize: 12,
                          color: Colors.red,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ],

            // Delete button for pending records
            if (isPending && onDelete != null) ...[
              const SizedBox(height: 8),
              Align(
                alignment: Alignment.centerRight,
                child: TextButton.icon(
                  onPressed: onDelete,
                  icon: const Icon(Icons.delete_outline, size: 16),
                  label: const Text('Delete'),
                  style: TextButton.styleFrom(
                    foregroundColor: Colors.red,
                  ),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  Future<bool?> _confirmDelete(BuildContext context) {
    return showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Delete Record'),
        content: const Text(
          'Are you sure you want to delete this offline break record?',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: Text('cancel'.tr()),
          ),
          TextButton(
            onPressed: () => Navigator.pop(context, true),
            child: const Text(
              'Delete',
              style: TextStyle(color: Colors.red),
            ),
          ),
        ],
      ),
    );
  }
}
