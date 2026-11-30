# Quickstart — walidacja GP/KMP po implementacji

Polecenia i endpointy są zaimplementowane. Dowody wykonania znajdują się w [implementation-validation.md](implementation-validation.md). Kontrakty: [public](contracts/public-api.md), [admin](contracts/admin-api.md), [import/CLI/UI](contracts/import-cli-ui.md). Pełna macierz: [test-plan.md](test-plan.md). Obecne wyniki: [baseline-validation.md](baseline-validation.md).

## 1. Wymagania i izolacja

PHP/Docker z composer.lock, PostgreSQL17 i Redis. PHPUnit13 uruchamiać w kontenerze PHP8.5. Polecenia wykonywać z katalogu projektu. Przykładowe poświadczenia app:app dotyczą wyłącznie domyślnego lokalnego Compose; dostosować do własnej konfiguracji bez zapisywania sekretów do repo.

Baza integracyjna `club_gp_test` musi być oddzielna od zwykłej aplikacji. Harness wykonuje TRUNCATE organization/player CASCADE przed testami; nigdy nie wskazywać normalnej app ani produkcji. Browser odbiór wymaga osobnej instancji HTTP z osobną bazą (np. `club_gp_browser_test`) i Redis namespace. Nie współdzielić bazy między równoległą suite integracyjną i przeglądarką.

```bash
docker compose ps
docker compose exec -T -e XDEBUG_MODE=off php php -v
docker compose exec -T php composer validate --strict --no-check-publish
docker compose exec -T php composer check-platform-reqs
```

Dla świeżej, dedykowanej bazy integracyjnej skopiuj schemat i ledger migracji z lokalnej aplikacji. Baza browser/API wymaga oddzielnej pełnej kopii z danymi. Nie odtwarzaj dumpa do istniejącej bazy.

```bash
docker compose exec -T postgres createdb -U app club_gp_test
docker compose exec -T postgres pg_dump -U app --schema-only app | docker compose exec -T postgres psql -U app -q club_gp_test
docker compose exec -T postgres pg_dump -U app --data-only -t doctrine_migration_versions app | docker compose exec -T postgres psql -U app -q club_gp_test
docker compose exec -T -e APP_ENV=test -e DATABASE_URL=postgresql://app:app@postgres:5432/club_gp_test php php bin/console doctrine:migrations:migrate --no-interaction
```

Nie używaj `schema:create`: migracje zawierają dodatkową, złożoną FK własności klubu i CHECK. Test migracji tworzy stan sprzed funkcji w transakcji na tej dedykowanej bazie i weryfikuje prawdziwe instrukcje up. API testy otrzymują DATABASE_URL pełnej, seeded kopii aplikacji; PFS_IMPORT_TEST_DATABASE_URL jest inną bazą i dotyczy harnessu integracyjnego.

## 2. Testy celowane i pełna regresja

Po dodaniu nowych klas testów utrzymać nazwy zawierające ClubGp lub Kmp dla spójnego filtra.

```bash
docker compose exec -T -e XDEBUG_MODE=off -e APP_ENV=test -e APP_DEBUG=0 \
  php php vendor/bin/phpunit -c phpunit.dist.xml \
  --filter 'ClubGp|Kmp|ClubTournamentResultsParser|ClubTournamentStandingsBuilder|ClubTournamentMetadataResolver'
```

Celowana integracja:

```bash
docker compose exec -T -e XDEBUG_MODE=off -e APP_ENV=test -e APP_DEBUG=0 \
  -e PFS_IMPORT_TEST_DATABASE_URL=postgresql://app:app@postgres:5432/club_gp_test \
  -e REDIS_URL=redis://redis:6379/14 \
  php php vendor/bin/phpunit -c phpunit.dist.xml \
  --filter 'ClubTournament|ClubGp|Kmp|ApiColdCacheRegression'
```

Pełna suite (endpointy API wymagają osobnej seeded bazy w DATABASE_URL i dostępnych danych testowych; samo puste club_gp_test nie wystarcza do pełnego pokrycia API):

