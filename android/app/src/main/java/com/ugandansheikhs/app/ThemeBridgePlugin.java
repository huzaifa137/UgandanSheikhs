package com.ugandansheikhs.app;

import android.app.Activity;
import android.content.Context;
import android.graphics.Color;
import android.graphics.drawable.ColorDrawable;
import android.webkit.WebView;
import com.getcapacitor.Plugin;
import com.getcapacitor.PluginCall;
import com.getcapacitor.PluginMethod;
import com.getcapacitor.annotation.CapacitorPlugin;

/**
 * Lets the web UI tell the Android shell which theme is active.
 * - Colours the window behind the page (the status-bar / gesture-bar strips).
 * - Remembers the colour so the next launch starts in the same theme (see MainActivity).
 * JS usage: Capacitor.Plugins.ThemeBridge.set({ color: "#08120F" })
 */
@CapacitorPlugin(name = "ThemeBridge")
public class ThemeBridgePlugin extends Plugin {

    static final String PREFS = "us_prefs";
    static final String KEY_BG = "bg";

    @PluginMethod
    public void set(final PluginCall call) {
        final String hex = call.getString("color");
        final Integer color = parse(hex);
        if (color == null) {
            call.reject("A valid #RRGGBB color is required");
            return;
        }
        getContext().getSharedPreferences(PREFS, Context.MODE_PRIVATE).edit().putString(KEY_BG, hex).apply();
        final Activity activity = getActivity();
        activity.runOnUiThread(() -> {
            apply(activity, getBridge().getWebView(), color);
            call.resolve();
        });
    }

    /** Applies the colour saved by the last session, if any. Called from MainActivity at startup. */
    static void applySaved(Activity activity, WebView webView) {
        String hex = activity.getSharedPreferences(PREFS, Context.MODE_PRIVATE).getString(KEY_BG, null);
        Integer color = parse(hex);
        if (color != null) {
            apply(activity, webView, color);
        }
    }

    private static void apply(Activity activity, WebView webView, int color) {
        activity.getWindow().setBackgroundDrawable(new ColorDrawable(color));
        if (webView != null) {
            webView.setBackgroundColor(color);
        }
    }

    private static Integer parse(String hex) {
        if (hex == null) {
            return null;
        }
        try {
            return Color.parseColor(hex);
        } catch (IllegalArgumentException e) {
            return null;
        }
    }
}
