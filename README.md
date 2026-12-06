# Mindzer Magento Store

A customized **Magento Open Source ** storefront
using the **Hyvä theme**. This project was developed as part of the
Mindzer Developer Assessment, focusing on storefront improvements,
custom module development, and supplier API integration.

## Project Overview

The project includes Magento environment setup, a Hyvä child theme,
enhancements to gift-message and gift-wrapping functionality, a
Frequently Bought Together feature, and a separate supplier product
catalog powered by an external API.

<img width="1470" height="836" alt="image" src="https://github.com/user-attachments/assets/368c676f-10c7-4539-826e-7c7d21190da4" />

<img width="1470" height="837" alt="image" src="https://github.com/user-attachments/assets/41e3ba2d-b261-4beb-a261-e58b0a87b4a3" />

<img width="1470" height="836" alt="image" src="https://github.com/user-attachments/assets/12d7f597-7d7a-4f58-a227-cb7c217a8bb9" />

<img width="1470" height="838" alt="image" src="https://github.com/user-attachments/assets/e7789c04-005e-4dca-972a-43e7864d9d95" />

<img width="619" height="839" alt="image" src="https://github.com/user-attachments/assets/fdcd7b11-25d6-4453-b1a0-fe9f99f84a5b" />

<img width="1470" height="836" alt="image" src="https://github.com/user-attachments/assets/a4a81702-5fbd-46ed-88a4-a9bf73c25030" />



## Main Features

### Magento and Hyvä Theme

- Magento Open Source 2.4.8-p5 installation and local environment
  configuration.
- Hyvä theme integration.
- Custom child theme: `Mindzer/Custom`, based on `Hyva/default`.
- Responsive storefront layout and navigation.

### GiftMessagePlus

- Repaired and enhanced the custom `Mindzer_GiftMessagePlus` module.
- Added gift-wrapping selection and gift-message input to the product
  page.
- Integrated wrapping fees into product and cart price calculations.
- Displayed product price, wrapping fee, and combined totals.
- Saved gift selections with cart items.

### Frequently Bought Together

- Displays up to three products from the current product's Magento
  Related Products list.
- Shows product images, titles, checkboxes, and prices.
- Updates the displayed combined price when related products are
  selected or deselected.
- Integrates selected related products with the product page's Add to
  Cart action.
- Includes an add-action confirmation modal.

**Verification note:** Selection and price updates were checked in the
browser. Full cart submission and mini-cart refresh still require
end-to-end verification.

### Supplier Catalog

- Custom module: `Mindzer_SupplierCatalog`.
- Retrieves supplier products directly from an external API rather
  than importing them into Magento's native catalog.
- Displays the 30 supplier products returned during testing.
- Provides clickable product cards and individual supplier detail
  pages.
- Displays available supplier information such as description, SKU,
  brand, category, rating, weight, and availability.
- Allows the API endpoint and authentication settings to be configured
  in Magento Admin.
- Handles paginated responses and localized product names.
- Adds Supplier Products navigation and redirects the storefront
  homepage to the supplier listing page.

Supplier detail pages also include quantity controls and
gift-message/gift-wrapping price previews.

**Limitation:** Supplier products are external API records and are not
native Magento catalog products. The supplier purchase confirmation is
currently a preview; it does not add supplier products to Magento's
cart. The API images observed during testing were category/SKU
placeholder images rather than actual product photographs.

## Technology Stack

- Magento Open Source 2.4.8-p5
- Hyvä Theme
- PHP
- MariaDB
- OpenSearch
- Tailwind CSS
- Alpine.js (Hyvä frontend approach)
- External supplier REST API
- Git

## Custom Modules

---

Module Purpose

---

`Mindzer_GiftMessagePlus` Gift messages, gift wrapping, and
wrapping-fee calculations

`Mindzer_EcoRating` Custom module included in the
project setup

`Mindzer_FrequentlyBoughtTogether` Related-product selection and
combined pricing

`Mindzer_SupplierCatalog` Supplier API integration, product
listing, and detail pages

---

## Local Development Setup

The assessment environment used a local Magento installation with
MariaDB and OpenSearch. The storefront was accessed at:

`http://localhost:8080/`

### Prerequisites

