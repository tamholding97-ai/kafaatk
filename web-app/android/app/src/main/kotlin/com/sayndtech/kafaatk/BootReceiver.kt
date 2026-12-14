package com.sayndtech.kafaatk

import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import android.util.Log
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.embedding.engine.dart.DartExecutor
import io.flutter.plugin.common.MethodChannel

/**
 * Boot receiver to reschedule notifications after device reboot
 * This ensures check-in/check-out reminders are restored after the device restarts
 */
class BootReceiver : BroadcastReceiver() {

    companion object {
        private const val TAG = "BootReceiver"
        private const val CHANNEL = "com.sayndtech.kafaatk/boot"
    }

    override fun onReceive(context: Context, intent: Intent) {
        if (intent.action == Intent.ACTION_BOOT_COMPLETED) {
            Log.d(TAG, "Device boot completed - Notifications need to be rescheduled")

            // Store a flag indicating boot was completed
            // The Flutter app will check this flag and reschedule notifications
            val prefs = context.getSharedPreferences("FlutterSharedPreferences", Context.MODE_PRIVATE)
            prefs.edit().putBoolean("flutter.needs_notification_reschedule", true).apply()

            Log.d(TAG, "Set needs_notification_reschedule flag - Flutter will reschedule on next launch")
        }
    }
}
