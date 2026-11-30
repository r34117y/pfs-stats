# Odbiór implementacji GP/KMP — 2026-11-30

## Stan końcowy

Zaimplementowano osobne GP, oznaczanie w formularzu i CLI, kontrolowany backfill historii, konfigurację i punktację KMP, propozycje drużyn, jawne braki źródeł oraz generator/weryfikator dowodów PFS. Lokalny widok: http://localhost:8081/clubs/4/gp.

Lokalna baza `app` otrzymała dwie migracje i zweryfikowane oznaczenie istniejących GP1/GP2. Widok pokazuje sezon2026–2027,2GP,18 osób. **Halacha w zwykłej bazie pozostaje niezaimportowana** (kontrola COUNT=0); importy odbiorowe wykonano wyłącznie w kopiach. Późniejsze, osobno autoryzowane wdrożenie dokumentuje [raport produkcyjny](production-deployment-report.md).

Pełna historyczna kwalifikacja KMP2026 nie została certyfikowana: nie ustanowiono kompletnego dowodu pokrycia PFS2025. Testy przykładowego kompletnego pokrycia i wyliczeń nie są deklaracją kompletności historii produkcyjnej. Braki pozostają widoczne jako incomplete.

## Środowisko, polecenia i wyniki

PHP8.5.8 / PHPUnit13.2.4, PostgreSQL17, Redis7, Chrome/Playwright. Zależność brick/math1.0.0; nie zaktualizowano innych pakietów. Checklist wymagań16/16 PASS. Hooki before/after implement pominięte — brak `.specify/extensions.yml`.

- HTTP/API: pełna kopia `gp_browser_20261130_test`, Redis14, osobne konto testowe i serwer HTTP. Browser nie korzystał ze zwykłej bazy.
- CLI: niezależna pełna kopia `gp_cli_20261130_test`, Redis13.
- Testy zapisujące i TRUNCATE: wyłącznie `gp_implementation_20261130_test`; harness wymaga osobnej nazwy zakończonej `_test`. Testy API zapisujące konfigurację także sprawdzają tożsamość kopii.
- Końcowy import browser wykonano bez równoległego PHPUnit czyszczącego Redis14. Testy aktualności omijają helper `clearApiCache`; osobne testy procesora/cache używają izolowanego ArrayAdapter.

Pełne polecenie:

```bash
docker compose exec -T -e APP_ENV=test -e APP_DEBUG=1 -e XDEBUG_MODE=off \
  -e DATABASE_URL=postgresql://app:app@postgres:5432/gp_browser_20261130_test \
  -e PFS_IMPORT_TEST_DATABASE_URL=postgresql://app:app@postgres:5432/gp_implementation_20261130_test \
  -e REDIS_URL=redis://redis:6379/14 php php vendor/bin/phpunit \
  --log-junit var/club-gp-validation/phpunit.xml
```

| Kontrola | Wynik / exit |
| --- | --- |
| Pełny PHPUnit, końcowy kod | 304 testy,6372 asercji,0 failures/0 errors/0 skips/0 notices, PASS,0 |
| Testy GP/KMP przed końcowym rozszerzeniem walidacji |45 testów,550 asercji, PASS,0|
| Walidacja błędnych dat/liczb/typów/ręcznych rankingów |13 przypadków,13 asercji, PASS,0; zachowano `config-validation-red.log`|
| Composer validate --strict --no-check-publish |PASS,0|
| Composer check-platform-reqs |PASS,0|
| PHP syntax i Twig |101 plików PHP i98 szablonów, PASS,0; logi php-lint.log / twig-lint.log|
| Doctrine mapping --skip-sync |PASS,0; brak globalnego przepisywania starego schematu|
| Migracje lokalne |2 migracje,8 instrukcjiSQL,0; ponowienie latest/no-op,0|
| Backfill lokalny |dry-run persisted=false; zapis changed=true; ponowienie changed=false, bez publikacji; wszystkie0|
| CLI Halacha --gp na kopii |18 osób,44 partie wraz z2pauzami,0; powtórzenie konflikt,exit1|
| Browser GP/KMP, import, odwrócone odpowiedzi, konflikty i stare strony |PASS,0; raporty wskazane poniżej|

