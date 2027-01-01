# Infrangible Catalog Product Customer Benefit

Rewards purchases with follow-up prices: customers who buy one product get a special price or a discount for another
product, for example for a maintenance contract after buying a device. The benefit already applies while both products
are in the cart, and becomes a personal price of the customer when the order is paid. The personal prices are the ones of
[Infrangible Catalog Product Customer Price](https://www.infrangible.dev/modules/catalog-product-customer-price).

## Benefits

A benefit consists of:

- Source Product: what the customer has to buy, optionally only with an option (Source Product Option, for options
  without values like text fields) or with a value (Source Product Option Value, for example of a drop-down)
- Target Product: what the customer gets the benefit for
- Price (a fixed price in the base currency, also 0) or Discount (in percent), not both
- Limit: the quantity that the customer can buy with the personal price after the purchase. Empty for no limit.
- Days After Created At: only customers whose account is not older than this number of days get the benefit
- Customer Groups: empty for all groups
- API Flag: a name that orders with this benefit get in the APIs of Magento, see below
- Priority: if several benefits of a customer have the same target product, the one with the highest priority is used
- Website: the website of the benefit, or all websites
- Active

The benefits are managed under Infrangible > Customer Benefit > Manage, and in the section "Customer Benefit" on the page
of the source product.

## When customers get a benefit

- **In the cart:** a customer who is logged in and has the source product in the cart gets the price of the benefit for
  the target product.
- **After the purchase:** when the invoice is paid, the customer gets a personal price for each target product. If an
  order is invoiced in parts, each benefit is granted once, with the first paid invoice that contains the source product.
- **After a refund:** when the whole ordered quantity of the source product is refunded, the personal prices that it
  granted are switched off. They stay visible under Infrangible > Customer Price > Manage and can be switched on again.
  After a partial refund, the customer keeps them.

Guests do not get benefits, because they have no account that the prices could belong to.

## The option type "Customer Benefit"

With this type of custom option, the customer can pay the target product together with the source product: a checkbox on
the product page adds the price of the benefit to the price of the source product. After the purchase, the personal price
of the target product is 0.

1. Add an option of the type "Customer Benefit" to the source product. "Show in Frontend" shows the checkbox, and "Label"
   is the text next to it.
2. Create a benefit with this option as Source Product Option.

The checkbox is only shown, and can only be ordered, if a benefit is available for the group and the account of the
customer. In the admin, this is the customer of the order. Guests see it as well, unless the customer groups of the benefit exclude "NOT LOGGED IN". They should be
excluded if the shop allows orders without account, because guests do not get the personal price.

## Orders in the APIs

Orders and their items have the extension attribute `customer_benefit_api_flag` with the API flags of the granted
benefits, separated by commas. In addition, each API flag is an own extension attribute with the value `true`, so
connected systems can recognize these orders.

## Configuration

Stores > Configuration > Infrangible Solutions > Catalog Product Customer Benefit > Customer:

- Check: customer attributes with further dates for "Days After Created At", for example the start of a contract. The
  latest of these dates and of the creation of the account counts.

## Good to know

- Personal prices, also the ones of a benefit in the cart, only apply in the shop itself. Carts that are created with the
  REST or GraphQL APIs or in the admin contain the normal prices. The orders grant the benefits nevertheless.
- With Magento 2.4.8 and the built-in full page cache, customers who are logged in get the cached pages of guests because
  of a bug in Magento. [Infrangible Page Cache Vary Fix](https://www.infrangible.dev/modules/page-cache-vary-fix)
  solves it.

## Hyvä

Hyvä themes are supported. The prices on the product page need
[Infrangible Catalog Product Price Calculation Hyvä](https://www.infrangible.dev/modules/catalog-product-price-calculation-hyva).

## Requirements

- Magento Open Source or Adobe Commerce 2.4.6 or newer
- PHP 8.1 or newer

## Installation

```bash
composer require infrangible/m2-catalog-product-customer-benefit
bin/magento module:enable Infrangible_CatalogProductCustomerBenefit
bin/magento setup:upgrade
```

In production mode, also run `bin/magento setup:di:compile` and `bin/magento setup:static-content:deploy`.

## License

Infrangible Catalog Product Customer Benefit is licensed under the MIT License - see the LICENSE file for details.
