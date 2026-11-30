# Test plan: „Otestuj wszystko!”

Zakres: każdy FR-001–FR-021 i SC-001–SC-010, nowe zachowania, wszystkie zmienione wejścia/odczyty i istniejące regresje. To plan testów przyszłej implementacji; faktycznie wykonane testy obecnego kodu opisuje [baseline-validation.md](baseline-validation.md).

## Macierz śledzenia

| Wymagania | Testy i oczekiwania |
| --- | --- |
| FR-001, SC-004/005 | API GP shape/empty/default, browser desktop/mobile, nawigacja jednym wyborem, pomiar19/20 <=2s |
| FR-002, FR-006 | zwykły import nie zmienia GP, GP zachowuje główny ranking i stare statystyki, izolacja klubów/sezonów, różna kolejność importów |
| FR-003 | browser regex positive/negative, kolejność dwóch plików, ręczne odznaczenie/zaznaczenie, pending state, zmiana plików, podgląd i cancel, zmiana checkboxa po preview/w trakcie żądania i odrzucenie spóźnionych odpowiedzi |
| FR-004 | CLI --gp true i defaultfalse pomimo nazwy GP, zachowanie --standings, stdout/exitcode, różnice semantyczne wobec HTTP=0 |
| FR-005 | trwały FK, preview/confirmation/details, admin własnego/obcego klubu, zwykły członek i anonimowy |
| FR-007, SC-001 | pełna skala punktów, miejsca11+, 18 osób GP3 i wszystkie23 sumy zgodne ze źródłem |
| FR-008, SC-006 | starty0/1/6/7/8/9, odrzucanie2 najgorszych, zera vs nieobecność vs przyszły slot, odrzucone starty nadal w statystykach |
| FR-009/010, SC-006 | cztery poziomy remisów osobno, wieloosobowy bilans, podgrupy i cykle zwycięstw, wspólne miejsca, null statystyki, brak fikcyjnego tie-breaka nazwisk |
| FR-011 | GP1/GP2 i jawna selekcja istniejących GP dwóch sezonów; dry-run/no-op, sprzeczna tożsamość/hash, rollback całości, brak zmian wyników/osób/gier i brak Halachy |
| FR-012/014, SC-001/002 | oracle arkusz+HH, wszystkie komórki punktowe/statystyki, raport wyjaśnionych różnic miejsc, dwie odrębne kopie HTTP/CLI |
| FR-013, SC-003 | parser/DB failure, duplikat, rollback, Redis failure aftercommit, recovery bez ponownego naliczenia, primed cache |
| FR-015, SC-007 | exactTotal =2×GP+club+PFS, null składnika nie jest0, pokazywane źródła, proposed≠oficjalne zgłoszenie |
| FR-016, SC-008 | niezależne okresy, włączne granice każdego, GP przez dwa sezony, >9 źródłowych GP w kwalifikacji, invalid dates/odwrócony okres |
| FR-017, SC-009 | różne teamSizes, pojemności, rezerwa, niedobór, brak duplikatów, brak gwarancji top3 GP |
| FR-018 | minimum23/24/25 przy progu24, próg0, partie spoza GP, pauzy i nieobecności, dostępność per edycja, wiele powodów wyłączenia |
| FR-019 | ostatnie notowanie po(dt,id), brak cofania per osoba, f vs9006 i brak liczby partii, PFS wagi i exact scalps,100 wyłącznie z dowodem braku startów |
| FR-020, SC-010 | import PFS i zwykłego klubu, ranking backfill, korekta/rollback, player link, konfiguracja i dostępność odświeżają zależne KMP; audit/no-op/revision |
| FR-021, SC-009 | dokładne sumy różne mimo identycznego display, prawdziwy remis, granica drużyn i rezerwy, brak arbitralnego przydziału, niekompletny kandydat |

## 1. Domenowe testy jednostkowe

