# Baseline validation — 2026-11-30

Faktycznie uruchomiona weryfikacja istniejącego kodu w fazie planowania. Nowa funkcja GP/KMP nie jest zaimplementowana; ten raport nie potwierdza przejścia przyszłych scenariuszy. Nie importowano Halachy do zwykłej bazy i nie zmieniano kodu aplikacji.

## Środowisko i izolacja

- Faktyczny git branch: main; Spec Kit active feature:003-club-gp.
- Docker PHP8.5.8, PHPUnit13.2.4, PostgreSQL17, Redis7.
- Integracyjne testy modyfikujące DB uruchomiono w nowej `gp_plan_20261130_1537_test`, utworzonej wyłącznie do tego przebiegu z kopią schematu app. Harness odmawia zwykłej bazy i wykonuje TRUNCATE tylko w tej kopii. API GET odczytywały istniejącą bazę aplikacji; bez zapisywania nowych turniejów.
- Testy publikacji cache osobno z `REDIS_URL=redis://redis:6379/14`, zgodnie z wymaganiem istniejącego harnessu.

## Wyniki

| Przebieg | Wynik |
| --- | --- |
| ClubTournamentResultsParser/StandingsBuilder/MetadataResolver/RankingParser | PASS:24 testy,82 asercje |
| tests/Service tests/Command tests/Security tests/Ranking bez URL integracyjnego |113 testów,518 asercji;3 failures,2 PHPUnit notices,2 skipped integracje bez izolowanej bazy |
| Cała suite z izolowaną bazą integracyjną i APP_ENV=test APP_DEBUG=0 |244 testy,5746 asercji;3 failures,2 PHPUnit notices,2 skipped testy wymagające Redis14; czas2m06s |
| ApiColdCacheRegressionTest osobno z Redis14 |PASS:3 testy,136 asercji; obejmuje oba wcześniej pominięte scenariusze |
| tests/Command osobno |PASS:14 testów,76 asercji |

Przebiegi nakładają się; liczb nie należy dodawać jako liczby unikalnych testów. Po oddzielnym przebiegu cache nie pozostał niewykonany test pominięty w pełnym przebiegu. Pełny wynik nadal NIE jest zielony z powodu3 failures i2 notices.

Błędy stanu wyjściowego (powtarzalne przed jakąkolwiek zmianą kodu tej funkcji):

1. `tests/Ranking/Application/CalibrateCiServiceTest.php:91`, `testDetectsInflatedTopSignalOnSyntheticData`: oczekiwano wartości większej od0, uzyskano0.
2. `tests/Ranking/Application/CalibrateMinGamesServiceTest.php:88`, `testDetectsFalseLeaderOnSyntheticData`: oczekiwano wartości większej od0, uzyskano0.
3. `tests/Ranking/Application/CalibrateRdServiceTest.php:81`, `testInflatedTopEventDetectionOnSyntheticData`: oczekiwano1, uzyskano0.

Dwa PHPUnit notices zdiagnozowano dodatkowym przebiegiem `--display-phpunit-notices`: `RequirePasswordChangeSubscriberTest::testRedirectsFlaggedUserAwayFromOtherRoutes` (linia16) oraz `testDoesNotRedirectOnExcludedRoute` (linia48) tworzą mock HttpKernelInterface bez oczekiwań; PHPUnit wskazuje użycie stub zamiast mocka. To ograniczenie baseline, nie sportowa niezgodność GP. Raport JUnit pełnego przebiegu zapisano tymczasowo w kontenerze `/tmp/gp-plan-baseline.xml`.

Pełne wywołanie baseline (baza istniała tylko na czas testu):

```bash
docker compose exec -T -e XDEBUG_MODE=off -e APP_ENV=test -e APP_DEBUG=0 \
  -e PFS_IMPORT_TEST_DATABASE_URL=postgresql://app:app@postgres:5432/gp_plan_20261130_1537_test \
  php php vendor/bin/phpunit --display-notices --display-skipped \
  --log-junit /tmp/gp-plan-baseline.xml
```

Po zapisaniu wyników usunięto wyłącznie tę utworzoną bazę testową. Bazę zwykłej aplikacji pozostawiono bez nowych turniejów.

## Niezależne sprawdzenie źródeł GP

Sprawdzono ZIP/XML `gp blubry.xlsx`, zakładki sezonowe i KMP oraz surowe HH GP1 Dolente/GP2 Flogopit/GP3 Halacha, bez wywoływania przyszłego kalkulatora.

- Sumy B+C+D odpowiadają K dla wszystkich23 osób w2627.
- Wszystkie18 osób GP3 ma oczekiwane punkty;10 punktujących i suma65.
-31/27/42 logiczne partie,łącznie100 i200 perspektyw po wyłączeniu pauz.
- W/L/D i średniaMP wszystkich23 osób zgodne z arkuszem.
- Zidentyfikowane aliasy Bartka/Bartosza i błędny numer565 nagłówka przy kanonicznym566 katalogu.
- Skorygowana według opisanych zasad kolejność remisów w research R3. Cached miejsca Excela nie są oracle dla tych remisów.
- Zweryfikowane przykłady dokładnych ułamków KMP2026:22505/146 i17657/115. Nie odtworzono całej historycznej kwalifikacji KMP bez kompletnej historii PFS.

## Ograniczenia i dalszy odbiór

Nie uruchamiano importującego browser testu na zwykłej bazie, nowych endpointów, migracji ani nowych kalkulatorów, bo jeszcze nie istnieją. Nowy odbiór z browser, współbieżnością i pomiarem wydajności jest wymagany przez test-plan.md. Istniejące błędy nie są zgodą na zakończenie implementacji bez pełnej weryfikacji.
