# Invoice Now WordPress Plugin - Deactivation & Uninstall Guide

## Overview

The Invoice Now WordPress plugin follows WooCommerce best practices for handling plugin deactivation and uninstallation. This guide explains what happens when the plugin is deactivated or uninstalled.

## Plugin Lifecycle

### 1. Activation
- ✅ Checks if WooCommerce is installed and active
- ✅ If WooCommerce missing → Plugin deactivated with error message
- ✅ Initializes plugin components

### 2. Active
- ✅ Plugin is running and syncing invoices
- ✅ Settings stored in database
- ✅ Invoice-order relationships maintained

### 3. Deactivation
- ✅ Plugin is disabled but data is preserved
- ✅ Users can reactivate without losing settings
- ✅ Minimal cleanup performed

### 4. Uninstallation
- ✅ Plugin and all data completely removed
- ✅ Database cleaned up
- ✅ Settings deleted
- ✅ Invoice-order links removed

---

## Deactivation Handler

### When Deactivation Occurs

**Location:** `invoicenow-wordpress-plugin.php` - `invoicenow_wordpress_plugin_deactivate()`

```php
register_deactivation_hook( __FILE__, 'invoicenow_wordpress_plugin_deactivate' );

function invoicenow_wordpress_plugin_deactivate() {
    // Clear connection status transient
    delete_transient( 'invoicenow_connection_status' );

    // Settings preserved for reactivation
}
```

### What Gets Cleaned Up on Deactivation

✅ **Transients Cleared:**
- `invoicenow_connection_status` - API connection test result cache

✅ **Settings Preserved:**
- `invoicenow_api_settings` - API credentials and configuration
- Order-invoice relationships maintained

✅ **Orders Preserved:**
- All WooCommerce orders remain intact
- Invoice links stored in order metadata

### Class-Based Handler

**Location:** `includes/Admin/Setup.php` - `on_plugin_deactivated()`

The Setup class also listens to the `deactivated_plugin` action:

```php
public function on_plugin_deactivated( $plugin_file ) {
    // Check if this is our plugin
    $this_plugin = plugin_basename( INVOICENOW_WORDPRESS_PLUGIN_MAIN_PLUGIN_FILE );

    if ( $plugin_file !== $this_plugin ) {
        return; // Different plugin
    }

    // Additional cleanup can be added here
}
```

### User Experience on Deactivation

1. User goes to **Plugins** page
2. Finds "Invoice Now for WooCommerce"
3. Clicks **Deactivate**
4. Plugin is disabled
5. Settings and data preserved
6. Message: "Plugin deactivated" (standard WordPress message)

### Reactivating After Deactivation

✅ User clicks **Activate**
✅ Plugin checks WooCommerce is still active
✅ Plugin restarts with existing settings
✅ No data loss
✅ Invoice sync resumes

---

## Uninstall Handler

### When Uninstallation Occurs

**Location:** `invoicenow-wordpress-plugin.php` - `invoicenow_wordpress_plugin_uninstall()`

```php
register_uninstall_hook( __FILE__, 'invoicenow_wordpress_plugin_uninstall' );

function invoicenow_wordpress_plugin_uninstall() {
    // Complete cleanup when uninstalling
}
```

### What Gets Removed on Uninstallation

#### 1. Plugin Settings
```
Table: wp_options
Deleted:
  - invoicenow_api_settings  (API credentials, configuration)
```

**Data Removed:**
- API URL
- API Key
- Tenant ID
- WooCommerce sync setting

#### 2. Order Metadata
```
Table: wp_postmeta
Deleted:
  - _invoicenow_invoice_id (from all orders)
```

**Orders remain, but:**
- Invoice links are removed
- Orders keep all other data
- Customers can still view orders

#### 3. Transients
```
Deleted:
  - invoicenow_connection_status
```

### Safe Deletion Practices

✅ **Orders Preserved**
- WooCommerce orders NOT deleted
- Customer data intact
- Order history preserved
- Can reinstall plugin later if needed

✅ **Invoices NOT Deleted**
- Invoices remain in Invoice Now backend
- Only WordPress links removed
- Can manually link again if needed

✅ **Verification**
- Checks `WP_UNINSTALL_PLUGIN` constant
- Prevents accidental execution
- Safe uninstallation

### Code Walkthrough

```php
function invoicenow_wordpress_plugin_uninstall() {
    // Only proceed if WordPress initiated uninstall
    if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
        return;
    }

    // 1. Remove settings
    delete_option( 'invoicenow_api_settings' );

    // 2. Remove invoice-order relationships
    $args = array(
        'post_type'      => 'shop_order',
        'posts_per_page' => -1,
        'meta_key'       => '_invoicenow_invoice_id',
        'fields'         => 'ids',
    );

    $orders = get_posts( $args );

    if ( ! empty( $orders ) ) {
        foreach ( $orders as $order_id ) {
            delete_post_meta( $order_id, '_invoicenow_invoice_id' );
        }
    }

    // 3. Remove transients
    delete_transient( 'invoicenow_connection_status' );
}
```

### User Experience on Uninstallation

1. User goes to **Plugins** page
2. Finds "Invoice Now for WooCommerce"
3. Clicks **Deactivate** (if active)
4. Clicks **Delete**
5. Confirms deletion
6. Plugin files and data removed
7. Message: "Plugin deleted" (standard WordPress message)
8. Orders and Invoice Now data preserved

---

## Database Impact

### Before Uninstallation

