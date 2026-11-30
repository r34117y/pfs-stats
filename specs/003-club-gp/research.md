# Research: Klubowe GP i kwalifikacje KMP

Data: 2026-11-30. Podstawa: [spec.md](spec.md), konstytucja projektu, kod i rzeczywiste źródła. Badanie domeny i integracji wykonano równolegle zgodnie z fazą 0 umiejętności planowania. Decyzje poniżej zamykają niewiadome techniczne; nie rozszerzają regulaminu sportowego.

## R1. Model GP bez zmiany znaczenia historycznego Series

- **Decision**: Osobne `club_gp_season` i nullable `tournament.gp_season_id`; obecność FK oznacza GP. Nie przechowywać drugiego, potencjalnie sprzecznego booleanu. Sezon unikalny po klubie i roku początku. Wyniki punktowe i miejsca to projekcje istniejących wyników/partii, liczone na odczyt i cache'owane.
- **Rationale**: `src/Entity/Series.php` opisuje ogólny historyczny cykl, a import klubowy obecnie ustawia `series_id=null`. Sezon GP ma własne granice dat i reguły. Projekcje eliminują dodatkowe aktualizacje sum po każdej korekcie.
- **Alternatives considered**: Ponowne użycie `series_id` zmienia znaczenie istniejących danych; zapis wszystkich sum GP/KMP zwiększa ryzyko nieaktualności i koszt napraw.

## R2. Wspólna ścieżka importu i współbieżność

- **Decision**: `ClubTournamentResultsImportService::import(..., bool $isGp=false)` ustala sezon i zapisuje oznaczenie w tej samej transakcji co wyniki, osoby, ranking oraz audyt 9002. Wprowadzić transakcyjną blokadę doradczą na klub, ponowny test duplikatu pod blokadą i kontrolę limitu 9 GP. Sezony tworzyć bezpiecznym upsert pod unikalnością. Fetch źródła rankingowego pozostaje poza blokadą.
- **Rationale**: Ten serwis jest używany przez processor HTTP i `app:clubs:tournaments:import`. Istniejący test duplikatu odbywa się przed transakcją; dwa równoległe importy mogą ominąć sprawdzenie. Mechanizm blokady ma już precedens w imporcie PFS.
- **Alternatives considered**: Oddzielny importer GP dubluje walidację i transakcję; samo sprawdzanie liczby zawodów przed transakcją nie chroni limitu.

## R3. Rzeczywiście rozegrane partie i niezależny oracle

- **Decision**: GP W/L/D, średnie MP i minimum partii KMP liczyć z wierszy perspektywy zawodnika `tournament_game.player1_id`, tylko z rzeczywistym przeciwnikiem i poprawną rozegraną partią. Wykluczać pauzy, nieobecności i walkowery identyfikowane zgodnie z obecnymi regułami źródła. Wierszy lustrzanych nie sumować podwójnie dla tej samej osoby. Statystyki obejmują także GP odrzucone z sumy siedmiu najlepszych.
- **Rationale**: `ClubTournamentStandingsBuilder` wlicza punktowane pauzy do niektórych pól `tournament_result`; te pola nie odpowiadają wymaganym rozegranym partiom. Niezależne zliczenie surowych HH GP1/GP2/GP3 daje 31/27/42 logiczne partie i łącznie 200 perspektyw zawodników. Wszystkie W/L/D i średnie MP 23 osób są zgodne z `2627`.
- **Alternatives considered**: Sumowanie `tournament_result.games/gdraw/points` błędnie wlicza pauzy; odtwarzanie nieznanej rundy pauzy fałszuje historię.

Oracle punktów GP3: miejsca 1–10 dają 16,12,9,7,6,5,4,3,2,1. Suma wszystkich GP3 wynosi 65. Wszystkie sumy sezonu to B+C+D zakładki `2627`. Wariant imienia `Bartek Bartczak` należy do istniejącego Bartosza Bartczaka. Halacha ma w nagłówkach numer 565; kanoniczny katalog wyznacza 566.

