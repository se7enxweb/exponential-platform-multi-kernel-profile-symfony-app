# Exponential Platform Multi-Kernel profile: symfony-app

Versioned Symfony app profile for the Exponential Platform Multi-Kernel bundle: supported Symfony 6.4, 7 and 8 applications, in-process and proxy transport, conformance probes and latency budgets, checked weekly against new upstream releases. Keeps Symfony apps inside Exponential Platform verified.

`se7enxweb/exponential-platform-multi-kernel-profile-symfony-app` describes Symfony applications 6.4, 7 and 8 for the Exponential
Platform Multi-Kernel Bridge (MKB, decision 54):

- `versions`: the upstream versions and their lifecycle (`supported`, `deprecated`, `removed`);
  `kernel:doctor` warns on a deprecated version and fails on a removed or unlisted one;
- `transport`: how the upstream is reached (FastCGI front controllers or HTTP) and the PHP floor
  for its pool;
- `conformance`: the probes `exponential:kernel:conformance <instance>` runs through the platform's
  own proxy path, plus the bridge's rules (correlation id, no hop-by-hop headers, cookies scoped to
  the public path, no internal redirects, a missing page stays a 404) and a p95 budget;
- `last_conformance`: the result of the latest weekly run, read by `kernel:doctor`.

> **Status:** released as `1.0.0.0` (2026-12-21; later fixes count the last position, `1.0.0.1`); the
> branch head is on Packagist as `1.x-dev`. Branch `1.x`: profile
> schema 1. Profiles describe the upstream, so one branch serves every platform line.

The package type is `exponential-mkb-profile`; the bundle finds installed profiles through
Composer's installed.json. Nothing here depends on the upstream itself.

## Install

```bash
composer require se7enxweb/exponential-platform-multi-kernel-profile-symfony-app:~1.0.0.0
```

Usually not needed by hand: the `symfony-app` bridge requires it, so requiring the bridge installs it. It is on Packagist as `1.0.0.0`.

## Upgrade notes

Schema 1 is the only schema; a profile written for it keeps validating.
New optional keys (`conformance.missing_path`) do not change the schema version.

## Checks

```bash
composer update
php bin/validate-profile          # profile.yaml against profile.schema.json
php bin/check-upstream <source>   # the current upstream release against the version matrix
```

The weekly workflow runs the upstream check every Monday and opens an issue when a new upstream
major is not in the matrix yet.

## Code quality

The scripts in `bin/` pass PHPStan level 8 and the Symfony coding standard, both in CI.

## License

GPL-2.0-or-later. See `LICENSE`.
