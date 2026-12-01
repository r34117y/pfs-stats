# Club tournament results import

The import accepts an HH file and its final standings file. Both Windows-1250 and UTF-8 are supported. The organization must already exist; BLUBRY has local id `4`.

```bash
docker compose exec -T php php bin/console app:clubs:tournaments:import \
  Blubry_turnieje/17032026_Blubry531_KuczbajHH.txt 4
```

The console automatically reads the adjacent file with `HH` removed from its filename. Use `--standings=/path/to/results.txt` if the final standings file has another name.

In `/user/tournament-results/add`, select the organization and **both files together** in the file picker. The order of the selected files does not matter. The preview does not write to the database; confirming imports one tournament. The API uses multipart fields `organizationId`, `results` (HH), and `standings` (final classification). An organization administrator is required. Importing the same organization/date/name again returns a conflict without inserting rows.

## Source limitations and validation

HH uses `PAUZA` for both an awarded pause and an absence. A pause earns 350 small points and 0.5 large points; an absence earns neither. HH alone cannot distinguish them, so files containing `PAUZA` require the final classification. The parser validates the tournament heading, player names/count, score totals, and large points against that classification before any database writes. Invalid dates, unrecognized game rows, inconsistent files, and missing opponents fail the import.

If a player has several pauses and only some earned points, the files identify their number but not their rounds. Their points and game totals are retained in `tournament_result`. Their counts are also recorded as `byesWithoutKnownRound` in the import audit (`text_resource`, type 9002). No game with a guessed round is inserted. Known-round awarded pauses have one game row; a played game has two rows, one from each player's perspective. HH does not identify the starting player, so `host` remains null. A pause has no opponent ranking.

The tournament date and name always come from the HH heading. Directory names and the multipart `sourceDirectory` field do not affect imports. `2505.2026` is accepted as the legacy spelling of `25052026`. Historical imports used directory metadata to correct conflicting headings (Regosol 535, Hipoksja 536, and Klymenia 540); those existing records remain unchanged.

Players already belonging to the target club are matched first. Other existing global profiles are reused and linked to the club; genuinely new names create new profiles. Ambiguous matches fail instead of choosing an arbitrary profile. Players, organization links, tournament, games, standings, and audit are written in one transaction.

A successful console or HTTP import publishes a new dataset cache version. If cache publication fails after commit, the response explicitly says the tournament was saved. Repair the cache with `app:cache:refresh-after-import`; do not attempt to insert the tournament again.

## Automated checks

Create a separate database ending in `_test` with the application's PostgreSQL schema. The integration harness refuses the normal application database, and truncates tables only in the explicitly supplied test database.

```bash
docker compose exec -T -e APP_ENV=test -e APP_DEBUG=0 \
  -e PFS_IMPORT_TEST_DATABASE_URL=postgresql://app:app@postgres:5432/blubry_import_test \
  php php vendor/bin/phpunit --filter ClubTournament
```

The tests cover real source files, Polish characters, padded scores (`390: 89`), the dotted date `2505.2026`, classification consistency, ambiguous pauses, console success/failure, multipart responses, permissions, player reuse, transaction rollback, duplicates, and cache publication including failure after commit.

The real Chrome test is `tests/Browser/club-tournament-import.cjs`. It needs Playwright, a Chrome executable, an administrator account, and an unimported pair of files. It performs a real import: use a disposable database or deliberately selected local tournament. Credentials are read from a local JSON file with `email` and `password`; keep that file out of git.

```bash
npm install --prefix /tmp/club-browser playwright
PLAYWRIGHT_MODULE=/tmp/club-browser/node_modules/playwright \
CLUB_IMPORT_AUTH_FILE=/tmp/club-browser/auth.json \
CLUB_IMPORT_HH=/absolute/path/resultsHH.txt \
CLUB_IMPORT_STANDINGS=/absolute/path/results.txt \
CLUB_IMPORT_ORGANIZATION_ID=4 \
node tests/Browser/club-tournament-import.cjs
```

The browser test covers login, missing final classification, preview, cancellation, confirmation, recent imports, duplicate prevention, missing files, organization validation, permissions, tournament details, and invalidation of a previously cached tournament list.

## Local Blubry import, 2026-11-27

