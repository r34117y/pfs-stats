# Tasks: Klubowe GP i kwalifikacje KMP

**Input**: [plan.md](plan.md), [spec.md](spec.md), [research.md](research.md), [data-model.md](data-model.md), [contracts/](contracts/public-api.md), [test-plan.md](test-plan.md), [quickstart.md](quickstart.md).

**Tests**: Obowiązkowe zgodnie z poleceniem użytkownika „Otestuj wszystko!”, specyfikacją i konstytucją. Najpierw napisać testy danej warstwy i potwierdzić oczekiwany brak zachowania, potem implementować; nie utożsamiać błędu konfiguracji z poprawnym red testem. Każdą warstwę sprawdzać celowo, od najwęższego zakresu, pełną regresję po zakończeniu zmian współdzielonych.

**Organization**: Historie w kolejności priorytetu: US1 (P1), US2 (P1), US4 (P1), US3 (P2). US4 oznacza istniejący „Dodatkowy scenariusz P1 — Kwalifikacja KMP i proponowane drużyny” w spec.md. Żadna historia nie jest pomijana przez etykietę MVP.

## Format i ścieżki

Każde zadanie: `- [ ] Tnnn [P?] [USn?] opis ze ścieżką`. Ścieżki względne wobec repozytorium. Nowe pliki są projektowane, istniejące należy rozszerzać bez nadpisywania zmian użytkownika. Nazwy nowych migracji przed utworzeniem sprawdzić na kolizje. `[P]` oznacza brak konfliktu plików i możliwość równoległej pracy w danej gotowej warstwie, nie zgodę na pomijanie wcześniejszych zależności. Ten dokument nie uruchamia zadań ani nie upoważnia do produkcyjnego deployu.

## Phase 1: Setup — środowisko i niezależne dane

**Goal**: Przygotować powtarzalne, izolowane testy i źródła bez modyfikowania normalnej bazy.

**Independent Test / Checkpoint**: Źródła mają hashe i niezależne oczekiwania, testy odmawiają zwykłej bazy, zależności są zgodne z kontenerem.

- [X] T001 Potwierdź wersje runtime i stan regresji z `specs/003-club-gp/baseline-validation.md`; zapisz komendy oraz aktualne błędy/pominięcia w `specs/003-club-gp/implementation-validation.md`, zachowując rozróżnienie wyników baseline i nowych testów.
- [X] T002 [P] Przygotuj izolowane bazy PostgreSQL *_test, Redis 14 i oddzielną instancję HTTP dla browser suite w `tests/Support/ClubGpTestEnvironment.php` oraz `tests/Browser/club-gp-kmp.README.md`; odmów destrukcyjnych operacji na normalnej bazie i opisz odtwarzanie dwóch kopii sprzed GP3.
- [X] T003 [P] Zapisz pary źródłowe GP1 Dolente, GP2 Flogopit i GP3 Halacha w `tests/Fixtures/club_gp/` oraz `tests/Fixtures/club_gp/expected-2627.json` i `tests/Fixtures/club_gp/provenance.json`; dodaj `tests/Fixtures/club_gp/selection-2026-27.json` i `tests/Fixtures/club_gp/selection-two-seasons.json` z wymaganymi hashami obu plików; utrwal ręcznie zweryfikowane punkty/statystyki/miejsca 23 osób, alias Bartka i hashe; oracle nie może powstać kalkulatorem produkcyjnym.
- [X] T004 [P] Przygotuj niezależne przykłady KMP, dokładne 22505/146 i 17657/115, różne wagi partii, granice dat, braki źródeł, fazy MP i remisy na granicy drużyn w `tests/Fixtures/kmp/reference-cases.json` oraz `tests/Fixtures/kmp/pfs-coverage/`.
- [X] T005 Dodaj zgodną z runtime zależność brick/math w `composer.json` i `composer.lock`; sprawdź instalację oraz platform requirements w kontenerze bez bcmath/gmp, bez zmiany wersji pozostałych pakietów poza koniecznymi zależnościami.

## Phase 2: Foundational — wspólne dane i atomowy import

**Goal**: Zapewnić bazowy model GP, dokładne typy obliczeń, wspólny importer i jawne zasady publikacji.

**Independent Test / Checkpoint**: Migracja addytywna działa na kopii danych; wspólny import z domyślnym false, blokady i nagłówki są pokryte testami. Wszystkie historie wymagają tej fazy.

