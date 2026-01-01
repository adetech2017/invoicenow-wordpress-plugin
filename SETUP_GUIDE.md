# Invoice Now WordPress Plugin - Setup Guide

A comprehensive guide to setting up the Invoice Now WordPress plugin for seamless invoice management with your WooCommerce store.

## Quick Start (5 Minutes)

### Step 1: Get Your API Credentials

1. Log in to your [Invoice Now Dashboard](https://app.invoicenow.com)
2. Navigate to **Settings** → **Developer** → **API Keys**
3. Click **Create New API Key** or use an existing key
4. Copy and save:
   - API Base URL (e.g., `http://127.0.0.1:8082`)
   - API Key
   - Tenant ID

### Step 2: Install the Plugin

1. Download the plugin to your WordPress `wp-content/plugins/` directory
2. In WordPress Admin, go to **Plugins**
3. Find "Invoice Now WordPress Plugin"
4. Click **Activate**

### Step 3: Configure Settings

1. In WordPress Admin, go to **WooCommerce** → **Invoice Now Settings**
2. Fill in your API credentials:
   - **API URL**: Your Invoice Now backend URL
   - **API Key**: Your API key from step 1
   - **Tenant ID**: Your tenant ID
   - **Enable WooCommerce Sync**: ✓ Check this box

3. Click **Test Connection** to verify
4. Click **Save Changes**

✅ Done! Your plugin is now configured.

---

## Detailed Setup Instructions

### Prerequisites

Before you begin, ensure you have:

- **WordPress 5.0+** installed and running
- **WooCommerce 3.0+** installed and activated
- **PHP 7.4+** on your server
- **Active Invoice Now account** with API access
- **Admin access** to WordPress

### Installation

#### Option A: Manual Installation

1. **Download the plugin**
   ```bash
   cd /path/to/wordpress/wp-content/plugins/
   git clone https://github.com/yourusername/invoicenow-wordpress-plugin.git
   ```

2. **Install PHP dependencies**
   ```bash
   cd invoicenow-wordpress-plugin
   composer install
   ```

3. **Activate in WordPress**
   - Go to **WordPress Admin** → **Plugins**
   - Find "Invoice Now WordPress Plugin"
   - Click **Activate**

#### Option B: Upload via WordPress Admin

1. Go to **WordPress Admin** → **Plugins** → **Add New**
2. Click **Upload Plugin**
3. Select the plugin zip file
4. Click **Install Now**
5. Click **Activate Plugin**

### Configuration

#### Getting Your API Credentials

1. **Access Invoice Now Dashboard**
   - Go to [Invoice Now](https://app.invoicenow.com)
   - Log in with your account

2. **Navigate to Developer Settings**
   - Click **Settings** (bottom left)
   - Click **Developer**
   - Click **API Keys**

3. **Create or Copy API Key**
   - If you don't have an API key:
     - Click **Create New API Key**
     - Give it a name (e.g., "WordPress Plugin")
     - Click **Create**
   - Copy the following:
     - **API Base URL** (e.g., `http://127.0.0.1:8082`)
     - **API Key** (long string)
     - **Tenant ID** (from your account settings)

#### Configure the Plugin

1. **Open Settings Page**
   - In WordPress Admin, go to **WooCommerce**
   - Click **Invoice Now Settings**

2. **Fill in API Settings**
   ```
   API URL: http://127.0.0.1:8082
   API Key: your_api_key_here
   Tenant ID: your_tenant_id_here
   ```

3. **Enable WooCommerce Sync** (optional)
   - Check the box to automatically create invoices from orders
   - Leave unchecked if you want to create invoices manually

4. **Test Your Connection**
   - Click the **Test Connection** button
   - You should see a success message
   - If it fails, check your credentials and try again

5. **Save Settings**
   - Click **Save Changes**
   - You should see "Settings saved" message

---

## Using the Plugin

### Automatic Invoice Creation

If you enabled "WooCommerce Sync", invoices are created automatically:

1. Customer places an order on your store
2. Plugin automatically creates an invoice in Invoice Now
3. Invoice ID is stored in the order (visible in order notes)

**Invoice Status Mapping:**
- Order Status: `pending` → Invoice Status: `DRAFT`
- Order Status: `processing` → Invoice Status: `SENT`
- Order Status: `completed` → Invoice Status: `PAID`
- Order Status: `cancelled` → Invoice Status: `CANCELLED`

### Manual Invoice Creation

To create invoices manually:

1. Go to **WooCommerce** → **Orders**
2. Open the order
3. Scroll to "Invoice Now" section
4. Click **Create Invoice** button
5. Invoice will appear in your Invoice Now dashboard

### Display Invoices on Frontend

#### Show All Customer Invoices

Add this shortcode to any page:

```
[invoicenow_invoices_list limit="20"]
```

Customers will see a table of their invoices when logged in.

#### Show Specific Order Invoice

Add this shortcode to your order confirmation page:

```
[invoicenow_order_invoice]
```

Or with a specific order:

```
[invoicenow_order_invoice order_id="123"]
```

#### Show Specific Invoice

Add this shortcode with an invoice ID:

```
[invoicenow_invoice id="invoice-uuid-here"]
```

---

## Common Tasks

### Create API Key

1. Log in to Invoice Now
2. Go to **Settings** → **Developer** → **API Keys**
3. Click **Create New API Key**
4. Choose a name and scope
5. Click **Create**
6. Copy the key (it won't show again)

### Reset Plugin Settings

1. Go to **WooCommerce** → **Invoice Now Settings**
2. Clear the fields
3. Click **Save Changes**
4. Re-enter your credentials

### View Invoice Logs

1. Go to **WooCommerce** → **Orders**
2. Open any order
3. Scroll to order notes
4. You'll see invoice creation/update notes

### Sync Existing Orders

Currently, the plugin only syncs orders created after activation. To sync existing orders:

1. Go to each order
2. Click **Create Invoice** in the Invoice Now section
3. Repeat for all orders

(A bulk sync feature is coming in a future update)

---

## Troubleshooting

### Connection Test Fails

**Problem:** "Connection failed" when testing API

**Solutions:**
1. Check API URL is correct (no trailing slash)
   - ✓ `http://127.0.0.1:8082`
   - ✗ `http://127.0.0.1:8082/`

2. Verify API Key is correct
   - Copy directly from Invoice Now, don't modify
   - Check for extra spaces

3. Verify Tenant ID matches
   - Find in Invoice Now Settings → Organization
   - It's a UUID-like string

4. Check if Invoice Now server is running
   - Try visiting the API URL in a browser
   - Should see API documentation

5. Check firewall/network
   - Ensure your server can reach the Invoice Now server
   - Check if there's a VPN or proxy blocking traffic

**Test locally:**
```bash
curl -H "Authorization: Bearer YOUR_API_KEY" \
     http://127.0.0.1:8082/api/v1/invoices?skip=0&limit=1
```

### Invoices Not Creating

**Problem:** Orders are placed but no invoices created in Invoice Now

**Solutions:**
1. **Verify WooCommerce Sync is enabled**
   - Go to **WooCommerce** → **Invoice Now Settings**
   - Check "Enable WooCommerce Sync" is checked

2. **Check if API is configured**
   - All three fields (URL, Key, Tenant ID) should be filled
   - Test connection should succeed

3. **Check order details**
   - Order must have a valid customer email
   - Order must have items with prices
   - Order status should not be "cancelled"

4. **Check PHP error logs**
   - Look in `wp-content/debug.log`
   - Enable debug logging:
     ```php
     // In wp-config.php
     define( 'WP_DEBUG', true );
     define( 'WP_DEBUG_LOG', true );
     ```

5. **Check order notes**
   - Open the order in WordPress
   - Look for notes about invoice creation
   - Should say "Invoice created in Invoice Now: [ID]"

### Shortcodes Not Working

**Problem:** Shortcodes display as plain text or not showing

**Solutions:**
1. **Verify plugin is activated**
   - Go to **Plugins**
   - Look for "Invoice Now WordPress Plugin"
   - Should say "Activate" link removed (meaning it's active)

2. **Check page content type**
   - Shortcodes only work in Pages/Posts
   - Not in widgets by default
   - Use "Shortcode" widget if needed

3. **Verify invoice exists**
   - Go to Invoice Now dashboard
   - Check invoice ID matches
   - Invoice might be in a different tenant

4. **Clear WordPress cache** (if using caching plugin)
   - Go to plugin settings
   - Click "Clear Cache"

5. **Check user permissions**
   - User must be logged in for some shortcodes
   - Public orders need to be publicly visible

### API Returns 401 Unauthorized

**Problem:** "401 Unauthorized" error

**Solutions:**
1. API key is invalid or expired
   - Generate a new API key in Invoice Now
   - Update plugin settings

2. API key has wrong permissions
   - Regenerate with full access scope

3. Tenant ID mismatch
   - Verify Tenant ID in settings

### API Returns 404 Not Found

**Problem:** "404 Not Found" error

**Solutions:**
1. API URL is incorrect
   - Should be base URL only: `http://127.0.0.1:8082`
   - Don't include `/api/v1` in the settings

2. Invoice Now server is not running
   - Start the Invoice Now backend
   - Verify it's listening on the correct port

3. Server firewall blocking requests
   - Check network connectivity
   - Allow outbound traffic to API server

---

## Security Best Practices

### Protecting Your API Key

1. **Don't share your API key**
   - Never post it in public forums
   - Don't commit it to version control

2. **Use environment variables** (advanced)
   - If possible, set API key via environment variables
   - Not included in plugin settings

3. **Regenerate keys regularly**
   - Create new keys periodically
   - Delete old unused keys from Invoice Now

4. **Monitor API usage**
   - Check Invoice Now logs
   - Watch for unusual activity

5. **Keep WordPress updated**
   - Regular WordPress updates include security patches
   - Install updates promptly

### Database Security

The plugin stores API key in WordPress options table:

```sql
SELECT * FROM wp_options WHERE option_name = 'invoicenow_api_settings';
```

This is protected by:
- WordPress database access controls
- Proper escaping and sanitization
- No sensitive logs of API key

---

## Advanced Configuration

### Development Environment

If developing or testing:

```bash
# Install all dependencies
composer install
npm install

# Start WordPress with wp-env
wp-env start

# Access at http://localhost:8888
# Username: admin
# Password: password

# Build assets
npm run build

# Stop environment
wp-env stop
```

### Logging

Enable detailed logging:

```php
// In wp-config.php
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );
define( 'WP_DEBUG_DISPLAY', false );
```

Logs appear in `wp-content/debug.log`

### Database Queries

View how plugin stores data:

```php
// Get all settings
$settings = get_option( 'invoicenow_api_settings' );
print_r( $settings );

// Get invoice for specific order
$invoice_id = get_post_meta( 123, '_invoicenow_invoice_id', true );
echo $invoice_id;
```

---

## Getting Help

### Check These First

1. **README.md** - Full documentation
2. **Settings page** - Verify all settings are correct
3. **Order notes** - Look for error messages
4. **WordPress debug log** - Check for PHP errors

### Contact Support

For issues:

1. Include Invoice Now API version
2. Include WordPress and WooCommerce versions
3. Include PHP version
4. Provide error messages from debug log
5. Describe what you were trying to do

### Report Bugs

If you find a bug:

1. Verify it's reproducible
2. Check it's not listed in known issues
3. Provide steps to reproduce
4. Include error messages
5. Submit on GitHub Issues

---

## Next Steps

- [ ] Install and activate the plugin
- [ ] Configure API settings
- [ ] Test the connection
- [ ] Create a test order
- [ ] Verify invoice appears in Invoice Now
- [ ] Add shortcodes to pages
- [ ] Test invoice display on frontend
- [ ] Enable automatic sync
- [ ] Monitor for any errors

---

## FAQ

**Q: Will existing orders be synced?**
A: No, only new orders created after plugin activation. To sync existing orders, manually create invoices from each order.

**Q: Can I use multiple Invoice Now accounts?**
A: The plugin supports one tenant per WordPress installation. For multiple tenants, use separate WordPress installations.

**Q: Do I need WooCommerce?**
A: The sync feature requires WooCommerce. Shortcodes work standalone with manual invoice IDs.

**Q: Is my API key secure?**
A: Yes, it's stored encrypted in the WordPress database. Never share your key publicly.

**Q: Can I cancel invoice sync?**
A: Yes, go to settings and uncheck "Enable WooCommerce Sync". Or disable the plugin.

**Q: What if I change my API key?**
A: Simply update it in plugin settings. The plugin will use the new key for all future requests.

**Q: Does this work with WordPress.com?**
A: No, WordPress.com doesn't allow plugins. Use self-hosted WordPress.org.

**Q: Can I use this on staging/development?**
A: Yes, but recommend using a separate Invoice Now account or tenant for testing.

---

## Version History

- **0.1.0** (Current)
  - Initial release
  - Automatic order to invoice sync
  - Frontend shortcodes
  - Admin settings page
  - WooCommerce integration

---

Happy invoicing! 🎉
