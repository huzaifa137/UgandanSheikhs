/* Catalog bundled inside the app. Step 4 (`php artisan catalog:export`) OVERWRITES this file with:
     window.US_CATALOG_BUNDLE = { schema:1, version:…, artists:[…], albums:[…], tracks:[…], books:[…] };
   While it is null the app shows the built-in sample data. Must load BEFORE catalog.boot.js. */
window.US_CATALOG_BUNDLE = null;