```bash
docker compose exec -T -e XDEBUG_MODE=off -e APP_ENV=test -e APP_DEBUG=0 \
  -e DATABASE_URL=postgresql://app:app@postgres:5432/club_gp_browser_test \
  -e PFS_IMPORT_TEST_DATABASE_URL=postgresql://app:app@postgres:5432/club_gp_test \
  -e REDIS_URL=redis://redis:6379/14 \
  php php vendor/bin/phpunit -c phpunit.dist.xml \
  --display-skipped --display-phpunit-notices --log-junit /tmp/club-gp-junit.xml
```

Wynik odbiorowy: wszystkie celowane scenariusze wykonane, brak nieuzasadnionych pominięć, błędów i notices. Znane błędy baseline muszą być wyjaśnione; nie usuwać asercji w celu otrzymania zielonego przebiegu.

## 3. GP1/GP2 i Halacha na dwóch odtwarzalnych kopiach

Do każdej kopii załadować stan sprzed GP3, profile/powiązania, GP1 Dolente iGP2 Flogopit, notowania klubowe oraz zweryfikowane źródła PFS. Potwierdzić brak Halachy przed testem. ID klubu ustalić z tej kopii;4 jest przykładem lokalnych Blubrów.

Nowe komendy po implementacji:

```bash
php bin/console app:clubs:gp:backfill 4 --dry-run
php bin/console app:clubs:gp:backfill 4
php bin/console app:clubs:gp:backfill 4
```

Oczekiwanie: pierwszy przebieg opisuje2 istniejące zawody bez zapisu, drugi oznacza je jakoGP, trzeci jest no-op. Żaden nie dodaje Halachy, osób, partii ani wyników.

Dodatkowy odbiór kwalifikacji obejmującej poprzedni sezon: załaduj do osobnej kopii istniejące, jeszcze nieoznaczone zawody obu sezonów odpowiadające fixture selection-two-seasons. Wykonaj:

```bash
php bin/console app:clubs:gp:backfill 21 \
  --selection=tests/Fixtures/club_gp/selection-two-seasons.json --dry-run
php bin/console app:clubs:gp:backfill 21 \
  --selection=tests/Fixtures/club_gp/selection-two-seasons.json
php bin/console app:clubs:gp:backfill 21 \
  --selection=tests/Fixtures/club_gp/selection-two-seasons.json
```

Powyższy fixture używa klubu 21. Dla Blubry 4 skopiuj listę, ustaw organizationId=4 i popraw ścieżki względem nowej lokalizacji; numer argumentu musi odpowiadać liście. Ścieżki obu plików źródłowych są rozwiązywane względem pliku listy zgodnie z kontraktem; fixture ma rzeczywiste SHA-256, nie wartości zastępcze. Oczekiwanie: tylko przypisania GP i audit 9010, żadnych nowych osób/turniejów/wyników/partii, oryginalny audit 9002 zachowany, po zapisie aktualne oba sezony i zależne KMP, trzecie wywołanie bez zmian. Podmień hash lub dane jednej pozycji i potwierdź brak częściowego zapisu całej listy. Brak wyboru selection nadal przygotowuje wyłącznie GP1/GP2.

Na kopiiA operator wykonuje (z DATABASE_URL wskazującym kopięA):

```bash
php bin/console app:clubs:tournaments:import \
  tests/Fixtures/club_gp/24112026_Blubry566_GP3_Halacha/24112026_Blubry566_GP3_HalachaHH.txt \
  4 --gp
```

Na kopiiB administrator przez `/user/tournament-results/add` wybiera oba pliki z katalogu Halachy, sprawdza automatycznie zaznaczony checkbox, podgląd sezonu 2026/27 i zatwierdza. W osobnym odtworzeniu zmienia checkbox po podglądzie oraz w trakcie opóźnionego preview: stary podgląd znika, confirm pozostaje zablokowany aż do nowego podglądu. Odpowiedź starszego żądania nie może przywrócić przycisku ani starej flagi; końcowy import odpowiada ostatniemu widocznemu podglądowi.

