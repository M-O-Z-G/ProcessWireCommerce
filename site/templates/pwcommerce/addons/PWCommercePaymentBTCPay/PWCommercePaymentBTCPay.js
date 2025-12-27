/**
 * PWCommerce BTCPay Server Payment JavaScript
 *
 * Handles payment form submission and redirects to BTCPay Server checkout.
 */

(function() {
	'use strict';

	// Wait for DOM to be ready
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initBTCPayPayment);
	} else {
		initBTCPayPayment();
	}

	function initBTCPayPayment() {
		const form = document.getElementById('btcpay_payment_form');
		const payButton = document.getElementById('btcpay_pay_button');
		const buttonText = document.getElementById('btcpay_button_text');
		const messageDiv = document.getElementById('btcpay_message');
		const checkoutUrlInput = document.getElementById('btcpay_checkout_url');
		const invoiceIdInput = document.getElementById('btcpay_invoice_id');

		if (!form || !payButton) {
			console.error('BTCPay: Payment form elements not found');
			return;
		}

		// Handle form submission
		form.addEventListener('submit', function(e) {
			e.preventDefault();

			const checkoutUrl = checkoutUrlInput ? checkoutUrlInput.value : '';
			const invoiceId = invoiceIdInput ? invoiceIdInput.value : '';

			// Validate checkout URL
			if (!checkoutUrl) {
				showMessage('error', 'Payment URL not available. Please try again.');
				return;
			}

			// Disable button and show loading state
			payButton.disabled = true;
			payButton.classList.add('disabled');
			buttonText.innerHTML = '<span class="btcpay-spinner"></span> Redirecting...';

			// Log for debugging
			console.log('BTCPay: Redirecting to checkout', {
				invoiceId: invoiceId,
				url: checkoutUrl
			});

			// Redirect to BTCPay checkout page
			window.location.href = checkoutUrl;
		});

		// Optional: Handle payment status checking
		// You could implement polling here to check payment status
		// and update the UI accordingly

		// Check if we're returning from BTCPay
		checkPaymentStatus();
	}

	/**
	 * Check payment status if returning from BTCPay
	 */
	function checkPaymentStatus() {
		const urlParams = new URLSearchParams(window.location.search);
		const status = urlParams.get('status');

		if (status === 'paid') {
			showMessage('success', 'Payment received! Confirming your order...');
		} else if (status === 'expired') {
			showMessage('error', 'Payment time expired. Please try again.');
		} else if (status === 'invalid') {
			showMessage('error', 'Payment failed. Please try again.');
		}
	}

	/**
	 * Show message to user
	 * @param {string} type - 'error', 'success', or 'info'
	 * @param {string} message - Message text
	 */
	function showMessage(type, message) {
		const messageDiv = document.getElementById('btcpay_message');
		if (!messageDiv) return;

		messageDiv.className = 'btcpay-message ' + type;
		messageDiv.textContent = message;
		messageDiv.style.display = 'block';

		// Auto-hide success/info messages after 5 seconds
		if (type === 'success' || type === 'info') {
			setTimeout(function() {
				messageDiv.style.display = 'none';
			}, 5000);
		}
	}

	/**
	 * Optional: Open BTCPay modal instead of redirect
	 * Requires BTCPay modal JavaScript library
	 */
	function openBTCPayModal() {
		const modalButton = document.getElementById('btcpay_modal_button');
		if (!modalButton) return;

		modalButton.addEventListener('click', function(e) {
			e.preventDefault();

			const checkoutUrl = document.getElementById('btcpay_checkout_url').value;

			if (typeof window.btcpay !== 'undefined' && window.btcpay.showInvoice) {
				// Use BTCPay modal if available
				window.btcpay.showInvoice(checkoutUrl);
			} else {
				// Fallback to redirect
				window.location.href = checkoutUrl;
			}
		});
	}

	/**
	 * Optional: Poll for payment status updates
	 * This would require a backend endpoint to check invoice status
	 */
	function pollPaymentStatus(invoiceId, callback) {
		const maxAttempts = 60; // Poll for up to 5 minutes (60 * 5 seconds)
		let attempts = 0;

		const interval = setInterval(function() {
			attempts++;

			// Make AJAX request to check status
			fetch('/pwcommerce/check-payment-status/?invoice=' + invoiceId)
				.then(response => response.json())
				.then(data => {
					if (data.status === 'settled' || data.status === 'processing') {
						clearInterval(interval);
						callback(true, data);
					} else if (data.status === 'expired' || data.status === 'invalid') {
						clearInterval(interval);
						callback(false, data);
					}
				})
				.catch(error => {
					console.error('BTCPay: Status check failed', error);
				});

			// Stop polling after max attempts
			if (attempts >= maxAttempts) {
				clearInterval(interval);
				callback(false, { status: 'timeout' });
			}
		}, 5000); // Poll every 5 seconds
	}

})();
