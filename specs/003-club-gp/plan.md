# Implementation Plan: Klubowe GP i kwalifikacje KMP

**Branch**: `main` (rzeczywista gałąź git; setup-plan raportuje kontekst funkcji `003-club-gp`) | **Date**: 2026-11-30 | **Spec**: [spec.md](spec.md)

**Input**: `specs/003-club-gp/spec.md`, pięć odpowiedzi sesji clarify i dodatkowe wymaganie użytkownika: **„Otestuj wszystko!”**.

## Summary

Dodać oznaczanie GP do istniejącego importu klubowego, sezonową klasyfikację GP oraz konfigurowalne kwalifikacje KMP z automatycznymi rankingami, warunkami udziału i propozycjami drużyn. Zachować wspólny importer i transakcję HTTP/CLI. Trwale zapisywać przynależność GP, konfigurację kwalifikacji, dostępność i dowody źródłowe; wyniki liczyć wspólnymi usługami na odczyt z cache Redis zależnym od dataset version. Dokładność PFS opierać na oficjalnych skalpach, nie zaokrąglonym trank. Weryfikacja obejmuje wszystkie FR-001–FR-021 i SC-001–SC-010, całą aktualną regresję oraz rzeczywistą Halachę w izolowanych kopiach danych.

## Technical Context

**Language/Version**: PHP >=8.3 w deklaracji projektu; istniejący kod używa również funkcji PHP 8.4. Kontener badawczy PHP 8.5.8, host 8.4.6; testy PHPUnit 13.2.4 w kontenerze. Nie obniżać wymagań runtime ani nie zmieniać stosu przy tej funkcji.

**Primary Dependencies**: Symfony 7.2, API Platform 4.1, Doctrine DBAL 3/ORM 3, Twig i Alpine JS. Planowana nowa zależność: `brick/math` do dokładnej arytmetyki; dobrać kompatybilną wersję w fazie implementacji i utrwalić composer.lock. Bez nowej biblioteki do runtime importu XLSX; arkusz jest źródłem ręcznie zweryfikowanych fixtures.

**Storage**: PostgreSQL 17, istniejące tournament/tournament_result/tournament_game/ranking/text_resource/player_organization; nowe club_gp_season, FK turnieju, konfiguracja KMP, dostępność, audyt i dowody pokrycia PFS. Redis 7 przez DatasetCache.

**Testing**: PHPUnit z jawnym `-c phpunit.dist.xml`, oddzielna baza *_test, istniejący harness PfsImportDatabaseTestCase, testy API oraz Playwright/Chrome. Niezależny oracle z arkusza i surowych HH. [test-plan.md](test-plan.md) zawiera pełną macierz, [quickstart.md](quickstart.md) polecenia i warunki odbioru.

**Target Platform**: Linux/Docker Compose, publiczna aplikacja web i konsola Symfony; desktop i mobile.

**Project Type**: Istniejący monolit API/web/CLI. Nie tworzyć drugiego frontendu ani usługi rankingu.

**Performance Goals**: SC-004: czytelna strona GP do 2 s w >=19/20 prób dla 100 zawodników i 9 GP, cold/warm cache raportowane osobno. Zapytać wyniki i partie porcjami, bez N+1; profilować KMP z dłuższymi okresami i nie skalować pamięci do całej historii organizacji.

**Constraints**: Brak zapisu produkcyjnego w planowaniu. Konstytucja 1.0.0; atomowość importów, brak fikcyjnych partii i wartości rankingowych, odróżnienie braku historii od braku startów, dokładne remisy, brak zmiany semantyki Series i obecnego rankingu. GP sezon wrzesień–sierpień, max9, best7. KMP best7 z niezależnego okresu mogącego przekroczyć sezon; bez dodatkowego limitu 9 dla tego okresu.

**Scale/Scope**: Aktualny sezon Blubry 2026/27 i następne, GP1/GP2 backfill oraz selektywne oznaczanie innych już wgranych GP potrzebnych do okresu kwalifikacji, GP3 Halacha jako test odbiorowy. Konfigurowalne edycje KMP dla klubu, trzy okresy, minimum partii, dowolna dodatnia liczba drużyn o dodatnich pojemnościach. Bez globalnego przenoszenia arkuszy 2019–2026 i formalnych zgłoszeń drużyn.

