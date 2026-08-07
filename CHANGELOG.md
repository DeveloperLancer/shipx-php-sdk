# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html)
with the usual `0.x` caveat: public APIs may still break before `1.0.0`.

## [Unreleased]

## [0.1.0] - Unreleased

First public MVP+ library cut (tag when maintainers cut `v0.1.0`).

### Added

- `ShipXClient` with Bearer and public executors (`create` / `createPublic`)
- Organizations, Shipments (simplified + offer mode), Labels, Tracking, Statuses, Services
- Points, Dispatch Orders (+ comments + printouts), Batches
- Shipment update / cancel / selectOffer / buy (+ bulk variants)
- MPK dictionary CRUD + COD report binary download (inventory **37/37**)
- Webhook payload parser + `WebhookIpAllowlist` (no HTTP webhook server)
- Opt-in stage smoke suite (`composer test-stage`)
- Unofficial OpenAPI 3.0.3 + contract gate (`composer contract-check`)

### Notes

- SDK does **not** poll, retry, or run a webhook HTTP server
- Shipment `mpk` is the MPK **name** string; no MPK DELETE; COD bytes are not parsed into rows
- Pin a Composer version constraint; `0.x` may introduce breaking changes
