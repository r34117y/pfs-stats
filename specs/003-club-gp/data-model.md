# Data model: GP i kwalifikacje KMP

Projekt docelowy, bez wykonanych migracji. Daty nowych konfiguracji: PostgreSQL DATE, API ISO YYYY-MM-DD. Istniejące `tournament.dt` pozostaje integer YYYYMMDD; konwersja jest jawna i testowana. Identyfikatory zawodników globalne; wszystkie odczyty respektują klub/organizację.

## Trwałe encje

### ClubGpSeason — club_gp_season

| Pole | Typ / ograniczenia |
| --- | --- |
| id | PK |
| organization_id | FK organization, wymagany |
| start_year | integer, początek sezonu |
| created_at | timestamptz |

Unikalne `(organization_id,start_year)`. Nazwa `2026/27`, początek 1.09 i koniec 31.08, best7 i max9 są wyznaczane z reguł v1, nie edytowane per rekord. Indeks wyszukiwania po klubie i roku. Sezon zainicjowany przy pierwszym jawnym GP lub kontrolowanym backfillu.

### Tournament — rozszerzenie istniejącego tournament

`gp_season_id`: nullable FK ClubGpSeason; NULL = zwykły turniej. Indeks `(gp_season_id,dt,id)`. Zachować obecne `series_id`. GP club ownership wymusić złożonym FK `(gp_season_id,organization_id)` do unikalnego `(id,organization_id)` sezonu. Data musi należeć do sezonu, limit 9 i kontrola duplikatu pod blokadą klubu w serwisie.

Import zapisuje w audycie 9002 oznaczenie i sezon. Backfill nie zmienia ani nie zastępuje audytu importu: dopisuje osobny audit klasyfikacji w text_resource typu 9010 z tournamentDbId, poprzednim i nowym gpSeasonId, czasem oraz źródłową listą i hashami obu plików. Wyniki, partie, osoby, ranking i oznaczenie GP mają jeden commit. Usunięcie sezonu posiadającego turnieje RESTRICT; nie usuwać historii przypadkiem. Dotychczasowy delete organizacji może usuwać całą jej historię według istniejącej polityki.

### KmpQualification — kmp_qualification

| Pole | Typ / ograniczenia |
| --- | --- |
| id | PK |
| organization_id | FK organization, wymagany i niemutowalny |
| name | varchar(120), niepusta nazwa edycji |
| gp_from, gp_to | DATE, from <= to |
| pfs_from, pfs_to | DATE, from <= to |
| club_games_from, club_games_to | DATE, from <= to |
| min_club_games | integer >=0, jawne ustawienie administratora |
| team_sizes | JSONB: niepusta uporządkowana lista dodatnich integerów |
| revision | integer >=1; wspólna dla konfiguracji i dostępności |
| created_at, updated_at | timestamptz |
| created_by_user_id, updated_by_user_id | nullable FK app_user; zachować audit przy usunięciu konta |

Unikalna nazwa edycji w klubie; trim nazwy przed walidacją. Liczba drużyn = długość team_sizes, pojemność drużyny n = element n. Zarówno daty GP jak i PFS mogą przekraczać sezony i lata; kwalifikacyjny best7 nie ogranicza liczby źródłowych zawodów do9.

Nie ma stanu „oficjalnie zgłoszona reprezentacja”. Status obliczeń jest projekcją: complete/incomplete oraz hasUnresolvedSlots, nie trwałym zatwierdzeniem. Zmiana danych sportowych automatycznie zmienia projekcję na następnym odczycie po publikacji dataset version.

### KmpAvailability — kmp_availability

| Pole | Typ / ograniczenia |
| --- | --- |
| qualification_id, player_id | złożony PK/FK |
| unavailable | bool; brak rekordu oznacza false |
| updated_at, updated_by_user_id | timestamptz, FK autora |

Zawodnik musi należeć do klubu edycji. Brak prywatnych dowolnych opisów w pierwszym wdrożeniu: publicznym powodem jest kod `unavailable`. Dostępność zmienia się tylko dla jednej edycji, nie globalnie. Zmiana dostępności podnosi revision edycji w tej samej transakcji. Dane auth i autor zmian nie są publiczne.

### KmpQualificationAudit — kmp_qualification_audit

Append-only: id, qualification_id, revision_before/after, actor_user_id nullable, changed_at, action (`created`, `configuration_changed`, `availability_changed`), before/after JSONB tylko konfiguracji/dostępności. Unikalne `(qualification_id,revision_after)`. No-op bez audytu i bez revision bump. Nie zapisywać sekretów ani całych żądań HTTP. Konto usunięte -> actor NULL; zachować czas i treść zmiany. Przechowywanie w tej samej transakcji co konfiguracja.

### PfsSourceCoverage — pfs_source_coverage

Dowód źródłowy, nie ręczny override rankingu: id, organization_id PFS, date_from/date_to, verified_at, verified_through_date, manifest_sha256, manifest JSONB, verifier_version. Manifest v1 powstaje w generatorze z oficjalnych kalendarzy, nie z samej DB. Zawiera catalogSources (rok,URL,retrievedAt,SHA-256 i odwołanie do zachowanego kalendarza), expectedEvents (kanoniczne PFS IDs i rozłączne fazy), source URL/hash, DB tournament IDs, hash kanonicznej treści, potwierdzenia mapowania zawodników i jawne wyłączenia z podstawą źródłową. Nie utrwalać hasha całego zmiennego zbioru jako substytutu kontroli konkretnych źródeł. Adapter porównuje aktualne dane z manifestem; zmiana dat, faz, tożsamości lub agregatów unieważnia zależny dowód, poprawny append oczekiwanego turnieju może go uzupełnić po walidacji.

