# BTCPay Server Payment Provider for ProcessWire Commerce

Accept Bitcoin and Lightning Network payments through BTCPay Server - a free, open-source, self-hosted cryptocurrency payment processor.

## Features

✅ **Bitcoin Payments** - Accept BTC payments on-chain  
✅ **Lightning Network** - Instant, low-fee payments  
✅ **Self-Hosted** - Complete control over your payment infrastructure  
✅ **No KYC** - Privacy-preserving, no intermediaries  
✅ **Webhook Support** - Real-time payment notifications  
✅ **Test Mode** - Sandbox environment for testing  
✅ **Configurable** - Flexible confirmation policies and timeouts  
✅ **Session Recovery** - Handle lost sessions gracefully  

## Requirements

- **ProcessWire Commerce** 100+
- **ProcessWire** 3.0.200+
- **PHP** 8.2+ with cURL and JSON extensions
- **BTCPay Server** instance (self-hosted or third-party)

## Installation

### 1. Copy Files

This addon should be located at:
```
/site/templates/pwcommerce/addons/PWCommercePaymentBTCPay/
```

Files structure:
```
PWCommercePaymentBTCPay/
├── PWCommercePaymentBTCPay.php       # Main payment class
├── PWCommercePaymentBTCPay.js        # Frontend JavaScript
├── payment_form.php                   # Payment form template
└── README.md                          # This file
```

### 2. Enable Addons Feature

1. Log in to ProcessWire Commerce admin
2. Go to **Shop** → **General Settings**
3. Enable the **Addons** feature
4. Save settings

### 3. Create Addons Folder (if not exists)

If you haven't created the addons folder yet:
```bash
mkdir -p /site/templates/pwcommerce/addons/
```

### 4. Activate BTCPay Payment Provider

1. Navigate to **Shop** → **Settings** → **Addons**
2. Find **BTCPay Server** in the available addons list
3. Click **Activate**
4. Go to **Shop** → **Settings** → **Payment Providers**
5. Find **BTCPay Server** and click to configure

## BTCPay Server Setup

### Option 1: Self-Hosted BTCPay Server

**Recommended for:** Production use, maximum control, privacy

1. **Set up BTCPay Server:**
   - Follow the official guide: https://docs.btcpayserver.org/Deployment/
   - Recommended: Use Docker deployment on a VPS
   - Alternative: Use third-party host (see Option 2)

2. **Create a Store:**
   - Log in to your BTCPay Server dashboard
   - Click **Create Store**
   - Enter store name and save
   - Note your **Store ID** (found in Store Settings → General)

3. **Configure Wallet:**
   - Go to **Store Settings** → **Wallet**
   - Set up Bitcoin wallet (on-chain)
   - Optionally set up Lightning Network node

4. **Create API Key:**
   - Go to **Account** → **Manage Account** → **API Keys**
   - Click **Generate Key**
   - Label: "ProcessWire Commerce"
   - Permissions required:
     - ✅ `btcpay.store.canviewinvoices`
     - ✅ `btcpay.store.cancreateinvoice`
     - ✅ `btcpay.store.webhooks.canmodifywebhooks`
   - Save and copy the API key securely

### Option 2: Third-Party Hosted BTCPay

**Recommended for:** Testing, small merchants without technical expertise

Popular third-party hosts:
- Voltage: https://voltage.cloud/
- LunaNode: https://docs.btcpayserver.org/Deployment/LunaNode/
- Others: https://directory.btcpayserver.org/filter/hosts

Steps:
1. Sign up with a BTCPay hosting provider
2. Create a store
3. Generate API key (same as Option 1, step 4)

### Option 3: Testnet (For Development/Testing)

1. Use BTCPay Server's public testnet demo:
   - URL: `https://testnet.demo.btcpayserver.org`
   - Register for free account
   - No real Bitcoin required

2. Get testnet Bitcoin:
   - https://testnet-faucet.com/btc-testnet/
   - https://bitcoinfaucet.uo1.net/

## Configuration

### 1. Test/Sandbox Settings

In ProcessWire Commerce admin, configure BTCPay Server:

**Test Server URL:**
```
https://testnet.demo.btcpayserver.org
```

**Test API Key:**
```
[Your testnet API key from BTCPay]
```

**Test Store ID:**
```
[Your testnet store ID from BTCPay]
```

### 2. Live/Production Settings

**✅ Use Live Mode:** Check this box when ready for production

**Live Server URL:**
```
https://your-btcpay-server.com
```
or
```
https://your-subdomain.voltage.cloud
```