Logi/JUnit/kanoniczne eksporty/screenshoty są w ignorowanym `var/club-gp-validation/`. Hasła są w osobnym pliku0600 i nie są elementem raportu ani repozytorium. Przykładowe dane app:app powyżej dotyczą wyłącznie lokalnego Compose.

## Źródła i niezależny oracle

SHA-256 skoroszytu `gp blubry.xlsx`: `4b9c1f04885bdf8bef960137e126176b62127b18c181557e8ba59ba7c5832f44`, arkusz2627. Oczekiwania `tests/Fixtures/club_gp/expected-2627.json` pochodzą z XML skoroszytu i niezależnie sprawdzonych reguł, nie z kalkulatora produkcyjnego. Pary źródeł:

| Plik względem tests/Fixtures/club_gp | SHA-256 |
| --- | --- |
| `22092026_Blubry557_GP1_Dolente/22092026_Blubry557_GP1_Dolente.txt` | `9a900be55673c782f2bf8d610eb6adf7d6f9fc20ad0bf031db3b8c44d1548433` |
| `22092026_Blubry557_GP1_Dolente/22092026_Blubry557_GP1_DolenteHH.txt` | `bde958dc944b41851a64a1369478a7bb82d6ff0a3e5753fce35a350250affcb8` |
| `20102026_Blubry561_GP2_Flogopit/20102026_Blubry561_GP2_Flogopit.txt` | `18907d5fc589490000972bb66544baf50746a4d4962bef21a4f8e228e15710fe` |
| `20102026_Blubry561_GP2_Flogopit/20102026_Blubry561_GP2_FlogopitHH.txt` | `7cd8cef22d5723f0d01fb48a5c43a3053f79885fc277f966f9ed135222a715b4` |
| `24112026_Blubry566_GP3_Halacha/24112026_Blubry566_GP3_Halacha.txt` | `bd5a828e52351356608509c713660d184faf09453a8e91a897c0f2e827e5f444` |
| `24112026_Blubry566_GP3_Halacha/24112026_Blubry566_GP3_HalachaHH.txt` | `e9eda976b830f3e94765857b32b6a0758d36b93961fafdfcd701f3adfc2971d6` |

Potwierdzono wszystkie18 punktacji uczestników GP3,65 punktów łącznie oraz wszystkie23 sumy i miejsca sezonu. Liderzy34/28/27. Rzeczywiście rozegrane partie GP1/GP2/GP3:31/27/42;200 perspektyw zawodników. Import Halachy zapisuje86 perspektyw:84z rozegranych partii i2pauzy, dlatego metryka importu wynosi44, a statystyki GP liczą42. Potwierdzony alias `Bartek Bartczak` → `Bartosz Bartczak` nie tworzy nowej osoby.

Miejsca różniące się od cached kolumnyL Excela wynikają z zatwierdzonych reguł:

| Osoba/grupa | Excel | Zweryfikowany wynik i podstawa |
| --- | --- | --- |
| Natalia Woźniak |11|12; Agata Priadka ma3/5 zwycięstw, Natalia4/10, przy4 pkt obu|
| Łukasz Kania |17|17;2/4 zwycięstw przy0 pkt|
| Piotr Maciejczak |17|18;2/5|
| Karolina Urbańska |17|19;1/3|
| Kajetan Strzyżewski |17|20;1/5|
| Konrad Goliński |17|21; średnia254.25 przy0 wygranych|
| Kajetan Jurek |17|22; średnia247.75|
| Przemysław Kuczyński |17|23; średnia210.00|

Cztery kryteria, trzyosobowy cykl, podgrupy, nierozstrzygnięte miejsca i brak statystyk mają syntetyczne, niezależne testy. Osobno8/9startów, siedem najlepszych i statystyki również z odrzuconych GP.