Weryfikator niezależnie parsuje zachowane kalendarze i porównuje pełny zbiór oczekiwanych wydarzeń/faz z listą manifestu, zanim sprawdzi DB. Usunięcie zdarzenia z manifestu i przeliczenie jego hasha nie dowodzi kompletności. Kandydacki plik generatora sam nie tworzy encji pokrycia.

Pokrycie musi obejmować cały żądany okres. Dla przyszłego końca stan jest incomplete z datą potwierdzenia; można pokazać prowizoryczne wartości o znanym zakresie. Potwierdzenie pobierania źródeł jest czynnością narzędzia weryfikacyjnego, nie publicznego GET. Bez sprawdzenia nie wolno przejść z incomplete do complete. Źródła lokalne odczytywać z bezpiecznego archiwum projektu, bez dowolnych ścieżek pochodzących z publicznego żądania.

## Istniejące dane wykorzystywane bez kopiowania

- `tournament_result.place`: punktacja GP według zatwierdzonej końcowej klasyfikacji. `games/gdraw/points` nie są podstawą liczników rzeczywistych partii klubowych, bo zawierają pauzy.
- `tournament_game`: perspektywa `player1_id`, przeciwnik `player2_id`, round_no, result1/result2. Filtr partii rozegranych wyklucza brak przeciwnika i źródłowo rozpoznane walkowery; identyczność partii/rundy musi być sprawdzona przy importowaniu, nie korygowana przez projekcję.
- `ranking` f i `text_resource` 9006: surowe opublikowane notowanie całego klubu. Wybrane globalnie dla daty, bez indywidualnego cofania brakującej osoby i bez filtra <10 partii.
- `text_resource` 9001: payload PFS z oficjalnymi skalpami i mapowaniem startingPosition do zawodnika; mapowanie sprawdzać z utrwalonym importem, nie po bieżącej niejednoznacznej nazwie.
- Rozdzielone fazy MP: czytnik normalizuje po źródłach i mapowaniu faz; nie zakłada, że każdy resource_type9002 jest audytem klubu, gdyż split MP też używa 9002. Rozpoznanie po organizacji i strukturze payloadu.
- `player_organization`: kandydaci klubu, nawet bez startu w GP. Aktualny model nie przechowuje historycznych dat członkostwa; nie wymyślać ich w tym wdrożeniu.

## Projekcje niemutowalne

### GpSeasonResult

organizationId, season, ruleVersion, tournaments[], rows[] i completeness. Wiersz: playerId/name/slug, pointsByTournament (`absent`, `played`, `scheduled`), counted/ discarded, totalPoints, place, tieGroupId/tieBreakCriterion, wins/losses/draws, winRatio {numerator,denominator}, directBalance, tournamentWins, smallPointsSum/playedGames. Ułamki porównywane dokładnie. Brak rozegranych partii -> null ratio/average. Wybór counted przy identycznych punktach stabilizuje `(dt,id)`; nie zmienia sumy ani statystyk całego cyklu.

### KmpQualificationResult

Konfiguracja/revision, coverage, clubRankingSnapshot {tournamentId,date,sourceType}, candidates[], teams[], reserves[], unresolvedGroups[], hasUnresolvedSlots, completeness i warnings[].

Kandydat: qualificationGpPoints, clubRank jako decimal string, pfs {scalps,games,value,numerator,denominator,coverage}, exactTotal {numerator,denominator}, displayTotal, place, clubGames, eligible, availability i exclusionCodes. Brak danych daje null składnika/total i kod przyczyny. Brak minimum lub niedostępność nie usuwa wiersza punktacji. Powody są listą, więc można pokazać jednoczesne `below_minimum` i `unavailable`.

Obsadzanie analizuje zakres pozycji całej grupy remisowej. Grupa mieszcząca się całkowicie w jednej drużynie może być przypisana w całości. Jeżeli grupa przecina granicę drużyn/rezerwy, żaden jej członek nie jest arbitralnie przypisywany do jednej strony; sloty i kandydaci tworzą unresolved group. Miejsca osób o jednoznacznych dalszych pozycjach pozostają zgodne z ich globalnym zakresem pozycji. Przy niekompletnych wynikach kompletność propozycji jest false, jeśli brakujący wynik może zmienić obsadę. Jawnie wykluczona osoba bez rankingu nie blokuje obsadzania uprawnionych, lecz jej wiersz pozostaje niekompletny.

## Lifecycle i spójność

1. Preview nie zapisuje encji; zmiana checkboxa/plików/organizacji unieważnia lokalną rewizję i blokuje confirm do nowego podglądu.
2. Selektywne oznaczenie istniejących GP: źródłowa lista → walidacja i dry-run → blokada/ponowna kontrola → same przypisania i audit 9010 w jednej transakcji → commit → cache version. Ponowienie bez zmian jest no-op.
3. Import GP: blokada klubu → duplikat/limit → sezon+turniej+wyniki+audit → commit → cache version.
4. Utworzenie edycji: uprawnienia/CSRF/walidacja → konfiguracja revision1+audit → commit → cache version.
5. Edycja: expected revision → atomowa zmiana+audit+revision → commit → cache version; konflikt ->409; no-op bez zmiany.
6. Dane sportowe poprawione lub doimportowane: projekcje przelicza nowy cache key, nie mutacje historycznych tabel sum.
7. Awaria publikacji cache po commicie nie cofa zapisu i nie upoważnia do ponownego naliczania. Odpowiedź zwraca persisted=true i cachePublicationPending=true.

Testy migracji muszą wykazać: istniejące turnieje pozostają zwykłe, ownership FK działa, dane obcego klubu są odrzucane, konfiguracje przetrwają restart, idempotentny backfill nie rusza wyników ani adnotowanych partii.