Poprawiona kolejność po GP3: Spylczyn 34, Błażejewski 28, Grzelec 27, Bartczak 23, Ochocki 18, Lewicka 14, Chakrar 10, Hassa 9, Okoniewska 8, Wietecki 7, Priadka 4, Woźniak 4, Skommer 3, Brońska 3, Jankowska 2, Koprowska 1, Kania 0, Maciejczak 0, Urbańska 0, Strzyżewski 0, Goliński 0, Jurek 0, Kuczyński 0. Ostatnią trójkę rozstrzyga MP: 254,25 > 247,75 > 210. To oczekiwanie należy zapisać jako ręcznie zweryfikowany fixture, nie generować przyszłym kalkulatorem produkcyjnym.

## R4. Grupowe remisy

- **Decision**: Dzielić grupy kolejno po sumie GP, dokładnym W/(W+L+D), bilansie wzajemnym w grupie nadal remisującej, liczbie zwycięstw turniejowych i dokładnej średniej MP. Nie stosować parowego komparatora bilansu bezpośredniego, który może dać nieprzechodni porządek. Dalsze kryteria dotyczą pozostałych podgrup bez ponownego zaczynania od pierwszego. Gdy całe kryterium nie daje wspólnej podstawy (brak statystyk), nie ogłaszać rozstrzygnięcia na jego podstawie.
- **Rationale**: W cyklu trzech wzajemnych zwycięstw pairwise sorting nie definiuje spójnego rankingu. Specyfikacja wymaga grupowego bilansu i wspólnych miejsc przy braku rozstrzygnięcia.
- **Alternatives considered**: Kolejność nazwisk może stabilizować prezentację, ale nie sportowe miejsca. Dodatkowy przywilej top3 GP przy KMP został odrzucony w sesji wyjaśnień.

## R5. Surowy ranking klubowy

- **Decision**: Czytnik wybiera ostatnie opublikowane notowanie `f` klubu według `(tournament.dt,tournament.id)` nie późniejsze niż koniec okresu GP. Pobiera surowe wartości z `ranking`, a przy braku tabelarycznego snapshotu z audytu `text_resource` typu 9006. Nie używa indywidualnego cofania do starszego notowania dla brakującej osoby. Pełny snapshot wygrywa z 9006 tego samego turnieju.
- **Rationale**: `RankingSnapshotServicePostgres` odfiltrowuje w Blubrach osoby z mniej niż 10 obliczonymi partiami i zmienia miejsca. KMP potrzebuje opublikowanej wartości, także gdy źródło nie dostarcza liczby partii. Brak wiersza zawodnika daje `missing_club_ranking`.
- **Alternatives considered**: Bezpośrednie użycie publicznego widoku rankingu zaniża pokrycie; zastępowanie brakującego rankingu wartością 100 nie ma autoryzacji w specyfikacji.

## R6. Dokładny składnik PFS

- **Decision**: Źródłem są oficjalne sumy skalpów z audytowanego payloadu importu PFS 9001 i odpowiadające im liczby partii rankingowych, z jawnym mapowaniem tożsamości zawodników. Rozdzielone fazy MP muszą korzystać ze zweryfikowanych, rozłącznych źródeł faz. Historyczne braki uzupełnia czytnik zweryfikowanych lokalnych źródeł oficjalnych i zapisuje dowód; nie nadpisuje wyników. Wybrać datę turnieju `tournament.dt` w obu włącznie liczonych granicach, zgodnie z obecną datą kanoniczną wydarzenia, bez zmiany dat przy tej funkcji.
- **Rationale**: `TournamentRoundImportService` i `PfsChampionshipPhaseSplitService` zapisują `trank` zaokrąglony do 3 miejsc. `PfsTournamentSourceValidator` dopuszcza różnicę między sumą zaokrąglonych skalpów HH a oficjalnym agregatem. Ani trank×games, ani suma skalpów HH nie gwarantują kanonicznej wartości. Audit payload zawiera oficjalne skalpy. Przykłady z `KMP 2026`: 22505/146 oraz 17657/115.
- **Alternatives considered**: Ranking bieżący PFS, średnia nieważona i odtwarzanie oficjalnych agregatów z zaokrąglonych trank są niezgodne z wybraną metodą.

