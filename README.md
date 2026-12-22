# Exponential Platform Multi-Kernel profile: symfony-app

Versioned Symfony app profile for the Exponential Platform Multi-Kernel bundle: supported Symfony 6.4, 7 and 8 applications, in-process and proxy transport, conformance probes and latency budgets, checked weekly against new upstream releases. Keeps Symfony apps inside Exponential Platform verified.

<!-- mkb-paths:start -->
## Which path are you on?

| You have today | You want | Your path |
|---|---|---|
| A running site (WordPress, Drupal, Joomla, Laravel, CodeIgniter, a Symfony app, Plone, a Python or Ruby app, any HTTP app, or an older Exponential site) | Exponential Platform in front of it now, its content in Exponential step by step, and in the end (optionally) pure Exponential without the MKB | **[Path A: migrate an existing site](#path-a-migrate-an-existing-site)** |
| Nothing yet (a new project) | A new Exponential Platform site with the MKB and one or more foreign kernels from day one | **[Path B: new site installation](#path-b-new-site-installation-into-the-mkb)** |
| An existing Exponential Platform project | Add a foreign kernel to it | Path B, from step 2 |

Path A has three stages; you may stop at any of them and stay there as long as you like:

```
Stage A1  run the existing site unchanged behind Exponential Platform (MKB bridge + profile)
   |          rollback: exponential:kernel:remove <name> --yes  (keeps every file and table)
Stage A2  import its content into Exponential in repeatable stages (SQLi Import: dry run, run, report, retry, undo)
   |          rollback per stage: ext:sqliimport:undo <run> ; route back with exponential:kernel:route:add
Stage A3  pure Exponential: remove the instance, the bridge and (optionally) the bundle; MKB no longer required
```

Full guides: [migrating an existing site](https://github.com/se7enxweb/exponential/blob/main/doc/eng-us/guides/platform-multi-kernel/migrating-an-existing-site.md) and [new site installation](https://github.com/se7enxweb/exponential/blob/main/doc/eng-us/guides/platform-multi-kernel/new-site-installation.md) (all pages: [kernel guide folder](https://github.com/se7enxweb/exponential/tree/main/doc/eng-us/guides/platform-multi-kernel), [doc.exponential.earth](https://doc.exponential.earth/platform/multi-kernel-bridge)).

Pick the release of your platform line (this profile is `~1.0.0.0` on every line and is pulled in by its bridge):

| Platform line | Branch | Bundle and bridges |
|---|---|---|
| DXP 6.x | `6.x` | `~1.4.0.0` |
| DXP 5.x | `5.x` | `~1.3.0.0` |
| DXP 4.6 | `4.x` | `~1.2.0.0` |
| DXP 3.3 | `3.x` | `~1.1.0.0` |
| DXP 2.5 | `2.x` | `~1.0.0.0` (no Flex: `bin/mkb-install`) |
| every line (profiles) | `1.x` | `~1.0.0.0`, pulled in by the bridge |

## Path A: migrate an existing site

Mode for Symfony app: in-process where the `symfony-app-bundles` gate is on (5.x: Symfony 7 apps, 6.x: Symfony 8 apps), otherwise proxied.

### Stage A1: run the existing Symfony app site unchanged behind Exponential Platform

Before you start (manual): back up the site's files and database; note its address (PHP-FPM socket or HTTP address) and its document root.

```bash
composer require se7enxweb/exponential-platform-multi-kernel-bundle:<release>
composer require se7enxweb/exponential-platform-symfony-app-bridge:<release>   # also pulls its profile
bin/console exponential:kernel:doctor
bin/console exponential:kernel:add symfony-app --name=app --path=/app --mode=proxy --dry-run
```

Point the proxy at the running application with `--upstream-url` and `--script-filename`. The plan lists packages, tables, routes, the pool and the environment variables to set; nothing changes. Then run the same command without `--dry-run`, with `--yes` (and `--apply-system` to install a generated PHP-FPM pool). Set the environment variables it prints, point the public host at the platform (manual), and check:

```bash
bin/console exponential:kernel:list
bin/console exponential:kernel:status
bin/console exponential:kernel:conformance app
bin/console exponential:kernel:doctor
```

Rollback: `bin/console exponential:kernel:remove app --yes` (registration only; files, tables and pool stay), then point DNS back (manual). Stage A1 is a supported end state.

### Stage A2: import the content into Exponential

**Precondition for Stage A2: an Exponential 6.0.15 installation with a siteaccess for the target site.** The MKB moves no content itself; content is imported by 7x SQLI Import (`se7enxweb/sqliimport` 2.0.8), whose commands run inside that installation's root against a siteaccess (`-s <siteaccess>`). In a platform project that is the bundled Exponential 6 kernel (`ezpublish_legacy/`, `se7enxweb/exponential:dev-main`, the 6.0.15 line) sharing the platform's database, with `expqueue` and `expui` active. Exponential Platform DXP ships no Exponential 6 kernel: use Exponential Platform Legacy (2.5, 3.3, 4.6, 5.0) or Nexus 1.2.0.x or earlier, or a plain Exponential 6.0.15 install on the same database. Expose the siteaccess first, then install the import tables (`./console ext:expqueue:install-schema`, `./console ext:sqliimport:install-schema`) and the `expqueue` cron line; the nine set-up steps are in the [migration guide](https://github.com/se7enxweb/exponential/blob/main/doc/eng-us/guides/platform-multi-kernel/migrating-an-existing-site.md).

Per section (news, blog, products ...), from the Exponential 6 root:

1. Create the import in the administration (Imports, Catalogue, New import) with the source no Symfony-app-specific source: `sql` (a query against the application's own database), `rest_api`, `json` or `csv`. Map it to a content class and parent node, with a key / remote ID pattern such as `app-{id}` so re-runs update instead of duplicating. *(Manual: imports are defined in the admin editor.)*
2. Dry run, then run, then check:
   ```bash
   ./console ext:sqliimport:run <import> --dry-run --wait -s admin
   ./console ext:sqliimport:run <import> --wait -s admin
   ./console ext:sqliimport:status <run> -s admin
   ./console ext:sqliimport:report <run> --outcome=failed --output=var/import/run-<run>-failed.csv -s admin
   ./console ext:sqliimport:retry <run> --wait -s admin
   ```
3. Re-run (or schedule) the import while the old site is still edited; records are matched by key.
4. Switch that section to Exponential: `bin/console exponential:kernel:route:list`, `bin/console exponential:kernel:route:remove <route>`, then `bin/console exponential:kernel:route:match <url>`; purge with `bin/console exponential:kernel:cache:purge app --tag=<tag>` and `php bin/php/ezcache.php --clear-id=content`. Changed URLs need redirects (manual).

Rollback of a stage: `./console ext:sqliimport:undo <run> --wait -s admin` (created objects go to the trash, updated ones get their previous version back) and `bin/console exponential:kernel:route:add <route> --upstream=app --path=/blog`.

### Stage A3: pure Exponential, MKB no longer required

1. Last sync and freeze (manual): stop editing in the old site, run every import once more, check the reports.
2. Nothing may still route there: `bin/console exponential:kernel:route:list`; `bin/console exponential:kernel:remove app --refuse-if-data` exits `2` while its directories or tables exist.
3. Remove the instance: `bin/console exponential:kernel:remove app --dry-run`, then `--yes` (registration only, keeps the data) or `--purge --yes --confirm-name=app --apply-system` (backed up first into `var/multi-kernel/backup/<time>-app/`).
4. Remove the packages: `composer remove se7enxweb/exponential-platform-symfony-app-bridge`, then `composer remove se7enxweb/exponential-platform-multi-kernel-bundle` when no instance is left; move the MKB configuration file aside (manual).
5. Retire the old site's virtual host, pool and database server after your own backup (manual). The imported content stays: it is ordinary Exponential content.

## Path B: new site installation into the MKB

1. Create the project: Exponential Platform Legacy (`se7enxweb/exponential-platform-legacy`, with Exponential 6 and SQLi Import) or Exponential Platform DXP (`composer create-project se7enxweb/exponential-platform-dxp-skeleton exponential_website`, no Exponential 6 kernel); install it by its README.
2. Require the bundle and this bridge and check:
   ```bash
   composer require se7enxweb/exponential-platform-multi-kernel-bundle:<release>
   composer require se7enxweb/exponential-platform-symfony-app-bridge:<release>   # also pulls its profile
   bin/console exponential:kernel:doctor
   ```
3. Plan, then add the instance (the compatibility checker picks in-process or proxy; `--mode=proxy` forces proxy):
   ```bash
   bin/console exponential:kernel:add symfony-app --path=/app --dry-run
   bin/console exponential:kernel:add symfony-app --path=/app --yes
   ```
   Set the environment variables it prints; secrets stay references in `config/packages/exponential_multi_kernel.yaml`.
4. Check: `exponential:kernel:list`, `exponential:kernel:status`, `exponential:kernel:route:match <url>`, `exponential:kernel:conformance app`, `exponential:kernel:doctor`.
5. Run the kernel's own tools and cron through the platform: `bin/console exponential:kernel:run app -- <args>`.

Rollback: `bin/console exponential:kernel:remove app --yes` (keeps data) or `--purge ...` (backed up first), then `composer remove se7enxweb/exponential-platform-symfony-app-bridge`.

Platform guide: [symfony-apps.md](https://github.com/se7enxweb/exponential/blob/main/doc/eng-us/guides/platform-multi-kernel/symfony-apps.md).
<!-- mkb-paths:end -->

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