```
WordPress Database:
├── wp_options
│   └── invoicenow_api_settings
├── wp_postmeta
│   ├── post_id: 123, meta_key: _invoicenow_invoice_id, meta_value: "inv-uuid"
│   ├── post_id: 124, meta_key: _invoicenow_invoice_id, meta_value: "inv-uuid"
│   └── ...
└── wp_transients
    └── invoicenow_connection_status
```

### After Uninstallation

```
WordPress Database:
├── wp_options
│   └── (invoicenow_api_settings removed)
├── wp_postmeta
│   ├── (invoicenow entries removed)
│   ├── (post_id: 123 - order data preserved)
│   ├── (post_id: 124 - order data preserved)
│   └── ...
└── wp_transients
    └── (invoicenow_connection_status removed)
```

**WooCommerce Impact:**
- ✅ Orders intact with all order data
- ✅ Customer information preserved
- ✅ Payment history intact
- ✅ Order notes preserved (invoice creation notes remain as historical record)

---

## Reinstalling After Uninstall

### Steps to Reinstall

1. Upload plugin files again to `/wp-content/plugins/`
2. Go to **Plugins** page
3. Click **Activate** for "Invoice Now for WooCommerce"
4. Configure API credentials again
5. Enable WooCommerce sync if desired
6. **Important:** Must manually link existing orders
   - No automatic remapping of old invoice links
   - Create new invoices for existing orders if needed

### Syncing Existing Orders After Reinstall

If you want to link existing orders to invoices:

**Option A: Manual Creation**
1. Go to each order in WooCommerce
2. Look for "Invoice Now" section
3. Click "Create Invoice"
4. Invoice is created and linked

**Option B: Bulk Feature** (Future)
- Coming in future version
- Will allow bulk syncing of existing orders

---

## Best Practices

### ✅ DO

1. **Backup before uninstalling**
   - Export orders before removing plugin
   - Save API credentials separately

2. **Deactivate first**
   - Always deactivate before uninstalling
   - Ensures graceful cleanup

3. **Verify deletion**
   - Check plugin is gone from Plugins page
   - Verify database is cleaned (if admin)

4. **Document setup**
   - Write down API credentials
   - Note any custom configurations

### ❌ DON'T

1. **Don't uninstall hastily**
   - Invoice-order links will be removed
   - Will need to recreate if reinstalling

2. **Don't delete WooCommerce**
   - Plugin depends on WooCommerce
   - Removing WooCommerce will disable plugin

3. **Don't manually delete database entries**
   - Always use proper uninstall procedure
   - Prevents database inconsistencies

4. **Don't ignore errors**
   - Note any error messages
   - Report persistent issues

---

## Recovery After Uninstall

### Lost Invoice Links

If you uninstalled and want to recover invoice-order relationships:

1. **Reinstall plugin**
   - Upload plugin files
   - Activate plugin
   - Configure API credentials

2. **Create new invoice-order links**
   - Method 1: Manual per order (recommended for few orders)
   - Method 2: Bulk sync (coming in future version)

3. **Verify links**
   - Check orders show invoice information
   - Verify invoices appear on frontend

### Contacting Invoice Now Support

If you need help:

1. Export your order data
2. Document order IDs that need linking
3. Contact Invoice Now support with:
   - Order IDs
   - Invoice IDs from Invoice Now dashboard
   - Plugin version (0.1.0)

---

## Scheduled Actions (Future)

Currently, the plugin does not use WordPress Action Scheduler. If background jobs are added in future versions:

### Cleanup for Scheduled Actions

```php
// Example (not currently implemented)
function invoicenow_wordpress_plugin_deactivate() {
    // Unschedule any background jobs
    as_unschedule_all_actions( 'invoicenow_sync_job' );
}
```

This ensures background tasks don't run after deactivation.

---

## Admin Notes (Future)

If admin notices are added in future versions:

### Cleanup for Admin Notes

```php
// Example (not currently implemented)
function invoicenow_wordpress_plugin_uninstall() {
    // Delete admin notes
    delete_posts( array(
        'post_type' => 'wc_admin_note',
        'meta_key'  => 'invoicenow_note',
    ) );
}
```

This removes any informational notices shown to admins.

---

## Troubleshooting

### Plugin Won't Deactivate

**Symptoms:** Plugin stays active after clicking deactivate

**Solutions:**
1. Clear browser cache
2. Check for PHP errors in error log
3. Try different browser
4. Verify WooCommerce is active

### Settings Not Removed After Uninstall

**Symptoms:** Settings remain in database after uninstall

**Solutions:**
1. Verify plugin was actually uninstalled (check plugins page)
2. Check database for orphaned options
3. Manually remove with database admin tool:
   ```sql
   DELETE FROM wp_options WHERE option_name = 'invoicenow_api_settings';
   ```

### Order Data Lost After Uninstall

**Symptoms:** Orders missing after uninstall

**Should not happen**, but if it does:

1. Restore from backup
2. Contact hosting support
3. Report issue on GitHub

---

## Summary

| Action | WooCommerce Orders | Invoices | Settings | Invoice Links |
|--------|-------------------|----------|----------|----------------|
| **Deactivate** | ✅ Preserved | ✅ Preserved | ✅ Preserved | ✅ Preserved |
| **Reactivate** | ✅ Intact | ✅ Intact | ✅ Available | ✅ Functional |
| **Uninstall** | ✅ Preserved | ✅ Preserved* | ❌ Removed | ❌ Removed |

*Invoices remain in Invoice Now backend, only WordPress links removed

---

**Version:** 0.1.0
**Last Updated:** 2025
**WooCommerce Compatibility:** 3.0+