## R7. Potwierdzenie kompletności i brak startów

- **Decision**: Adapter pokrycia wykorzystuje oficjalny katalog turniejów i istniejące mechanizmy `PfsImportVerification/*`, manifesty oraz archiwum źródeł. Generator KmpPfsManifestBuilder i komenda build-pfs-manifest tworzą plik z oficjalnych kalendarzy zachowanych z hashami; tryb offline odtwarza go z tych samych źródeł. Weryfikator ponownie parsuje kalendarze i porównuje pełne zbiory, więc nie ufa samemu expectedEvents z pliku. Generator nie pisze certyfikatu DB. Normalizowany dowód pokrycia zawiera zakres dat, datę weryfikacji, oczekiwane wydarzenia/fazy, mapowanie DB, hashe źródeł, podstawę jawnych wyłączeń i zgodność zaimportowanej historii. Pokrycie weryfikuje się względem aktualnego zestawu danych przy odczycie; dowód może być cache'owany w obrębie dataset version. Brak dowodu lub brak agregatu daje status niekompletności. Wartość 100 wolno nadać wyłącznie po potwierdzeniu kompletności całego okresu i braku partii osoby.
- **Rationale**: `COUNT(*)=0` nie rozróżnia braku startów i brakujących importów. Stary baseline fingerprint manifestu nie jest sam w sobie dowodem pokrycia dowolnego nowego przedziału. Bieżąca kwalifikacja z przyszłą końcową datą może być prowizoryczna, ale nie kompletna do przyszłej daty.
- **Alternatives considered**: Bezwarunkowe 100 ukrywa braki. Pobieranie z sieci w publicznym GET uzależnia widok od dostępności PFS i utrudnia powtarzalne testy. Nie budujemy nowego globalnego importera PFS.

## R8. Precyzja obliczeń

