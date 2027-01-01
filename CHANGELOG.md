# Changelog

## 4.1.0

### Added

- Hyvä themes show the option type "Customer Benefit" on the product page and add its price.

## 4.0.0

### Breaking changes

- Requires Magento 2.4.6 or newer and PHP 8.1 or newer. Older versions of Magento and PHP 7.1 to 8.0 are no longer
  supported; use version 3.x for these.
- Requires `infrangible/m2-backend-widget` 4.0, `infrangible/m2-catalog-product-customer-price` 4.0,
  `infrangible/m2-catalog-product-price-calculation` 4.0, `infrangible/m2-core` 5.0 and `infrangible/m2-foundation` 3.0.
- A purchase grants the benefits of all target products. Version 3 only granted the one with the highest priority. If
  several benefits have the same target product, the one with the highest priority is still used.
- A full refund of the source product switches off the personal prices that it granted. This works for orders that are
  paid after the update; the orders before do not contain which prices they granted.
- The option type "Customer Benefit" is only shown and can only be ordered if a benefit is available for the customer.
- The price of the option type "Customer Benefit" always comes from the benefit, also if a price is saved for the option.
- Orders no longer store the prices of the selected options. Use
  [Infrangible Catalog Product Option Price](https://www.infrangible.dev/modules/catalog-product-option-price) for this.
- The methods of `Helper\Data`, the model, its collection and the calculation changed. Other code that uses them needs
  to be adjusted.

### Fixed

- The personal price was 0 if a benefit that did not match came before the one that did.
- Each paid invoice of an order granted the benefits again, also for products that it did not contain.
- The personal price of a benefit for one website applied to all websites.
- Benefits for a value were not granted if the customer selected several values, for example of checkboxes.
- The list of values was empty when a benefit was added on the page of a product.
- Products with the option type "Customer Benefit" could not be saved in the admin without a benefit for everybody.
- An empty priority was saved as 0. Now it is 100, the default.
- The option type "Customer Benefit" was free without a benefit, ignored the customer groups, and was missing on cached
  pages for customers with a benefit for some days after the registration.
- In the admin, the option type "Customer Benefit" did not use the customer and the website of the order.
- Products with the option type "Customer Benefit" showed an error page to customers without a benefit, and could not be
  added to the cart if the option was not sent, for example with the APIs.
- The checkbox was not selected when a product was edited in the cart.
- Reading orders of products with options with the APIs failed without `infrangible/m2-catalog-product-option-price`.
- An order with a free source product failed.
- `composer.json` did not require all used modules.

### Changed

- When a benefit is added, changed or deleted, the cached pages of its source product are cleaned as well.
- The table is declared in `db_schema.xml`, and the benefits are kept. The times of creation and change are saved.
- The list on the page of a product also shows the option, its value and the API flag.

### Added

- Translations into 24 languages