- [X] T006 [P] Napisz testy schematu sezonu, nullable GP, FK własności klubu, zachowania istniejących danych i migracji up na kopii w `tests/Integration/ClubGpSchemaTest.php`; testy przed implementacją muszą wykazać brak nowych zachowań.
- [X] T007 [P] Napisz testy wspólnego importera z domyślnym false, GP w jednej transakcji, rollbacku, duplikatu i wyścigów: 1 sukces / 1 konflikt oraz limitu 9 w `tests/Integration/ClubGpImportTransactionTest.php`; użyj dwóch połączeń i ograniczonego lock timeout.
- [X] T008 [P] Napisz testy poprawnego przypisania wrzesień–sierpień oraz dokładnych ułamków/zaokrąglenia prezentacyjnego w `tests/Service/ClubGpSeasonResolverTest.php` i `tests/Service/ClubGpExactValueTest.php`, obejmując null mianownik i brak porównywania float.
- [X] T009 Utwórz niemutowalny typ exact z decimal-string/numerator/denominator i formatowaniem half-up w `src/ClubGp/ExactValue.php` oraz resolver sezonu w `src/Service/ClubGp/GpSeasonResolver.php`; nie dodawaj do runtime parsera XLSX.
- [X] T010 Dodaj `src/Entity/ClubGpSeason.php`, nullable powiązanie w `src/Entity/Tournament.php` i addytywną migrację `migrations/Version20261130000100.php`; wymuś unikalne(organization, start_year), złożony FK zgodności klubu i indeks(gp_season_id, dt, id), bez zmiany series_id.
- [X] T011 Dodaj transakcyjny upsert/wyszukiwanie sezonu i blokadę klubu w `src/Repository/ClubGpSeasonRepository.php`; waliduj datę w sezonie i limit 9 dopiero pod tą samą blokadą co ponowny test duplikatu.
- [X] T012 Rozszerz `src/Service/ClubTournamentResultsImportService.php` o jawne bool isGp=false; przypisz sezon i zapisz audyt GP w tej samej transakcji co turniej/osoby/partie/wyniki/ranking, pobierając źródło rankingowe przed blokadą i zachowując istniejącą walidację.
- [X] T013 [P] Dodaj testy jawnych nagłówków nowych publicznych GP/KMP i prywatnych admin/import/preview w `tests/Api/ClubGpCachePolicyTest.php`, obejmując błędy i 304 oraz niezmienione nagłówki starych endpointów.
- [X] T014 Dodaj wąskie reguły w `src/EventSubscriber/ApiCacheHeadersSubscriber.php`: nowe publiczne GP/KMP max-age=0 / s-maxage=0 / must-revalidate bez SWR, admin/import/preview private, no-store; nie wyłączaj globalnie cache pozostałych publicznych odczytów.
- [X] T015 Ujednolić wynik publikacji po commicie w `src/Service/ClubGp/MutationPublicationService.php` i testach `tests/Service/ClubGpMutationPublicationTest.php`: persisted/cachePublicationPending, błąd Redis bez cofania zapisu, bez zachęcania do powtórnego importu; współpracuj z istniejącym DatasetVersionService i komendą naprawy, nie dubluj bumpów.

## Phase 3: US1 — widok i sezonowa klasyfikacja GP (P1), MVP

**Goal**: Pokazać weryfikowalny sezon GP i przygotować istniejące GP1/GP2.

**Independent Test / Checkpoint**: Po oznaczeniu GP1/GP2 widok pokazuje prawidłowe sumy, kryteria miejsc i źródła; dane trzech GP dają 23/23 zgodne sumy i wszystkie poprawione miejsca. Bez zależności od formularza/CLI/KMP.

- [X] T016 [P] [US1] Napisz testy skali 16/12/9/7/6/5/4/3/2/1, miejsc 11+, best7 z 0/1/6/7/8/9 startów, absencji i niezmienności względem kolejności wejścia w `tests/Service/ClubGpStandingsCalculatorTest.php`.
- [X] T017 [P] [US1] Napisz testy czterech kryteriów remisów, grup 3 z cyklem zwycięstw, podgrup, wspólnych miejsc, brakujących statystyk i odrzuconych GP liczonych do kryteriów w `tests/Service/ClubGpTieBreakerTest.php`.
- [X] T018 [P] [US1] Napisz testy GET seasons/standings JSON i JSON-LD, default/empty, 400/404, izolacji klubów/sezonów i struktury Exact w `tests/Api/ClubGpEndpointTest.php` zgodnie z `specs/003-club-gp/contracts/public-api.md`.
- [X] T019 [P] [US1] Napisz testy odczytu rzeczywistych partii bez pauz/walkowerów, 31/27/42 logicznych gier oraz dry-run/idempotencji/rollbacku domyślnego backfillu i selekcji istniejących turniejów dwóch sezonów w `tests/Integration/ClubGpStandingsTest.php` i `tests/Integration/ClubGpBackfillTest.php`; sprawdź całościowy rollback przy jednej niezgodnej pozycji, brak zmian gier/wyników/osób, osobny audyt 9010 bez zmiany 9002, limit każdego sezonu i odświeżenie obu klasyfikacji GP; sprawdzenie zależnej kwalifikacji KMP należy do T062 po implementacji US4.
- [X] T020 [US1] Zaimplementuj porcjowane odczyty miejsc, zawodników i perspektyw player1 z rzeczywistym przeciwnikiem w `src/Repository/ClubGpReadRepository.php`; nie używaj pauzowych games/gdraw/points z tournament_result jako statystyk rozegranych partii.
- [X] T021 [US1] Zaimplementuj punktację, stabilny wybór best7 i grupowy tie-break bez nieprzechodniego parowego sortowania w `src/Service/ClubGp/GpStandingsCalculator.php` oraz `src/Service/ClubGp/GpTieBreaker.php`, używając dokładnych ułamków.
- [X] T022 [US1] Dodaj DTO w `src/ApiResource/ClubGp/` oraz provider `src/State/Provider/ClubGpProvider.php` dla obu publicznych GET; na cache miss pobierz spójny snapshot REPEATABLE READ, powiąż wynik z wersją uchwyconą przed odczytem i użyj kluczy z klubem/sezonem oraz poprawnego ETag.
- [X] T023 [US1] Dodaj kontrolowany backfill: domyślnie GP1 Dolente i GP2 Flogopit, z --selection także jawnie wskazane istniejące turnieje innych sezonów, w `src/Service/ClubGp/GpHistoryBackfillService.php` i `src/Command/BackfillClubGpCommand.php`; format listy z datą/nazwą/HH/final/hashami według kontraktu; porównaj wszystkie istniejące wyniki i partie, wykonaj przypisania z audytem9010 w jednej transakcji pod blokadą; dry-run/no-op bez zapisu i bumpa, konflikt jednej pozycji blokuje całość, bez importowania lub dublowania zawodów.
- [X] T024 [US1] Dodaj szkielety GP w `src/Controller/PagesController.php` i `templates/static/club_gp.html.twig` oraz nawigację w `templates/static/clubs.html.twig`; Alpine pobiera API, pokazuje sezon, punkty/count/discard/absent i podstawę miejsc, obsługuje loading/empty/error/incomplete oraz mobile.
- [X] T025 [US1] Dodaj nowe GET GP do `tests/Api/ApiGetEndpointInventoryTest.php` i aktualizuj odnośniki w `templates/base.html.twig` wyłącznie w zakresie nawigacji klubowej, zachowując obecne strony.
- [X] T026 [P] [US1] Napisz i wykonaj browser test publicznego GP z seeded fixtures w `tests/Browser/club-gp-view.cjs`: wejście z klubu, wybór sezonu, pełny wiersz zawodnika, linki, klawiatura oraz desktop/mobile.
- [X] T027 [US1] Uruchom celowane testy US1 i zapisz pełne porównanie 23 osób, W/L/D/MP i różnic miejsc Excela w `specs/003-club-gp/implementation-validation.md`; nie oznaczaj historii jako zaliczonej po sprawdzeniu samych liderów.

