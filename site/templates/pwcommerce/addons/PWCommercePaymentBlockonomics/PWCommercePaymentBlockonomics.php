<?php

namespace ProcessWire;

/**
 * PWCommerce: Blockonomics Payment Provider
 *
 * Accept Bitcoin payments via Blockonomics - a decentralized Bitcoin payment gateway.
 * Blockonomics is non-custodial; you control your private keys.
 *
 * @author ProcessWire Commerce Extension
 * @see https://www.blockonomics.co/
 * @see https://www.blockonomics.co/views/api.html
 *
 * PWCommercePaymentBlockonomics for PWCommerce
 * Copyright (C) 2024
 * MIT License
 */

class PWCommercePaymentBlockonomics extends PWCommercePayment implements PWCommerceAddons
{
	private $blockonomicsConfigs;
	private $options;
	private $paymentAddress;
	private $btcAmount;

	public function __construct(array $blockonomicsConfigs, array $options = [])
	{
		parent::__construct();

		$this->blockonomicsConfigs = $blockonomicsConfigs;
		$this->options = $options;
		$this->currency = $this->pwcommerce->getShopCurrency();
	}

	# === INTERFACE METHODS (PWCommerceAddons) === #

	public function getClassName()
	{
		return "PWCommercePaymentBlockonomics";
	}

	public function getType()
	{
		return "payment";
	}

	public function getTitle()
	{
		return $this->_("Blockonomics");
	}

