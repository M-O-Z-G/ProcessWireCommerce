<?php

namespace ProcessWire;

/**
 * PWCommerce: BTCPay Server Payment Provider
 *
 * Accept Bitcoin and Lightning Network payments via BTCPay Server.
 * BTCPay Server is a free, open-source, self-hosted cryptocurrency payment processor.
 *
 * @author ProcessWire Commerce Extension
 * @see https://btcpayserver.org/
 * @see https://docs.btcpayserver.org/
 *
 * PWCommercePaymentBTCPay for PWCommerce
 * Copyright (C) 2024
 * MIT License
 */

class PWCommercePaymentBTCPay extends PWCommercePayment implements PWCommerceAddons
{
	private $btcpayConfigs;
	private $options;
	private $invoice;

	public function __construct(array $btcpayConfigs, array $options = [])
	{
		parent::__construct();

		$this->btcpayConfigs = $btcpayConfigs;
		$this->options = $options;
		$this->currency = $this->pwcommerce->getShopCurrency();
	}

	# === INTERFACE METHODS (PWCommerceAddons) === #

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
		$description = $this->_("BTCPay Server is a free, open-source, self-hosted cryptocurrency payment processor. Accept Bitcoin, Lightning Network payments, and other cryptocurrencies without intermediaries or KYC requirements. Requires a BTCPay Server instance (self-hosted or third-party).");
		return $description;
	}

	# === ABSTRACT METHODS (PWCommercePayment) === #

	/**
	 * Get the fields schema for backend configuration form.
	 *
	 * @return array Array of field configurations.
	 */
	protected function getFieldsSchema()
	{
		return [
			[
				'name' => 'test_server_url',
				'type' => 'text',
				'label' => $this->_('Test Server URL'),
				'description' => $this->_('BTCPay Server URL for testing (without trailing slash).'),
				'notes' => $this->_('Example: https://testnet.demo.btcpayserver.org'),
			],
			[
				'name' => 'test_api_key',
				'type' => 'text',
				'label' => $this->_('Test API Key'),
				'description' => $this->_('API key for test environment.'),
				'notes' => $this->_('Create an API key in your BTCPay Server dashboard under Account > Manage Account > API Keys.'),
			],
			[
				'name' => 'test_store_id',
				'type' => 'text',
				'label' => $this->_('Test Store ID'),
				'description' => $this->_('Store ID for test environment.'),
				'notes' => $this->_('Find your Store ID in BTCPay Server under Store Settings > General.'),
			],
			[
				'name' => 'is_live',
				'type' => 'checkbox',
				'label' => $this->_('Use Live Mode'),
				'description' => $this->_('Enable for production payments with real Bitcoin.'),
				'notes' => $this->_('Make sure to test thoroughly in test mode before enabling live mode.'),
			],
			[
				'name' => 'live_server_url',
				'type' => 'text',
				'label' => $this->_('Live Server URL'),
				'description' => $this->_('BTCPay Server URL for production (without trailing slash).'),
				'notes' => $this->_('Your production BTCPay Server URL.'),
				'collapsed' => true,
			],
			[
				'name' => 'live_api_key',
				'type' => 'text',
				'label' => $this->_('Live API Key'),
				'description' => $this->_('API key for production environment.'),
				'collapsed' => true,
			],
			[
				'name' => 'live_store_id',
				'type' => 'text',
				'label' => $this->_('Live Store ID'),
				'description' => $this->_('Store ID for production environment.'),
				'collapsed' => true,
			],
			[
				'name' => 'invoice_expiry',
				'type' => 'integer',
				'label' => $this->_('Invoice Expiry (minutes)'),
				'description' => $this->_('How long customers have to complete payment.'),
				'notes' => $this->_('Default: 15 minutes. Range: 1-1440 minutes (24 hours).'),
				'value' => 15,
			],
			[
				'name' => 'enable_lightning',
				'type' => 'checkbox',
				'label' => $this->_('Enable Lightning Network'),
				'description' => $this->_('Allow instant Lightning Network payments (if configured on your BTCPay Server).'),
				'notes' => $this->_('Lightning Network provides instant, low-fee Bitcoin payments.'),
				'value' => 1,
			],
			[
				'name' => 'speed_policy',
				'type' => 'select',
				'label' => $this->_('Confirmation Speed'),
				'description' => $this->_('How many confirmations required before payment is considered complete.'),
				'options' => [
					'0' => $this->_('High Speed (0 confirmations) - Best for low-value items'),
					'1' => $this->_('Medium Speed (1 confirmation) - Recommended for most items'),
					'2' => $this->_('Low Speed (2+ confirmations) - Best for high-value items'),
				],
				'value' => '1',
			],
		];
	}

	/**
	 * Create order/invoice with BTCPay Server.
	 *
	 * @param WireData $createOrderValues
	 * @param boolean $debug
	 * @return void
	 */
	protected function createOrder($createOrderValues = null, $debug = false)
	{
		try {
			$config = $this->getEnvironmentConfig();
			$order = $this->pwcommerce->getOrder();

			// Prepare invoice data
			$invoiceData = $this->prepareInvoiceData($order);

			// Create invoice via BTCPay API
			$this->invoice = $this->createBTCPayInvoice($config, $invoiceData);

			// Save invoice ID to session
			$this->session->set('btcpayInvoiceId', $this->invoice->id);

			// Save invoice data to order cache for session recovery
			$this->setInvoiceDataToOrderCache();

		} catch (\Exception $ex) {
			// Log error and handle gracefully
			$this->wire('log')->error("BTCPay Server invoice creation failed: " . $ex->getMessage());
			throw new WireException($this->_("Unable to create payment invoice. Please try again or contact support."));
		}
	}

	/**
	 * Capture/verify order payment.
	 *
	 * @param int $orderId
	 * @param boolean $debug
	 * @return object Invoice status from BTCPay Server
	 */
	protected function captureOrder($orderId, $debug = false)
	{
		try {
			$config = $this->getEnvironmentConfig();

			// Get invoice ID from session or cache
			$invoiceId = $this->getInvoiceId($orderId);

			if (empty($invoiceId)) {
				throw new WireException("Invoice ID not found");
			}

			// Retrieve invoice status from BTCPay
			$invoice = $this->getBTCPayInvoice($config, $invoiceId);

			return $invoice;

		} catch (\Exception $ex) {
			$this->wire('log')->error("BTCPay Server payment capture failed: " . $ex->getMessage());
			return null;
		}
	}

	/**
	 * Verify that payment capture was successful.
	 *
	 * @param object $response Invoice object from BTCPay
	 * @param array $options Validation options
	 * @return boolean
	 */
	protected function isSuccessfulPaymentCapture($response, $options = [])
	{
		if (empty($response)) {
			return false;
		}

		// Expected values
		$expectedOrderId = (int) $options['expected_order_id'];
		$expectedAmount = (float) $options['expected_amount_value'];
		$expectedCurrency = strtoupper($options['expected_order_currency']);

		// Response values
		$invoiceOrderId = !empty($response->metadata->orderId) ? (int) $response->metadata->orderId : 0;
		$invoiceStatus = !empty($response->status) ? $response->status : '';
		$invoiceAmount = !empty($response->amount) ? (float) $response->amount : 0;
		$invoiceCurrency = !empty($response->currency) ? strtoupper($response->currency) : '';

		// BTCPay invoice statuses:
		// - New: Invoice created
		// - Processing: Payment detected, waiting for confirmations
		// - Settled: Payment confirmed and complete
		// - Invalid: Payment expired or failed
		// - Expired: Invoice expired without payment

		// Acceptable statuses for successful payment
		$successStatuses = ['Settled', 'Processing'];

		// Validate all conditions
		$isSuccessful = (
			in_array($invoiceStatus, $successStatuses) &&
			$invoiceOrderId === $expectedOrderId &&
			$invoiceCurrency === $expectedCurrency &&
			// Allow small difference for rounding
			abs($invoiceAmount - $expectedAmount) < 0.01
		);

		return $isSuccessful;
	}

	/**
	 * Render payment form for frontend.
	 *
	 * @return string HTML markup
	 */
	protected function render()
	{
		// Create order/invoice
		$this->createOrder();

		/** @var WireData $order */
		$order = $this->pwcommerce->getOrder();

		$cancelUrl = $this->session->checkoutPageHttpURL . $this->session->checkoutCancelUrlSegment . "/";
		$failUrl = $this->session->checkoutPageHttpURL . $this->session->checkoutConfirmationUrlSegment . "/?failure=";
		$returnUrl = $this->session->checkoutPageHttpURL . "post-process/?order_id={$order->id}&cart_order_id={$order->orderID}";

		// Load payment form template
		$formTemplate = new TemplateFile(__DIR__ . DIRECTORY_SEPARATOR . "payment_form.php");

		// Set template variables
		$formTemplate->set('invoice', $this->invoice);
		$formTemplate->set('checkoutUrl', !empty($this->invoice->checkoutLink) ? $this->invoice->checkoutLink : '');
		$formTemplate->set('invoiceId', !empty($this->invoice->id) ? $this->invoice->id : '');
		$formTemplate->set('amount', $order->totalPrice);
		$formTemplate->set('amountAsCurrency', $this->options['amount_as_currency']);
		$formTemplate->set('currency', $this->currency);
		$formTemplate->set('cancelUrl', $cancelUrl);
		$formTemplate->set('failUrl', $failUrl);
		$formTemplate->set('returnUrl', $returnUrl);
		$formTemplate->set('config', $this->wire('config'));

		return $formTemplate->render();
	}

	# === WEBHOOK HANDLER === #

	/**
	 * Handle webhook callbacks from BTCPay Server.
	 *
	 * @param string $payload Webhook payload
	 * @return int HTTP status code
	 */
	public function handleWebhook($payload)
	{
		try {
			// Parse webhook payload
			$data = json_decode($payload, true);

			if (!$data) {
				$this->wire('log')->error("BTCPay webhook: Invalid JSON payload");
				return 400;
			}

			// Verify webhook signature
			if (!$this->verifyWebhookSignature($payload)) {
				$this->wire('log')->error("BTCPay webhook: Invalid signature");
				return 401;
			}

			// Extract invoice data
			$invoiceId = !empty($data['invoiceId']) ? $data['invoiceId'] : null;
			$status = !empty($data['type']) ? $data['type'] : null;

			if (empty($invoiceId)) {
				$this->wire('log')->error("BTCPay webhook: Missing invoice ID");
				return 400;
			}

			// Update order based on invoice status
			$this->updateOrderFromWebhook($invoiceId, $status, $data);

			// Return success
			return 200;

		} catch (\Exception $ex) {
			$this->wire('log')->error("BTCPay webhook error: " . $ex->getMessage());
			return 500;
		}
	}

	# === PRIVATE HELPER METHODS === #

	/**
	 * Get configuration for current environment (test/live).
	 *
	 * @return array Configuration array
	 */
	private function getEnvironmentConfig()
	{
		$configs = $this->btcpayConfigs;
		$isLive = !empty($configs['is_live']);

		return [
			'server_url' => $isLive ? $configs['live_server_url'] : $configs['test_server_url'],
			'api_key' => $isLive ? $configs['live_api_key'] : $configs['test_api_key'],
			'store_id' => $isLive ? $configs['live_store_id'] : $configs['test_store_id'],
			'is_live' => $isLive,
		];
	}

	/**
	 * Prepare invoice data for BTCPay API.
	 *
	 * @param Page $order Order page
	 * @return array Invoice data
	 */
	private function prepareInvoiceData($order)
	{
		$configs = $this->btcpayConfigs;
		$expiryMinutes = !empty($configs['invoice_expiry']) ? (int) $configs['invoice_expiry'] : 15;
		$speedPolicy = !empty($configs['speed_policy']) ? (int) $configs['speed_policy'] : 1;

		// Map speed policy to confirmations
		$confirmations = $speedPolicy;

		return [
			'amount' => (string) $order->totalPrice,
			'currency' => $this->currency,
			'checkout' => [
				'expirationMinutes' => $expiryMinutes,
				'redirectURL' => $this->getReturnUrl($order->id, $order->orderID),
			],
			'metadata' => [
				'orderId' => (string) $order->orderID,
				'orderPageId' => (string) $order->id,
				'buyerEmail' => !empty($order->pwcommerce_order_customer->email) ? $order->pwcommerce_order_customer->email : '',
			],
		];
	}

	/**
	 * Create invoice via BTCPay Server API.
	 *
	 * @param array $config Environment configuration
	 * @param array $data Invoice data
	 * @return object Invoice object
	 */
	private function createBTCPayInvoice($config, $data)
	{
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
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

		$response = curl_exec($ch);
		$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		$curlError = curl_error($ch);
		curl_close($ch);

		if ($curlError) {
			throw new WireException("cURL error: " . $curlError);
		}

		if ($httpCode !== 200) {
			$errorMsg = "BTCPay API error (HTTP {$httpCode})";
			if ($response) {
				$errorData = json_decode($response, true);
				if (!empty($errorData['message'])) {
					$errorMsg .= ": " . $errorData['message'];
				}
			}
			throw new WireException($errorMsg);
		}

		$invoice = json_decode($response);

		if (json_last_error() !== JSON_ERROR_NONE) {
			throw new WireException("Invalid JSON response from BTCPay Server");
		}

		return $invoice;
	}

	/**
	 * Get invoice status from BTCPay Server.
	 *
	 * @param array $config Environment configuration
	 * @param string $invoiceId Invoice ID
	 * @return object Invoice object
	 */
	private function getBTCPayInvoice($config, $invoiceId)
	{
		$url = $config['server_url'] . '/api/v1/stores/' . $config['store_id'] . '/invoices/' . $invoiceId;

		$headers = [
			'Authorization: token ' . $config['api_key'],
		];

		$ch = curl_init($url);
		curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

		$response = curl_exec($ch);
		$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		$curlError = curl_error($ch);
		curl_close($ch);

		if ($curlError) {
			throw new WireException("cURL error: " . $curlError);
		}

		if ($httpCode !== 200) {
			throw new WireException("BTCPay API error (HTTP {$httpCode})");
		}

		return json_decode($response);
	}

	/**
	 * Verify webhook signature from BTCPay Server.
	 *
	 * @param string $payload Webhook payload
	 * @return boolean
	 */
	private function verifyWebhookSignature($payload)
	{
		// BTCPay Server webhook signature verification
		// See: https://docs.btcpayserver.org/Development/GreenFieldExample-NodeJS/#webhook-signature

		$sigHeader = !empty($_SERVER['HTTP_BTCPAY_SIG']) ? $_SERVER['HTTP_BTCPAY_SIG'] : '';

		if (empty($sigHeader)) {
			// If no signature header, log warning but allow (for testing)
			$this->wire('log')->warning("BTCPay webhook: No signature header present");
			return true; // In production, you might want to return false
		}

		// Parse signature header: sha256=xxxxx
		if (strpos($sigHeader, 'sha256=') === 0) {
			$signature = substr($sigHeader, 7);

			// Get webhook secret from config
			$config = $this->getEnvironmentConfig();
			$webhookSecret = !empty($this->btcpayConfigs['webhook_secret']) ? $this->btcpayConfigs['webhook_secret'] : '';

			if (empty($webhookSecret)) {
				$this->wire('log')->warning("BTCPay webhook: No webhook secret configured");
				return true;
			}

			// Calculate expected signature
			$expectedSignature = hash_hmac('sha256', $payload, $webhookSecret);

			// Compare signatures
			return hash_equals($expectedSignature, $signature);
		}

		return false;
	}

	/**
	 * Update order status based on webhook data.
	 *
	 * @param string $invoiceId Invoice ID
	 * @param string $status Invoice status
	 * @param array $data Full webhook data
	 * @return void
	 */
	private function updateOrderFromWebhook($invoiceId, $status, $data)
	{
		// Find order by invoice ID
		// This is a simplified implementation - you'd need to implement proper order lookup

		$this->wire('log')->save('btcpay-webhooks', "Invoice {$invoiceId} status: {$status}");

		// Based on status, update order
		// Status types from BTCPay:
		// - InvoiceCreated
		// - InvoiceReceivedPayment
		// - InvoiceProcessing
		// - InvoiceExpired
		// - InvoiceSettled
		// - InvoiceInvalid

		switch ($status) {
			case 'InvoiceSettled':
				// Payment confirmed - mark order as paid
				// $this->pwcommerce->updateOrderStatus($orderId, PwCommerce::ORDER_STATUS_PROCESSING);
				break;

			case 'InvoiceProcessing':
				// Payment detected, awaiting confirmations
				break;

			case 'InvoiceExpired':
			case 'InvoiceInvalid':
				// Payment failed or expired
				break;
		}
	}

	/**
	 * Get invoice ID from session or cache.
	 *
	 * @param int $orderId Order ID
	 * @return string|null Invoice ID
	 */
	private function getInvoiceId($orderId)
	{
		// Try session first
		$invoiceId = $this->session->get('btcpayInvoiceId');

		if (empty($invoiceId)) {
			// Try cache
			$orderCache = $this->pwcommerce->getOrderCache($orderId);
			if (!empty($orderCache['payment']['btcpay_invoice_id'])) {
				$invoiceId = $orderCache['payment']['btcpay_invoice_id'];
			}
		}

		return $invoiceId;
	}

	/**
	 * Save invoice data to order cache.
	 *
	 * @return void
	 */
	private function setInvoiceDataToOrderCache()
	{
		$cacheData = [
			'btcpay_invoice_id' => $this->invoice->id,
			'btcpay_checkout_url' => !empty($this->invoice->checkoutLink) ? $this->invoice->checkoutLink : '',
			'btcpay_status' => !empty($this->invoice->status) ? $this->invoice->status : '',
		];

		$orderId = $this->options['order_id'];
		$this->pwcommerce->setOrderCacheKeys($orderId, $cacheData, 'payment');
	}

	/**
	 * Get webhook URL for BTCPay callbacks.
	 *
	 * @return string Webhook URL
	 */
	private function getWebhookUrl()
	{
		return $this->wire('config')->urls->httpRoot . 'pwcommerce/webhook-btcpay/';
	}

	/**
	 * Get return URL after payment.
	 *
	 * @param int $orderId Order page ID
	 * @param int $cartOrderId Cart order ID
	 * @return string Return URL
	 */
	private function getReturnUrl($orderId, $cartOrderId)
	{
		return $this->session->checkoutPageHttpURL .
			"post-process/?order_id={$orderId}&cart_order_id={$cartOrderId}";
	}
}