## Constitution Check

*GATE: oceniono przed badaniem i ponownie po projekcie fazy 1.*

| Zasada | Bramka przed badaniem | Dowód po projekcie |
| --- | --- | --- |
| I. Historia zawodów | PASS: funkcja klubowa, zachowane PFS i tożsamości | GP i KMP są niezależnymi projekcjami; bez kopiowania osób i partii |
| II. Źródła i import | PASS: pliki klubowe + oficjalne źródła PFS | Oracle wszystkich 23 osób, audyty skalpów, pokrycie źródeł, regresje parsera i faz MP |
| III. Cache | PASS: wybrano dataset version i weryfikację nagłówków | Publiczne nowe GET wymagają rewalidacji, Redis wersjonowany; admin/import private no-store; test bez czyszczenia cache |
| IV. Granice Symfony/API Platform | PASS: istniejący stos | Szkielety Twig w kontrolerach, DTO Resource/Provider/Processor, logika w serwisach; wspólny import CLI/HTTP |
| V. Testy | PASS dla projektu testów; implementacja nie jest jeszcze gotowa | Pełna macierz FR/SC, rzeczywisty oracle, regresja i przeglądarka; wyniki baseline osobno, istniejące błędy nie są ukrywane |
| Operacje | PASS: brak deploy w tej fazie | Addytywne migracje, dry-run backfill, deploy wyłącznie bin/deploy-prod.sh, test rollbacku i kopia danych |

Nie wymaga wyjątków konstytucyjnych. Błędy testów stanu wyjściowego nie są odstępstwem: przed ukończeniem implementacji należy je wyjaśnić i uzyskać wymagany zielony wynik albo jawnie zgłosić blokadę odbioru.

## Project Structure

### Documentation (this feature)

```text
specs/003-club-gp/
├── spec.md
├── plan.md
├── research.md
├── data-model.md
├── test-plan.md
├── baseline-validation.md
├── quickstart.md
├── contracts/
│   ├── public-api.md
│   ├── admin-api.md
│   └── import-cli-ui.md
└── checklists/requirements.md
```

Zadania implementacji i weryfikacji znajdują się w [tasks.md](tasks.md).

### Source Code (repository root)

```text
src/
├── Entity/                 # ClubGpSeason, KmpQualification, KmpAvailability, audyt/pokrycie
├── ClubGp/                 # niemutowalne wejścia/wyniki kalkulatorów
├── KmpQualification/       # wejścia/wyniki, statusy kompletności i grupy sporne
├── Service/ClubGp/         # sezon, punkty, grupowe remisy, bezpieczny backfill
├── Service/Kmp/            # dane źródłowe, dokładna punktacja, uprawnienia, drużyny
├── Service/                # rozszerzenie istniejącego importera i cache publication
├── Repository/             # porcjowane odczyty GP/KMP i konfiguracja
├── ApiResource/            # publiczne DTO i chronione operacje edycji
├── State/Provider/         # publiczne projekcje + admin configuration
├── State/Processor/        # istniejący import + zapisy KMP z kontrolą revision
├── EventSubscriber/        # jawne zasady cache dla nowych operacji
├── Command/                # --gp; backfill GP; weryfikacja dowodów PFS
└── Controller/             # PagesController/UserController: szkielety stron
migrations/                 # addytywny schemat i indeksy
templates/static/          # GP, kwalifikacja KMP; nawigacja klubu
templates/user/            # checkbox, podgląd, konfiguracja edycji
tests/Service/             # niezależne obliczenia i błędy źródeł
tests/Integration/         # PostgreSQL, HTTP/CLI, rollback, blokady, cache
tests/Api/                 # kontrakty i inventory wszystkich GET
tests/Browser/             # GP/KMP desktop/mobile na izolowanej instancji
tests/Fixtures/club_gp/    # GP1/GP2/GP3 + oczekiwane JSON i hashe
tests/Fixtures/kmp/        # dokładne skalpy, granice okresów, grupy remisujące
```

