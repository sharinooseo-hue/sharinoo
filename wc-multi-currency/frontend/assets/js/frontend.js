/**
 * Frontend JavaScript
 *
 * Handles currency switching and price updates
 *
 * @package WC_Multi_Currency
 */

(function($) {
	'use strict';

	$(document).ready(function() {
		var $currencySelect = $('#wc-mc-currency-select');
		var $currencyBoxes = $('.wc-mc-currency-box');
		var $activePrice = $('.wc-mc-active-price');
		var $activePriceValue = $('.wc-mc-active-price-value');
		var $activePriceCurrency = $('.wc-mc-active-price-currency');
		var $priceContainer = $('.woocommerce-Price-amount, .price, .woocommerce-variation-price');
		var $variationForm = $('form.variations_form');
		var $addToCartButton = $('button.single_add_to_cart_button, button[name="add-to-cart"]');
		var $productContent = $('.wc-mc-product-content');
		var productData = typeof wcMcProductData !== 'undefined' ? wcMcProductData : null;

		// Optimized: Single reusable click handler function
		function handleCurrencyBoxClick(e) {
			e.preventDefault();
			e.stopPropagation();
			e.stopImmediatePropagation();
			
			var $box = $(e.currentTarget || this);
			var currency = $box.data('currency');
			
			console.log('Currency box clicked:', currency, $box);
			
			if (!currency) {
				console.warn('No currency data found on box');
				return false;
			}
			
			// Add visual feedback
			$box.addClass('wc-mc-clicking');
			setTimeout(function() {
				$box.removeClass('wc-mc-clicking');
			}, 150);
			
			selectCurrency(currency);
			return false;
		}

		// Function to initialize currency boxes
		function initializeCurrencyBoxes() {
			var $boxes = $('.wc-mc-currency-box');
			
			if ($boxes.length === 0) {
				console.warn('No currency boxes found');
				return;
			}
			
			// Force ensure boxes are clickable and visible
			$boxes.each(function() {
				var $box = $(this);
				$box.css({
					'cursor': 'pointer',
					'pointer-events': 'auto',
					'user-select': 'none',
					'opacity': '1',
					'visibility': 'visible',
					'display': 'flex',
					'position': 'relative',
					'z-index': '10'
				});
				
				// Mark as initialized
				$box.data('initialized', true);
			});
			
			// Remove any existing handlers to prevent duplicates
			$boxes.off('click touchstart mousedown', handleCurrencyBoxClick);
			
			// Attach click handlers directly with multiple event types
			$boxes.on('click', handleCurrencyBoxClick);
			$boxes.on('mousedown', function(e) {
				e.preventDefault();
				handleCurrencyBoxClick.call(this, e);
			});
			$boxes.on('touchstart', function(e) {
				e.preventDefault();
				handleCurrencyBoxClick.call(this, e);
			});
			
			// Mark handlers as attached
			$boxes.data('handler-attached', true);
			
			console.log('Initialized', $boxes.length, 'currency boxes');
		}

		// Initialize on page load
		initializeCurrencyBoxes();

		// Use event delegation as backup (covers Elementor widgets and dynamically loaded content)
		$(document).on('click', '.wc-mc-currency-box', function(e) {
			var $box = $(this);
			// Always handle - direct handlers might not work in some cases
			if (!$box.data('handler-attached') || !$box.data('initialized')) {
				handleCurrencyBoxClick.call(this, e);
			}
		});
		
		$(document).on('mousedown', '.wc-mc-currency-box', function(e) {
			var $box = $(this);
			if (!$box.data('handler-attached') || !$box.data('initialized')) {
				e.preventDefault();
				handleCurrencyBoxClick.call(this, e);
			}
		});
		
		$(document).on('touchstart', '.wc-mc-currency-box', function(e) {
			var $box = $(this);
			if (!$box.data('handler-attached') || !$box.data('initialized')) {
				e.preventDefault();
				handleCurrencyBoxClick.call(this, e);
			}
		});
		
		// Re-initialize when new content is loaded (for AJAX)
		$(document).on('wc_fragments_refreshed wc_fragments_loaded', function() {
			setTimeout(initializeCurrencyBoxes, 100);
		});

		// Handle keyboard navigation
		$(document).on('keydown', '.wc-mc-currency-box', function(e) {
			// Arrow keys for navigation
			var $current = $(this);
			var $allBoxes = $('.wc-mc-currency-box');
			var currentIndex = $allBoxes.index($current);
			var $next = null;
			
			if (e.which === 37 || e.which === 38) { // Left or Up arrow
				e.preventDefault();
				$next = currentIndex > 0 ? $allBoxes.eq(currentIndex - 1) : $allBoxes.last();
			} else if (e.which === 39 || e.which === 40) { // Right or Down arrow
				e.preventDefault();
				$next = currentIndex < $allBoxes.length - 1 ? $allBoxes.eq(currentIndex + 1) : $allBoxes.first();
			} else if (e.which === 13 || e.which === 32) { // Enter or Space
				e.preventDefault();
				var currency = $current.data('currency');
				if (currency) {
					selectCurrency(currency);
				}
				return;
			}
			
			if ($next && $next.length) {
				$current.attr('tabindex', '-1');
				$next.attr('tabindex', '0').focus();
			}
		});

		// Handle select change (fallback)
		$currencySelect.on('change', function() {
			var currency = $(this).val();
			if (currency) {
				selectCurrency(currency);
			}
		});

		// Initialize: Set active price from active box on page load (optimized)
		var activeCurrency = $currencySelect.val();
		if (activeCurrency) {
			var $activeBox = $currencyBoxes.filter('[data-currency="' + activeCurrency + '"]');
			if ($activeBox.length && $activePrice.length) {
				var boxPrice = $activeBox.data('price');
				if (boxPrice) {
					$activePriceValue.text(boxPrice);
					$activePriceCurrency.text(activeCurrency);
					$activePrice.show();
				}
			}
		}

		/**
		 * Select currency
		 */
		function selectCurrency(currency) {
			if (!currency) {
				return;
			}

			// Check if currency is already selected
			var currentCurrency = $currencySelect.val();
			if (currentCurrency && currentCurrency === currency) {
				// Same currency selected, no action needed
				return;
			}

			// If another currency was already selected, check cart status
			if (currentCurrency && currentCurrency !== currency) {
				// Check if cart has items (via AJAX or check if cart exists)
				checkCartAndWarn(currency, currentCurrency);
				return;
			}

			// Add loading state
			$('.wc-mc-currency-selector-wrapper').addClass('wc-mc-loading');

			// Get selected box data
			var $selectedBox = $currencyBoxes.filter('[data-currency="' + currency + '"]');
			var boxPrice = $selectedBox.data('price');
			var boxSymbol = $selectedBox.data('symbol');

			// Update active price at top instantly
			if (boxPrice && $activePrice.length) {
				$activePriceValue.text(boxPrice);
				$activePriceCurrency.text(currency);
				$activePrice.fadeIn(200);
			}

			// Update UI - Remove active class from all boxes, add to selected (optimized)
			$currencyBoxes.removeClass('wc-mc-currency-active')
				.attr('aria-checked', 'false')
				.attr('tabindex', '-1')
				.find('.wc-mc-check-icon').remove();
			
			// Add check icon to selected box if not exists
			var $boxContent = $selectedBox.find('.wc-mc-box-content');
			if (!$boxContent.find('.wc-mc-check-icon').length) {
				$boxContent.prepend('<span class="wc-mc-check-icon" aria-hidden="true">✓</span>');
			}
			
			$selectedBox.addClass('wc-mc-currency-active')
				.attr('aria-checked', 'true')
				.attr('tabindex', '0');
			
			$currencySelect.val(currency);
			
			// Visual feedback - slight scale animation
			$selectedBox.css('transform', 'scale(1.02)');
			setTimeout(function() {
				$selectedBox.css('transform', '');
			}, 200);

			// Switch currency via AJAX
			switchCurrency(currency);
		}

		/**
		 * Check cart status and show warning if needed
		 */
		function checkCartAndWarn(newCurrency, currentCurrency) {
			// Check cart via AJAX
			$.ajax({
				url: wcMcData.ajaxUrl,
				type: 'POST',
				data: {
					action: 'wc_mc_check_cart',
					nonce: wcMcData.nonce
				},
				success: function(response) {
					var hasItems = response.success && response.data && response.data.has_items;
					
					if (hasItems) {
						// Cart has items, show warning
						var warningText = (wcMcData.i18n && wcMcData.i18n.currencyChangeWarning)
							? wcMcData.i18n.currencyChangeWarning
							: 'شما فقط می‌توانید از یک نوع واحد پولی خرید کنید. برای تغییر ارز، لطفاً سبد خرید خود را خالی کنید.';
						showMessage('warning', warningText);
						
						// Revert UI selection
						$currencyBoxes.removeClass('wc-mc-currency-active');
						$currencyBoxes.filter('[data-currency="' + currentCurrency + '"]').addClass('wc-mc-currency-active');
						$currencySelect.val(currentCurrency);
					} else {
						// Cart is empty, proceed with currency change
						var $selectedBox = $currencyBoxes.filter('[data-currency="' + newCurrency + '"]');
						var boxPrice = $selectedBox.data('price');
						
						// Update active price at top instantly
						if (boxPrice && $activePrice.length) {
							$activePriceValue.text(boxPrice);
							$activePriceCurrency.text(newCurrency);
							$activePrice.fadeIn(200);
						}
						
						$('.wc-mc-currency-selector-wrapper').addClass('wc-mc-loading');
						$currencyBoxes.removeClass('wc-mc-currency-active');
						$selectedBox.addClass('wc-mc-currency-active');
						$currencySelect.val(newCurrency);
						switchCurrency(newCurrency);
					}
				},
				error: function() {
					// On error, assume cart might have items and show warning
					var warningText = (wcMcData.i18n && wcMcData.i18n.currencyChangeWarning)
						? wcMcData.i18n.currencyChangeWarning
						: 'شما فقط می‌توانید از یک نوع واحد پولی خرید کنید. برای تغییر ارز، لطفاً سبد خرید خود را خالی کنید.';
					showMessage('warning', warningText);
					
					// Revert UI selection
					$currencyBoxes.removeClass('wc-mc-currency-active');
					$currencyBoxes.filter('[data-currency="' + currentCurrency + '"]').addClass('wc-mc-currency-active');
					$currencySelect.val(currentCurrency);
				}
			});
		}

	/**
	 * Show message
	 */
	// Optimized: Cache message elements
	var $message = $('.wc-mc-currency-message');
	var $messageText = $('.wc-mc-message-text');
	var messageTimeout = null;

	function showMessage(type, text) {
		// Clear existing timeout
		if (messageTimeout) {
			clearTimeout(messageTimeout);
		}
		
		// Remove existing classes and add new one
		$message.removeClass('success error warning info').addClass(type);
		
		// Set text and show
		$messageText.text(text);
		$message.slideDown(300);
		
		// Auto-hide after different durations based on type (optimized)
		var hideDelay = type === 'warning' || type === 'error' ? 7000 : (type === 'success' ? 4000 : 5000);
		
		messageTimeout = setTimeout(function() {
			$message.slideUp(300);
			messageTimeout = null;
		}, hideDelay);
	}

	/**
	 * Switch currency (CRITICAL: Must happen before variation initialization)
	 */
	function switchCurrency(currency) {
		if (!currency) {
			return;
		}

		$.ajax({
			url: wcMcData.ajaxUrl,
			type: 'POST',
			data: {
				action: 'wc_mc_switch_currency',
				currency: currency,
				nonce: wcMcData.nonce
			},
				success: function(response) {
					// Remove loading state
					$('.wc-mc-currency-selector-wrapper').removeClass('wc-mc-loading');
					
					if (response.success) {
						// Remove blocking styles
						$('#wc-mc-blocking-styles').remove();
						
						// Show product content with animation (optimized selector)
						$('.price, .variations_form, .quantity, button.single_add_to_cart_button').fadeIn(300);
						
						// Update top active price to match selected box (optimized)
						var $selectedBox = $currencyBoxes.filter('[data-currency="' + currency + '"]');
						if ($selectedBox.length && $activePrice.length) {
							var boxPrice = $selectedBox.data('price');
							if (boxPrice) {
								$activePriceValue.text(boxPrice);
								$activePriceCurrency.text(currency);
								$activePrice.fadeIn(200);
							}
						}
						
						// Update price without page reload
						updatePriceWithoutReload(currency);
						
						// CRITICAL: For variable products, reset and reinitialize WooCommerce variation form
						if (productData && productData.isVariable && $variationForm.length) {
							resetAndReinitializeVariations(currency);
						}
					} else {
						var errorMsg = response.data && response.data.message 
							? response.data.message 
							: (wcMcData.i18n && wcMcData.i18n.error ? wcMcData.i18n.error : 'Error switching currency');
						showMessage('error', errorMsg);
					}
				},
				error: function() {
					// Remove loading state
					$('.wc-mc-currency-selector-wrapper').removeClass('wc-mc-loading');
					
					var errorMsg = wcMcData.i18n && wcMcData.i18n.error 
						? wcMcData.i18n.error 
						: 'Error switching currency. Please try again.';
					showMessage('error', errorMsg);
				}
		});
	}

	/**
	 * Update price without page reload
	 */
	function updatePriceWithoutReload(currency) {
		// For simple products, update price via AJAX
		if (!productData || !productData.isVariable) {
			var productId = productData ? productData.productId : null;
			if (productId) {
				$.ajax({
					url: wcMcData.ajaxUrl,
					type: 'POST',
					data: {
						action: 'wc_mc_get_product_price',
						product_id: productId,
						currency: currency,
						nonce: wcMcData.nonce
					},
					success: function(response) {
						if (response.success && response.data && response.data.price_html) {
							// Update price display
							$('.price, p.price, span.price').html(response.data.price_html);
							$('.price, p.price, span.price').fadeIn(300);
						}
					}
				});
			}
		}
	}

	/**
	 * Reset and reinitialize WooCommerce variations (CRITICAL)
	 */
	function resetAndReinitializeVariations(currency) {
		// Reset variation form
		$variationForm.find('.reset_variations').trigger('click');
		
		// Clear any selected variations
		$variationForm.find('select').val('').trigger('change');
		
		// Clear variation price display
		$('.woocommerce-variation').html('');
		$('.woocommerce-variation-price').html('');
		
		// Force WooCommerce to recalculate variation prices with new currency
		// Trigger variation form reinitialization
		if (typeof $.fn.wc_variation_form !== 'undefined') {
			$variationForm.wc_variation_form();
		}
		
		// Trigger fragment refresh to update prices
		if (typeof wc_add_to_cart_params !== 'undefined') {
			$('body').trigger('wc_fragment_refresh');
		}
	}

		/**
		 * Handle variation selection - ensure price is shown
		 */
		function handleVariationSelection() {
			// WooCommerce will handle price display via available_variation.price_html
			// We just need to ensure currency is selected
			var selectedCurrency = $currencySelect.val();
			if (!selectedCurrency) {
				showMessage('error', 'Please select a currency first.');
				$variationForm.find('.reset_variations').trigger('click');
				return;
			}
		}

		// Handle variation change for variable products
		if ($variationForm.length) {
			// CRITICAL: Ensure currency is selected before variation can be selected
			$variationForm.on('check_variations', function() {
				var selectedCurrency = $currencySelect.val();
				if (!selectedCurrency) {
					showMessage('error', 'Please select a currency first.');
					return false;
				}
			});

			// When variation is found, verify price_html is populated
			$variationForm.on('found_variation', function(event, variation) {
				var selectedCurrency = $currencySelect.val();
				
				// CRITICAL: If price_html is empty, variation is not available for this currency
				if (!variation.price_html || variation.price_html === '') {
					showMessage('error', 'This variation is not available in ' + selectedCurrency);
					$variationForm.find('.reset_variations').trigger('click');
					return;
				}

				// Price is populated via available_variation filter
				showMessage('success', 'Variation selected. Price shown in ' + selectedCurrency);
			});

			// Prevent variation selection if currency not selected
			$variationForm.find('select').on('change', function() {
				var selectedCurrency = $currencySelect.val();
				if (!selectedCurrency) {
					showMessage('error', 'Please select a currency first.');
					$(this).val('').trigger('change');
					return false;
				}
			});
		}

		// Prevent add to cart if currency not selected or variation not selected
		$addToCartButton.on('click', function(e) {
			if ($currencySelect.length && !$currencySelect.val()) {
				e.preventDefault();
				showMessage('error', 'Please select a currency before adding to cart.');
				$currencyOptions.first().focus();
				return false;
			}

			// For variable products, ensure variation is selected
			if (productData && productData.isVariable) {
				var variationId = $variationForm.find('input[name="variation_id"]').val();
				if (!variationId || variationId === '') {
					e.preventDefault();
					showMessage('error', 'Please select a variation.');
					return false;
				}
			}
		});

		// Initialize: Show content if currency already selected
		if (productData && productData.activeCurrency) {
			// Currency already selected, show everything
			$('#wc-mc-blocking-styles').remove();
			$('.price, .variations_form, .quantity, button.single_add_to_cart_button').show();
			
			$currencyOptions.filter('[data-currency="' + productData.activeCurrency + '"]')
				.addClass('wc-mc-currency-selected')
				.css({
					'border-color': '#2271b1',
					'background': '#e7f3ff'
				});
		} else {
			// BLOCKING: Hide everything until currency is selected
			// Styles are already applied via PHP
		}
	});

})(jQuery);