## HTTP/CLI, transakcje i zachowanie danych

`http-result.json` i `cli-result.json` są identyczne po usunięciu technicznych ID turniejów/odnośników. `http-canonical-import.json` i `cli-canonical-import.json` dodatkowo porównują wszystkie pola turnieju,18 wyników i86 perspektyw partii — zachowując rzeczywiste ID osób i ich powiązania. Wynik:100% zgodności. `parity-report.json` utrwala rezultat; test `ClubGpHttpCliParityTest` niezależnie porównuje cały przepływ procesora HTTP i CommandTester.

Dwa procesy/połączenia z lock_timeout3s: identyczny import daje1 sukces/1 konflikt; dwa różne GP przy8istniejących dają1 sukces/1 konflikt i9 łącznie. Sezon powstaje raz. Konflikt i limit nie pozostawiają nowych osób/partii. Wymuszony błąd INSERT audytu cofa także nową konfigurację (KmpConfigurationTest). Jawny przypadek GP1,2,2,4 sprawdza pomijanie zajętych miejsc (StandingsCalculatorTest). Konfiguracja/dostępność KMP współdzielą blokadę revision:1zapis/1 konflikt, jeden nowy audit. FK uniemożliwia przypisanie sezonu obcego klubu.

Migracje sprawdzono na kopiach i w teście odtwarzającym stan sprzed funkcji. Stare zapytania nadal działają; rollback aplikacji zachowuje dodatki schematu. W `retained-data.json` identyczne hashe trzech baz potwierdzają zachowanie160 Series,32618 play_summary,0 game_photo i38028pierwotnych text_resource (przez ID38090). Backfill dwusezonowy zmienia wyłącznie przypisania i audit9010; dry-run/no-op/hash mismatch zachowują dane. Oryginalny audit9002 nie jest przepisywany.

Publikacja dataset następuje po outer commit. Test procesora HTTP symuluje Redis failure po zapisaniu Halachy: odpowiedź200/persisted=true/cachePublicationPending=true, pełne dane w DB, stary cache do recovery i nowy wynik po publikacji bez reimportu. CLI ma analogiczny test. Cache pobiera wersję przed snapshotem; stary snapshot nie trafia pod nowy klucz. ETag daje304 przed zmianą i200 po niej. GP/KMP publiczne wymagają rewalidacji, admin/import i błędy są private/no-store. JSON/JSON-LD mają takie same pola domenowe, właściwy media type, kontekst i Vary:Accept.

Audyt ścieżek zależności: klubowy HTTP/CLI, publikacja/backfill notowania, historyczne GP, konfiguracja/dostępność, PFS CLI, starszy callback HTTP PFS, rollback importu i naprawa faz MP. Dodano brakujące synchroniczne publikacje w callbacku PFS/rollbacku/backfillach; background warmup używa już opublikowanej wersji. Brak podwójnego bumpa wewnątrz transakcji. Zmiany powiązań tworzone przy importach dziedziczą tę publikację.

## KMP i dowody PFS

Niezależny przykład: `2*34 +159.12 +22505/146 =1391613/3650`, prezentacyjnie381.26. Drugi kandydat używa dokładnego17657/115, nie średniej średnich. Potwierdzony brak gier daje100; brak klubu/PFS daje null. Minimum23/24/25, niedostępność, dowolne pojemności, wspólne miejsca wewnątrz drużyny, rezerwa, wolne miejsca i sporna granica mają testy oracle. Wolne/sporne miejsca nie tworzą deklaracji kompletnego składu.

Źródło klubowe: całe ostatnie opublikowane f/9006 według(dt,id), bez filtra<10 i bez cofania osobno po osobach. Osobny test porównuje oficjalne151 skalpów z HH150: KMP zachowuje151. Okna GP dwóch sezonów biorą siedem najlepszych, respektują oba końce; niezależne okno partii wyłącza pauzy/walkowery i daty poza zakresem.