**Live API Key:**
```
[Your production API key - keep secret!]
```

**Live Store ID:**
```
[Your production store ID]
```

### 3. Payment Settings

**Invoice Expiry (minutes):**
- Default: `15` minutes
- Range: 1-1440 minutes (24 hours)
- Recommendation: 15-30 minutes for standard items

**Enable Lightning Network:**
- ✅ Check if Lightning is configured on your BTCPay Server
- Provides instant confirmations and lower fees

**Confirmation Speed:**
- **High Speed (0 confirmations):** Instant acceptance, suitable for low-value items (<$50)
- **Medium Speed (1 confirmation):** ~10 minutes, recommended for most items
- **Low Speed (2+ confirmations):** ~20+ minutes, for high-value items

### 4. Webhook Configuration (Optional but Recommended)

Webhooks provide real-time payment notifications.

1. In BTCPay Server, go to **Store Settings** → **Webhooks**
2. Click **Create Webhook**
3. Configure:
   - **Payload URL:** `https://your-shop.com/pwcommerce/webhook-btcpay/`
   - **Events:** Select all invoice-related events
   - **Secret:** Generate a random secret (optional)
4. Save webhook
5. Copy the **Secret** if generated
6. Add to ProcessWire Commerce addon settings (future enhancement)

## Usage

### Customer Payment Flow

1. Customer adds items to cart
2. Customer proceeds to checkout
3. Customer selects **BTCPay Server** as payment method
4. Customer clicks **Pay with Bitcoin**
5. Customer is redirected to BTCPay checkout page
6. Customer chooses payment method:
   - **On-Chain:** Copy address or scan QR code, send Bitcoin
   - **Lightning:** Scan Lightning invoice or copy payment request
7. Payment is detected by BTCPay Server
8. Customer is redirected back to shop after payment
9. Order is confirmed when payment reaches required confirmations

### Merchant Order Management

Orders paid with BTCPay will show:
- Payment method: "BTCPay Server"
- Transaction ID: Bitcoin transaction hash
- Status: Processing → Completed (based on confirmations)

### Handling Payment Issues

**Customer says payment is not confirmed:**
1. Check BTCPay Server dashboard for invoice status
2. Check Bitcoin block explorer for transaction confirmations
3. Verify webhook delivery (if configured)
4. Manually update order status if needed

**Invoice expired:**
- Customer must restart checkout process
- Original cart is preserved

**Underpayment (network fees):**
- BTCPay allows small underpayments (usually 1-2%)
- Check BTCPay invoice for "PartiallyPaid" status
- Decide to accept or request additional payment

## Testing

### Test Payment Flow

1. Enable test mode in settings
2. Create a test order in your shop
3. Select BTCPay Server payment
4. Use testnet Bitcoin to complete payment
5. Verify order status updates

### Get Testnet Bitcoin

- https://testnet-faucet.com/btc-testnet/
- https://bitcoinfaucet.uo1.net/
- https://testnet.help/en/btcfaucet/testnet

### Test Scenarios

✅ Successful payment  
✅ Expired invoice  
✅ Underpayment  
✅ Overpayment  
✅ Lightning payment (if enabled)  
✅ Session timeout during payment  
✅ Webhook delivery  

## Security Best Practices

1. **API Keys:**
   - Never commit API keys to version control
   - Use environment variables for production keys
   - Restrict API key permissions to minimum required

2. **Webhook Secrets:**
   - Always use webhook secrets in production
   - Verify signatures on all webhook requests

3. **HTTPS:**
   - Always use HTTPS in production
   - BTCPay requires HTTPS for webhook delivery

4. **Server Security:**
   - If self-hosting BTCPay, keep server updated
   - Use firewall rules
   - Regular backups of BTCPay data

5. **Wallet Security:**
   - Use hardware wallet for significant amounts
   - Enable xpub derivation for address generation
   - Never expose private keys

## Troubleshooting

### Issue: "Unable to create payment invoice"

**Causes:**
- Invalid API key
- API key lacking required permissions
- BTCPay Server unreachable
- Network/firewall issues

**Solutions:**
1. Verify API key is correct
2. Check API key permissions (see setup section)
3. Verify BTCPay Server URL is accessible
4. Check ProcessWire error logs: `/site/assets/logs/`
5. Check BTCPay Server logs

### Issue: "Invoice ID not found"

**Causes:**
- Session expired
- Cache cleared
- Direct URL access

**Solutions:**
- Order cache should recover automatically
- Check `/site/assets/cache/` permissions
- Verify order exists in admin

### Issue: "Payment not confirming"

