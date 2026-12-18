# Changelog

All notable changes to Geo Galleries. Format: [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
versions: [SemVer](https://semver.org/). Newest first.

## [Unreleased]
### Changed
- CI runs only the test groups named in a `[test: …]` flag in the commit message or pull request title; without a flag, and on release tags, every group runs.

## [0.1.4] - 2026-12-18
### Security
- Login tries are also capped per account across all addresses.
- The admin-editable terms sentence on the gallery form is escaped.
### Fixed
- GDPR package v1.0.2: the retention task runs on the live host, plus consent and mail fixes.
### Changed
- The admin product list loads faster, and public pages no longer load the GDPR admin script.
- Coding standard: `.editorconfig`, Pint, and `npm run lint` (ESLint, Stylelint, Pint) in CI.

## [0.1.3] - 2026-12-18
### Added
- The site's own galleries can be imported on production; the import skips galleries that already exist, so it can run again.
### Changed
- GDPR erasure anonymises the account instead of deleting it, because orders and author earnings must stay linked by law. Galleries, venues and votes are deleted, and admins can restore the account.
- A delayed bank debit (e.g. SEPA) shows "payment is being processed" instead of failing the order.
- Store pages read settings and languages once per request, which makes them faster.

## [0.1.2] - 2026-12-18
### Added
- Store cart, and refunds by admins (Stripe and PayPal through their APIs, NestPay marked after a refund in the bank's portal).
- Venues show on the gallery map.
### Fixed
- Stripe payments that arrive later (delayed methods such as SEPA) now complete the order, so the buyer gets the photos.
- A late failure or cancel never overwrites an order that was already paid.
- Marking an earning as paid out marks only the row the admin saw, not every unpaid earning of that author.
- Replacing a venue photo no longer leaves the old full-size original behind.
- PayPal captures whose amount or currency does not match the order are logged.

## [0.1.1] - 2026-12-18
### Fixed
- Deploys create the public storage link in a way the live host allows; the first deploy stopped there.

## [0.1.0] - 2026-12-18
### Added
- First release: galleries of places on a map, competitions, a photo store and venues.
- Separate admin portal accounts.
- GDPR through `blazingsun/laravel-gdpr`, with a daily retention run.
- Release tags deploy to geogallery.blazingsun.space after lint, PHPUnit and Playwright pass.
- Tests are split into feature groups that can run alone, locally and in CI.

[Unreleased]: https://github.com/donmilorad87/geogalleries/compare/v0.1.4...HEAD
[0.1.4]: https://github.com/donmilorad87/geogalleries/compare/v0.1.3...v0.1.4
[0.1.3]: https://github.com/donmilorad87/geogalleries/compare/v0.1.2...v0.1.3
[0.1.2]: https://github.com/donmilorad87/geogalleries/compare/v0.1.1...v0.1.2
[0.1.1]: https://github.com/donmilorad87/geogalleries/compare/v0.1.0...v0.1.1
[0.1.0]: https://github.com/donmilorad87/geogalleries/releases/tag/v0.1.0