Pipeline manifestu: podstawiony klient oficjalnych kalendarzy, zachowane źródła, wersja1, kanoniczny hash, online/offline, poprzedni rok i turniej przez granicę roku, jawne wyłączenia, braki, przyszły okres, dry-run, no-op i potwierdzony pusty okres. Usunięcie eventu, zmieniona tożsamość performance, zmieniony kalendarz albo DB są odrzucane. Certyfikat powstaje dopiero po niezależnej weryfikacji pełnego katalogu. Publiczny odczyt nigdy nie używa sieci; sprawdza certyfikat, hashe i porcjowane fingerprinty. Test callbacku PFS potwierdza natychmiastową zmianę cached składnika na incomplete po nowym imporcie w okresie.

`tests/Fixtures/kmp/pfs-coverage/complete-manifest.json` jest wyraźnie oznaczonym syntetycznym pustym okresem na pustej bazie testowej — nie rzeczywistym kalendarzem PFS2024. `public-result.json` służy wyłącznie browser testowi renderowania policzonych drużyn/rezerwy/remisu.

Bezpieczeństwo: anonimowy/członek/obcy admin, brak/zły/dobry CSRF, podmiana klubu/edycji/osoby, nieaktualna revision, zakaz manualRanking, null kontra0,400/401/403/404/409/422. Publiczne DTO nie ujawniają CSRF, autora ani audytu; błędne odpowiedzi admina także nie są cache'owane.

## Przeglądarka i wydajność

Wszystkie wymienione skrypty wykonano na oddzielnej instancji HTTP; wyniki PASS,exit0:

| Skrypt | Dowód |
| --- | --- |
| club-gp-kmp.cjs |realny import Halachy, regexnazw, obie kolejności, override, anulowanie,23wiersze, odświeżony cache, konfiguracja/dostępność/CSRF/revision, desktop1365×900 i mobile390×844; browser-report.json/browser-final.log|
| club-gp-preview-race.cjs |blokada confirm; trzy rewizje, odpowiedzi3/2/1, brak powrotu starej flagi, dodatkowe negatywne nazwy, zero zapisów; preview-race.log|
| club-gp-view.cjs |nawigacja klubu, dwa sezony, linki, pełny wiersz, details klawiaturą i brak scrolla body; gp-view.log|
| club-kmp-view.cjs |proponowany skład, rezerwa, sporne miejsca, składniki i daty źródeł, klawiatura/mobile; kmp-view.log|
| club-kmp-admin-conflict.cjs |konflikt dostępności zachowuje wpisy i starą revision, kolejny save nadal409 do świadomego przeładowania; przywraca ustawienia; admin-conflict.log|
| istniejący club-tournament-import.cjs |stary przebieg importu i uprawnień, obecnie także flagaGP i poprawny fallback opublikowanego rankingu; old-import-browser.log|
| istniejący club-ranking-comparison.cjs |Sanidyn→Amsonia, delta+2.70,60 partii, stary filtr10 partii i nawigacja; old-ranking-browser.log|
| club-gp-performance.cjs |100 osób/9GP,20prób; performance.json|

Końcowy reprezentatywny pomiar: 20/20 ≤2s, cold 1839 ms, warm 504–550 ms. Fixture ma 100 osób, 9 GP i 5 rund każdego turnieju: 4500 perspektyw rzeczywiście rozegranych partii, po 45 na osobę. Browser sprawdza te liczniki. Wcześniejsze pomiary bez pełnego zestawu partii wyniosły 20/20 (cold726 ms) oraz 19/20 (cold2088 ms); nie zastępują końcowego pomiaru. Chrome headless, desktop, lokalny serwer; cold obejmuje istniejący zewnętrzny CDN Alpine. N+1: osobny test repozytorium100 osób/9GP potwierdza nie więcej niż8 zapytań, niezależnie od liczby osób. Seeder jest powtarzalny i odmawia zwykłej bazy: tests/Fixtures/club_gp/seed-performance.php.

