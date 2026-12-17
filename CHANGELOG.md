# Changelog
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.3.1] - 2026-12-17
### Added
- Add a `friendlycaptcha` form element, as an alternative to reCAPTCHA

## [1.3.0] - 2026-10-26
### Added
- Drupal 12 support.
- A `#[FormElement]` attribute next to the annotation of the `recaptcha` form element.

### Fixed
- Decode the verification response with `json_decode()` instead of Guzzle's `Utils::jsonDecode()`, which is removed in
  Guzzle 8.

### Removed
- Support for Drupal before 11.4 and PHP before 8.2. The module now requires Drupal `^11.4 || ^12` and PHP 8.2 or
  higher.

## [1.2.2] - 2026-12-17
### Added
- Add a `friendlycaptcha` form element, as an alternative to reCAPTCHA

## [1.2.0] - 2025-07-10
### Added
- Add Drupal 11 support

## [1.1.1] - 2024-03-15
### Fixed
- Fix Drupal deprecations

## [1.1.0] - 2023-09-12
### Added
- Add support for the invisible reCAPTCHA v2
- Add Drupal 10 support

## [1.0.5] - 2021-02-15
### Fixed
- Catch network errors during verification
- Fix type error when passing an array as response token

## [1.0.4] - 2020-10-02
### Fixed
- Fix render script

## [1.0.3] - 2020-10-02
### Fixed
- Wrap behavior in anonymous function

## [1.0.2] - 2020-10-02
### Fixed
- Add missing core/drupal dependency to library

## [1.0.1] - 2020-09-28
### Fixed
- Fix issue when no token is provided in the request

## [1.0.0] - 2020-09-16
Initial release