**Causes:**
- Low network fee (transaction pending)
- Underpayment
- Webhook not configured/failing

**Solutions:**
1. Check transaction on Bitcoin block explorer
2. Verify transaction has required confirmations
3. Check BTCPay invoice status in dashboard
4. Configure webhooks for real-time updates
5. Manually update order status if confirmed

### Issue: "Webhook not working"

**Causes:**
- Incorrect webhook URL
- HTTPS not configured
- Firewall blocking BTCPay Server
- Invalid signature verification

**Solutions:**
1. Verify webhook URL: `https://your-shop.com/pwcommerce/webhook-btcpay/`
2. Ensure site uses HTTPS
3. Check server firewall rules
4. Test webhook manually from BTCPay dashboard
5. Check ProcessWire logs: `/site/assets/logs/btcpay-webhooks.txt`

### Issue: "Lightning payment not available"

**Causes:**
- Lightning not configured on BTCPay Server
- Lightning node offline
- Channel liquidity issues

**Solutions:**
1. Configure Lightning node in BTCPay Server
2. Ensure Lightning node is synced and online
3. Verify sufficient inbound liquidity
4. Consider using Lightning Service Provider (LSP)

## Advanced Configuration

### Custom Invoice Expiry Per Product

```php
// In your product template
$expiryMinutes = 30; // 30 minutes for this product
$page->set('btcpay_expiry', $expiryMinutes);
```

### Custom Return URLs

```php
// Hook into payment creation
wire()->addHookAfter('PWCommercePaymentBTCPay::prepareInvoiceData', function($event) {
    $data = $event->return;
    $data['checkout']['redirectURL'] = 'https://your-shop.com/custom-return-page/';
    $event->return = $data;
});
```

### Email Notifications

Configure in ProcessWire Commerce email settings to send:
- Payment received notification
- Payment confirmed notification
- Payment failed notification

## API Reference

### BTCPay Server API Documentation

- **Greenfield API:** https://docs.btcpayserver.org/API/Greenfield/v1/
- **Invoice Creation:** https://docs.btcpayserver.org/API/Greenfield/v1/#operation/Invoices_CreateInvoice
- **Webhooks:** https://docs.btcpayserver.org/Development/GreenFieldExample-NodeJS/#webhook-signature

### ProcessWire Commerce Hooks

```php
// Hook before invoice creation
wire()->addHookBefore('PWCommercePaymentBTCPay::createBTCPayInvoice', function($event) {
    $config = $event->arguments(0);
    $data = $event->arguments(1);
    // Modify $data as needed
});

// Hook after successful payment
wire()->addHookAfter('PWCommercePaymentBTCPay::isSuccessfulPaymentCapture', function($event) {
    $isSuccessful = $event->return;
    if ($isSuccessful) {
        // Custom logic after successful payment
    }
});
```

## Support

### Official Resources

- **BTCPay Server Docs:** https://docs.btcpayserver.org/
- **BTCPay Community:** https://chat.btcpayserver.org/
- **ProcessWire Commerce:** https://docs.kongondo.com/
- **ProcessWire Forum:** https://processwire.com/talk/

### Getting Help

1. Check this README first
2. Review BTCPay Server documentation
3. Check ProcessWire Commerce support forum
4. Review ProcessWire error logs
5. Test in sandbox/testnet mode first

### Reporting Issues

When reporting issues, include:
- ProcessWire version
- ProcessWire Commerce version
- PHP version
- BTCPay Server version
- Test vs Live mode
- Error messages from logs
- Steps to reproduce

## Roadmap

Future enhancements planned:
- [ ] Webhook signature configuration in UI
- [ ] Lightning address support
- [ ] Partial payment handling
- [ ] Refund management interface
- [ ] Multi-currency invoices
- [ ] BTCPay modal integration
- [ ] Point-of-sale (POS) mode
- [ ] Tipping/donations support

## Contributing

Contributions welcome! To contribute:
1. Fork the repository
2. Create feature branch
3. Make changes with tests
4. Submit pull request

## License

MIT License - see LICENSE file

## Credits

- **BTCPay Server:** https://btcpayserver.org/
- **ProcessWire Commerce:** https://docs.kongondo.com/
- **Bitcoin:** https://bitcoin.org/

## Changelog

### Version 1.0.0 (2024-12-27)
- Initial release
- Bitcoin on-chain payments
- Lightning Network support
- Webhook integration
- Test/Live mode configuration
- Session recovery
- Configurable confirmation policies

---

**Made with ⚡ by the ProcessWire Commerce Community**
