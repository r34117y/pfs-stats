# Isolated GP/KMP browser validation

Use only a disposable HTTP instance and a separate PostgreSQL *_test database. Integration tests truncate a different *_test database. Browser imports Halacha, creates KMP configuration and toggles availability. All fixtures and credentials remain outside production. Credentials JSON is read from CLUB_IMPORT_AUTH_FILE and is never printed.

Run after migrations and verified GP1/GP2 backfill, with Halacha absent. BASE_URL (or CLUB_IMPORT_BASE_URL), CLUB_IMPORT_AUTH_FILE, PLAYWRIGHT_MODULE and CHROME_PATH are supported. Default club is4; CLUB_IMPORT_ORGANIZATION_ID overrides it. Start the dedicated PHP server using APP_ENV=test, DATABASE_URL pointing to the disposable copy and REDIS_URL pointing to isolated Redis14. Use a separate Redis database for the independent CLI copy. Restore the copy before repeating an importing scenario. Sources: tests/Fixtures/club_gp. Reports/screenshots go to ignored var/club-gp-validation.

Additional non-importing browser checks:

- `club-gp-preview-race.cjs`: three pending revisions, reverse response order, blocked confirm and no writes. Uses actual backend previews, preserving original file bytes when delaying responses.
- `club-gp-view.cjs`: 23 current-season rows, previous-season GP9 classified with an explicit selection, navigation, keyboard details and both viewports.
- `club-kmp-view.cjs`: deterministic calculated JSON fixture for team assignments, reserve and a tie crossing the last team's boundary; no claim of historical KMP completeness.
- `club-gp-performance.cjs`: twenty user-visible measurements for separately seeded 100-player/9-GP organization `GP_PERFORMANCE_ORG` (default9999).

The existing `club-tournament-import.cjs` also checks the GP suggestion and persisted flag. It accepts both a newly published full ranking and the explicit unavailable-source warning; in the latter case it verifies that semantic values of the last published ranking remain unchanged. JSON-LD generated `@id` fields are technical identifiers and are excluded from that comparison.

`club-kmp-admin-conflict.cjs` changes and restores one disposable edition to verify that an availability conflict preserves typed configuration and does not silently acknowledge a newer revision. It requires the same explicit BASE_URL/auth file and an existing test edition.

Performance fixture includes five actual rounds for every tournament (4500 player perspectives; 45 played games for each of the 100 players). Recreate it only in the disposable HTTP copy:

```bash
docker compose exec -T -e XDEBUG_MODE=off \
  -e GP_PERFORMANCE_DATABASE_URL=postgresql://app:app@postgres:5432/gp_browser_20261130_test \
  php php tests/Fixtures/club_gp/seed-performance.php
docker compose exec -T -e APP_ENV=test -e XDEBUG_MODE=off \
  -e REDIS_URL=redis://redis:6379/14 php php bin/console app:dataset-version:bump
```

Then run `club-gp-performance.cjs` with BASE_URL/PLAYWRIGHT_MODULE. Do not run Redis-clearing PHPUnit concurrently with the benchmark or cache freshness browser acceptance.