	public function getDescription()
	{
		$description = $this->_("Blockonomics is a decentralized Bitcoin payment gateway. Accept Bitcoin payments directly to your wallet without intermediaries. Non-custodial solution - you control your private keys.");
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
				'name' => 'api_key',
				'type' => 'text',
				'label' => $this->_('API Key'),
				'description' => $this->_('Your Blockonomics API key.'),
				'notes' => $this->_('Get your API key from Blockonomics dashboard at https://www.blockonomics.co/blockonomics'),
				'required' => true,
			],
			[
				'name' => 'callback_secret',
				'type' => 'text',
				'label' => $this->_('Callback Secret'),
				'description' => $this->_('Secret for webhook verification (optional but recommended).'),
				'notes' => $this->_('Generate a random string (e.g., 32 characters) for added security.'),
			],
			[
				'name' => 'confirmations',
				'type' => 'integer',
				'label' => $this->_('Required Confirmations'),
				'description' => $this->_('Number of confirmations required before payment is complete.'),
				'notes' => $this->_('0 = instant (risky), 1 = ~10 min (recommended), 2+ = safer for high value. Range: 0-6'),
				'value' => 1,
			],
			[
				'name' => 'payment_timeout',
				'type' => 'integer',
				'label' => $this->_('Payment Timeout (minutes)'),
				'description' => $this->_('How long to wait for payment before timing out.'),
				'notes' => $this->_('Default: 15 minutes. Range: 5-60 minutes.'),
				'value' => 15,
			],
			[
				'name' => 'test_mode',
				'type' => 'checkbox',
				'label' => $this->_('Test Mode'),
				'description' => $this->_('Enable for testing with testnet Bitcoin.'),
				'notes' => $this->_('Uses Bitcoin testnet. Get testnet BTC from faucets.'),
			],
		];
	}

	/**
	 * Create order/payment with Blockonomics.
	 *
	 * @param WireData $createOrderValues
	 * @param boolean $debug
	 * @return void
	 */
	protected function createOrder($createOrderValues = null, $debug = false)
	{
		try {
			$order = $this->pwcommerce->getOrder();

			// Generate new Bitcoin address
			$this->paymentAddress = $this->generateNewAddress();

			// Get current BTC price and calculate BTC amount
			$this->btcAmount = $this->calculateBTCAmount($order->totalPrice);

			// Save payment details to session
			$this->session->set('blockonomicsAddress', $this->paymentAddress);
			$this->session->set('blockonomicsBTCAmount', $this->btcAmount);

			// Save to order cache
			$this->setPaymentDataToOrderCache();

			// Set callback URL
			$this->setCallbackURL();

		} catch (\Exception $ex) {
			$this->wire('log')->error("Blockonomics payment creation failed: " . $ex->getMessage());
			throw new WireException($this->_("Unable to create Bitcoin payment. Please try again."));
		}
	}

	/**
	 * Capture/verify order payment.
	 *
	 * @param int $orderId
	 * @param boolean $debug
	 * @return object Payment status
	 */
	protected function captureOrder($orderId, $debug = false)
	{
		try {
			// Get payment address from session or cache
			$address = $this->getPaymentAddress($orderId);

			if (empty($address)) {
				throw new WireException("Payment address not found");
			}

			// Get transaction details from Blockonomics
			$paymentStatus = $this->getPaymentStatus($address);

			return $paymentStatus;

		} catch (\Exception $ex) {
			$this->wire('log')->error("Blockonomics payment capture failed: " . $ex->getMessage());
			return null;
		}
	}

	/**
	 * Verify that payment capture was successful.
	 *
	 * @param object $response Payment status from Blockonomics
	 * @param array $options Validation options
	 * @return boolean
	 */
	protected function isSuccessfulPaymentCapture($response, $options = [])
	{
		if (empty($response)) {
			return false;
		}

		// Expected values
		$expectedAmount = !empty($options['expected_btc_amount']) ? (float) $options['expected_btc_amount'] : 0;
		$requiredConfirmations = !empty($this->blockonomicsConfigs['confirmations']) ? 
			(int) $this->blockonomicsConfigs['confirmations'] : 1;

		// Response values
		$receivedAmount = !empty($response->value) ? (float) $response->value / 100000000 : 0; // Convert satoshis to BTC
		$confirmations = !empty($response->confirmations) ? (int) $response->confirmations : 0;
		$status = !empty($response->status) ? (int) $response->status : 0;

		// Blockonomics status codes:
		// 0 = Unconfirmed
		// 1 = Partially Confirmed
		// 2 = Confirmed

		// Allow small amount difference (0.1% for network fees)
		$amountTolerance = $expectedAmount * 0.001;
		$amountIsValid = abs($receivedAmount - $expectedAmount) <= $amountTolerance;

		// Check confirmations
		$confirmationsValid = $confirmations >= $requiredConfirmations;

		// For 0-conf (instant), status 0 is acceptable
		if ($requiredConfirmations === 0) {
			$confirmationsValid = $status >= 0 && $receivedAmount > 0;
		}

		return ($amountIsValid && $confirmationsValid);
	}

	/**
	 * Render payment form for frontend.
	 *
	 * @return string HTML markup
	 */
	protected function render()
	{
		// Create payment
		$this->createOrder();

		/** @var WireData $order */
		$order = $this->pwcommerce->getOrder();

		$cancelUrl = $this->session->checkoutPageHttpURL . $this->session->checkoutCancelUrlSegment . "/";
		$returnUrl = $this->session->checkoutPageHttpURL . "post-process/?order_id={$order->id}&cart_order_id={$order->orderID}";

		// Load payment form template
		$formTemplate = new TemplateFile(__DIR__ . DIRECTORY_SEPARATOR . "payment_form.php");

		// Set template variables
		$formTemplate->set('paymentAddress', $this->paymentAddress);
		$formTemplate->set('btcAmount', $this->btcAmount);
		$formTemplate->set('fiatAmount', $order->totalPrice);
		$formTemplate->set('currency', $this->currency);
		$formTemplate->set('amountAsCurrency', $this->options['amount_as_currency']);
		$formTemplate->set('cancelUrl', $cancelUrl);
		$formTemplate->set('returnUrl', $returnUrl);
		$formTemplate->set('config', $this->wire('config'));
		$formTemplate->set('orderId', $order->id);
		$formTemplate->set('timeout', $this->getTimeout());

		return $formTemplate->render();
	}

	# === WEBHOOK HANDLER === #

	/**
	 * Handle webhook callbacks from Blockonomics.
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
				// Try parsing as query string (Blockonomics format)
				parse_str($payload, $data);
			}

			if (!$data) {
				$this->wire('log')->error("Blockonomics webhook: Invalid payload");
				return 400;
			}

			// Verify callback secret if configured
			if (!$this->verifyCallbackSecret($data)) {
				$this->wire('log')->error("Blockonomics webhook: Invalid secret");
				return 401;
			}

			// Extract payment data
			$address = !empty($data['addr']) ? $data['addr'] : null;
			$value = !empty($data['value']) ? (float) $data['value'] : 0;
			$status = !empty($data['status']) ? (int) $data['status'] : 0;
			$txid = !empty($data['txid']) ? $data['txid'] : null;

			if (empty($address)) {
				$this->wire('log')->error("Blockonomics webhook: Missing address");
				return 400;
			}

			// Update order based on payment status
			$this->updateOrderFromWebhook($address, $status, $value, $txid);

			// Return success
			return 200;

		} catch (\Exception $ex) {
			$this->wire('log')->error("Blockonomics webhook error: " . $ex->getMessage());
			return 500;
		}
	}

	# === PRIVATE HELPER METHODS === #

	/**
	 * Generate new Bitcoin address via Blockonomics API.
	 *
	 * @return string Bitcoin address
	 */
	private function generateNewAddress()
	{
		$apiKey = $this->blockonomicsConfigs['api_key'];
		$testMode = !empty($this->blockonomicsConfigs['test_mode']);

		$url = $testMode ? 
			'https://testnet.blockonomics.co/api/new_address' :
			'https://www.blockonomics.co/api/new_address';

		$headers = [
			'Authorization: Bearer ' . $apiKey,
		];

		$ch = curl_init($url);
		curl_setopt($ch, CURLOPT_POST, true);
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
			throw new WireException("Blockonomics API error (HTTP {$httpCode})");
		}

		$data = json_decode($response, true);

		if (empty($data['address'])) {
			throw new WireException("Failed to generate Bitcoin address");
		}

		return $data['address'];
	}

	/**
	 * Calculate BTC amount based on current price.
	 *
	 * @param float $fiatAmount Amount in fiat currency
	 * @return float Amount in BTC
	 */
	private function calculateBTCAmount($fiatAmount)
	{
		$currency = strtoupper($this->currency);
		$testMode = !empty($this->blockonomicsConfigs['test_mode']);

		$url = $testMode ?
			'https://testnet.blockonomics.co/api/price?currency=' . $currency :
			'https://www.blockonomics.co/api/price?currency=' . $currency;

		$ch = curl_init($url);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

		$response = curl_exec($ch);
		$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		curl_close($ch);

		if ($httpCode !== 200) {
			throw new WireException("Failed to get Bitcoin price");
		}

		$data = json_decode($response, true);
		$price = !empty($data['price']) ? (float) $data['price'] : 0;

		if ($price <= 0) {
			throw new WireException("Invalid Bitcoin price");
		}

		// Calculate BTC amount
		$btcAmount = $fiatAmount / $price;

		return round($btcAmount, 8); // Bitcoin has 8 decimal places
	}

	/**
	 * Get payment status from Blockonomics.
	 *
	 * @param string $address Bitcoin address
	 * @return object Payment status
	 */
	private function getPaymentStatus($address)
	{
		$apiKey = $this->blockonomicsConfigs['api_key'];
		$testMode = !empty($this->blockonomicsConfigs['test_mode']);

		$url = $testMode ?
			'https://testnet.blockonomics.co/api/tx_detail?addr=' . $address :
			'https://www.blockonomics.co/api/tx_detail?addr=' . $address;

		$headers = [
			'Authorization: Bearer ' . $apiKey,
		];

		$ch = curl_init($url);
		curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

		$response = curl_exec($ch);
		$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		curl_close($ch);

		if ($httpCode !== 200) {
			return null;
		}

		return json_decode($response);
	}

	/**
	 * Set callback URL in Blockonomics.
	 *
	 * @return void
	 */
	private function setCallbackURL()
	{
		$apiKey = $this->blockonomicsConfigs['api_key'];
		$testMode = !empty($this->blockonomicsConfigs['test_mode']);
		$callbackUrl = $this->getCallbackUrl();

		$url = $testMode ?
			'https://testnet.blockonomics.co/api/update_callback' :
			'https://www.blockonomics.co/api/update_callback';

		$headers = [
			'Authorization: Bearer ' . $apiKey,
			'Content-Type: application/x-www-form-urlencoded',
		];

		$postData = 'callback=' . urlencode($callbackUrl) . '&get=1';

		$ch = curl_init($url);
		curl_setopt($ch, CURLOPT_POST, true);
		curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
		curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

		$response = curl_exec($ch);
		$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		curl_close($ch);

		// Log but don't fail if callback setup fails
		if ($httpCode !== 200) {
			$this->wire('log')->warning("Blockonomics callback URL setup failed (HTTP {$httpCode})");
		}
	}

	/**
	 * Verify callback secret.
	 *
	 * @param array $data Webhook data
	 * @return boolean
	 */
	private function verifyCallbackSecret($data)
	{
		$configuredSecret = !empty($this->blockonomicsConfigs['callback_secret']) ? 
			$this->blockonomicsConfigs['callback_secret'] : '';

		if (empty($configuredSecret)) {
			// No secret configured, allow request (log warning)
			$this->wire('log')->warning("Blockonomics: No callback secret configured");
			return true;
		}

		$receivedSecret = !empty($data['secret']) ? $data['secret'] : '';

		return hash_equals($configuredSecret, $receivedSecret);
	}

	/**
	 * Update order status based on webhook data.
	 *
	 * @param string $address Bitcoin address
	 * @param int $status Payment status
	 * @param float $value Amount in satoshis
	 * @param string $txid Transaction ID
	 * @return void
	 */
	private function updateOrderFromWebhook($address, $status, $value, $txid)
	{
		$this->wire('log')->save(
			'blockonomics-webhooks',
			"Address {$address} | Status: {$status} | Value: {$value} | TX: {$txid}"
		);

		// Status codes:
		// 0 = Unconfirmed
		// 1 = Partially Confirmed
		// 2 = Confirmed

		// Find order by address and update status accordingly
		// This is simplified - implement proper order lookup
	}

	/**
	 * Get payment address from session or cache.
	 *
	 * @param int $orderId Order ID
	 * @return string|null Payment address
	 */
	private function getPaymentAddress($orderId)
	{
		// Try session first
		$address = $this->session->get('blockonomicsAddress');

		if (empty($address)) {
			// Try cache
			$orderCache = $this->pwcommerce->getOrderCache($orderId);
			if (!empty($orderCache['payment']['blockonomics_address'])) {
				$address = $orderCache['payment']['blockonomics_address'];
			}
		}

		return $address;
	}

	/**
	 * Save payment data to order cache.
	 *
	 * @return void
	 */
	private function setPaymentDataToOrderCache()
	{
		$cacheData = [
			'blockonomics_address' => $this->paymentAddress,
			'blockonomics_btc_amount' => $this->btcAmount,
			'blockonomics_created' => time(),
		];

		$orderId = $this->options['order_id'];
		$this->pwcommerce->setOrderCacheKeys($orderId, $cacheData, 'payment');
	}

	/**
	 * Get callback URL for Blockonomics webhooks.
	 *
	 * @return string Callback URL
	 */
	private function getCallbackUrl()
	{
		$secret = !empty($this->blockonomicsConfigs['callback_secret']) ? 
			'?secret=' . urlencode($this->blockonomicsConfigs['callback_secret']) : '';

		return $this->wire('config')->urls->httpRoot . 'pwcommerce/webhook-blockonomics/' . $secret;
	}

	/**
	 * Get payment timeout in minutes.
	 *
	 * @return int Timeout in minutes
	 */
	private function getTimeout()
	{
		$timeout = !empty($this->blockonomicsConfigs['payment_timeout']) ? 
			(int) $this->blockonomicsConfigs['payment_timeout'] : 15;

		// Clamp to reasonable range
		return max(5, min(60, $timeout));
	}
}