- Ręcznie zapisane wejścia/oczekiwania dla skali i best7; niezależne sumowanie prostych przykładów, bez wywołania produkcyjnego kalkulatora do generowania fixtures.
- Inwarianty: permutacja kolejności importowanych turniejów nie zmienia punktów/miejsc; dodanie zwykłego turnieju nie zmienia GP; dodanie wyniku niższego od siedmiu najlepszych nie zmniejsza sumy, ale może zmienić statystyki; bijektywne ID osób nie zmienia wyników sportowych.
- Wszystkie kryteria GP, w tym wygrane turnieje i średnia MP po pełnym remisie poprzednich kryteriów; grupa3 z cyklem A>B>C>A; brak partii wzajemnych; podgrupa po podziale; null denominators; porównania ułamków bez display rounding.
- KMP: oficjalne 22505/146 i17657/115; różne wagi, brak gier i potwierdzenie pokrycia; świadomie różne sumy HH/oficjalne; zaokrąglony trank prowadzący do błędnego remisu musi zostać odrzucony jako źródło exact.
- Obsadzanie dla [5,5], [3,4], [1], więcej miejsc niż osób, pustej grupy uprawnionych, unavailable i minimum jednocześnie, remis w jednej drużynie, remis przez dwie drużyny i remis na granicy rezerwy. Zawodnik zajmuje najwyżej1 slot.

## 2. PostgreSQL i transakcje

Dedykowana baza *_test. Harness odmawia użycia zwykłej app DB i wykonuje TRUNCATE wyłącznie na dedykowanej bazie. Nowe migracje testować na kopii schematu z danymi; up + restart + ponowny odczyt. Sprawdzić unikalności sezonu, FK własności klubu i audyt.

- Prawdziwe GP1/GP2/GP3: trzy pary plików i stały JSON z oczekiwaniami. 31/27/42 logiczne partie,200 perspektyw,23 osoby; 18 uczestników Halachy,10 punktujących,65 pktGP3. Każda osoba ma porównane W/L/D, sumę i średnią MP, punkty poszczególnych GP oraz skorygowane miejsca.
- Halacha w dwóch kopiach sprzedGP3: HTTP vs CLI; porównanie kanonicznej treści z pominięciem wyłącznie technicznych ID/czasów/tokenów dataset. Osoby i powiązania muszą odpowiadać sobie.
- Negatywne: dwie identyczne pozycje, niespójne HH/final, brak przeciwnika, alias osoby niejednoznaczny, błąd w połowie tworzenia zawodników/partii/rankingu/audytu. Cały wcześniejszy stan i version zachowane.
- Dwa połączenia: równoległy identyczny import ->1 sukces/1 konflikt; dwa GP przy8 istniejących ->tylko1 dodany, razem9; sezon tworzony tylko1 raz. Czas blokady ograniczony i testowany.
- Edycja równoległa konfiguracja/dostępność z tą samą revision ->1 sukces/1 konflikt. No-op bez zmian audytu/revision/version. Niedozwolone FK klubu/player nie zostawiają częściowego audytu.
- PFS: payload9001 exact, historyczne źródła oficjalne, braki dowodu/skalpu, generator online z podstawionym klientem i offline z zachowanych kalendarzy, kompletna vs niekompletna lista wydarzeń, usunięcie eventu z manifestu z przeliczonym hashem wykryte niezależnie względem kalendarzy, split faz MP, anulowany/nierankingowy event z jawną podstawą, korekta hash unieważniająca źródło. Nie dublować rund faz i nie przenosić skalpów między osobami.

- Backfill selection: dopasowanie po kanonicznej dacie/nazwie i wszystkich źródłowych wynikach/partiach, lista obejmująca dwa sezony, duplikat pozycji, jedna błędna pozycja, niezgodny klub, zmieniony hash i limit 9 w jednym sezonie. Przy błędzie zero zmian całej listy; przy sukcesie tylko FK i audit 9010, bez zmiany importu 9002. Ponowienie bez zapisów/version bump. Po wdrożeniu US4 kwalifikacja z okresu obu sezonów uwzględnia oznaczone zawody bez ponownego importu; samo US1 testuje niezależnie przypisania i oba sezonowe widoki.

## 3. API, CLI, bezpieczeństwo i cache