## Wyjaśnienie baseline i odstępstw wykonawczych

Baseline:244 testy,5746 asercji,3 failures kalibracji,2 notices i2cache skips (cache osobno3 testy/136 asercji PASS). Szczegóły w baseline-validation.md. Naprawy wydzielono w odpowiadających plikach kalibracji/security:

- RD: checkpoint skonfigurowanego earlyGames był pomijany przy budowaniu snapshotów; dodano go obok punktów sensitivity/stable.
- Syntetyczne MinGames/CI wprowadzały późnego trzeciego gracza, który wygrywał także w early pool, więc nie tworzyły zakładanego fałszywego lidera. Fixture utrzymuje teraz tych samych dwóch przeciwników: lider po dwóch partiach następnie traci prowadzenie. CI obejmuje również próg szerokości10, dopuszczający niepewne early oszacowanie do badanej populacji. Sportowe asercje wykrycia lidera pozostają bez osłabienia.
- Dwa mocki HttpKernel bez oczekiwań zastąpiono stubami; nie wyłączano diagnostyki.

Poprawki znalezione w odbiorze obejmują delegowanie zdarzenia checkboxa w dynamicznym podglądzie, jawne unieważnianie odpowiedzi, wyczyszczenie plików po anulowaniu, brakujący pusty ranking legacy, bezpieczne odwołania do ładowanego profilu, nieprzyjmowanie nowej revision po konflikcie dostępności oraz negocjację JSON/JSON-LD. Pierwszy błędnie skonfigurowany przebieg bez rzeczywistego APP_ENV=test nie miał test.service_container; nie jest liczony jako odbiór.

Część dodatkowych macierzy API/schematu została dopisana po adapterach, a nie w pełnym cyklu test-first. Red/green wykonano dla podstawowych komponentów oraz nowych przypadków walidacji; raport nie deklaruje pełnego TDD dla każdego zadania. Małe scenariusze pokrycia PFS połączono w KmpPfsManifestPipelineTest zamiast osobnego KmpPfsCoverageTest, a źródła exact są odczytywane ze zweryfikowanych archiwalnych klasyfikacji, nie odtwarzane z trank ani zaokrąglonego HH. Dodatkowe browser scenariusze wydzielono do osobnych skryptów zamiast przeciążania starego testu importu. Ścieżki klas w planie były projektowe; poniższa macierz wskazuje faktyczne dowody.

## Macierz FR/SC