- **Decision**: Dodać zależność Composer `brick/math` z wersją zgodną z runtime, przypiętą w lockfile w implementacji. W usługach domenowych korzystać z liczb wymiernych; wejściowe dokładne decimal strings, skalpy i mianowniki, nigdy binarne float jako kanoniczny oracle. SQL JSONB wydobywać pola numeryczne jako tekst. Zaokrąglać wyłącznie wartości prezentowane do dwóch miejsc metodą half-up; przesyłać także dokładne liczniki/mianowniki.
- **Rationale**: Bez `bcmath`/`gmp` w kontenerze nadal potrzebne są powtarzalne porównania sum przed zaokrągleniem. Biblioteka zapewnia niemutowalne liczby wymierne i wariant czystego PHP. Źródło pierwotne: [dokumentacja Brick Math](https://github.com/brick/math), sprawdzona 2026-11-30.
- **Alternatives considered**: Epsilon float może zamienić różne wyniki w remis; własna arytmetyka wielkich liczb powiększa powierzchnię błędów. SQL NUMERIC nadaje się do odczytów, lecz sam nie zapewnia wspólnego czystego kalkulatora GP/KMP w PHP.

## R9. Cache i bezpieczeństwo

- **Decision**: Nowe publiczne projekcje używają `DatasetCache` i kluczy zawierających klub/sezon/edycję/rewizję/formę kontraktu. Wszystkie dane zmieniające odczyty publikują nową dataset version po commicie. Nowe publiczne GET mają `public,max-age=0,s-maxage=0,must-revalidate`, bez `stale-while-revalidate`; Redis nadal obsługuje koszt obliczeń. Admin GET/POST/PATCH i istniejące import/preview zawsze `private,no-store`. Zapisy KMP wymagają admina klubu, ochrony CSRF i oczekiwanej revision. Konfiguracja oraz dostępność są audytowane; publicznie brak autora, danych logowania i prywatnych komentarzy.
- **Rationale**: Globalny subscriber daje s-maxage=86400/SWR=3600. Sam bump Redis nie usuwa starej odpowiedzi CDN. `ApiEndpointTestCase::requestJsonGet` czyści cache, więc test świeżości musi omijać ten helper.
- **Alternatives considered**: Globalne wyłączenie cache psuje inne endpointy. Autoryzacja wyłącznie po organizationId z żądania pozwala ominąć własność edycji. Obecny filtr no-store `/api/user/profile/` nie obejmuje całego admin API i wymaga wąskiego rozszerzenia.

## R10. Edycje kwalifikacji i obsadzanie

- **Decision**: Trwałe są konfiguracja edycji, dostępność i audyt; kandydaci, punktacja, drużyny i rezerwa są projekcjami. Zakresy trzech okresów są niezależne. Konfiguracja wielkości drużyn to uporządkowana lista dodatnich pojemności. Zmiany wymagają revision i atomowej aktualizacji. Remis KMP na granicy pojemności pozostawia sporne miejsca; prezentować candidate group i affected slots, bez arbitralnego przesuwania kogokolwiek między drużynami.
- **Rationale**: Takie zachowanie wynika z pięciu zaakceptowanych odpowiedzi i FR-021. Nie istnieje autoryzowany dodatkowy sportowy tie-break KMP.
- **Alternatives considered**: Utrwalone składy wymagałyby cyklu zatwierdzania poza zakresem. Nadpisywanie rankingów ręcznie zostało odrzucone odpowiedzią A.

## R11. Testowanie i wdrożenie

- **Decision**: Wszystkie FR i SC mapować na testy domenowe, PostgreSQL, endpointowe, CLI, cache, bezpieczeństwa i przeglądarkowe. GP1/GP2 oznaczać idempotentnym narzędziem z dry-run i kontrolą rzeczywistych źródeł; opcja selection umożliwia wskazanie już wgranych zawodów innych sezonów, z osobnym audytem9010 i bez naruszenia importu 9002. Halachę importować dopiero w implementacji do odtwarzalnych kopii, osobno HTTP i CLI. Browser suite wymaga dedykowanej instancji z osobnym DB i przestrzenią Redis. PHPUnit 13 uruchamiać w kontenerze PHP 8.5, nie na hoście PHP 8.4.
- **Rationale**: Integracyjny harness wykonuje TRUNCATE; wymaga oddzielnej bazy *_test. Komenda plan nie implementuje jeszcze funkcji. Wyniki aktualnej weryfikacji są w [baseline-validation.md](baseline-validation.md); plan przyszłych testów w [test-plan.md](test-plan.md).
- **Alternatives considered**: Test importujący Halachę do zwykłej bazy zużywa zamierzony stan odbiorowy. Samo sprawdzenie punktów trzech liderów nie wykrywa pauz, aliasów, remisów i błędów cache.

## R12. Uściślenia po analizie I1/U1/A1

- **Decision**: Lista selection rozszerza wyłącznie kontrolowane oznaczenie istniejących turniejów; nie jest masowym reimportem. Manifest PFS ma jawnego producenta i niezależny test kompletności katalogu. Zmiana checkboxa unieważnia preview oraz jego lokalną rewizję, a confirm wraca dopiero po świeżej odpowiedzi.
- **Rationale**: Zamyka to brak ścieżki danych dla poprzedniego sezonu, brak sposobu przygotowania rzeczywistego manifestu oraz rozbieżność widocznego checkboxa i pendingIsGp.
- **Alternatives considered**: Odrzucono reimport istniejących zawodów, ręczne wytwarzanie kompletnego manifestu jako jedyną ścieżkę oraz ciche nadpisywanie pendingIsGp bez nowego podglądu.