Porównać oba wyniki oraz arkusz:18 uczestników GP3,65 punktów GP3,23 osoby sezonu,100 logicznych rozegranych partii w3GP, sumy34/28/27 trzech liderów oraz wszystkie pozostałe wartości wg oracle. Poprawione miejsca remisów opisuje research R3; nie wymagać skopiowania błędnych miejsc z Excela. Ponowienie importu daje konflikt i nie zmienia niczego. Na kolejnej odtworzonej kopii brak --gp oraz ręczne odznaczenie checkboxa nie aktualizują GP.

## 4. KMP — ustawienia i źródła

Zalogować admina klubu na izolowanej instancji i utworzyć edycję: osobne okresy GP/PFS/minimum partii, minimum24, teamSizes[5,5]. Do scenariusza granicznego użyć fixture z23/24/25 rozegranymi partiami, osobą niedostępną i ręcznie obliczonymi exact totals. Nie zakładać, że obecna niepełna historia PFS stanowi pełny oracle KMP.

Najpierw wygeneruj rzeczywisty manifest. Generator odczytuje okres PFS edycji, pobiera oficjalne kalendarze i wyniki istniejącym klientem, zachowuje kalendarze z URL/rokiem/czasem/hashami i dopasowuje kompletny katalog do DB. Nie importuje brakujących wydarzeń ani nie nadaje certyfikatu. Polecenia po implementacji:

```bash
php bin/console app:clubs:kmp:build-pfs-manifest 1 \
  --output=var/club-gp-validation/pfs-manifest.json
php bin/console app:clubs:kmp:verify-pfs-coverage 1 \
  --manifest=var/club-gp-validation/pfs-manifest.json --dry-run
php bin/console app:clubs:kmp:verify-pfs-coverage 1 \
  --manifest=var/club-gp-validation/pfs-manifest.json
```

Braki dają exit 1 z raportem incomplete; operator uzupełnia wskazane dane istniejącymi narzędziami i ponawia build/verify. Nie zastępuje braków sztucznym 100. Generator zapisuje kandydacki plik i kalendarze w katalogu pfs-manifest.sources obok niego; tylko pozytywny verify zapisuje dowód DB. Tryb offline odtwarza ten sam zbiór na podstawie zachowanych kalendarzy i dostępnego lokalnego archiwum wyników:

```bash
php bin/console app:clubs:kmp:build-pfs-manifest 1 --offline \
  --catalog-dir=var/club-gp-validation/pfs-manifest.sources \
  --output=var/club-gp-validation/pfs-manifest-offline.json
```

Porównaj semantyczną zawartość obu manifestów, pomijając jedynie czas ich wygenerowania. Następnie usuń jedno oczekiwane wydarzenie z kopii manifestu, przelicz ewentualny hash pliku i uruchom verify z --dry-run. Weryfikator musi odtworzyć katalog z oryginalnych kalendarzy, wykryć pominięcie i odmówić potwierdzenia kompletności. Test obejmuje także brak kalendarza jednego roku, zmieniony hash źródła, niekompletne fazy MP i brak zapisu DB/cache po odrzuceniu.

ID1 zastąpić utworzoną edycją. Oczekiwanie: poprawne pokrycie potwierdza oficjalne skalpy i brak startów; brakujące źródło lub sprzeczny hash powoduje incomplete i nie nadaje100 arbitralnie. Zweryfikować wagi partii, brak indywidualnego cofania notowania, brak częściowego przydziału remisowej grupy na granicy drużyny oraz automatyczne przesunięcia po unavailable/zmianie minimum. Zakresy przecinające sezony nie zmieniają sezonowego GP.

## 5. Endpointy, cache i awarie

Przykładowy publiczny odczyt na dedykowanej instancji HTTP:

