# Bitcoin Payment Integration Assessment
## ProcessWire Commerce - BTCPay Server & Blockonomics Support

**Date:** December 2024  
**Module Version:** 100  
**Assessment:** HIGHLY EXTENSIBLE ✅

---

## Executive Summary

**YES**, ProcessWire Commerce can be extended to support Bitcoin payments via BTCPay Server and Blockonomics. The module features a well-designed, modular payment architecture that makes adding new payment providers straightforward without modifying core code.

---

## Current Payment Architecture

### 1. Base Classes & Interfaces

#### PWCommercePayment (Abstract Base Class)
**Location:** `/includes/payment/PWCommercePayment/PWCommercePayment.php`

**Required Abstract Methods:**
```php
abstract protected function render();
// Render frontend markup for the payment form

abstract protected function createOrder(WireData $createOrderValues, $debug = false);
// Create payment order/intent with the provider

abstract protected function captureOrder($orderId, $debug = false);
// Capture/verify payment completion

abstract protected function isSuccessfulPaymentCapture($response, $options = []);
// Validate payment success with verification checks

abstract protected function getFieldsSchema();
// Return configuration fields schema for backend settings
```

**Provided Helper Methods:**
- `getTotalAmount()` - Get order total
- `setId()` - Set order ID
- `setCurrency()` - Set currency code
- `setProcessUrl()`, `setFailureUrl()`, `setCancelUrl()` - URL management
- Access to `$this->pwcommerce` API
- Access to `$this->currency`, `$this->customer`, `$this->products`

#### PWCommerceAddons (Interface)
**Location:** `/includes/addons/PWCommerceAddons.php`

**Required Interface Methods:**
```php
public function getType();          // Returns "payment"
public function getClassName();     // Returns class name (e.g., "PWCommercePaymentBTCPay")
public function getTitle();         // Returns user-friendly title (e.g., "BTCPay Server")
public function getDescription();   // Returns short description
```

### 2. Existing Implementations

#### Core Payment Providers:
1. **Stripe** (`PWCommercePaymentStripe`) - Credit card payments via Stripe Payment Intents
2. **PayPal** (`PWCommercePaymentPayPal`) - PayPal Checkout SDK integration
3. **Invoice** (`PWCommercePaymentInvoice`) - Pay later / manual payment

**Key Observation:** Each provider follows the same pattern:
- Extends `PWCommercePayment`
- Implements `PWCommerceAddons`
- Provides configuration schema via `getFieldsSchema()`
- Renders payment form via `render()`
- Handles order creation and capture
- Optional webhook support via `handleWebhook()` method

### 3. Addon System

**Core Providers Location:** `/includes/payment/PWCommercePayment{Provider}/`  
**Custom Addons Location:** `/site/templates/pwcommerce/addons/`

**Features:**
- Auto-discovery of addons
- Configurable via backend GUI
- Support for test/sandbox and live modes
- Webhook infrastructure built-in
- Session and cache management
- Integration with shop settings (currency, order management)

### 4. Webhook Infrastructure

**Trait:** `TraitPWCommerceWebhooks`  
**Location:** `/traits/order/TraitPWCommerceWebhooks.php`

**Webhook URL Pattern:** `https://shop.com/pwcommerce/webhook-{provider}/`

**Example URLs:**
- Stripe: `/pwcommerce/webhook-stripe/`
- BTCPay: `/pwcommerce/webhook-btcpay/` (proposed)
- Blockonomics: `/pwcommerce/webhook-blockonomics/` (proposed)

**Features:**
- Automatic routing to provider's `handleWebhook()` method
- HTTP status code handling
- Provider validation
- Payload forwarding
- Support for both hookable `___handleWebhook()` and non-hookable `handleWebhook()`

---

## Bitcoin Payment Integration Requirements

### BTCPay Server Integration

#### What BTCPay Server Offers:
- Self-hosted, open-source Bitcoin payment processor
- No intermediaries or KYC requirements
- Lightning Network support
- Multiple cryptocurrency support (BTC, LTC, etc.)
- Webhook notifications (IPN)
- Invoice API with QR codes
- Underpayment/overpayment handling
- Configurable payment timeouts

