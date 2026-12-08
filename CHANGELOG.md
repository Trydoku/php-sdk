# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [2.2.2] - 2026-12-08

### Added
- `Batch::isSetupFailed()` for batches whose generation setup failed

### Fixed
- Recognize the `setup_pending` and `setup_failed` values the API sends in `setup_status`. `waitForCompletion()` now returns a batch whose setup failed instead of polling until it times out, and `isSetupPending()` is true for `setup_pending`

## [2.2.1] - 2026-12-08

### Changed
- Republish the 2.2.0 code from corrected repository history; no code changes. Use 2.2.1 instead of 2.1.0 or 2.2.0

## [2.2.0] - 2026-12-08

### Added
- `Config::$allowInsecureLocalHttp` to opt in to plain HTTP for `localhost`, `127.0.0.1`, and `[::1]` during local development
- PHP 8.5 in the CI matrix

### Security
- Validate `Config::$baseUrl` before any request is sent: require an absolute HTTPS URL with a host and reject credentials, query strings, fragments, whitespace, and control characters, so the bearer token is never sent over plain HTTP to a remote host

### Changed
- **Migration:** A `baseUrl` using plain HTTP now throws `InvalidArgumentException`. Switch to HTTPS, or pass `allowInsecureLocalHttp: true` for a local server on `localhost`, `127.0.0.1`, or `[::1]`. The default production URL is unaffected.
- Allow Guzzle 8, PSR-7 3, PHPUnit 12–13, and Infection 0.35 for development while keeping PHP 8.2 support
- Exclude PHPStan and PHP_CodeSniffer configuration from distribution archives

## [2.1.0] - 2026-11-16

### Added
- Add `Batches::downloadZipTo()` to stream archive downloads to a writable PHP stream

### Fixed
- Reject successful ZIP download responses without a ZIP file signature and bound streamed error diagnostics
- Reject negative and non-integer batch row indexes instead of coercing them

## [2.0.0] - 2026-10-05

### Added
- PHPStan level 8 (`composer analyse`) and PHP_CodeSniffer PSR-12 (`composer cs`) with CI checks

### Fixed
- Snapshot request builder arrays and reject objects/resources; validate generation row limits and batch IDs locally; validate batch item lists and absolute timestamps; preserve HTTP response context for batch schema errors; distinguish 409 batch-file errors from idempotency conflicts; clarify optional Composer discovery plugin setup

### Changed
- **Migration:** Existing requests with object/resource values or more than 128 nested array levels now fail locally. Batch generation now rejects 0 or more than 500 rows before transport; malformed item lists/timestamps and empty/dot batch IDs are rejected. Catch `TrydokuException` for general API handling: `ConflictException` now represents `IDEMPOTENCY_IN_PROGRESS` only, `BATCH_FILES_MISSING` uses `BatchFilesMissingException`, and other 409 responses use `ApiException`.
- Snapshot request builder arrays and reject objects/resources to keep payloads stable after construction

## [1.0.0] - 2026-09-17

### Added
- Initial release of the TRYDOKU PHP SDK
- `Client` class as the main entry point
- `Documents` resource for batch document generation (`POST /v1/generate`)
- `Batches` resource for status polling and ZIP download
- `Batch`, `BatchItem`, `BatchLinks` DTO objects
- `GenerateRequest` builder for constructing generation payloads
- PSR-18 HTTP client support with `php-http/discovery` auto-detection
- `AuthenticatedClient` HTTP adapter for Bearer token authentication
- Typed exception hierarchy mapping all API error codes
- `waitForCompletion()` polling helper with configurable attempts and interval
- `Idempotency-Key` support on generate requests
- `ConflictException`, `UnsupportedMediaTypeException`, and `IdempotencyKeyConflictException`
- `Batch::isSetupPending()` for HTTP 202 `GENERATION_SETUP_PENDING`
- GitHub Actions CI, `SECURITY.md`, and `.gitattributes` export rules

### Fixed
- Continue polling after individual row failures until the batch finishes or reports a terminal failure
- Validate polling arguments and encode batch IDs as URL path segments
- Reject conflicting template sources in `Documents::generate()`
- Reject generate requests that include neither a template UUID nor a Base64 template
- Continue polling while generation setup is still pending
- Map incomplete batch payloads to `ApiException` instead of PHP errors
- Preserve API exception types for malformed error fields and retain invalid JSON response context
- Correct PHPDoc, dependency claims, and exception handling documentation

### Changed
- Remove the unused `Config::timeout` option; configure timeouts on the supplied HTTP client
- Add a shared code style configuration and Composer test, lint, and format commands
- Rewrite the README for open-source readers and clarify PHPDoc across the public API