Prepare a development environment compatible with Magento Open Source
2.4.8-p5, including: - PHP and the required Magento PHP extensions. -
Composer. - MariaDB. - OpenSearch. - A web server configured for
Magento. - Access to the required Magento and Hyvä packages.

### Installation

1.  Clone the repository:

    ```bash
    git clone https://github.com/AliHmoosa/Mindzer_test.git
    cd Mindzer_test
    ```

2.  Install project dependencies if they are not already present:

    ```bash
    composer install
    ```

3.  Configure the local database, search service, and Magento
    environment using your own local settings.

4.  Configure the supplier API endpoint and credentials through the
    Magento Admin configuration. Do not commit API credentials or other
    secrets to the repository.

5.  Enable the custom modules and run Magento setup commands as
    appropriate for the project environment:

    ```bash
    php -d memory_limit=2G bin/magento module:enable Mindzer_EcoRating Mindzer_GiftMessagePlus Mindzer_SupplierCatalog
    php -d memory_limit=2G bin/magento setup:upgrade
    ```

6.  Compile dependency injection when required:

    ```bash
    php -d memory_limit=2G bin/magento setup:di:compile
    ```

7.  to run the app on the port 8080 with the 2gb cli exstand:

    ```bash
    php -d memory_limit=-1 -S localhost:8080 -t pub phpserver/router.php
    ```

8.  Build the Hyvä/Tailwind theme assets using the theme's configured
    build workflow, then deploy static content and flush the Magento
    cache as needed.

> **Important:** This is a project-oriented setup outline, not a
> replacement for Magento's full installation procedure. A working
> `app/etc/env.php`, database, search service, Composer configuration,
> and valid Hyvä package access are required. Use the PHP version and
> extensions supported by the Magento release and the project's
> dependency lock file.

## Supplier API Configuration

The supplier API settings are managed through the Magento Admin
configuration under the Supplier Catalog section.

- Configure the API URL.
- Enable or disable the integration.
- Enter supplier authentication values in the designated secure
  configuration fields.

The integration handles authenticated requests, paginated responses, and
localized product names. Keep real API tokens and private keys out of
source control. If credentials have ever been committed or shared
publicly, rotate them.

## Assessment Work and Verification

---

Assessment task Work completed Verification / notes

---

Part 1 -- Magento and Installed Magento, Setup and theme work
Hyvä setup configured the completed; PHP memory
environment, enabled limit had to be
custom modules, and increased for
created the Hyvä child memory-intensive CLI
theme commands

Part 2 -- Corrected cart item PHP/XML checks and DI
GiftMessagePlus repair processing, form compilation passed;
placement, and browser test confirmed
gift-wrapping fee a \$15 product plus
display/calculation \$10 wrapping fee
displayed as \$25 per
item

Part 3 -- Category page Tested Observed response times
performance `/supplier-products/`, ranged from
`/t-shirt.html`, and approximately 0.062 to
`/head-ware.html` 0.74 seconds; the
reported slow-loading
issue was not
reproduced, so no
performance code
changes were made

Part 4 -- Frequently Added related-product Browser confirmed
Bought Together selection, dynamic selection and price
combined pricing, and updates; full cart
integration with the submission and
product page Add to Cart mini-cart refresh need
action end-to-end verification

Part 5 -- Supplier API Added API-backed product Browser verification
catalog listing, product detail confirmed 30 linked
pages, navigation, and products and working
homepage redirect detail pages; supplier
cart integration
remains preview-only

---

## Known Limitations and Future Work

- Complete end-to-end testing of the Frequently Bought Together cart
  action and mini-cart refresh.
- Implement a real purchasing/cart integration for supplier products
  if the required supplier-to-Magento order workflow is defined.
- Replace placeholder supplier images if the API or supplier provides
  actual product photography.
- Continue performance monitoring if category-page delays recur in
  another environment.

## Security Notes

- Do not store API tokens, private keys, admin passwords, or other
  secrets in this repository.
- Keep environment-specific configuration such as `app/etc/env.php`
  out of source control.
- Use secure, environment-specific credentials and rotate any
  credentials that may have been exposed.

## Repository

[Mindzer_test -- GitHub](https://github.com/AliHmoosa/Mindzer_test)

## Developer

Developed by **Ali Hussain Moosa** as part of the Mindzer Developer
Assessment.