## Phase 4: US2 — import GP przez formularz (P1)

**Goal**: Umożliwić świadome oznaczanie GP, podgląd i automatyczne aktualizacje po imporcie HTTP.

**Independent Test / Checkpoint**: Na odtworzonej kopii przed GP3 import Halachy formularzem daje 18/18 punktów GP3 i 23/23 sum; ręczne odznaczenie, cancel, zwykły import i duplikat nie zmieniają GP.

- [X] T028 [P] [US2] Napisz kontraktowe testy obu multipartów w `tests/Integration/ClubGpHttpImportTest.php`: brak isGp=false, true/false/1/0, niepoprawne wartości 400, role i obcy klub, preview bez zapisów, duplikat 409 i limit 9; kolejny preview z innym isGp musi zwrócić nową flagę bez zapisów; blokadę confirm i spóźnione odpowiedzi UI sprawdza T036.
- [X] T029 [P] [US2] Napisz test uprzednio zapisany GET GP → import HTTP → ponowny GET bez clearApiCache oraz post-commit Redis failure/recovery w `tests/Integration/ClubGpHttpCachePublicationTest.php`; sprawdź wspólną wersję i brak częściowych danych.
- [X] T030 [US2] Dodaj rygorystyczny parser isGp w `src/Service/ClubGp/GpImportFlagParser.php` i jego test `tests/Service/ClubGpImportFlagParserTest.php`; brak oznacza false, tekst false nie może stać się true.
- [X] T031 [US2] Przekaż isGp i wyznaczony sezon przez `src/State/Processor/PreprocessClubTournamentResultsProcessor.php`, `src/Service/ClubTournamentResultsPreprocessor.php` i `src/ClubTournamentImport/ClubTournamentResultsPreview.php`; preview nie tworzy sezonu ani nie bumpuje cache.
- [X] T032 [US2] Rozszerz `src/State/Processor/ImportClubTournamentResultsProcessor.php` i `src/ClubTournamentImport/ClubTournamentImportResult.php` o jawną flagę i wynik isGp/gpSeason/persisted/cachePublicationPending; po ponownej walidacji użyj wspólnego importera i jednej publikacji po commit.
- [X] T033 [US2] Dodaj edytowalny checkbox i pendingIsGp w `templates/user/add_tournament_results.html.twig`: case-sensitive /_GP\d+_/ z nazw dowolnego z 2 plików, ręczna decyzja do zmiany plików, każda zmiana checkboxa/plików/organizacji zwiększa lokalną rewizję, unieważnia stary preview i blokuje confirm; przy zmianie checkboxa pobierz nowy preview, ignoruj spóźnione odpowiedzi starych rewizji i wysyłaj tylko ostatni wyświetlony zestaw parametrów.
- [X] T034 [US2] Pokaż GP/sezon w `templates/user/_club_tournament_results_preview.html.twig` i potwierdzeniu formularza, z czytelnymi komunikatami błędów i ostrzeżeniem o zapisanym turnieju przy awarii publikacji; zachowaj etykiety i obsługę klawiatury.
- [X] T035 [US2] Udostępnij GP/sezon w `src/ApiResource/TournamentDetails/TournamentDetails.php`, `src/Service/TournamentDetails/TournamentDetailsServicePostgres.php` i właściwym szablonie szczegółów `templates/static/tournament_details.html.twig`; zachowaj dotychczasowy kontrakt dodając tylko pola i test w `tests/Api/TournamentDetailsEndpointTest.php`.
- [X] T036 [P] [US2] Rozszerz `tests/Browser/club-tournament-import.cjs` o domyślny checkbox, pozytywne/negatywne nazwy, obie kolejności plików, manual override, zmianę plików, cancel i podgląd; po zmianie checkboxa w gotowym preview lub przy opóźnionym żądaniu confirm jest zablokowany do nowego podglądu, także po szybkich wielokrotnych zmianach i odwróconej kolejności odpowiedzi; uruchamiaj wyłącznie na dedykowanej instancji HTTP.
- [X] T037 [US2] Wykonaj import Halachy przez formularz na kopii HTTP i wyeksportuj kanoniczny wynik do `var/club-gp-validation/http-result.json`; w `specs/003-club-gp/implementation-validation.md` zapisz hashe źródeł, 18/18 i 23/23 oraz niezmieniony główny ranking poza dotychczasowym importem.