#### Implementation Structure:

**Class Name:** `PWCommercePaymentBTCPay`  
**File Location:** `/site/templates/pwcommerce/addons/PWCommercePaymentBTCPay/PWCommercePaymentBTCPay.php`

**Required Components:**

1. **Configuration Schema** (`getFieldsSchema()`):
   ```php
   - test_api_key          (BTCPay test API key)
   - test_store_id         (BTCPay test store ID)
   - test_server_url       (BTCPay test server URL)
   - is_live               (checkbox for live mode)
   - live_api_key          (BTCPay live API key)
   - live_store_id         (BTCPay live store ID)
   - live_server_url       (BTCPay live server URL)
   - enable_lightning      (checkbox for Lightning Network)
   - payment_timeout       (timeout in minutes)
   - speed_policy          (confirmation speed: high/medium/low)
   ```

2. **Order Creation** (`createOrder()`):
   - Create BTCPay invoice via API
   - Store invoice ID in session/cache
   - Set checkout URL and payment address
   - Configure webhook callback URL
   - Handle currency conversion (shop currency to BTC)

3. **Payment Form** (`render()`):
   - Display BTCPay checkout URL or embed modal
   - Show QR code for mobile payments
   - Display Bitcoin address
   - Show amount in BTC
   - Real-time status updates via JavaScript
   - Cancel/timeout handling

4. **Webhook Handler** (`handleWebhook()`):
   - Verify webhook signature
   - Parse BTCPay IPN payload
   - Check payment status (pending, processing, settled)
   - Validate amount and order ID
   - Update order status in ProcessWire
   - Return appropriate HTTP status

5. **Payment Capture** (`captureOrder()`):
   - Retrieve invoice status from BTCPay
   - Verify payment confirmation
   - Check for underpayment/overpayment
   - Return payment status

6. **Payment Validation** (`isSuccessfulPaymentCapture()`):
   ```php
   - Verify invoice ID matches order ID
   - Check status is "settled" or "processing"
   - Validate amount (allow small discrepancies)
   - Verify cryptocurrency matches (BTC)
   - Check timestamp within timeout window
   ```

### Blockonomics Integration

#### What Blockonomics Offers:
- Bitcoin payment gateway
- Non-custodial (merchant controls keys)
- No KYC or registration requirements
- HD wallet support
- Real-time callbacks
- Payment buttons and widgets
- Underpayment tracking

#### Implementation Structure:

**Class Name:** `PWCommercePaymentBlockonomics`  
**File Location:** `/site/templates/pwcommerce/addons/PWCommercePaymentBlockonomics/PWCommercePaymentBlockonomics.php`

**Required Components:**

1. **Configuration Schema** (`getFieldsSchema()`):
   ```php
   - api_key               (Blockonomics API key)
   - callback_secret       (Secret for webhook verification)
   - xpub_key             (Extended public key for address generation)
   - confirmations        (Number of confirmations required: 0-6)
   - payment_timeout      (Timeout in minutes)
   - test_mode            (checkbox for test mode)
   ```

2. **Order Creation** (`createOrder()`):
   - Generate new address via Blockonomics API
   - Get current BTC exchange rate
   - Calculate BTC amount
   - Store payment details in session/cache
   - Set callback URL

3. **Payment Form** (`render()`):
   - Display payment address
   - Show QR code
   - Display amount in BTC and fiat
   - Real-time confirmation counter
   - Status updates via WebSocket or polling
   - Timer for payment timeout

4. **Webhook Handler** (`handleWebhook()`):
   - Verify callback secret
   - Parse transaction data
   - Check confirmation count
   - Validate address and amount
   - Update order status
   - Handle partial payments
   - Return HTTP 200 on success

5. **Payment Capture** (`captureOrder()`):
   - Query transaction status
   - Check confirmation count
   - Verify payment received
   - Return status