- Pokryć wszystkie route'y w contracts, dopisać GET inventory i testy publicznych/poufnych pól. Stare endpointy zachowują kontrakty i nagłówki.
- Tabela odpowiedzi sukces400/401/403/404/409/422; boolean `false` nie staje się true. CSRF brak/zły/poprawny; podmiana ID klubu/edycji/osoby; role własny admin/obcy admin/członek/anonimowy.
- Cache test: prime publiczny wynik → zapis przez inną ścieżkę → ponowny GET bez clearApiCache →nowe wartości; oddzielnie po zwykłym turnieju, PFS, korekcie, zmianie konfiguracji i dostępności. Potwierdzić wspólną wersję CLI/HTTP, niezależność APP_DEBUG, cold cache i endpoint Redis hits.
- Pożądane GP/KMP headers mają s-maxage0/must-revalidate i brakSWR, istniejące publiczne endpointy pozostają bez zmian. 304 przed zmianą/200 po niej; admin i błędy private,no-store. Sprawdzić, że proxy przestrzegające nagłówków nie może serwować dziennego starego wyniku.
- Redis failure przed/po commit, jawne persisted/cachePublicationPending, recovery istniejącą komendą bez kolejnych rekordów. Nie czyścić globalnie cache w celu udowodnienia invalidacji.
- Snapshot consistency podczas równoległego importu: nie mieszać starej listy partii z nową konfiguracją; nie zapisywać starej projekcji pod nową dataset version.

## 4. Przeglądarka i użyteczność

Dedykowana instancja HTTP: oddzielny DB i Redis namespace, konto testowe i fixture sources; Playwright/Chrome. Nie kierować importującego browser testu na standardową bazę z oczekującą Halachą.

- Desktop1365×900 i mobile390×844: nawigacja, wybór sezonu/edycji, wartości w tabeli (GP bez kolumny wyjaśnienia wyniku), link do zawodnika i turnieju, brak poziomego scroll całego body, wszystkie składniki dostępne.
- Wybór plików `_GP3_`, `_GP12_`, `_GP_`, `_GP3`, `_gp3_`, brakGP; obie kolejności HH/final; ręczne override; zmiana plików; cancel; podgląd bez zapisów; potwierdzenie z właściwym pendingIsGp. Zmiana checkboxa po gotowym preview lub w trakcie zapytania unieważnia je i blokuje confirm do nowego podglądu. Szybkie zmiany checkboxa i odwrócona kolejność odpowiedzi nie mogą przywrócić starego stanu; każdy confirm jest zgodny z ostatnim wyświetlonym podglądem.
- Admin konfiguracja3 okresów, teamSizes, minimum i dostępność, przeładowanie strony potwierdza zapis; konflikt revision nie gubi wpisanych wartości; błędne pola mają zrozumiałe komunikaty.
- Publiczny widok pokazuje aktualne GP/KMP przy ponownym wejściu po zapisie i przy uprzednio otwartej stronie. Loading/empty/error/incomplete i unresolved mają różne stany; klawiatura, etykiety, focus i aria-live.
- 20 pomiarów użytkowego czasu przy100 osobach/9GP; co najmniej19 <=2s. Raport osobno cold/warm i urządzenie/warunki; nie zastępować browser pomiaru czasem samego zapytania SQL.

## 5. Pełna regresja i odbiór

Po testach celowanych uruchomić całą suite PHPUnit z PostgreSQL *_test i Redis14. Dotyczy wszystkich starych parserów klubowych, PFS, tożsamości, faz MP, rankingów, cache, security, profili oraz list turniejów. Nowa zależność Composer wymaga dodatkowo walidacji lockfile i platform requirements w kontenerze.

Każdy błąd/pominięcie/notice zapisany osobno. Aktualne trzy błędy kalibracji i dwa notices są baseline, a nie zgodą na oznaczenie pełnego odbioru na zielono. Nie naprawiać ich przez osłabianie asercji. Jeśli poprawki okażą się konieczne i niezależne od GP, wydzielić je jako jawnie opisaną pracę regresyjną.

Raport odbiorowy: commit/runtime, schemat/migracje, hashe źródeł i oracle, komendy+exitcodes, liczby testów/asercji/pominięć, GP comparison23/23 iGP3 18/18, listę wyjaśnionych różnic Excela, źródła rankingu KMP, wszystkie źródła pokrycia PFS, wyniki HTTP/CLI, browser i wydajności. Brak realnego historycznego pokrycia PFS -> nie twierdzić, że cały historyczny KMP2026 został odtworzony.