## Phase 5: US4 — kwalifikacje KMP i proponowane drużyny (P1)

**Goal**: Dostarczyć konfigurowalne okresy/minimum/dostępność, automatyczne składniki i audytowalne propozycje.

**Independent Test / Checkpoint**: Na niezależnych fixtures okresy i dokładne sumy są zgodne, 23/24/25 poprawnie oceniają próg 24, składy i rezerwy wynikają z KMP; aktualizacje i braki danych nie powodują arbitralnych kwalifikacji. US4 mapuje dodatkowy scenariusz P1 z sekcji User Scenarios specyfikacji.

- [X] T038 [P] [US4] Napisz kontraktowe testy publicznej listy/wyniku KMP i admin configuration/create/update/availability w `tests/Api/KmpEndpointTest.php` i `tests/Api/KmpAdminEndpointTest.php`, z JSON/JSON-LD, typami, null vs 0, 400/401/403/404/409/422 i zakazem ręcznych rankingów.
- [X] T039 [P] [US4] Napisz domenowe testy exactTotal, best7 GP przez dwa sezony i >9 zawodów, niezależnych okresów, wag PFS i progów partii w `tests/Service/KmpQualificationCalculatorTest.php`.
- [X] T040 [P] [US4] Napisz testy teamSizes[5, 5]/[3, 4]/[1], rezerwy/niedoboru, braku gwarancji top3 GP, grup remisowych w obrębie i na granicy drużyn oraz brakujących wyników w `tests/Service/KmpTeamAllocatorTest.php`.
- [X] T041 [P] [US4] Napisz integracyjne testy surowego notowania f/9006 bez filtra<10, ostatniego(dt, id), braków osoby bez cofania oraz exact skalpów PFS vs HH/trank i rozłącznych faz MP w `tests/Integration/KmpSourceReadersTest.php`.
- [X] T042 [P] [US4] Napisz testy pokrycia kompletnego/niepełnego/przyszłego okresu, potwierdzonego braku startów=100, zmienionych hashy i mapowania osób oraz manifest dry-run w `tests/Integration/KmpPfsCoverageTest.php`.
- [X] T043 [P] [US4] Napisz testy schematu, audytu/revision/no-op/rollback i równoległych zmian konfiguracji/dostępności w `tests/Integration/KmpConfigurationTest.php`; weryfikuj własność zasobów i historyczne zachowanie istniejących danych.
- [X] T044 [US4] Dodaj encje `src/Entity/KmpQualification.php`, `src/Entity/KmpAvailability.php`, `src/Entity/KmpQualificationAudit.php`, `src/Entity/PfsSourceCoverage.php` oraz migrację `migrations/Version20261130000200.php` zgodnie z data-model.md: daty, minimum>=0, teamSizes, unikalności, FK i append-only audit.
- [X] T045 [US4] Zaimplementuj walidowane wejścia i repozytorium konfiguracji w `src/KmpQualification/QualificationConfiguration.php` oraz `src/Repository/KmpQualificationRepository.php`; klub niemutowalny, trzy niezależne poprawne okresy, jawne minimum i dodatnie pojemności.
- [X] T046 [US4] Zaimplementuj atomowy zapis z expectedRevision, wspólnym konfliktem config/availability, autorem/czasem i no-op w `src/Service/Kmp/KmpConfigurationService.php`; audit i revision w jednej transakcji, publikacja cache raz po commit.
- [X] T047 [US4] Zaimplementuj surowy czytnik jednego notowania całego klubu w `src/Service/Kmp/ClubPublishedRankingReader.php`:f przed 9006 tego samego turnieju, bez filtrowania liczby partii i bez cofania indywidualnego braku; zwracaj datę i źródło.
- [X] T048 [US4] Zaimplementuj porcjowane dane kandydatów klubu, GP best7 w okresie i rzeczywistych partii klubowych w `src/Repository/KmpCandidateReadRepository.php`; licz również zwykłe turnieje, wyklucz pauzy/walkowery i unikaj N+1.
- [X] T049 [US4] Zaimplementuj exact odczyt oficjalnych skalpów i odpowiadających partii z audytów 9001 oraz zweryfikowanych archiwalnych źródeł w `src/Service/Kmp/PfsPeriodPerformanceReader.php`; pobieraj liczby jako tekst, mapuj tożsamości, rozdzielaj fazy MP, nie używaj trank×games jako exact.
- [X] T050 [US4] Zdefiniuj format/version i normalizację dowodu PFS w `src/KmpQualification/PfsCoverageManifest.php` oraz przykład `tests/Fixtures/kmp/pfs-coverage/complete-manifest.json`: catalogSources z zachowanymi oficjalnymi kalendarzami/URL/rokiem/czasem/hashami, pełne oczekiwane wydarzenia/fazy, daty, źródła/hashes, mapowanie DB, jawne wyłączenia i potwierdzenie tożsamości; kandydacki manifest nie jest jeszcze certyfikatem.
- [X] T051 [P] [US4] Napisz testy generatora oficjalnego katalogu online z podstawionym klientem i offline ze źródeł, przełomu lat, źródłowych wyłączeń i raportu braków w `tests/Service/KmpPfsManifestBuilderTest.php` oraz `tests/Integration/KmpPfsManifestPipelineTest.php`; usuń event z wygenerowanego manifestu i przelicz hash — niezależna weryfikacja nadal musi odrzucić pominięcie, bez certyfikatu/cache bump.
- [X] T052 [US4] Dodaj `src/Service/Kmp/KmpPfsManifestBuilder.php` i `src/Command/BuildKmpPfsManifestCommand.php` dla app:clubs:kmp:build-pfs-manifest: pobierz oficjalne kalendarze istniejącym PfsTournamentWebsiteClient, zachowaj źródła, zbuduj pełny katalog i mapowania według dat PFS edycji; --output zapisuje manifest/raport, --offline --catalog-dir odtwarza go bez sieci; braki exit 1, bez importów i zapisów DB; udokumentuj build→verify w `specs/003-club-gp/quickstart.md`.
- [X] T053 [US4] Zaimplementuj adapter weryfikacji całego okresu i aktualnych fingerprintów w `src/Service/Kmp/PfsCoverageVerifier.php` z wykorzystaniem `src/Service/PfsImportVerification/HistoryManifestVerifier.php`; niezależnie parsuj źródłowe oficjalne kalendarze i porównaj pełny zbiór z manifestem, także gdy usunięto event i przeliczono jego hash; samo COUNT=0 ani stary fingerprint nie dowodzą kompletności, przyszły koniec pozostaje incomplete.
- [X] T054 [US4] Dodaj narzędzie `src/Command/VerifyKmpPfsCoverageCommand.php` dla app:clubs:kmp:verify-pfs-coverage z --manifest i --dry-run po wygenerowaniu pliku przez build-pfs-manifest; odczyt lokalny tylko CLI, źródłowe dowody bez ręcznych override rankingów, niekompletność exit 1, poprawny no-op bez bumpa, zapis dowodu i publikacja po commit.
- [X] T055 [US4] Zaimplementuj niemutowalne wyniki/kody niekompletności w `src/KmpQualification/QualificationResult.php` i kalkulator `src/Service/Kmp/KmpQualificationCalculator.php`: exact 2×GP+club+PFS, 100 tylko przy dowodzie braku startów, null składników przy brakach, dostępność/minimum i wiele powodów wyłączenia.
- [X] T056 [US4] Zaimplementuj grupowe przydzielanie bez duplikatów w `src/Service/Kmp/KmpTeamAllocator.php`: globalne zakresy pozycji, pojemności, rezerwa/wolne miejsca i unresolved groups przy przecięciu granicy; jawnie wykluczony brakujący ranking nie blokuje innych uprawnionych.
- [X] T057 [US4] Dodaj DTO `src/ApiResource/Kmp/` oraz publiczny `src/State/Provider/KmpQualificationProvider.php` dla listy i wyniku; porcjowany spójny snapshot, cache zależny od dataset/org/edition/revision, ETag i prywatność publicznych pól.
- [X] T058 [US4] Dodaj admin Resource DTO w `src/ApiResource/UserAdmin/Kmp/`, provider `src/State/Provider/KmpConfigurationProvider.php` i processory `src/State/Processor/KmpConfigurationProcessor.php` oraz `src/State/Processor/KmpAvailabilityProcessor.php`; autoryzacja rzeczywistego klubu i CSRF, rygorystyczne typy, revision i kontraktowane odpowiedzi.
- [X] T059 [US4] Dodaj ochronę sesyjną JSON 401 i kontrolę CSRF w `src/Service/Kmp/KmpAdminRequestGuard.php` oraz konieczną wąską integrację w `config/packages/security.yaml`; nie zmieniaj zachowania logowania zwykłych stron i nie ujawniaj tokena w publicznych DTO.
- [X] T060 [P] [US4] Przetestuj negative security matrix w `tests/Integration/KmpAdminSecurityTest.php`: własny/obcy admin, członek, anonimowy, brak/zły/poprawny CSRF, podmiana organization/edition/player, audyt i no-store również na błędach.
- [X] T061 [US4] Sprawdź wszystkie ścieżki danych wpływających na KMP i dodaj brakujące publikacje po udanym commit w `src/Service/TournamentRoundImportService.php`, `src/Service/ClubTournamentRankingImportService.php`, `src/Service/PfsChampionshipPhaseSplitService.php` oraz ich istniejących wywołaniach; obejmij rollback/korekty/powiązania zawodników, bez podwójnych bumpów i bez publikacji wewnątrz transakcji.
- [X] T062 [US4] Dodaj integracyjne testy automatycznego odświeżenia KMP po zwykłym turnieju, PFS, backfillu rankingu oraz selektywnym oznaczeniu już wgranych GP dwóch sezonów, zmianie powiązania osoby i konfiguracji/dostępności w `tests/Integration/KmpDependencyInvalidationTest.php`; prime stare wyniki, następny GET bez czyszczenia cache musi widzieć nowe dane lub incomplete.
- [X] T063 [US4] Dodaj szkielety publicznej kwalifikacji i admina w `src/Controller/PagesController.php`, `src/Controller/UserController.php`, `templates/static/club_kmp.html.twig` i `templates/user/club_kmp_configuration.html.twig`; Alpine obsługuje trzy okresy, rozmiary drużyn, minimum, dostępność i konflikt revision bez utraty wpisów.
- [X] T064 [US4] Dodaj nawigację do edycji i publiczne wyjaśnienia składników/powodów/braków/spornych miejsc w `templates/static/club_gp.html.twig`, `templates/static/club_kmp.html.twig` oraz `templates/user/_side_menu.html.twig`; propozycje nie mogą wyglądać jak oficjalnie zgłoszone składy.
- [X] T065 [US4] Dodaj nowe publiczne i admin GET KMP do `tests/Api/ApiGetEndpointInventoryTest.php` oraz oczekiwania anonimowego dostępu w `tests/Api/ProtectedGetUnauthenticatedEndpointTest.php`; potwierdź no-store i brak audytu autora w publicznym DTO.
- [X] T066 [US4] Dodaj browser suite KMP w `tests/Browser/club-gp-kmp.cjs` i opisz parametry w `tests/Browser/club-gp-kmp.README.md`: konfiguracja/dostępność, źródła, rezerwa, remisy, incomplete, błędy/revision i odświeżenie strony desktop/mobile na oddzielnej bazie.
- [X] T067 [US4] Uruchom testy US4 z niezależnym oracle i zapisz dokładne składniki, obliczone pozycje/drużyny i dowody pokrycia w `specs/003-club-gp/implementation-validation.md`; nie deklaruj odtworzenia całego historycznego KMP 2026 bez kompletnego roku 2025.

