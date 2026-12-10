# Changelog

## 2.0.0

First release of the `KelkooGroup_SalesTracking` module, for Magento Open
Source, Adobe Commerce and Mage-OS 2.4.7 to 2.4.9, on PHP 8.2 to 8.5. It
replaces the previous integration (`Kelkoo_Modulekelkoost`, version 1.0.0),
which must be removed first.

- Installed with Composer (`kelkoogroup/module-sales-tracking`) or from a
  zip; no theme or core file to edit.
- Lead tag on every storefront page, full-page-cache friendly.
- Conversion tag on the checkout success page, and the same sale sent
  server to server, so it is still tracked when the visitor's browser blocks
  the conversion tag.
- Each sale includes the order number, the grand total, the basket (SKU,
  name, unit price and quantity; configurable and bundle products as the
  customer ordered them) and the optional fields: currency, VAT amount,
  shipping cost, discount amount, coupon code and whether the customer
  already ordered on the shop (not sent for guest checkouts).
- A sale is sent only once, even when the customer reloads the success page.
- Kelkoo, Google and Microsoft click identifiers stored by the lead tag are
  attached to the server-to-server sale.
- Settings page in **Stores > Configuration > Kelkoo Group > Sales Tracking**,
  per website or store view: one row per campaign (merchant identifier and
  optional country), validated on save, with guidance on which tag a Consent
  Management Platform must block until consent (the lead tag) and which it
  must never block (the conversion tag), and a warning while the previous
  integration is still enabled.
- With Magento's Cookie Restriction Mode on, the lead tag waits for the
  visitor's consent: it loads once they click "Allow Cookies" (Luma and
  Hyvä cookie banners), and on every later page. With a third-party CMP,
  the lead tag is declared and blocked in the CMP.
- Works with Magento's Content Security Policy, and with Luma-based and Hyvä
  themes.
