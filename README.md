# CaptchaLa for TYPO3

[![Packagist](https://img.shields.io/packagist/v/captchala/typo3.svg)](https://packagist.org/packages/captchala/typo3)
[![License: GPL-2.0-or-later](https://img.shields.io/badge/License-GPLv2--or--later-blue.svg)](LICENSE)

Official TYPO3 extension for [CaptchaLa](https://captcha.la) — a privacy-respecting
CAPTCHA service. Protect your TYPO3 site's frontend login and form_framework
forms (contact, registration, ...) with a one-line install.

Supports TYPO3 **12.4 LTS** and **13.4 LTS** (tested on 13.4).

## Why CaptchaLa

- **Privacy-first.** No invasive tracking, no Google.
- **Fast.** Lightweight loader; verification is fast and the challenge appears quickly.
- **Zero re-implementation.** This extension uses the upstream
  [`captchala/captchala-php`](https://packagist.org/packages/captchala/captchala-php)
  SDK directly — no forked client code, no drift risk.
- **i18n built-in.** Widget UI follows the visitor's browser language
  (BCP-47 tag of your choice; defaults to `auto`).

## What it protects

| Surface | Default action | Notes |
|---|---|---|
| **felogin** login form | `login` | A frontend middleware adds the widget to the login form and checks the token before TYPO3 authenticates the user; a failed check shows the CAPTCHA message above the form's button and does not log in. |
| **form_framework** any form | configurable per element | Drag the "CaptchaLa" element into your form. Its validator checks the token on the server when the form is submitted, before any finisher runs, and shows errors at the element. Default action is `contact_form`; switch to `login` / `register` / etc. via the form editor inspector. |

## Install

```bash
composer require captchala/typo3
```

Composer mode picks the extension up automatically. In classic mode, upload
the release ZIP (it bundles the SDK in `vendor/`) in **Admin Tools →
Extensions** and activate `captchala`.

## Configure

Two ways. Use whichever you prefer; they read the same `ExtensionConfiguration`
keys.

### Backend module (recommended)

After install, a new entry shows up under **Admin Tools → CaptchaLa**:

1. **App Key** — find it in your CaptchaLa dashboard at
   [dash.captcha.la](https://dash.captcha.la).
2. **App Secret** — from the same dashboard. Server-side only; never exposed
   to the browser.
3. **Widget mode** — `popup`, `float`, `embed`, or `bind`. Defaults to
   `bind` (the challenge attaches to your form's submit button).
4. **Language** — BCP-47 tag (e.g. `ja`, `pt-BR`) or `auto` to follow the
   visitor's browser.
5. **Skip CAPTCHA for logged-in fe_users** — recommended on. Already-
   authenticated frontend users bypass the challenge.

Click **Test connection** to verify your credentials end-to-end (it issues a
server token).

### Settings → Extension Configuration

Same fields, exposed as native TYPO3 extension config keys
(`appKey`, `appSecret`, `product`, `lang`, `skipFeUsers`). Useful for
deployment setups where settings live in `additional.php`.

## Add CaptchaLa to a form_framework form

1. Open the form editor.
2. Drag the **CaptchaLa** element into your form (it lives under the
   `custom` group in the element palette).
3. Pick the right **Action scene** (login / register / contact_form / …).

No finisher is needed: the element's validator refuses the submission
before finishers run. (Forms that still list the old "CaptchaLa
verification" finisher keep working; it no longer does anything.)

## Architecture

This extension is a thin glue layer over the canonical PHP SDK:

- `Captchala\Client::issueServerToken()` mints a one-time `sct_` server
  token each time a protected form is rendered (felogin and the form
  plugin are rendered uncached).
- `Captchala\Cms\Widget::renderHtml()` emits the widget markup, the
  `cdn.captcha-cdn.net` loader and the boot script that mounts it with
  `Captchala.init`; in bind mode the challenge runs when the visitor clicks
  the form's submit button and the pass token is written to the hidden
  `captchala_token` field.
- `Captchala\Client::validate()` checks that token once per request; the
  visitor IP is not sent. Errors are standardized through
  `Captchala\Cms\Errors::standardize()`.
- If you enable TYPO3's frontend Content Security Policy, allow scripts
  from `https://cdn.captcha-cdn.net` and `https://cdn.captchala.com`, and
  `blob:` workers.

Every widget uses a server token; the settings do not expose an off
switch.

## Privacy and data processing

CaptchaLa processes the visitor's IP and challenge interaction telemetry.
See the [privacy policy](https://captcha.la/privacy) for details.

## Support

- Source: <https://github.com/Captcha-La/captchala-typo3>
- Issues: <https://github.com/Captcha-La/captchala-typo3/issues>
- Email: <supply@captcha.la>

## License

GPL-2.0-or-later. Required by the TYPO3 Extension Repository (TER) policy.
