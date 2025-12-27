<?php

namespace ProcessWire;

/**
 * BTCPay Server Payment Form Template
 *
 * This template renders the payment interface for BTCPay Server.
 * It provides a button to redirect to BTCPay's hosted checkout page.
 */

$paymentScriptSrc = $config->urls->templates . "pwcommerce/addons/PWCommercePaymentBTCPay/PWCommercePaymentBTCPay.js";

$payStr = __("Pay with Bitcoin");
$orStr = __("or");
$cancelStr = __("Cancel Payment");
$processingStr = __("Processing payment...");
$waitingStr = __("Waiting for payment confirmation...");
$instructionsStr = __("You will be redirected to BTCPay Server to complete your Bitcoin payment.");

?>

<style>
	.btcpay-payment-container {
		padding: 20px;
		background: #f9f9f9;
		border-radius: 8px;
		margin: 20px 0;
	}

	.btcpay-payment-info {
		margin-bottom: 20px;
		padding: 15px;
		background: #fff;
		border: 1px solid #e0e0e0;
		border-radius: 4px;
	}

	.btcpay-payment-info h3 {
		margin: 0 0 10px 0;
		font-size: 18px;
		color: #333;
	}

	.btcpay-payment-info p {
		margin: 5px 0;
		color: #666;
		line-height: 1.6;
	}

	.btcpay-amount {
		font-size: 24px;
		font-weight: bold;
		color: #f7931a;
		margin: 10px 0;
	}

	.btcpay-button-wrapper {
		display: flex;
		flex-direction: column;
		gap: 10px;
		margin-top: 20px;
	}

	.btcpay-button {
		padding: 15px 30px;
		font-size: 16px;
		font-weight: bold;
		color: #fff;
		background: #f7931a;
		border: none;
		border-radius: 4px;
		cursor: pointer;
		transition: all 0.3s ease;
		text-align: center;
		text-decoration: none;
		display: inline-block;
	}

	.btcpay-button:hover {
		background: #e08716;
		transform: translateY(-2px);
		box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
	}

	.btcpay-button:active {
		transform: translateY(0);
	}

	.btcpay-button.secondary {
		background: #6c757d;
		color: #fff;
	}

	.btcpay-button.secondary:hover {
		background: #5a6268;
	}

	.btcpay-button:disabled,
	.btcpay-button.disabled {
		opacity: 0.5;
		cursor: not-allowed;
	}

	.btcpay-spinner {
		display: inline-block;
		width: 16px;
		height: 16px;
		border: 3px solid rgba(255, 255, 255, 0.3);
		border-radius: 50%;
		border-top-color: #fff;
		animation: btcpay-spin 0.8s linear infinite;
		margin-right: 8px;
		vertical-align: middle;
	}

	@keyframes btcpay-spin {
		to {
			transform: rotate(360deg);
		}
	}

	.btcpay-message {
		padding: 12px 15px;
		margin: 15px 0;
		border-radius: 4px;
		display: none;
	}

	.btcpay-message.error {
		background: #f8d7da;
		color: #721c24;
		border: 1px solid #f5c6cb;
		display: block;
	}

	.btcpay-message.success {
		background: #d4edda;
		color: #155724;
		border: 1px solid #c3e6cb;
		display: block;
	}

	.btcpay-message.info {
		background: #d1ecf1;
		color: #0c5460;
		border: 1px solid #bee5eb;
		display: block;
	}

	.btcpay-logo {
		display: flex;
		align-items: center;
		gap: 10px;
		margin-bottom: 15px;
	}

	.btcpay-logo svg {
		width: 32px;
		height: 32px;
	}

	.btcpay-instructions {
		font-size: 14px;
		color: #666;
		margin: 10px 0;
		padding: 10px;
		background: #fff3cd;
		border: 1px solid #ffeaa7;
		border-radius: 4px;
	}

	.btcpay-features {
		display: flex;
		gap: 15px;
		margin: 15px 0;
		flex-wrap: wrap;
	}

	.btcpay-feature {
		display: flex;
		align-items: center;
		gap: 8px;
		font-size: 14px;
		color: #555;
	}

	.btcpay-feature svg {
		width: 20px;
		height: 20px;
		color: #f7931a;
	}

	.hidden {
		display: none;
	}
</style>

