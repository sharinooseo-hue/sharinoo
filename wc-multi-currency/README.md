# Sharinoo - WooCommerce Multi-Currency Plugin

Production-ready WooCommerce plugin for multi-currency support with independent prices per currency (USD & CAD).

**Author:** milad . jamshidi  
**Website:** [sharinoo.ir](https://sharinoo.ir)

## Features

- **Independent Prices**: Set separate regular and sale prices for each currency (USD & CAD)
- **No Currency Conversion**: Prices are manually defined and independent per currency
- **Variable Product Support**: Full support for WooCommerce variable products and variations
- **Single Currency Cart**: Cart enforces single currency - all items must use the same currency
- **Currency Selection**: Users select currency on product pages
- **SEO Safe**: No duplicate URLs, correct schema markup with active currency only
- **WP All Import Compatible**: Meta keys are import-friendly

## Installation

1. Upload the `wc-multi-currency` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Ensure WooCommerce is installed and active

## Usage

### Admin: Setting Product Prices

#### Simple Products

1. Edit a product in WooCommerce
2. Scroll to the "Multi-Currency Pricing" section
3. Enter prices for each currency:
   - **USD Regular Price**: Regular price in US Dollars
   - **USD Sale Price**: Sale price in US Dollars (optional, must be less than regular)
   - **CAD Regular Price**: Regular price in Canadian Dollars
   - **CAD Sale Price**: Sale price in Canadian Dollars (optional, must be less than regular)

#### Variable Products

1. Edit a variable product
2. For each variation, scroll to the "Multi-Currency Pricing" section
3. Enter prices for each currency (same as simple products)

**Validation Rules:**
- Prices must be numeric and >= 0
- Sale price must be less than regular price (per currency)
- Empty prices are allowed (product won't be available in that currency)

### Frontend: Currency Selection

1. On any product page, users will see a currency selector
2. Users can switch between USD and CAD
3. Prices update dynamically based on selected currency
4. Selected currency is stored in WooCommerce session

### Cart & Checkout

- **Cart**: Displays active currency clearly. All items must use the same currency.
- **Checkout**: Shows payment currency. Order is saved with selected currency.
- **Currency Switch**: If user switches currency with items in cart, cart is cleared (configurable via filter).

## Architecture

### Directory Structure

```
wc-multi-currency/
├── core/
│   ├── class-currency-context.php    # Currency session management
│   └── class-helpers.php             # Utility functions
├── admin/
│   ├── class-product-fields.php      # Product edit UI
│   └── assets/
│       └── css/
│           └── admin.css             # Admin styles
├── pricing/
│   ├── class-price-filters.php       # WooCommerce price filters
│   └── class-cart-recalculation.php  # Cart recalculation logic
├── frontend/
│   ├── class-currency-selector.php   # Currency selector UI
│   ├── class-price-rendering.php     # Price display filters
│   └── assets/
│       ├── css/
│       │   └── frontend.css          # Frontend styles
│       └── js/
│           └── frontend.js           # Frontend JavaScript
├── cart/
│   └── class-cart-enforcement.php    # Single currency enforcement
├── checkout/
│   └── class-checkout-display.php    # Checkout currency display
├── seo/
│   └── class-schema-filters.php      # SEO schema filters
├── README.md                         # Documentation
└── wc-multi-currency.php             # Main plugin file
```

### Price Data Model

For each product/variation, the following meta fields are stored:

- `_regular_price_usd`: Regular price in USD
- `_sale_price_usd`: Sale price in USD
- `_regular_price_cad`: Regular price in CAD
- `_sale_price_cad`: Sale price in CAD

WooCommerce native fields (`_price`, `_regular_price`, `_sale_price`) are derived dynamically at runtime based on active currency.

### Pricing Engine Logic

1. Active currency is retrieved from WooCommerce session
2. Product prices are fetched from currency-specific meta fields
3. If sale price exists and is valid (sale < regular), active price = sale
4. Otherwise, active price = regular
5. WooCommerce filters override native pricing methods

## Filters & Hooks

### Filters

- `wc_mc_supported_currencies`: Modify supported currencies
- `wc_mc_default_currency`: Change default currency
- `wc_mc_clear_cart_on_currency_switch`: Control cart clearing behavior (default: true)

### Example: Add More Currencies

```php
add_filter( 'wc_mc_supported_currencies', function( $currencies ) {
    $currencies[] = 'EUR';
    return $currencies;
} );
```

### Example: Prevent Cart Clearing

```php
add_filter( 'wc_mc_clear_cart_on_currency_switch', '__return_false' );
```

## Requirements

- WordPress 5.8+
- PHP 7.4+
- WooCommerce 5.0+

## Compatibility

- **WP All Import**: Meta keys are compatible with WP All Import
- **SEO Plugins**: Compatible with Yoast SEO and Rank Math (canonical URLs handled)
- **Variable Products**: Full support for WooCommerce variable products
- **Cart/Checkout**: Fully compatible with WooCommerce cart and checkout

## Notes

- Prices are **not converted** between currencies - they are independent
- Cart must be single-currency (all items same currency)
- Currency selection is stored in WooCommerce session
- Order currency is saved to order meta (`_wc_mc_order_currency`)

## Support

For issues or questions, please visit [sharinoo.ir](https://sharinoo.ir) or contact support.

**Author:** milad . jamshidi  
**Website:** [sharinoo.ir](https://sharinoo.ir)

## License

GPL v2 or later

