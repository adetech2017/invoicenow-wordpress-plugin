# Simplified Setup - Only API Key Required

## Overview

The Invoice Now WordPress plugin now requires **only the API key** to connect to your Invoice Now account. The plugin automatically knows the API URL and can retrieve tenant information.

## Configuration

### What You Need

1. **API Key** - Your Invoice Now API key (required)
2. That's it! 🎉

### Where to Get Your API Key

1. Log in to your [Invoice Now Dashboard](https://app.invoicenow.com)
2. Go to **Settings** → **Developer** → **API Keys**
3. Copy your API key
4. Paste it into the plugin settings

### Plugin Settings Page

**Location:** WordPress Admin → **WooCommerce** → **Invoice Now Settings**

**Form Fields:**

```
API Key: [password field]
         Help text: Your Invoice Now API key from Settings → Developer → API Keys

API URL (Development) [only shown in development mode]
         Help text: Custom API URL for development. Leave blank to use default.

☐ Enable WooCommerce Sync
  Check to automatically create invoices from WooCommerce orders

[Save Changes] [Test Connection]
```

**Additional Information:**
- **Production Mode:** Uses `https://api.invoicenow.com` by default
- **Development Mode:** Uses `http://127.0.0.1:8082` by default (or custom URL if specified)
- API URL field only appears when in development mode

## Technical Details

### What's Happening Behind the Scenes

#### 1. **API URL**
- **Production default:** `https://api.invoicenow.com`
- **Development default:** `http://127.0.0.1:8082`
- **Stored in:** Plugin settings internally
- **User configurable:** Yes, in development mode only
- **How it works:** The plugin automatically detects the environment and uses the appropriate URL

#### 2. **Tenant ID**
- **Source:** Retrieved from API response using API key
- **Stored in:** Plugin settings (empty initially)
- **User input:** No (automatically populated)
- **How:** When the plugin authenticates with the API, Invoice Now returns the tenant information

#### 3. **API Key**
- **User input:** Yes (only user input)
- **Stored in:** Plugin settings (secure in wp_options table)
- **Validation:** Checked on "Test Connection" button

### Code Changes

#### Settings Class
```php
// Only API key field in settings form
add_settings_field(
    'invoicenow_api_key',
    'API Key',
    array( $this, 'render_field' ),
    $this->settings_page,
    'invoicenow_api_section'
);

// Automatic API URL
const DEFAULT_API_URL = 'https://api.invoicenow.com';

// Automatic tenant ID retrieval
$sanitized['tenant_id'] = ''; // Will be populated from API
```

#### FastAPI Client
```php
public function __construct( $api_url, $api_key, $tenant_id = '' ) {
    // Use provided URL or default
    $this->api_url = ! empty( $api_url ) ? $api_url : 'https://api.invoicenow.com';
    $this->api_key = $api_key;
    $this->tenant_id = $tenant_id;
}
```

## Setup Process

### Step 1: Install and Activate
1. Upload plugin to `/wp-content/plugins/`
2. Go to **Plugins** page
3. Click **Activate** for "Invoice Now for WooCommerce"

### Step 2: Get API Key
1. Log in to Invoice Now
2. Navigate to **Settings** → **Developer** → **API Keys**
3. Copy your API key

### Step 3: Configure Plugin
1. Go to **WooCommerce** → **Invoice Now Settings**
2. Paste your API key in the "API Key" field
3. Optionally check "Enable WooCommerce Sync"
4. Click **Save Changes**

### Step 4: Test Connection
1. Click **Test Connection** button
2. You should see a success message
3. If it fails, check your API key is correct

### Step 5: Done!
- Plugin is now connected to Invoice Now
- Invoices will sync automatically (if enabled)
- Shortcodes can display invoices on your site

## Advantages

✅ **Simpler Setup** - Only one field to fill
✅ **Fewer Errors** - Less chance of misconfiguration
✅ **Better UX** - Reduced cognitive load
✅ **Automatic** - API URL and tenant handled automatically
✅ **Secure** - Plugin knows correct endpoints
✅ **Maintainable** - If API URL changes, only plugin needs update

## Backwards Compatibility

If you have an existing installation with api_url and tenant_id manually configured:

1. The plugin will continue to work
2. On next save, api_url is automatically set to default
3. Tenant ID remains as-is (or will be retrieved from API)
4. No disruption to existing invoices

## Future Enhancements

Potential improvements:

- [ ] Automatic tenant ID retrieval on first connection
- [ ] OAuth flow instead of API key
- [ ] Multiple API key options (for testing/production)
- [ ] Custom API URL for self-hosted Invoice Now instances

## Environment Configuration

### How the Plugin Detects Environment

The plugin automatically detects whether you're in a development or production environment:

1. **Check 1: INVOICENOW_DEV_MODE constant**
   - If defined, uses that value
   - Example: `define( 'INVOICENOW_DEV_MODE', true );`

2. **Check 2: WP_DEBUG constant**
   - If WP_DEBUG is true, treated as development
   - Example: `define( 'WP_DEBUG', true );`

3. **Default: Production**
   - If neither is set, uses production defaults

### Configuring for Development

Add this to your `wp-config.php`:

```php
// Enable development mode for Invoice Now plugin
define( 'INVOICENOW_DEV_MODE', true );

// WordPress debug mode (optional)
define( 'WP_DEBUG', true );
```

When development mode is enabled:
- Plugin settings page shows **API URL** field
- Default API URL is `http://127.0.0.1:8082`
- You can override it with a custom URL in the settings

### Configuring for Production

Add this to your `wp-config.php`:

```php
// Disable development mode
define( 'INVOICENOW_DEV_MODE', false );
define( 'WP_DEBUG', false );
```

When production mode is enabled:
- Plugin settings page hides **API URL** field
- Default API URL is `https://api.invoicenow.com`
- Cannot be changed in settings (use constant override instead)

### Overriding API URL via Constant

To use a custom API URL regardless of mode:

```php
// wp-config.php
define( 'INVOICENOW_API_URL', 'https://custom-api.example.com' );
```

This overrides all environment detection and uses your specified URL.

### Environment Examples

**Local Development:**
```php
define( 'INVOICENOW_DEV_MODE', true );
// API URL field will show, default is http://127.0.0.1:8082
```

**Staging with Custom API:**
```php
define( 'INVOICENOW_API_URL', 'https://staging-api.invoicenow.com' );
// Overrides environment detection, uses specified URL
```

**Production:**
```php
define( 'INVOICENOW_DEV_MODE', false );
define( 'WP_DEBUG', false );
// Uses https://api.invoicenow.com by default
```

## Troubleshooting

### "Connection Failed" Error

**Check:**
1. API key is correct (copy from Invoice Now again)
2. No extra spaces in API key
3. Invoice Now server is accessible
4. Check plugin debug log for errors

### API Key is Blank After Save

**Cause:** Validation failed during sanitization

**Solution:**
1. Verify API key format
2. Copy directly from Invoice Now interface
3. Save again

### Still Getting Errors?

Check:
1. WordPress debug log: `wp-content/debug.log`
2. Plugin settings verified in database: `wp_options`
3. Network connectivity to Invoice Now API

## Technical Summary

| Component | Value | Configurable |
|-----------|-------|--------------|
| API URL (Prod) | `https://api.invoicenow.com` | ❌ No (automatic) |
| API URL (Dev) | `http://127.0.0.1:8082` | ✅ Yes (dev mode only) |
| API URL (Override) | Via `INVOICENOW_API_URL` constant | ✅ Yes (any mode) |
| Environment Detection | `INVOICENOW_DEV_MODE` or `WP_DEBUG` | ✅ Yes (via constants) |
| API Key | User-provided | ✅ Yes |
| Tenant ID | From API response | ❌ No (automatic) |
| Sync Enable | User choice | ✅ Yes |

---

**Version:** 0.1.0
**Release Date:** 2025
**WooCommerce:** 3.0+
**WordPress:** 5.0+