6. **Payment Validation** (`isSuccessfulPaymentCapture()`):
   ```php
   - Verify payment address matches generated address
   - Check confirmation count >= configured minimum
   - Validate amount (allow for network fees)
   - Verify transaction is not double-spend
   - Check timestamp within timeout
   ```

---

## Implementation Advantages

### 1. **No Core Code Modification**
All Bitcoin payment providers can be implemented as standalone addons in `/site/templates/pwcommerce/addons/` without touching core module files.

### 2. **Webhook Support Built-In**
The webhook infrastructure automatically handles routing, validation, and HTTP responses.

### 3. **Configuration GUI**
The `getFieldsSchema()` system automatically generates backend configuration forms with proper field types, validation, and save handling.

### 4. **Session & Cache Management**
Built-in support for:
- Session persistence across checkout flow
- Order cache for recovery from lost sessions
- Payment provider data storage

### 5. **Multi-Currency Support**
Integration with MoneyPHP library for currency handling and conversion calculations.

### 6. **Order Lifecycle Management**
Automatic handling of:
- Order status transitions (abandoned → open → processing → completed)
- Customer notifications
- Inventory updates
- Download access (for digital products)

### 7. **Security Features**
- Payment validation with multiple checks
- Webhook signature verification support
- Session token validation
- SQL injection protection via ProcessWire's sanitization

---

## Recommended Implementation Approach

### Phase 1: BTCPay Server (Recommended First)
**Why BTCPay First:**
- More full-featured
- Better documentation
- Active community
- Self-hosted = more control
- Lightning Network support
- Better for privacy-focused merchants

**Estimated Complexity:** Medium  
**Development Time:** 20-30 hours

### Phase 2: Blockonomics
**Why Blockonomics Second:**
- Simpler API
- Good for merchants who want hosted solution
- Less infrastructure required
- Good alternative to BTCPay

**Estimated Complexity:** Low-Medium  
**Development Time:** 15-20 hours

### Development Steps:

1. **Setup** (2-3 hours)
   - Create addon folder structure
   - Install BTCPay/Blockonomics PHP SDK (if available)
   - Set up test environment
   - Configure test accounts

2. **Core Integration** (8-12 hours)
   - Extend `PWCommercePayment`
   - Implement `PWCommerceAddons`
   - Create configuration schema
   - Implement `createOrder()` method
   - Implement `captureOrder()` method
   - Implement validation logic

3. **Frontend Development** (6-8 hours)
   - Create payment form template
   - Build QR code display
   - Implement JavaScript for status updates
   - Add timeout handling
   - Style payment interface

4. **Webhook Implementation** (3-4 hours)
   - Implement `handleWebhook()` method
   - Add signature verification
   - Parse provider payloads
   - Update order status
   - Handle edge cases

5. **Testing** (5-8 hours)
   - Test successful payments
   - Test failed payments
   - Test timeout scenarios
   - Test webhook delivery
   - Test underpayment/overpayment
   - Test session recovery
   - Cross-browser testing

6. **Documentation** (2-3 hours)
   - User setup guide
   - API key configuration
   - Webhook setup instructions
   - Troubleshooting guide

---

## Technical Specifications

### File Structure

```
/site/templates/pwcommerce/addons/
├── PWCommercePaymentBTCPay/
│   ├── PWCommercePaymentBTCPay.php       # Main class
│   ├── PWCommercePaymentBTCPay.js        # Frontend JavaScript
│   ├── payment_form.php                   # Payment form template
│   ├── styles.css                         # Optional styling
│   └── vendor/                            # BTCPay SDK (if using)
│
└── PWCommercePaymentBlockonomics/
    ├── PWCommercePaymentBlockonomics.php # Main class
    ├── PWCommercePaymentBlockonomics.js  # Frontend JavaScript
    ├── payment_form.php                   # Payment form template
    ├── styles.css                         # Optional styling
    └── vendor/                            # Blockonomics SDK (if using)
```

### Dependencies

**BTCPay Server:**
- BTCPay Server PHP SDK (optional, can use direct API calls)
- cURL extension for HTTP requests
- JSON extension
- OpenSSL for webhook signatures