| Wymagania | Sprawdzony rezultat / dowód |
| --- | --- |
| FR-001 |osobny GP, dwa sezony, nawigacja/linki/klawiatura/mobile — ClubGpEndpointTest i club-gp-view|
| FR-002 |nullable osobny FK, Series zachowane, główny ranking bez zmian — ClubGpSchemaTest i retained-data/old-ranking-browser|
| FR-003 |regex, override, rewizje i odpowiedzi3/2/1 — browser główny/preview-race|
| FR-004 |VALUE_NONE, defaultfalse niezależnie od nazwy — ImportClubGpTournamentCommandTest|
| FR-005 |preview/result/details GP i rola klubu — ClubGpHttpImportTest, browser, security|
| FR-006 |aktualność HTTP/CLI i zwykły import — HttpCachePublication/DependencyInvalidation/Parity|
| FR-007 |skala16/12/9/7/6/5/4/3/2/1/0 — calculator i oracle18/18|
| FR-008 |7z8/9, absencje/odrzucenia — StandingsCalculatorTest i pełny oracle|
| FR-009 |cztery grupowe kryteria — TieBreakerTest i StandingsTest|
| FR-010 |wspólne miejsca/cykl/brak danych — TieBreakerTest|
| FR-011 |GP1/GP2 i jawny dwusezonowy selection, dry-run/no-op/atomiczne źródła — BackfillTest + lokalne raporty|
| FR-012 |źródła/SHA/oracle i wyjaśnione różnice miejsc — StandingsTest, provenance.json i tabela różnic|
| FR-013 |transakcja/duplikat/rollback/wyścig — ImportTransaction/HttpCachePublication|
| FR-014 |23 sumy,18GP3, poprawione miejsca — StandingsTest + eksporty|
| FR-015 |GP/club/PFS/suma KMP i jawnie proponowane drużyny — Calculator + club-kmp-view|
| FR-016 |trzy okresy i admin/audit — Configuration/AdminEndpoint/AdminSecurity|
| FR-017 |pojemności, kolejność KMP, rezerwa, brak przywileju top3 i wolne miejsca — Calculator + club-kmp-view|
| FR-018 |minimum, niezależne daty partii/dostępność, powody wyłączenia — SourceReaders/Calculator/Configuration/browser|
| FR-019 |exact źródła, brak100przy brakach, kompletny katalog — SourceReaders/ManifestPipeline/ManifestBuilder|
| FR-020 |automatyczne zależności i daty/źródła — DependencyInvalidation i browser konfiguracji|
| FR-021 |exact remisy, nierozstrzygnięte granice/incomplete — Calculator/ExactValue i publiczny browser KMP|
| SC-001 |18/18 i23/23, opis7różnic miejsc — oracle i sekcja źródeł|
| SC-002 |100% pól importu i GP HTTP/CLI — kanoniczne eksporty + ParityTest|
| SC-003 |zwykły/defaultfalse/cancel/konflikt nie dodają GP — Command/HttpImport/Transaction/browser|
| SC-004 |pierwszy ponowny GET i19/20≤2s — HttpCachePublication + performance|
| SC-005 |jeden link do GP, wiersz i podstawa na obu ekranach — club-gp-view|
| SC-006 |4kryteria, remis,8/9startów, dwa sezony — TieBreaker/Standings/SourceReaders/backfill|
| SC-007 |dokładna suma3składników i podstawa — Calculator oracle + KMP browser|
| SC-008 |7najlepszych przez dwa sezony i granice — SourceReaders + dwusezonowy backfill|
| SC-009 |kwalifikacja, przypisania, brak duplikatów, sporna granica — Calculator i fixture UI|
| SC-010 |odświeżenie konfiguracji/dostępności/importu albo incomplete — DependencyInvalidation/AdminEndpoint/browser|

Instrukcja utrzymania, migracji, recovery i rollbacku: [ClubGpKmp.md](../../documentation/ClubGpKmp.md). Zamknięto82/82 zadania po końcowym wyniku testów; nie zastępuje to zgody na produkcyjny deploy.

## Aktualizacja przed wdrożeniem — usunięcie kolumny wyjaśnienia

Na żądanie użytkownika usunięto ostatnią kolumnę GP wraz z rozwijanym wyjaśnieniem. Obliczenia i dane API pozostają dostępne. Zaktualizowany browser test sprawdza brak tej kolumny, zgodną liczbę komórek, nawigację klawiaturą po linkach i desktop/mobile. Twig lint i browser GP przeszły; benchmark 100 osób/9 GP/4500 perspektyw także przeszedł. Wcześniejsze wzmianki o szczegółach w wierszu dokumentują pierwotny odbiór przed tą zmianą. Wdrożenie użytkownik autoryzował osobno po implementacji.

## Końcowa zgodność produkcyjna

Wdrożenie ujawniło wymóg niefinalnych klas encji dla eager generowania proxy Doctrine w prod. Poprawkę pięciu encji pokrywa ClubGpDoctrineProxyTest; lokalny i serwerowy produkcyjny warmup przeszły. Po poprawce pełna suite: **305 testów / 6377 asercji**, PASS, bez pominięć i notices. Rzeczywista strona HTTPS została sprawdzona na desktop/mobile; szczegóły w [raporcie wdrożenia](production-deployment-report.md).