**Structure Decision**: Zachować istniejący podział aplikacji. Nazwy nowych klas są projektowe; implementacja może łączyć małe DTO, ale nie dublować logiki HTTP/CLI i nie wkładać obliczeń do Twig/kontrolerów.

## Phase 0 — Research completed

Rozstrzygnięcia i rozważone alternatywy w [research.md](research.md): model sezonu, atomowy import i blokada, statystyki bez pauz, grupowe remisy, surowe notowanie klubowe, dokładne skalpy PFS, dowód pokrycia historii, arytmetyka wymierna, świeżość HTTP/cache, rewizje konfiguracji i izolacja testów. Nie pozostały niewiadome blokujące projekt techniczny.

## Phase 1 — Design

### Obliczenia i odczyty

1. `GpSeasonResolver` deterministycznie wyznacza sezon z daty. `GpStandingsCalculator` przyjmuje miejsca turniejowe i rzeczywiste partie, punktuje, wybiera best7 i dzieli grupy remisowe. Te same dane dają ten sam wynik niezależnie od kolejności importu.
2. `ClubPublishedRankingReader` wybiera jedno notowanie całego klubu, obsługuje ranking f i 9006 bez filtrowania po liczbie partii.
3. `PfsPeriodPerformanceReader` zwraca oficjalne agregaty skalpów, odpowiadające partie i pochodzenie. Adapter pokrycia odróżnia potwierdzone zero partii od nieznanego zakresu. Dane niekompletne nie otrzymują domyślnego 100.
4. `KmpQualificationCalculator` przyjmuje konfigurację, powiązanych z klubem kandydatów, źródła i dostępność. Oblicza exact total, warunki udziału, wspólne miejsca, drużyny/rezerwę i grupy sporne. Nie wprowadza ręcznych override rankingów.
5. Provider pobiera dane spójnie w transakcji read-only REPEATABLE READ na cache miss. Klucz cache wiązać z wersją odczytaną przed rozpoczęciem odczytu; wynik takiego snapshotu nie może zostać zapisany pod wersją opublikowaną przez równoległy nowy import. Odczyt ponownie po zakończonym imporcie korzysta już z nowej wersji.

### Zapisy, lifecycle i cache

- Import GP: parse/metadata/preview bez zapisu; potem admin check, transakcja i blokada klubu, walidacja duplikatu/limitu, wyniki+FK+audit, commit, dataset bump. Domyślnie isGp=false w serwisie i CLI.
- Zapis KMP: pobrać edycję z DB, autoryzować po jej klubie, sprawdzić CSRF i expected revision, atomowo zapisać konfigurację lub dostępność z audytem i podnieść revision, commit, dataset bump. Równoległy nieaktualny zapis -> 409; no-op nie zmienia revision/cache/audytu.
- Wszystkie istniejące ścieżki zmieniające wyniki, ranking, powiązanie zawodnika lub źródła PFS muszą publikować dataset version. Sprawdzić import PFS, split faz, rollback, korekty/backfill rankingów i player management; dołączać publikację do istniejącego commit, bez podwójnego bumpowania. Obliczanie na odczyt spełnia automatyczne przeliczenie również po zwykłym turnieju.
- Awaria Redis po commicie: sukces zapisu z `cachePublicationPending=true`, identyfikatorem zasobu i instrukcją `app:cache:refresh-after-import`. Nie sugerować ponownego importu. Bezpieczne odzyskanie nie tworzy nowych wyników.
- Nowe endpointy publiczne rewalidują HTTP przy każdym otwarciu; endpoint-level Redis ogranicza koszt. Testy potwierdzają brak dziennego CDN cache dla GP/KMP i brak zmiany nagłówków starych publicznych endpointów.

### Integracja UI