```bash
curl -i -H 'Accept: application/json' \
  'http://localhost:8082/api/clubs/4/gp?season=2026-2027'
curl -i -H 'Accept: application/json' \
  'http://localhost:8082/api/clubs/4/kmp/1'
```

Port8082 to przykład oddzielnej instancji, nie istniejący domyślny port8081. Oczekiwanie nagłówków wg contracts/public-api.md. Prime obu odpowiedzi →wykonać zmianę/import przez inną ścieżkę →ponowić bez ręcznego czyszczenia cache; odpowiedź musi być aktualna. Testować ETag, no-store admina, obcy klub, CSRF i stale revision. Awarię Redis symulować kontrolowanym test double w integracji; nie zatrzymywać współdzielonej usługi używanej przez zwykłą aplikację.

## 6. Przeglądarka i raport

Docelowy nowy skrypt `tests/Browser/club-gp-kmp.cjs` przyjmuje BASE_URL dedykowanej instancji, PLAYWRIGHT_MODULE, CLUB_IMPORT_AUTH_FILE i lokalne ścieżki fixtures; hasła wyłącznie poza repo. Najpierw uzupełnić README skryptu o faktycznie zaimplementowane parametry. Desktop/mobile i20 pomiarów wydajności zgodnie z test-plan. Nie uruchamiać dziś nowej ścieżki, zanim powstanie implementacja.

Zapisać raport obejmujący wszystkie FR/SC, źródłowe hashe, runtimes, JUnit,23/23 porównań, różnice miejsc, zgodność obu importów, kompletność źródeł KMP, nagłówki, security, concurrency, rollback, browser i wydajność. Po zakończeniu można usunąć wyłącznie własne disposable bazy, zachowując raporty. Deploy pozostaje odrębną czynnością przez bin/deploy-prod.sh.

## Faktyczny przebieg odbiorowy

Wykorzystano `gp_browser_20261130_test` (pełna kopia HTTP/API), `gp_cli_20261130_test` (niezależna pełna kopia CLI) i `gp_implementation_20261130_test` (truncowana wyłącznie przez harness integracyjny). HTTP/API używa Redis14, osobna kopia CLI Redis13. APP_ENV=test jest wymagane jako zmienna środowiskowa kontenera; sama deklaracja server w PHPUnit nie wystarcza przy zastanej APP_ENV=dev.

```bash
docker compose exec -T -e APP_ENV=test -e APP_DEBUG=1 -e XDEBUG_MODE=off \
  -e DATABASE_URL=postgresql://app:app@postgres:5432/gp_browser_20261130_test \
  -e PFS_IMPORT_TEST_DATABASE_URL=postgresql://app:app@postgres:5432/gp_implementation_20261130_test \
  -e REDIS_URL=redis://redis:6379/14 php php vendor/bin/phpunit \
  --log-junit var/club-gp-validation/phpunit.xml
```

Browser: wymagany jawny BASE_URL dedykowanego serwera oraz CLUB_IMPORT_AUTH_FILE wskazujący ignorowany JSON {email,password}. Pełne `club-gp-kmp.cjs` importuje Halachę i wymaga stanu z GP1/GP2, bez GP3. `club-gp-preview-race.cjs` niczego nie zapisuje. `club-gp-view.cjs` sprawdza aktualny sezon i wcześniej oznaczone GP9 poprzedniego sezonu. `club-gp-performance.cjs` wymaga fixture 100 osób/9 GP z 5 rundami i 4500 perspektywami partii (seeder: tests/Fixtures/club_gp/seed-performance.php) w odrębnym klubie wskazanym GP_PERFORMANCE_ORG (domyślnie9999). Parametry i izolacja: `tests/Browser/club-gp-kmp.README.md`.

Pełna instrukcja deploy/migracji/backfillu, dowodów PFS, recovery i rollbacku aplikacji: [documentation/ClubGpKmp.md](../../documentation/ClubGpKmp.md). Nie uruchamiano produkcyjnego deployu.