## Phase 6: US3 — jawny import konsolowy GP (P2)

**Goal**: Zapewnić CLI o tej samej semantyce importu co formularz.

**Independent Test / Checkpoint**: Na osobnej kopii przed GP3 --gp daje semantycznie taki sam wynik jak HTTP; bez opcji pomimo nazwy GP turniej pozostaje zwykły, duplikat niczego nie zmienia.

- [X] T068 [P] [US3] Napisz testy CLI --gp/z domyślnym false/--standings, exitcodes, duplikatu, błędów przed commit i publikacji po commit w `tests/Command/ImportClubGpTournamentCommandTest.php`; nazwa _GP3_ bez opcji nie włącza GP.
- [X] T069 [P] [US3] Dodaj test integracyjny identyczności HTTP/CLI na odtwarzanych kopiach w `tests/Integration/ClubGpHttpCliParityTest.php`; normalizuj tylko techniczne ID/czasy/wersję dataset, porównuj wszystkie osoby/powiązania/wyniki i GP.
- [X] T070 [US3] Dodaj VALUE_NONE --gp do `src/Command/ImportClubTournamentResultsCommand.php`, przekaż flagę do wspólnego importera i pokaż GP/sezon/persisted/cachePublicationPending; zachowaj pozostałe argumenty i jedną publikację danych.
- [X] T071 [US3] Wykonaj import Halachy przez CLI na kopii CLI i zapisz `var/club-gp-validation/cli-result.json`; porównaj z `var/club-gp-validation/http-result.json`, potwierdź 18/18 punktów GP3, 23/23 sum i ponowienie 409/exit 1 w `specs/003-club-gp/implementation-validation.md`.
- [X] T072 [US3] Uzupełnij `documentation/ClubTournamentImport.md` o --gp z domyślnym false, różnicę między sugestią checkboxa a jawną opcją CLI, backfill GP1/GP2 i odzyskiwanie publikacji bez ponownego importu; przykłady z Halachą oznacz jako testy na kopii.

