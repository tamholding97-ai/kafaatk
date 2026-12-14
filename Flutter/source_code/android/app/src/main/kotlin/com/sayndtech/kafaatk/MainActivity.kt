package com.sayndtech.kafaatk

import android.content.Context
import android.location.Location
import android.os.Build
import android.provider.Settings
import io.flutter.embedding.android.FlutterActivity
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.plugin.common.MethodChannel

class MainActivity : FlutterActivity() {
    private val CHANNEL = "com.sayndtech.kafaatk/gps_detection"

    override fun configureFlutterEngine(flutterEngine: FlutterEngine) {
        super.configureFlutterEngine(flutterEngine)
        
        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, CHANNEL).setMethodCallHandler { call, result ->
            if (call.method == "isMockLocationEnabled") {
                val isMockLocation = isMockLocationEnabled()
                result.success(isMockLocation)
            } else {
                result.notImplemented()
            }
        }

        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, "com.sayndtech.kafaatk/clock").setMethodCallHandler { call, result ->
            if (call.method == "getUptime") {
                // Returns milliseconds since boot, including sleep.
                // This is monotonic and unaffected by wall clock changes.
                result.success(android.os.SystemClock.elapsedRealtime())
            } else {
                result.notImplemented()
            }
        }
    }

    private fun isMockLocationEnabled(): Boolean {
        return try {
            val allowMockLocation = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.M) {
                Settings.Secure.getInt(contentResolver, Settings.Secure.ALLOW_MOCK_LOCATION, 0) != 0
            } else {
                @Suppress("DEPRECATION")
                Settings.Secure.getInt(contentResolver, Settings.Secure.ALLOW_MOCK_LOCATION, 0) != 0
            }

            val mockLocationApps = listOf(
                "com.lexa.fakegps",
                "com.blogspot.newapphorizons.fakegps",
                "com.incorporateapps.fakegps.free",
                "com.evezzon.fakegps",
                "me.txu.installemock",
                "com.anywhere",
                "com.rosteam.location",
                "com.ghostlocation",
                "com.fakegps",
                "com.spoofer"
            )

            var hasMockLocationApp = false
            for (packageName in mockLocationApps) {
                try {
                    packageManager.getPackageInfo(packageName.trim(), 0)
                    hasMockLocationApp = true
                    break
                } catch (e: Exception) {
                }
            }

            val locationManager = getSystemService(Context.LOCATION_SERVICE) as android.location.LocationManager
            var isMockProviderEnabled = false
            
            try {
                if (locationManager.isProviderEnabled(android.location.LocationManager.GPS_PROVIDER)) {
                    val lastKnownLocation = locationManager.getLastKnownLocation(android.location.LocationManager.GPS_PROVIDER)
                    if (lastKnownLocation != null) {
                        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.JELLY_BEAN_MR2) {
                            isMockProviderEnabled = lastKnownLocation.isFromMockProvider
                        }
                    }
                }
            } catch (e: Exception) {
            }

            val isMockLocation = allowMockLocation || hasMockLocationApp || isMockProviderEnabled

            android.util.Log.d("MainActivity", "Mock Location Detection: allowMockLocation=$allowMockLocation, hasMockLocationApp=$hasMockLocationApp, isMockProviderEnabled=$isMockProviderEnabled, result=$isMockLocation")
            
            isMockLocation
        } catch (e: Exception) {
            android.util.Log.e("MainActivity", "Error checking mock location: ${e.message}", e)
            false
        }
    }
}