<div class="btcpay-payment-container">
	<!-- Payment Information -->
	<div class="btcpay-payment-info">
		<div class="btcpay-logo">
			<!-- Bitcoin Logo SVG -->
			<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32">
				<path fill="#f7931a" d="M16 0C7.163 0 0 7.163 0 16s7.163 16 16 16 16-7.163 16-16S24.837 0 16 0zm7.189 17.129c.428-2.862-.876-4.402-2.367-5.427.866-1.153 1.456-2.632 1.089-4.482-.55-2.771-2.757-3.802-5.472-4.008V1h-2.012v2.132c-.532 0-1.077.01-1.622.02V1H10.79v2.212c-.437.01-.873.02-1.299.02H6.743v2.182s1.481-.026 1.454 0c.81 0 1.072.468 1.157.869v3.877c.068 0 .157.01.254.041h-.254v5.426c-.042.3-.199.748-.78.748.026.026-1.455 0-1.455 0l-.407 2.436h2.583c.48 0 .952.01 1.416.02V21h2.014v-2.086c.553.01 1.087.01 1.608.01V21h2.012v-2.13c3.39-.205 5.764-1.103 6.062-4.457.233-2.7-1.018-3.896-3.048-4.387 1.281-.71 2.127-1.763 1.926-3.897zM13.48 9.045c1.282 0 5.274-.404 5.274 2.3 0 2.599-3.992 2.3-5.274 2.3zm0 10.536V15.04c1.543 0 6.35-.435 6.35 2.272 0 2.63-4.807 2.269-6.35 2.269z"/>
			</svg>
			<h3><?= __("Bitcoin Payment") ?></h3>
		</div>

		<div class="btcpay-amount">
			<?= $amountAsCurrency ?>
		</div>

		<div class="btcpay-instructions">
			<strong><?= __("Payment Instructions:") ?></strong><br>
			<?= $instructionsStr ?>
		</div>

		<!-- Payment Features -->
		<div class="btcpay-features">
			<div class="btcpay-feature">
				<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
					<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
				</svg>
				<?= __("Secure & Private") ?>
			</div>
			<div class="btcpay-feature">
				<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
					<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
				</svg>
				<?= __("Lightning Fast") ?>
			</div>
			<div class="btcpay-feature">
				<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
					<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
				</svg>
				<?= __("No Middleman") ?>
			</div>
		</div>
	</div>

	<!-- Messages -->
	<div id="btcpay_message" class="btcpay-message"></div>

	<!-- Payment Form -->
	<form id="btcpay_payment_form" method="post">
		<div class="btcpay-button-wrapper">
			<!-- Pay Button -->
			<button type="submit" id="btcpay_pay_button" class="btcpay-button">
				<span id="btcpay_button_text"><?= $payStr ?></span>
			</button>

			<!-- Alternative: Open in Modal (if you prefer embedded checkout) -->
			<!-- <button type="button" id="btcpay_modal_button" class="btcpay-button secondary">
				<?= __("Pay in Modal") ?>
			</button> -->

			<!-- Cancel Button -->
			<a href="<?= $cancelUrl ?>" class="btcpay-button secondary" id="btcpay_cancel_button">
				<?= $cancelStr ?>
			</a>
		</div>

		<!-- Hidden Fields -->
		<input type="hidden" id="btcpay_checkout_url" value="<?= $checkoutUrl ?>">
		<input type="hidden" id="btcpay_invoice_id" value="<?= $invoiceId ?>">
		<input type="hidden" id="btcpay_return_url" value="<?= $returnUrl ?>">
		<input type="hidden" id="btcpay_cancel_url" value="<?= $cancelUrl ?>">
		<input type="hidden" id="btcpay_fail_url" value="<?= $failUrl ?>">
	</form>

	<!-- Additional Information -->
	<div class="btcpay-payment-info" style="margin-top: 20px; font-size: 13px;">
		<p style="margin: 5px 0;">
			<strong><?= __("Payment Methods Accepted:") ?></strong>
			Bitcoin (BTC), Lightning Network
		</p>
		<p style="margin: 5px 0; color: #999;">
			<?= __("Powered by BTCPay Server - Open-source, self-hosted cryptocurrency payment processor") ?>
		</p>
	</div>
</div>

<?php
// Include JavaScript for payment handling
echo "<script src='{$paymentScriptSrc}'></script>";
?>