## Phase 7: Polish — pełna weryfikacja i gotowość odbioru

**Goal**: Zamknąć wszystkie FR/SC, regresje i dowody wdrożeniowe bez publikacji na produkcji.

**Independent Test / Checkpoint**: Raport ma wykonane scenariusze bez ukrytych failures/skips/notices; wszystkie 21 FR / 10 SC są pokryte, browser i wydajność zmierzone, wdrożenie opisane.

- [X] T073 Dodaj testy wyścigu odczytu snapshotu i Redis/postcommit/recovery w `tests/Integration/ClubGpKmpCacheConsistencyTest.php`: wersja odczytana przed snapshotem nie może zapisać starej projekcji pod nową wersją, 304 przed zmianą / 200 po zmianie i wspólna wersja CLI/HTTP; nie używaj clearApiCache do dowodu aktualności.
- [X] T074 Dodaj czytelny pomiar 20 prób dla 100 osób / 9 GP i kontrolę braku N+1 w `tests/Browser/club-gp-performance.cjs` oraz `tests/Integration/ClubGpQueryCountTest.php`; zapisz cold/warm i wymagane>=19/20<=2s w `specs/003-club-gp/implementation-validation.md`.
- [X] T075 Usuń ewentualne problemy mobile/klawiatury/focus/aria-live i loading/empty/error/incomplete wykazane przez browser w `templates/static/club_gp.html.twig`, `templates/static/club_kmp.html.twig` i `templates/user/club_kmp_configuration.html.twig`; ponownie wykonaj tylko scenariusze dotknięte poprawkami.
- [X] T076 Wyjaśnij i usuń przyczynę 3 istniejących failures kalibracji w `tests/Ranking/Application/CalibrateCiServiceTest.php`, `tests/Ranking/Application/CalibrateMinGamesServiceTest.php`, `tests/Ranking/Application/CalibrateRdServiceTest.php` i odpowiadających serwisach `src/Ranking/Application/`; wydziel zmiany regresyjne, zachowaj sportowy cel asercji, nie obniżaj oczekiwań dla zielonego wyniku.
- [X] T077 [P] Zastąp mock HttpKernelInterface bez oczekiwań właściwym stubem w `tests/Security/RequirePasswordChangeSubscriberTest.php` i potwierdź brak obu PHPUnit notices bez wyłączania diagnostyki.
- [X] T078 Wykonaj testy migracji up/restart oraz bezpiecznego rollbacku aplikacji na kopii z danymi w `tests/Integration/ClubGpKmpMigrationTest.php`; potwierdź zachowanie starego Series, adnotowanych partii, konfiguracji/audytu oraz dry-run/backfill/no-op bez Halachy.
- [X] T079 Uruchom całą suite według `specs/003-club-gp/quickstart.md` z `phpunit.dist.xml`, izolowanym PFS_IMPORT_TEST_DATABASE_URL i Redis 14 oraz composer validate/check-platform-reqs; zachowaj JUnit i wszystkie exit codes w `var/club-gp-validation/` oraz `specs/003-club-gp/implementation-validation.md`, failures/skips/notices wymagają jawnego rozwiązania.
- [X] T080 Uruchom wszystkie nowe browser scenariusze oraz dotychczasowe `tests/Browser/club-tournament-import.cjs` i `tests/Browser/club-ranking-comparison.cjs` na izolowanej instancji; sprawdź desktop/mobile, stare strony, linki i pełną ścieżkę Halachy/KMP, zapisując raport w `specs/003-club-gp/implementation-validation.md`.
- [X] T081 [P] Zaktualizuj faktyczne polecenia i parametry testów w `specs/003-club-gp/quickstart.md`, operator instructions w `documentation/ClubGpKmp.md` i wdrożenie/migracje/backfill/recovery/rollback przez `bin/deploy-prod.sh`; przygotuj instrukcję bez uruchamiania deployu produkcyjnego.
- [X] T082 Zamknij macierz każdego FR-001–FR-021 i SC-001–SC-010 w `specs/003-club-gp/implementation-validation.md`: źródłowe hashe, 23/23 i 18/18, HTTP/CLI, wszystkie kryteria remisów, pokrycie PFS, bezpieczeństwo/cache/concurrency, migracje/browser/wydajność; zaznacz zadania w `specs/003-club-gp/tasks.md` wyłącznie po uzyskaniu ich dowodów.

