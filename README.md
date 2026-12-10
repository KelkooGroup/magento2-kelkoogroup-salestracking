# Kelkoo Group Sales Tracking - Magento module

Official Kelkoo Group Sales Tracking (KST) module for Magento Open Source,
Adobe Commerce (on-premises and cloud infrastructure) and Mage-OS, versions
2.4.7, 2.4.8 and 2.4.9 (Mage-OS: the releases built on them), on PHP 8.2 to
8.5. Works with Luma-based and Hyvä themes.

## Installation

With Composer, from the Magento root:

```
composer require kelkoogroup/module-sales-tracking
bin/magento module:enable KelkooGroup_SalesTracking
bin/magento setup:upgrade
```

In production mode, then also run:

```
bin/magento setup:di:compile
bin/magento setup:static-content:deploy
```

Without Composer, extract the release zip into
`app/code/KelkooGroup/SalesTracking` (`registration.php` directly in that
folder), then run the same `bin/magento` commands.

## Configuration

In the admin, **Stores > Configuration > Kelkoo Group > Sales Tracking**:
enter your merchant identifier (and optionally the country of the
campaign). Settings can differ per website or store view, with the scope
switcher. The full guide is in [PUBLIC-DOC.md](PUBLIC-DOC.md).

## What it does

- Lead tag (`leadtag.js`) in the `<head>` of every storefront page. It
  carries nothing visitor-specific, so pages stay full-page-cacheable.
- On the one-page checkout success page: the conversion tag (`ks.js`) and
  the same sale sent server to server from the shop, so it is still tracked
  when the visitor's browser blocks the conversion tag.
- A sale is sent once, even when the customer reloads the success page.
- The inline script is rendered through Magento's `SecureHtmlRenderer` and
  the tracking hosts are declared in `etc/csp_whitelist.xml`, so it works
  with Magento's Content Security Policy.

## Consent

The lead tag (`leadtag.js`) sets first-party cookies, so it must wait for
the visitor's consent:

- **Magento's Cookie Restriction Mode on** (`web/cookie/cookie_restriction`):
  the module renders a small inline loader instead of the `leadtag.js`
  `<script>`. It adds `leadtag.js` once the `user_allowed_save_cookie`
  cookie accepts the current website - right away on later pages, or as
  soon as the visitor clicks "Allow Cookies" on the landing page (Luma's
  jQuery event `user:allowed:save:cookie`, Hyvä's window event
  `user-allowed-save-cookie`).
- **Mode off** (the default, shops with a third-party consent management
  platform): the plain `leadtag.js` `<script>`, which the merchant's CMP
  blocks by its URL until consent.

The settings page and the public documentation say so. Never block the
conversion tag (`ks.js`) - so never the whole `s.kk-resources.com` domain
either.

## Module layout

```
registration.php, composer.json, etc/module.xml   # module declaration
etc/adminhtml/system.xml, etc/acl.xml, etc/config.xml
                                    # settings page, its permission, defaults
etc/db_schema.xml                   # table of orders already sent
etc/frontend/events.xml             # success page observer
etc/csp_whitelist.xml               # tracking hosts for Content Security Policy
Observer/                           # tracks the order shown on the success page
Model/                              # settings, sale mapping, server-to-server call
ViewModel/, view/frontend/          # lead tag and conversion tag
Block/Adminhtml/                    # settings page fields
i18n/                               # admin translations
Test/Unit/                          # unit tests
```

## Development

```
composer config repositories.mage-os composer https://mirror.mage-os.org/
composer update --ignore-platform-req='ext-*'
vendor/bin/phpunit
vendor/bin/phpcs
```

(The first command edits `composer.json`; don't commit that change.)

## License

[Open Software License 3.0](LICENSE) (OSL-3.0).
