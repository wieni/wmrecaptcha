wmrecaptcha
======================

[![Latest Stable Version](https://poser.pugx.org/wieni/wmrecaptcha/v/stable)](https://packagist.org/packages/wieni/wmrecaptcha)
[![Total Downloads](https://poser.pugx.org/wieni/wmrecaptcha/downloads)](https://packagist.org/packages/wieni/wmrecaptcha)
[![License](https://poser.pugx.org/wieni/wmrecaptcha/license)](https://packagist.org/packages/wieni/wmrecaptcha)

> Provides an integration with Google's reCAPTCHA and Friendly Captcha.

## Installation

This package requires PHP 8.2 and Drupal 11.4 or higher. It can be
installed using Composer:

```bash
 composer require wieni/wmrecaptcha
```

For setup of **reCaptcha key** read [the Wieni Handbook](https://github.com/wieni/handbook/blob/6ede4f8fa761cbd666af68124432997e567ab0e8/engineering/drupal/modules/wmrecaptcha/index.html.md).

## Friendly Captcha

[Friendly Captcha](https://friendlycaptcha.com) is an accessible, EU-based
alternative to reCAPTCHA. Create an application and an API key with the
_Captcha Siteverify_ permission in its dashboard, and set these container
parameters, for example in a service provider:

| Parameter | Value |
|---|---|
| `wmrecaptcha.friendlycaptcha.site_key` | The sitekey of the application |
| `wmrecaptcha.friendlycaptcha.api_key` | The API key (secret) |
| `wmrecaptcha.friendlycaptcha.endpoint` | `global` (default) or `eu`, which requires an Advanced or Enterprise plan |

Then add the element to a form:

```php
$form['captcha'] = [
    '#type' => 'friendlycaptcha',
];
```

If the site has a Content Security Policy, allow `https://*.frcapi.com` in
`frame-src`.

Submissions are accepted without verification, and an error is logged, when
Friendly Captcha is unreachable or the keys are wrong.

The module contains a copy of the [SDK](https://github.com/FriendlyCaptcha/friendly-captcha-sdk).
To update it, change its version in `package.json` and
`wmrecaptcha.libraries.yml`, and run `npm install && npm run copy-sdk`.

## Changelog
All notable changes to this project will be documented in the
[CHANGELOG](CHANGELOG.md) file.

## Security
If you discover any security-related issues, please email
[security@wieni.be](mailto:security@wieni.be) instead of using the issue
tracker.

## License
Distributed under the MIT License. See the [LICENSE](LICENSE) file
for more information.
