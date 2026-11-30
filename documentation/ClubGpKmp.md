# Club GP and KMP operations

GP is available at `/clubs/4/gp` (replace 4 with the club ID). It uses September–August seasons, at most nine GP tournaments, the seven best point scores, and the documented four group tie criteria. Equal unresolved results retain a shared place. Byes and 400:0/0:400 forfeits do not contribute to match statistics. `series_id` remains independent.

Administrators configure KMP at `/user/clubs/4/kmp`; public results are at `/clubs/4/kmp/EDITION_ID`. GP, PFS and club-game periods are independent and inclusive. Configure the minimum actually played club games and team capacities; mark unavailable candidates per edition. All changes require a club admin, session CSRF and current revision and append an audit. On revision conflict, compare with the current configuration before retrying.

KMP uses exact `2 × best-seven GP + last published club ranking + official PFS scalps / corresponding games`. The whole last club snapshot at/before GP period end is used, including people with fewer than ten games. Missing people do not inherit an older personal rating. Confirmed no PFS games means 100; missing PFS coverage or club ranking means incomplete. An unresolved tie crossing a team/reserve boundary remains unresolved. Rosters are proposals, not submitted teams.

## Deployment

Take a normal database backup and review migrations `Version20261130000100` and `Version20261130000200`. After release approval, the existing `bin/deploy-prod.sh` runs migrations; do not use `--no-migrate` for the first GP release. The subsequent, separately authorized production release is recorded in [the deployment report](../specs/003-club-gp/production-deployment-report.md).

After migrations, classify GP1/GP2 explicitly:

```bash
php bin/console app:clubs:gp:backfill 4 --dry-run
php bin/console app:clubs:gp:backfill 4
```

The default sources are the bundled fixtures. Other history requires a JSON selection with `formatVersion:1`, matching `organizationId`, and a `tournaments` list containing canonical date/name/sourceDirectory, relative-or-absolute hhFile/standingsFile paths and both SHA-256 values. Relative paths resolve against the selection file. The bundled two-season selection uses test organization 21: copy it and set the actual club ID and correctly resolved paths before use. Backfill verifies all sources and rows atomically and never reimports. Do not import Halacha into the primary database merely to test deployment.

## PFS evidence

Public reads never contact external websites. Prepare a candidate manifest from official calendars and archived standings/HH:

```bash
php bin/console app:clubs:kmp:build-pfs-manifest EDITION_ID --output=var/kmp-proof.json
php bin/console app:clubs:kmp:verify-pfs-coverage EDITION_ID --manifest=var/kmp-proof.json --dry-run
php bin/console app:clubs:kmp:verify-pfs-coverage EDITION_ID --manifest=var/kmp-proof.json
```

The builder preserves calendars for the period's years and the preceding year (cross-year tournaments), result source files, URLs, retrieval times and hashes in `kmp-proof.sources`. Missing imports, ambiguous identities, missing or future sources produce an incomplete report and exit 1. It is not a certificate. Do not edit out missing events: the verifier independently reconstructs the official catalogue and rejects omissions.

To reproduce offline, use `--offline --catalog-dir=var/kmp-proof.sources --output=var/kmp-offline.json`. Preserve this source directory on durable storage readable by the PHP application. Verifying a complete manifest stores the certificate in PostgreSQL and publishes the dataset version. Reads check preserved file hashes, the current event set and batched DB fingerprints. Source or DB changes invalidate coverage until verified again. Renamed or ambiguous people without source identity confirmation stay incomplete; no performance is synthesized from rounded trank. Split MP phases must each have their official calendar identity/source and non-overlapping games.

The historical KMP 2026 result has **not** been certified: the complete 2025 history is not established by this implementation's test fixtures. The UI therefore shows incomplete where evidence is missing.

## Cache repair and rollback

GP/KMP public responses revalidate immediately; admin/import responses are private/no-store. Dataset version is published after the outer commit. On `persisted=true,cachePublicationPending=true`, run `app:cache:refresh-after-import --org=4`; never retry a committed import to repair Redis. No-op backfill/configuration/proof verification does not publish again.

For application rollback, retain the additive tables and nullable tournament column and restore the earlier application release. Existing Series, games and ranking records remain available. Do not run migration `down` after feature data exists: it removes GP assignments/configuration/audits/certificates. An intentional schema rollback requires a backup and explicit data-retention decision. Run pending migrations again after restarting a release; Doctrine records applied versions and performs a no-op.

Tests and measured results are in [implementation-validation](../specs/003-club-gp/implementation-validation.md). Runtime credentials, reports and screenshots live under ignored `var/club-gp-validation/` and are not release assets.
