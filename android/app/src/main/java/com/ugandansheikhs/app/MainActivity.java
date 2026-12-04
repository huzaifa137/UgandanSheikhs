package com.ugandansheikhs.app;

import android.os.Bundle;
import androidx.activity.EdgeToEdge;
import com.getcapacitor.BridgeActivity;

public class MainActivity extends BridgeActivity {

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        registerPlugin(ThemeBridgePlugin.class);
        super.onCreate(savedInstanceState);
        EdgeToEdge.enable(this);
        // Start in the colour of the theme the user picked last time (before the page has loaded).
        ThemeBridgePlugin.applySaved(this, getBridge() != null ? getBridge().getWebView() : null);
    }
}