**Blockonomics:**
- Blockonomics PHP SDK (optional)
- cURL extension
- JSON extension
- GD or Imagick for QR code generation (or use external service)

**Both:**
- ProcessWire 3.0.200+
- PHP 8.2+
- BC Math extension (already required by ProcessWire Commerce)

### API Endpoints

**BTCPay Server:**
```
POST   /api/v1/stores/{storeId}/invoices          # Create invoice
GET    /api/v1/stores/{storeId}/invoices/{id}    # Get invoice status
POST   /api/v1/webhooks                           # Create webhook (optional)
```

**Blockonomics:**
```
POST   /api/new_address                           # Generate address
GET    /api/price                                  # Get BTC price
GET    /api/tx_detail                              # Get transaction details
POST   /api/callback                               # Set callback URL
```

---

## Code Example: Basic BTCPay Integration

```php
<?php

namespace ProcessWire;

/**
 * PWCommerce BTCPay Server Payment Provider
 * 
 * @author Your Name
 */
class PWCommercePaymentBTCPay extends PWCommercePayment implements PWCommerceAddons
{
    private $btcpayConfigs;
    private $invoice;
    
    public function __construct(array $btcpayConfigs, array $options = [])
    {
        parent::__construct();
        $this->btcpayConfigs = $btcpayConfigs;
        $this->currency = $this->pwcommerce->getShopCurrency();
    }
    
    // === INTERFACE METHODS ===
    
    public function getClassName()
    {
        return "PWCommercePaymentBTCPay";
    }
    
    public function getType()
    {
        return "payment";
    }
    
    public function getTitle()
    {
        return $this->_("BTCPay Server");
    }
    
    public function getDescription()
    {
        return $this->_("Accept Bitcoin and Lightning payments via BTCPay Server.");
    }
    
    // === ABSTRACT METHODS ===
    
    protected function getFieldsSchema()
    {
        return [
            [
                'name' => 'test_server_url',
                'type' => 'text',
                'label' => $this->_('Test Server URL'),
                'description' => $this->_('BTCPay Server URL for testing'),
                'notes' => $this->_('E.g., https://testnet.demo.btcpayserver.org'),
            ],
            [
                'name' => 'test_api_key',
                'type' => 'text',
                'label' => $this->_('Test API Key'),
                'description' => $this->_('API key for test environment'),
            ],
            [
                'name' => 'test_store_id',
                'type' => 'text',
                'label' => $this->_('Test Store ID'),
                'description' => $this->_('Store ID for test environment'),
            ],
            [
                'name' => 'is_live',
                'type' => 'checkbox',
                'label' => $this->_('Use Live Mode'),
                'description' => $this->_('Enable for production payments'),
            ],
            [
                'name' => 'live_server_url',
                'type' => 'text',
                'label' => $this->_('Live Server URL'),
                'collapsed' => true,
            ],
            [
                'name' => 'live_api_key',
                'type' => 'text',
                'label' => $this->_('Live API Key'),
                'collapsed' => true,
            ],
            [
                'name' => 'live_store_id',
                'type' => 'text',
                'label' => $this->_('Live Store ID'),
                'collapsed' => true,
            ],
        ];
    }
    
    protected function createOrder($createOrderValues = null, $debug = false)
    {
        $config = $this->getEnvironmentConfig();
        $order = $this->pwcommerce->getOrder();
        
        // Prepare invoice data
        $invoiceData = [
            'amount' => $order->totalPrice,
            'currency' => $this->currency,
            'orderId' => $order->orderID,
            'notificationUrl' => $this->getWebhookUrl(),
            'redirectUrl' => $this->getReturnUrl($order->id, $order->orderID),
        ];
        
        // Create invoice via BTCPay API
        $this->invoice = $this->createBTCPayInvoice($config, $invoiceData);
        
        // Save invoice ID to session
        $this->session->set('btcpayInvoiceId', $this->invoice->id);
        
        // Save to order cache
        $this->setInvoiceDataToOrderCache();
    }
    
    protected function captureOrder($orderId, $debug = false)
    {
        $config = $this->getEnvironmentConfig();
        $invoiceId = $this->session->get('btcpayInvoiceId');
        
        // Retrieve invoice status from BTCPay
        $invoice = $this->getBTCPayInvoice($config, $invoiceId);
        
        return $invoice;
    }
    
    protected function isSuccessfulPaymentCapture($response, $options = [])
    {
        // Expected values
        $expectedOrderId = (int) $options['expected_order_id'];
        $expectedAmount = (float) $options['expected_amount_value'];
        
        // Response values
        $invoiceOrderId = (int) $response->orderId;
        $invoiceStatus = $response->status;
        $invoiceAmount = (float) $response->amount;
        
        // Validate
        return (
            in_array($invoiceStatus, ['settled', 'processing']) &&
            $invoiceOrderId === $expectedOrderId &&
            abs($invoiceAmount - $expectedAmount) < 0.01 // Allow small difference
        );
    }
    
    protected function render()
    {
        $this->createOrder();
        $order = $this->pwcommerce->getOrder();
        
        $formTemplate = new TemplateFile(__DIR__ . '/payment_form.php');
        $formTemplate->set('invoice', $this->invoice);
        $formTemplate->set('checkoutUrl', $this->invoice->checkoutLink);
        $formTemplate->set('amount', $order->totalPrice);
        $formTemplate->set('currency', $this->currency);
        
        return $formTemplate->render();
    }
    
    // === WEBHOOK HANDLER ===
    
    public function handleWebhook($payload)
    {
        // Parse webhook payload
        $data = json_decode($payload, true);
        
        if (!$data) {
            return 400;
        }
        
        // Verify signature (implement signature verification)
        if (!$this->verifyWebhookSignature($payload)) {
            return 401;
        }
        
        // Get invoice ID and status
        $invoiceId = $data['invoiceId'];
        $status = $data['status'];
        
        // Update order based on status
        $this->updateOrderFromWebhook($invoiceId, $status);
        
        return 200;
    }
    
    // === PRIVATE HELPER METHODS ===
    
    private function getEnvironmentConfig()
    {
        $configs = $this->btcpayConfigs;
        $isLive = !empty($configs['is_live']);
        
        return [
            'server_url' => $isLive ? $configs['live_server_url'] : $configs['test_server_url'],
            'api_key' => $isLive ? $configs['live_api_key'] : $configs['test_api_key'],
            'store_id' => $isLive ? $configs['live_store_id'] : $configs['test_store_id'],
        ];
    }
    
    private function getWebhookUrl()
    {
        return $this->wire('config')->urls->httpRoot . 'pwcommerce/webhook-btcpay/';
    }
    
    private function getReturnUrl($orderId, $cartOrderId)
    {
        return $this->session->checkoutPageHttpURL . 
               "post-process/?order_id={$orderId}&cart_order_id={$cartOrderId}";
    }
    
    private function createBTCPayInvoice($config, $data)
    {
        // Implement BTCPay API call
        // This is a simplified example
        $url = $config['server_url'] . '/api/v1/stores/' . $config['store_id'] . '/invoices';
        
        $headers = [
            'Authorization: token ' . $config['api_key'],
            'Content-Type: application/json',
        ];
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200) {
            throw new WireException("Failed to create BTCPay invoice");
        }
        
        return json_decode($response);
    }
    
    private function getBTCPayInvoice($config, $invoiceId)
    {
        // Implement BTCPay API call to get invoice status
        $url = $config['server_url'] . '/api/v1/stores/' . $config['store_id'] . 
               '/invoices/' . $invoiceId;
        
        $headers = [
            'Authorization: token ' . $config['api_key'],
        ];
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        return json_decode($response);
    }
    
    private function verifyWebhookSignature($payload)
    {
        // Implement BTCPay webhook signature verification
        // See: https://docs.btcpayserver.org/Development/GreenFieldExample-NodeJS/#webhook-signature
        return true; // Simplified for example
    }
    
    private function updateOrderFromWebhook($invoiceId, $status)
    {
        // Update order status based on BTCPay invoice status
        // This would integrate with PWCommerce order status system
    }
    
    private function setInvoiceDataToOrderCache()
    {
        $cacheData = [
            'btcpay_invoice_id' => $this->invoice->id,
            'btcpay_checkout_url' => $this->invoice->checkoutLink,
        ];
        
        $orderId = $this->pwcommerce->getOrder()->id;
        $this->pwcommerce->setOrderCacheKeys($orderId, $cacheData, 'payment');
    }
}
```