Osobne publiczne szkielety GP i KMP oraz chroniony formularz ustawień KMP. Alpine pobiera DTO. Checkbox jest edytowalny i wykrywa `_GP\d+_` w nazwach plików. Zmiana checkboxa, plików lub organizacji zwiększa lokalną rewizję formularza, usuwa pending preview i blokuje confirm. Odpowiedź preview jest przyjmowana tylko dla bieżącej rewizji; przy zmianie checkboxa formularz przygotowuje nowy podgląd z tą samą parą plików. Confirm jest dostępny dopiero po jego wyświetleniu i wysyła dokładnie ten zestaw isGp/files/organization/sourceDirectory, który został sprawdzony. Spóźnione odpowiedzi są ignorowane, także gdy anulowanie zapytania nie powiodło się. UI prezentuje loading/empty/error/incomplete, odrzucone wyniki, źródła rankingów i sporne miejsca. Publiczny komunikat dostępności to kod „niedostępny”, bez danych audytu. Zmiany formularzy mają etykiety, obsługę klawiatury, widoczny focus i komunikaty stanu; tabele pozwalają odczytać dane na telefonie.

### Bezpieczne przygotowanie historii

Nowe pole wszystkich istniejących turniejów jest NULL. `app:clubs:gp:backfill <organization-id>` domyślnie przygotowuje GP1 Dolente i GP2 Flogopit sezonu 2026/27. Opcja `--selection=<path>` zastępuje ten domyślny wybór jawną listą istniejących turniejów, również z różnych sezonów. Format i przykłady opisuje [kontrakt](contracts/import-cli-ui.md). Nazwa zawierająca GP sama nie jest podstawą hurtowego oznaczenia.

Każda pozycja listy zawiera kanoniczną datę/nazwę oraz odwołania i SHA-256 obu plików HH/final. Serwis parsuje źródła istniejącymi regułami, identyfikuje jeden istniejący turniej tego klubu i porównuje wszystkie końcowe wyniki, tożsamości oraz rzeczywiste partie. Brak, niejednoznaczność, zmieniony hash lub niezgodność odrzuca całą operację; nie powstają nowe osoby ani zawody. Wspólna blokada klubu chroni przypisanie, limit 9 każdego sezonu i ponowną kontrolę źródeł/stanu. Wszystkie wybrane zmiany zapisuje jedna transakcja, bez zmiany wyników, partii i głównego rankingu. Już zgodne przypisanie jest no-op; konflikt istniejącego przypisania wymaga wyjaśnienia, bez automatycznego przepinania.

Dry-run pokazuje każde dopasowanie i zmianę przed/po. Zapis dopisuje osobny audyt klasyfikacji z listą i hashami źródeł (text_resource typu 9010, odrębny od oryginalnego audytu importu 9002), po commit publikuje jedną nową dataset version. Dzięki temu przeliczają się oba sezony i zależne KMP. Drugi przebieg bez zmian nie zapisuje audytu i nie publikuje cache. Nie zakłada lokalnego ID klubu na wszystkich środowiskach. Halacha musi już istnieć, aby mogła być jawnie wskazana; narzędzie nigdy jej nie importuje i nie włącza do domyślnego przygotowania.

### Przygotowanie i weryfikacja manifestu PFS

`app:clubs:kmp:build-pfs-manifest <qualification-id> --output=<path>` tworzy kandydacki manifest dla dat PFS edycji. Osobny `KmpPfsManifestBuilder` korzysta z istniejących `PfsTournamentWebsiteClient`, `PfsTournamentCalendarParser` i `PfsTournamentArchive`. Pobiera oficjalne kalendarze potrzebnych lat (także poprzedniego roku dla zawodów na przełomie lat), zachowuje surowe kalendarze z URL/datą pobrania/SHA-256 i ustala pełny katalog. Kwalifikację po datach opiera na kanonicznej dacie turnieju; rozbieżności dat i rozłączne fazy wymagają źródłowego mapowania. Każde wyłączenie ma jawną podstawę. Katalog nie może powstać tylko z listy zawodów już obecnych w bazie.

Manifest zawiera cały oczekiwany katalog, dane dopasowania DB, referencje oficjalnych wyników i dokładnych skalpów oraz raport braków. Generator nie importuje ani nie modyfikuje historii lub dowodu w DB; zapisuje plik i powiązane źródła lokalne. Niekompletność daje status incomplete i exit 1, ale pozostawia raport do naprawy. Tryb `--offline --catalog-dir=<path>` używa wyłącznie zachowanych oficjalnych kalendarzy i archiwum; brak dowodów któregokolwiek roku nie daje complete.

