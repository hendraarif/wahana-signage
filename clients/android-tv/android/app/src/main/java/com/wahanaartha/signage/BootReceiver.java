package com.wahanaartha.signage;

import android.content.BroadcastReceiver;
import android.content.Context;
import android.content.Intent;

/**
 * Autostart: membuka MainActivity otomatis setelah perangkat TV/box selesai boot.
 * Pada Android 10+ background activity start dari BOOT_COMPLETED dapat diblokir
 * firmware tertentu; lihat README (adb appops SYSTEM_ALERT_WINDOW) bila perlu.
 */
public class BootReceiver extends BroadcastReceiver {

    @Override
    public void onReceive(Context context, Intent intent) {
        if (intent == null || intent.getAction() == null) {
            return;
        }
        String action = intent.getAction();
        boolean isBoot = Intent.ACTION_BOOT_COMPLETED.equals(action)
            || "android.intent.action.QUICKBOOT_POWERON".equals(action)
            || "com.htc.intent.action.QUICKBOOT_POWERON".equals(action);
        if (!isBoot) {
            return;
        }
        Intent launch = new Intent(context, MainActivity.class);
        launch.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TOP);
        try {
            context.startActivity(launch);
        } catch (Exception e) {
            // diabaikan: beberapa firmware membatasi startActivity dari background
        }
    }
}