## Dependencies & Execution Order

| Etap | Zadania | Warunek rozpoczęcia / zakończenia |
| --- | --- | --- |
| Setup | T001–T005 | Brak zależności; T002–T004 można przygotować równolegle po zapisaniu stanu wyjściowego |
| Fundamenty | T006–T015 | Po Setup; testy T006–T008 i T013 przygotować przed odpowiadającą implementacją; model T010 przed repozytorium T011 i importerem T012 |
| US1 — MVP | T016–T027 | Po fundamentach; testy przed kalkulatorem/endpointami; repozytorium i kalkulator przed providerem, provider przed odbiorem przeglądarkowym |
| US2 — formularz | T028–T037 | Po fundamentach; pełny odbiór wymaga publicznego GP z US1; T028–T029 przed processorami, T033–T035 przed końcowym wykonaniem browser i importem Halachy |
| US4 — KMP | T038–T067 | Po fundamentach i kalkulatorze/odczytach GP z US1; nie wymaga CLI ani formularza GP, używa seeded fixtures; model przed repozytorium, źródła przed kalkulatorem, serwisy przed endpointami/UI |
| US3 — CLI | T068–T072 | Wspólny importer z fundamentów i GP z US1; test porównania T069 i wykonanie T071 wymagają także HTTP z US2; niezależne od KMP |
| Odbiór końcowy | T073–T082 | Po wszystkich historiach; T076–T077 można rozwiązywać wcześniej jako osobną regresję; T079–T080 po poprawkach, T082 po komplecie dowodów |

```mermaid
flowchart LR
    S[Setup T001–T005] --> F[Fundamenty T006–T015]
    F --> U1[US1: GP / MVP]
    U1 --> U2[US2: formularz]
    U1 --> U4[US4: KMP]
    U2 --> U3[US3: CLI i zgodność HTTP]
    U2 --> A[Odbiór T073–T082]
    U3 --> A
    U4 --> A
```

W US4: T044 → T045–T046; T047–T050 → T051–T052 (generator) → T053–T054 (niezależna weryfikacja) → T055–T056 → T057–T059 → T063–T066 → T067. Testy T038–T043 są przygotowywane najpierw. T060 testuje gotową integrację ochrony, T062 gotowe ścieżki publikacji z T061. Sprawdzać bezpieczeństwo i cache także celowanymi przebiegami w trakcie pracy, nie dopiero na końcu.

Konflikty plików wymagające sekwencji: `PagesController.php`, `templates/static/club_gp.html.twig`, `ApiGetEndpointInventoryTest.php`, `ApiCacheHeadersSubscriber.php`, dokument raportu oraz konfiguracja Composer. Równoległe wykonania testów modyfikujących DB wymagają osobnych baz, a browser osobnej instancji; oznaczenie [P] nie pozwala współdzielić truncatowanej bazy.

## Parallel Examples

Przykłady dotyczą niezależnych plików w gotowej warstwie, nie uruchamiania dodatkowych agentów przez tę komendę.

| Historia | Przykład bezpiecznej pracy równoległej | Punkt synchronizacji |
| --- | --- | --- |
| US1 | T016 — test punktacji; T017 — test remisów; T018 — kontrakt API; T019 — testy odczytów/backfillu | Po autorstwie testów i potwierdzeniu braku zachowania implementować T020–T025; browser T026 wykonać po dostępności strony |
| US2 | T028 — kontrakt multipart i uprawnienia; T029 — cache i awarie | Oba przed T030–T032; T036 można przygotować równolegle z kodem UI, lecz wykonać dopiero po T033–T035 |
| US4 | T038 — kontrakty; T039 — punktacja; T040 — drużyny; T041 — źródła; T042 — pokrycie; T043 — konfiguracja; po formacie T050 także T051 — generator i pominięcie zdarzenia | Po modelu źródłowe czytniki można implementować w różnych plikach, lecz kalkulator potrzebuje uzgodnionych wyników wszystkich źródeł |
| US3 | T068 — test komendy; T069 — test porównania HTTP/CLI | Oba przed implementacją T070; porównanie wykonać po gotowym HTTP i CLI |