All 38 source tournaments preceding `24112026_Blubry566_GP3_Halacha` are present in local organization 4: 35 newly imported (34 through the console and Sanidyn through Chrome), two earlier imports corrected, and one earlier import already correct. Final verification matched the standings and every known-round game against all 38 pairs of source files: 420 tournament results and 1,905 game rows. The excluded tournament has no database entry.

The previous data for the corrected standings and starting-player fields is backed up locally under `var/club-import/`. Temporary browser tournaments and the temporary administrator account were removed after verification.

## Locally calculated rankings

Every club HH import calculates the post-tournament ranking from local tournament games, including the newly imported event. No external ranking page is downloaded. The tournament, GP assignment, games, standings and calculated ranking are committed in one transaction. Calculation or persistence errors roll back the entire import; there is no “ranking not yet published” warning.

The ranking uses the inclusive six-calendar-month window ending on the reference tournament (with month-end clamping), a minimum of 10 counted games, and a maximum of 60. Whole tournaments are ordered by achieved ranking, highest first; lowest-performing tournaments are removed until the total is at most 60. No tournament is split or skipped to fill remaining places. Equal tournament performances use date and ID, newest first. Later events, including those later on the same day, are excluded.

Count player-perspective games with an opponent and recorded opponent ranking. Byes, absences and 400:0 / 0:400 forfeits do not contribute. A game's scalp is its recorded opponent ranking plus 50 for a win, minus 50 for a loss, or unchanged for a draw. Sum the exact integer scalps of selected games and divide by their count; round the final ranking to two decimal places. Confirmed Blubry profile aliases are merged, and duplicate appearances under two profiles in one event fail rather than double count. Inactive club members remain eligible while they meet the window/minimum rules.

Calculated rows are stored in `ranking` as `rtype=f`. Audit type 9006 records `calculation=club-six-months-v1`, the rows, known game counts and calculation time. A marker is stored even for a legitimately empty list so navigation advances to the imported tournament. Historical source snapshots remain readable; their source audits are retained. The legacy external adapter can only process explicitly supplied fixtures and cannot download pages.

An out-of-order import recalculates the imported event and every later ranking in the same club, in the same transaction. The API continues to compare the immediately preceding chronological tournament; it does not skip unchanged lists or accumulate changes across missing snapshots. Publishing the dataset cache version after commit updates the home page and GP/KMP reads.

The existing maintenance command now also uses only local data. Review a dry run before recalculating a historical range:

```bash
php bin/console app:clubs:rankings:import 4 \
  --from=2026-02-24 --to=2026-11-17 --dry-run
php bin/console app:clubs:rankings:import 4 \
  --from=2026-02-24 --to=2026-11-17
```

Repeating a calculation with unchanged data is a no-op, including cache publication. Historical values downloaded from the old service can differ from the locally calculated ranking; imports use the documented local selection rules and do not consult those old values. PFS imports and their ranking rules are unchanged.

### Club GP

The upload form suggests **Turniej GP** only when either selected filename contains case-sensitive `_GP\d+_`. The user may change the checkbox. A change invalidates the displayed preview; confirmation becomes available after a fresh preview. Cancelling writes nothing.

The console never infers GP from the filename. Use `--gp` explicitly (default false). Example **on a disposable copy only**:

```bash
php bin/console app:clubs:tournaments:import \
  tests/Fixtures/club_gp/24112026_Blubry566_GP3_Halacha/24112026_Blubry566_GP3_HalachaHH.txt 4 --gp
```

The adjacent final standings file is discovered automatically; `--standings=PATH` overrides it. GP and the existing import are committed together. Duplicate imports fail without adding results. The club ranking is calculated locally as part of the same transaction.

For already imported GP1/GP2, run `app:clubs:gp:backfill 4 --dry-run`, inspect the report, then run without `--dry-run`. Other events require an explicit verified `--selection=PATH` JSON; organizationId must match the argument. Sources and every stored participant/game are checked before any classification. This changes GP assignment and audit 9010, not source results or import audit 9002. Repeating it is a no-op.

A successful commit with failed Redis publication reports `persisted=true` and `cachePublicationPending=true`. Recover with `app:cache:refresh-after-import --org=4`; do not repeat the import. See [GP/KMP operator instructions](ClubGpKmp.md).