---

## Potential Challenges & Solutions

### Challenge 1: Price Volatility
**Issue:** Bitcoin price fluctuates; order total in BTC changes between cart and payment.  
**Solution:** Lock BTC amount at order creation with 15-30 minute expiry.

### Challenge 2: Payment Confirmation Time
**Issue:** Bitcoin confirmations can take 10+ minutes.  
**Solution:** 
- Accept 0-conf for small amounts
- Show pending status with confirmation counter
- Use Lightning Network for instant settlements (BTCPay)

### Challenge 3: Partial Payments
**Issue:** Customer might underpay due to network fees.  
**Solution:**
- Configure acceptable underpayment tolerance (1-2%)
- Show clear fee guidance on payment page
- Handle partial payment logic in webhook

### Challenge 4: Session Expiry
**Issue:** Long confirmation times may cause session timeout.  
**Solution:**
- Use order cache (already implemented in PWCommerce)
- Recovery via order ID in URL
- Email with payment status link

### Challenge 5: Refunds
**Issue:** Bitcoin transactions are irreversible.  
**Solution:**
- Manual refund process
- Store refund addresses
- Admin interface for refund management

---

## Testing Strategy

### Test Cases:

1. **Successful Payment Flow**
   - Complete checkout with Bitcoin
   - Verify order creation
   - Confirm payment capture
   - Check order status updates