Dodatkowo T002/T003/T004 są niezależnymi przygotowaniami środowiska i danych, a T077 może usuwać notices równolegle z odrębną diagnozą kalibracji T076. Wspólny raport aktualizować sekwencyjnie.

## Requirement Coverage

| Wymaganie | Główne zadania implementacji i testów |
| --- | --- |
| FR-001 | T018, T022, T024–T027, T074–T075 |
| FR-002 | T010, T012, T019–T021, T028–T029, T037 |
| FR-003 | T028, T030–T034, T036 |
| FR-004 | T068–T072 |
| FR-005 | T028, T031–T032, T035–T036 |
| FR-006 | T007, T012, T016, T019–T022, T029, T037, T069–T071 |
| FR-007 | T003, T016, T021, T027, T037, T071 |
| FR-008 | T016–T017, T021, T024, T027 |
| FR-009 | T017, T021, T027 |
| FR-010 | T008–T009, T017, T019–T021, T027 |
| FR-011 | T019, T023, T078 |
| FR-012 | T003, T019, T027, T037, T071, T082 |
| FR-013 | T007, T012–T015, T028–T029, T032, T068, T073 |
| FR-014 | T003, T019, T036–T037, T069, T071, T080, T082 |
| FR-015 | T038–T040, T055–T057, T063–T067 |
| FR-016 | T019, T023, T039, T043–T045, T048, T055, T062–T063, T067 |
| FR-017 | T040, T044–T045, T056, T063–T067 |
| FR-018 | T039, T043–T046, T048, T055–T056, T058, T063–T067 |
| FR-019 | T004, T009, T041–T042, T047, T049–T055, T067 |
| FR-020 | T015, T043, T046, T053–T054, T057–T067, T073 |
| FR-021 | T009, T039–T040, T055–T057, T064, T066–T067 |

| Kryterium sukcesu | Dowody odbioru |
| --- | --- |
| SC-001 | T003, T027, T037, T071, T082: GP3 18/18, sumy sezonu 23/23, wyjaśnione różnice miejsc |
| SC-002 | T069, T071: porównanie wszystkich danych sportowych HTTP/CLI na dwóch kopiach |
| SC-003 | T007, T028–T029, T036, T068, T073: brak zmiany GP po cancel/false/duplikacie/błędzie |
| SC-004 | T029, T073–T074: primed cache i minimum 19/20 prób do 2 s |
| SC-005 | T024, T026, T075, T080: nawigacja jednym wyborem i pełne dane desktop/mobile |
| SC-006 | T016–T017, T019, T021, T027: best7, cztery kryteria i przejście sezonów |
| SC-007 | T039, T047–T049, T055, T064, T067: trzy składniki i exactTotal |
| SC-008 | T019, T023, T039, T048, T055, T067: kwalifikacja z dwóch sezonów po selektywnym oznaczeniu istniejących GP; sama zmiana ustawień KMP nie zmienia sezonowego GP |
| SC-009 | T040, T055–T056, T066–T067: uprawnienia, pojemności, rezerwy, sporne miejsca |
| SC-010 | T041–T043, T051–T054, T061–T062, T066–T067, T073: granice okresów, braki, zmiany i aktualny odczyt |

## Implementation Strategy

1. **MVP**: Setup + fundamenty + US1, czyli T001–T027. Użytkownik otrzymuje niezależnie użyteczny widok GP z poprawnym GP1/GP2 i pełnym oracle testowym. Halacha pozostaje niewgrana w normalnej bazie.
2. **Bieżące utrzymanie GP**: US2 dostarcza import formularzem i rzeczywisty test Halachy na kopii. US3 może zostać zaimplementowane zaraz po US2, jeśli wygodniej wcześniej wykonać porównanie CLI/HTTP; nie zmienia to wymaganego zakresu KMP.
3. **Kwalifikacja**: US4 dostarcza pełny zaakceptowany zakres KMP. Można pracować nad odrębnymi czytnikami po US1, gdy US2 trwa, unikając wspólnych plików. Publiczny wynik musi uczciwie pokazywać incomplete, jeżeli historia źródłowa nie jest potwierdzona.
4. **Pełny odbiór**: Dopiero po wszystkich historiach zamknąć T073–T082. Naprawy regresji wydzielić od kodu GP; brak dowodu lub czerwony test nie jest wykonanym zadaniem. Nie wykonywać produkcyjnego deployu w ramach tej listy.

## Validation Summary

- 82 zadania, kolejno T001–T082; wszystkie początkowo niewykonane.
- US1: 12, US2: 10, US4: 30, US3: 5; Setup: 5, fundamenty: 10, odbiór końcowy: 10.
- Każde zadanie zawiera ścieżkę; zadania historii mają etykietę US, zadania wspólne jej nie mają. 27 możliwości równoległego przygotowania oznaczono [P] i ograniczono zależnościami powyżej.
- Pokrycie: 21/21 FR i 10/10 SC. Każda historia ma własny wynik użytkowy i niezależny test; pełna zgodność HTTP/CLI jest dodatkową integracją obu ścieżek.
- Brak `.specify/extensions.yml`: hooki before_tasks i after_tasks pominięte zgodnie z umiejętnością.

## Dowody wykonania

Zamknięto 82/82 zadania. Wyniki, odstępstwa organizacji testów, macierz FR/SC i rozróżnienie rzeczywistej historii od syntetycznych dowodów: [implementation-validation.md](implementation-validation.md). Końcowy PHPUnit: 304 testy / 6372 asercje; browser PASS; reprezentatywny benchmark 100 osób / 9 GP / 4500 perspektyw: 20/20 ≤2s. Nie wykonano deployu produkcyjnego.
