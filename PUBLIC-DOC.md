# Magento

Install Kelkoo Sales Tracking on Magento Open Source, Adobe Commerce or
Mage-OS with the official **Kelkoo Group Sales Tracking** module
(`KelkooGroup_SalesTracking`).

Supported: 
- Magento Open Source (on-premises and cloud infrastructure) 2.4.7, 2.4.8 and 2.4.9
- Mage-OS releases built on them (PHP 8.2 to 8.5, Luma-based and Hyvä themes)
- Adobe Commerce (on-premises) 2.4.7, 2.4.8 and 2.4.9

Adobe Commerce as a Cloud Service (SaaS) does not accept modules. Add the tags with Google Tag Manager or by hand instead, see [Installation methods](https://docs.kelkoogroup.com/for-advertisers/kelkoo-sales-tracking/installation-methods).

## Before you start

### Get your merchantId

See [How To get your merchantId](https://docs.kelkoogroup.com/for-advertisers/kelkoo-sales-tracking/reference-configuration/how-to-get-your-merchantid).

### Remove previous installations

If your shop already sends sales to Kelkoo, remove that first: otherwise
every sale is sent twice.

- The previous Kelkoo module (`Kelkoo_Modulekelkoost`, in
  `app/code/Kelkoo/Modulekelkoost`). From the Magento root:

  ```
  bin/magento module:disable Kelkoo_Modulekelkoost
  rm -rf app/code/Kelkoo/Modulekelkoost
  bin/magento setup:upgrade
  ```

  While it is still enabled, the new module's settings page shows a warning.
- A lead tag (`https://s.kk-resources.com/leadtag.js`) added to your theme,
  typically in `Magento_Theme/layout/default_head_blocks.xml`, or in
  **Content > Design > Configuration > HTML Head > Scripts and Style
  Sheets**.
- Any other Kelkoo tag added to the theme or through a tag manager.

See [Remove Previous Installations of Kelkoo Sales Tracking](https://docs.kelkoogroup.com/for-advertisers/kelkoo-sales-tracking/reference-configuration/remove-previous-installations-of-kelkoo-sales-tracking)
for what to look for.

## Install the module

### With Composer (recommended)

From the Magento root:

```
composer require kelkoogroup/module-sales-tracking
bin/magento module:enable KelkooGroup_SalesTracking
bin/magento setup:upgrade
```

If your shop runs in production mode, then also run:

```
bin/magento setup:di:compile
bin/magento setup:static-content:deploy
```

### Without Composer

1. Download the latest module release (zip):
   https://github.com/KelkooGroup/magento2-kelkoogroup-salestracking/releases/
2. Extract it into `app/code/KelkooGroup/SalesTracking`, so that
   `app/code/KelkooGroup/SalesTracking/registration.php` exists.
3. Run the same `bin/magento` commands as above.

## Configure the module

In the admin, go to **Stores > Configuration > Kelkoo Group > Sales
Tracking**:

- **Enabled**: Yes.
- **Campaigns**: click **Add Campaign**, then enter
  - **Merchant Identifier**: your merchantId (digits only);
  - **Country**: optional, the 2-letter code of the country your products
    are listed on Kelkoo for (fr, de, es, it, nl, uk...).

Click **Save Config**. Sales are tracked from the next order on.

### Several websites or store views?

Settings follow Magento's scopes: set them once in **Default Config**, or
use the **Scope** switcher to set a different Merchant Identifier for a
website (or store view), or to disable tracking on one.

One row is enough even if you run several campaigns with Kelkoo: use any of
your Merchant IDs, Kelkoo matches each sale to the right campaign regardless
of which one you send.

Each website needs a Merchant ID that belongs to it. acme.com and acme.fr
are the same website for Kelkoo; acme.com and safe.com are two different
websites.

## What the module sends

- **Lead tag**, on every page of your shop: remembers that the visitor came
  from Kelkoo.
- **Conversion tag**, on the checkout success page, and the same sale sent
  **server to server** from your shop, so it is still tracked when the
  visitor's browser blocks the conversion tag.

Each sale includes the order number (the one shown to the customer), the
grand total (tax and shipping included), the basket (SKU, name, unit price
and quantity) and the optional fields described in [Why these optional fields matter](https://docs.kelkoogroup.com/for-advertisers/kelkoo-sales-tracking/reference-configuration/how-kelkoo-sales-tracking-automatically-reads-your-google-analytics-data-layer#Why-these-optional-fields-matter):
currency, VAT amount, shipping cost, discount amount, coupon code and
whether the customer already ordered on your shop (not sent for guest
checkouts). Amounts are in the order's currency. There is nothing to fill
in.

A sale is sent once, even if the customer reloads the success page.

Orders placed with the multiple-addresses checkout (multishipping) are not
tracked.

## Configure your Consent Management Platform (CMP)

Kelkoo Sales Tracking relies on two tags with different consent
requirements:

- the **Lead Tag** (`https://s.kk-resources.com/leadtag.js`) must be gated
  behind user consent:
  - if you use Magento's own cookie banner (**Cookie Restriction Mode**, in
    **Stores > Configuration > General > Web > Default Cookie Settings**),
    the module does it for you: the lead tag only loads once the visitor
    clicks "Allow Cookies", including on the page they land on;
  - if you use a third-party CMP, declare the lead tag in it as an
    advertising script;
- the **Conversion Tag** (`https://s.kk-resources.com/ks.js`) should not be
  blocked by a missing consent signal, or your sales will be
  under-reported. Block the lead tag by its full URL, never the whole
  `s.kk-resources.com` domain.

See [Configuring Consent Management (CMP)](https://docs.kelkoogroup.com/for-advertisers/kelkoo-sales-tracking/reference-configuration/configuring-consent-management-cmp) for full setup and
verification instructions.

The module declares the Kelkoo hosts in Magento's Content Security Policy:
there is nothing to add there.

## Test your integration

Place a test order, then check [Test your Kelkoo Sales Tracking setup](https://docs.kelkoogroup.com/for-advertisers/kelkoo-sales-tracking/testing-troubleshooting/test-your-kelkoo-sales-tracking-setup).

## Uninstall

Installed with Composer, from the Magento root:

```
bin/magento module:uninstall KelkooGroup_SalesTracking
```

It removes the module's code, settings and table, and stops sending sales.

Installed without Composer:

```
bin/magento module:disable KelkooGroup_SalesTracking
rm -rf app/code/KelkooGroup/SalesTracking
bin/magento setup:upgrade
```