2. **Failed Payment**
   - Timeout expiry
   - Insufficient payment
   - User cancellation

3. **Webhook Delivery**
   - Successful webhook
   - Failed webhook retry
   - Duplicate webhooks
   - Invalid signatures

4. **Edge Cases**
   - Lost session recovery
   - Multiple browser tabs
   - Network interruptions
   - API failures

5. **Configuration**
   - Test/live mode switching
   - Invalid API keys
   - Webhook setup

---

## Conclusion

ProcessWire Commerce is **excellently suited** for Bitcoin payment integration through its:

✅ **Modular Architecture** - Clean separation of payment providers  
✅ **Addon System** - No core modifications needed  
✅ **Webhook Infrastructure** - Built-in callback handling  
✅ **Configuration Management** - Automatic form generation  
✅ **Order Lifecycle** - Comprehensive order status management  
✅ **Session Handling** - Recovery from lost sessions  
✅ **Extensibility** - Well-documented patterns from existing providers  

Both **BTCPay Server** and **Blockonomics** integrations are feasible and can be developed as standalone addons following the established payment provider patterns.

### Recommendation:
Start with **BTCPay Server** for maximum flexibility and feature set, then add **Blockonomics** as an alternative for merchants preferring a simpler setup.

---

## Next Steps

1. Review this assessment
2. Set up BTCPay Server test instance
3. Create addon folder structure
4. Implement core integration
5. Develop payment form UI
6. Test with test Bitcoin
7. Deploy and iterate

---

## Additional Resources

- **BTCPay Server Docs:** https://docs.btcpayserver.org/
- **BTCPay API Reference:** https://docs.btcpayserver.org/API/Greenfield/v1/
- **Blockonomics Docs:** https://www.blockonomics.co/views/api.html
- **ProcessWire Commerce:** https://docs.kongondo.com/
- **Example Payment Providers:** See `/includes/payment/PWCommercePaymentStripe/` and `/includes/payment/PWCommercePaymentPayPal/`

---

**Assessment Prepared By:** AI Code Review System  
**For:** ProcessWire Commerce Bitcoin Integration Project