`app:clubs:kmp:verify-pfs-coverage` niezależnie od listy events manifestu ponownie odtwarza katalog z załączonych oficjalnych kalendarzy i porównuje pełne zbiory wydarzeń/faz oraz ich mapowania. Usunięcie eventu i przeliczenie hasha manifestu nie może ominąć kontroli. Sprawdza również hashe źródeł, rzeczywiste importy, tożsamości i agregaty. Tylko pozytywna walidacja zapisuje `PfsSourceCoverage`; dry-run nie pisze DB. Przyszły lub niedostatecznie udokumentowany okres pozostaje incomplete. Publiczny GET nie pobiera danych z sieci.

### Deployment

Addytywne migracje i indeksy, sprawdzenie istniejących danych przed FK. Po wdrożeniu przez `bin/deploy-prod.sh` wykonać dry-run, kontrolowany backfill i publikację cache, potem smoke publiczny/admin. Nowy lockfile wymaga instalacji produkcyjnych zależności przed warmup; zmiana obrazu/assets/nginx wymaga rebuild zgodnie z konstytucją. Brak nowych sekretów. Rollback aplikacji może pozostawić addytywne tabele; destructive down tylko po eksporcie konfiguracji/audytu i na kopii. Planowanie nie publikuje ani nie wdraża zmian.

## Verification and exit gates

Wymaganie „Otestuj wszystko” oznacza test wszystkich nowych zachowań i dotkniętych ścieżek, a nie deklarację gotowości przyszłego kodu. [test-plan.md](test-plan.md) mapuje każdy FR/SC na poziomy testów. [baseline-validation.md](baseline-validation.md) zawiera faktycznie wykonane testy istniejącego kodu.

Przed ukończeniem implementacji: pełna macierz zielona, 23/23 zgodne GP sumy i 18/18 GP3, wszystkie kryteria remisów, identyczny wynik HTTP/CLI na odrębnych kopiach, pełne API inventory, poprawne nagłówki po primed cache, autoryzacja/CSRF/revision, testy współbieżności i rollbacku, browser desktop/mobile, wydajność oraz pełna regresja. Skipped test lub warning nie jest dowodem przejścia scenariusza. Raport ma wskazywać liczbę testów, błędy/pominięcia, źródła, hashe i środowisko. Cały historyczny KMP 2026 może być porównany dopiero przy kompletnym pokryciu roku 2025; do tego czasu używać ręcznie zweryfikowanych ułamków i syntetycznej pełnej kwalifikacji.

## Complexity Tracking

Brak naruszeń konstytucji. Jedyna nowa zależność obliczeniowa usuwa ryzyko porównań float; osobne tabele służą trwałej konfiguracji i audytowalności, nie materializacji kolejnych rankingów.

## Uściślenia po analizie I1/U1/A1

| Uwaga | Konkretne rozstrzygnięcie | Zadania i dowód odbioru |
| --- | --- | --- |
| I1 — istniejące GP z dwóch sezonów | Jawna lista --selection z pełną walidacją źródeł, atomowymi przypisaniami i osobnym audytem9010; domyślny GP1/GP2 pozostaje bez zmian | T003, T019, T023; po gotowym KMP także T062. Test dwóch sezonów nie wymaga ponownego importu i nie zmienia wyników/partii |
| U1 — brak producenta manifestu | Generator build-pfs-manifest z oficjalnych kalendarzy + tryb offline; niezależny verify odtwarza katalog i wykrywa pominięty event mimo nowego hasha manifestu | T050–T054, fixture kalendarzy i raport braków; quickstart zawiera pełne build→verify |
| A1 — checkbox po podglądzie | Zmiana flagi unieważnia preview i lokalną rewizję; confirm wraca tylko po nowym podglądzie; stare odpowiedzi ignorowane | T028, T033, T036; test gotowego preview, żądania w toku i szybkich zmian flagi |

Lista zadań po doprecyzowaniu: 82 zadania, 27 oznaczeń [P], pełne mapowanie 21 FR / 10 SC. To walidacja dokumentacji, nie wynik testów przyszłej implementacji.
