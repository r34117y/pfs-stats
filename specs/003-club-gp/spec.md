# Feature Specification: Klubowe Grand Prix

**Feature Branch**: `main` (bieżąca gałąź; brak hooka tworzącego gałąź)

**Created**: 2026-11-30

**Status**: Draft

**Input**: User description: „Osobny widok klubowego GP oraz automatyczna aktualizacja klasyfikacji po dodaniu turnieju GP. Checkbox podczas wgrywania turnieju, domyślnie zaznaczony dla fragmentu `_GP\d+_` w nazwie pliku; dodatkowa opcja konsolowa domyślnie false. Zasady i historia w `gp blubry.xlsx`. Weryfikacja na niewgranym turnieju `24112026_Blubry566_GP3_Halacha`”.

## Clarifications

### Session 2026-11-30
- Q: Czy widok klubowego GP ma również pokazywać punktację kwalifikacyjną do KMP? → A: C — klasyfikacja GP, punktacja KMP i wyłanianie proponowanych składów drużyn.
- Q: Z jakiego okresu mają pochodzić wyniki GP i PFS używane do kwalifikacji do KMP? → A: C — administrator ustala osobno zakres dat GP i PFS dla danej edycji KMP; z wybranego okresu GP liczymy siedem najlepszych wyników.
- Q: Jak system ma obsadzać proponowane drużyny spośród zawodników uprawnionych do udziału w KMP? → A: A — kolejno według malejącej punktacji KMP; administrator ustala liczbę drużyn i osób w każdej.
- Q: Jakie warunki musi spełnić zawodnik, żeby znaleźć się w proponowanym składzie KMP? → A: C — administrator ustala minimum partii klubowych i okres ich zliczania oraz może wykluczyć niedostępnych zawodników.
- Q: Czy rankingi klubowy i PFS do punktacji KMP mają być obliczane automatycznie, czy wpisywane przez administratora? → A: A — automatycznie: ostatnie notowanie klubowe nie późniejsze niż koniec okresu GP oraz średnia skalpów PFS ważona liczbą partii w wybranym okresie; bez partii PFS wartość 100.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Przeglądanie klasyfikacji GP klubu (Priority: P1)

Jako zawodnik lub opiekun klubu chcę otworzyć osobny widok GP, zobaczyć klasyfikację wybranego sezonu i składniki wyniku każdego zawodnika, aby śledzić rywalizację stanowiącą podstawę kwalifikacji do reprezentacji klubu.

**Why this priority**: Przejrzysta, weryfikowalna klasyfikacja jest główną wartością funkcji.

**Independent Test**: Udostępnić sezon 2026/27 z GP1 i GP2 i porównać wszystkie punkty turniejowe oraz sumy z kolumnami B, C i sumą tych kolumn w arkuszu `2627`.

**Acceptance Scenarios**:

1. **Given** klub Blubry ma wyniki GP1 i GP2 sezonu 2026/27, **When** użytkownik otwiera GP z nawigacji klubu, **Then** widzi sezon, rozegrane turnieje z datami, zawodników, punkty za każdy turniej, sumę zaliczanych punktów i miejsca.
2. **Given** zawodnik rozegrał dziewięć turniejów, **When** ogląda swój wynik, **Then** widzi siedem zaliczonych wyników i dwa odrzucone, a suma odpowiada siedmiu najlepszym wynikom.
3. **Given** zawodnicy mają równą sumę punktów, **When** użytkownik porównuje miejsca, **Then** widzi miejsca wyliczone według kryteriów remisowych, w tym wspólne miejsca przy nierozstrzygniętym remisie; tabela nie dodaje kolumny wyjaśnienia.
4. **Given** wybrany klub lub sezon nie ma turniejów GP, **When** użytkownik otwiera widok, **Then** widzi komunikat o braku wyników zamiast klasyfikacji innego klubu lub sezonu.
5. **Given** dostępne są co najmniej dwa sezony, **When** użytkownik zmienia sezon, **Then** wyniki nie mieszają się między sezonami; domyślnie otwierany jest najnowszy sezon zawierający GP.

6. **Given** kwalifikacja obejmuje dwa sezony, a istniejące turnieje z poprzedniego sezonu nie są jeszcze oznaczone jako GP, **When** operator wskazuje zweryfikowaną listę tych turniejów i zatwierdza podgląd zmian, **Then** otrzymują oznaczenie właściwego sezonu bez nowych wyników lub partii, a klasyfikacje i zależne kwalifikacje uwzględniają je po ponownym otwarciu. Niezgodna pozycja blokuje całą listę, ponowienie tej samej listy niczego nie zmienia.

---

### User Story 2 - Wgrywanie GP przez interfejs (Priority: P1)

Jako administrator klubu chcę oznaczyć wgrywany turniej jako GP i po zatwierdzeniu otrzymać aktualną klasyfikację bez ręcznego przepisywania wyników do arkusza.

**Why this priority**: To podstawowy sposób utrzymywania klasyfikacji przez opiekuna klubu.

**Independent Test**: Na kopii danych z GP1 i GP2 wgrać oba pliki Halachy przez istniejący formularz i porównać wynik GP3 oraz sumy sezonu z arkuszem `2627`.

**Acceptance Scenarios**:

1. **Given** administrator wybiera pliki `24112026_Blubry566_GP3_HalachaHH.txt` i `24112026_Blubry566_GP3_Halacha.txt`, **When** formularz odczytuje wybór, **Then** checkbox „Turniej GP” jest zaznaczony, a podgląd przed zatwierdzeniem pokazuje to oznaczenie i sezon 2026/27.
2. **Given** checkbox został zaznaczony automatycznie, **When** administrator go odznacza i zatwierdza import, **Then** turniej zostaje dodany jako zwykły turniej i nie zmienia GP.
3. **Given** nazwa pliku nie zawiera fragmentu `_GP\d+_`, **When** administrator wybiera pliki, **Then** checkbox jest niezaznaczony, ale można zaznaczyć go ręcznie.
4. **Given** administrator zatwierdza poprawny import oznaczony jako GP, **When** ponownie otwiera klasyfikację, także otwartą wcześniej przed importem, **Then** widzi nowy turniej i przeliczone wyniki bez dodatkowego polecenia ani ręcznego odświeżania danych przez operatora.
5. **Given** podgląd jest wyświetlony, **When** administrator anuluje import, **Then** turniej i klasyfikacja nie zmieniają się.
6. **Given** użytkownik zmienia wybrane pliki na pliki innego turnieju, **When** formularz ocenia nowy wybór, **Then** domyślne zaznaczenie jest wyznaczane ponownie; ręczna decyzja obowiązuje do kolejnej zmiany plików i nie jest nadpisywana podczas podglądu lub zatwierdzania.

7. **Given** podgląd jest wyświetlony lub jego przygotowanie trwa, **When** administrator zmienia checkbox GP, **Then** poprzedni podgląd traci ważność i import jest zablokowany do wyświetlenia nowego podglądu; spóźnione odpowiedzi dla poprzedniego wyboru są pomijane.

---

### User Story 3 - Import GP poleceniem konsolowym (Priority: P2)

Jako operator chcę jawnie wskazać GP w istniejącym poleceniu importu turnieju klubowego, aby uzyskać taką samą klasyfikację jak po imporcie przez formularz.

**Why this priority**: Umożliwia obsługę dotychczasowego sposobu importu i powtarzalne porównanie obu ścieżek.

**Independent Test**: Na dwóch jednakowych kopiach danych wgrać Halachę przez formularz z zaznaczonym GP oraz poleceniem z opcją GP i porównać wszystkie wyniki klasyfikacji.

**Acceptance Scenarios**:

1. **Given** plik ma `_GP3_` w nazwie, **When** operator importuje go bez nowej opcji GP, **Then** turniej nie jest zaliczany do GP; domyślna wartość opcji to false niezależnie od nazwy pliku.
2. **Given** ten sam stan początkowy, **When** operator jawnie włącza opcję GP, **Then** import aktualizuje właściwy sezon i daje takie same punkty, statystyki i miejsca jak formularz z zaznaczonym checkboxem.
3. **Given** turniej został już zaimportowany, **When** operator ponawia import, **Then** otrzymuje dotychczasowy komunikat o duplikacie i żadne punkty ani statystyki GP nie są naliczane ponownie.

---

**Dodatkowy scenariusz P1 — Kwalifikacja KMP i proponowane drużyny**

Jako administrator klubu chcę skonfigurować edycję kwalifikacji KMP, otrzymać automatycznie obliczoną punktację i proponowane drużyny oraz oznaczać niedostępnych zawodników, aby przygotować składy według jawnych warunków. Jako zawodnik chcę widzieć składniki mojego wyniku i przyczynę zakwalifikowania lub wyłączenia.

**Why this priority**: Użytkownik wskazał kwalifikację i proponowane składy jako część oczekiwanego wdrożenia.

**Independent Test**: Przygotować edycję z okresami GP, PFS i zliczania partii klubowych, dwoma drużynami po pięć miejsc oraz niezależnie wyliczoną punktacją kandydatów. Porównać składniki, kolejność, uprawnienia i składy przed i po oznaczeniu zawodnika jako niedostępnego.

**Acceptance Scenarios**:

1. **Given** administrator ustawia osobne zakresy dat GP i PFS, **When** otwiera kwalifikację, **Then** widzi sumę siedmiu najlepszych wyników GP z okresu kwalifikacji, właściwy ranking klubowy, ranking PFS z wybranego okresu, sumę KMP i użyte okresy. Wyniki dokładnie z dat granicznych są uwzględnione.
2. **Given** okres GP obejmuje dwa sezony, **When** obliczana jest kwalifikacja, **Then** siedem najlepszych wyników wybieranych jest łącznie z tego okresu, a klasyfikacje sezonowe GP pozostają niezależne.
3. **Given** zawodnik ma w okresie PFS dwa turnieje z różną liczbą partii, **When** obliczany jest składnik PFS, **Then** średnia jest ważona liczbą partii. Zawodnik bez partii PFS w tym okresie otrzymuje wartość 100.
4. **Given** istnieją notowania klubowe przed końcem okresu GP i po nim, **When** obliczana jest punktacja, **Then** wybierane jest ostatnie notowanie nie późniejsze niż koniec tego okresu i wyświetlana jest jego data.
5. **Given** minimum wynosi 24 partie w wybranym okresie, **When** zawodnicy mają odpowiednio 23, 24 i 25 rzeczywiście rozegranych partii klubowych, **Then** pierwszy nie spełnia minimum, a pozostali je spełniają. Partie spoza GP liczą się, pauzy i nieobecności nie liczą się.
6. **Given** co najmniej jedenastu uprawnionych zawodników z różnymi sumami KMP i dwie drużyny po pięć miejsc, **When** system tworzy propozycje, **Then** pierwszych pięciu zajmuje pierwszą drużynę, kolejnych pięciu drugą, a pozostali listę rezerwową; pierwsza trójka GP nie ma osobnego przywileju.
7. **Given** zawodnik z pierwszej drużyny zostaje oznaczony jako niedostępny, **When** administrator zapisuje zmianę, **Then** propozycje i rezerwa są przeliczane, a zawodnik pozostaje widoczny w zestawieniu punktacji z powodem wyłączenia.
8. **Given** administrator zmienia okresy, minimum partii lub liczbę miejsc, **When** zapisuje poprawne ustawienia, **Then** kwalifikacja i propozycje odpowiadają nowym ustawieniom. Niepoprawne zakresy lub liczby są odrzucane z komunikatem i zachowaniem poprzedniej konfiguracji.
9. **Given** brakuje rankingu klubowego lub danych potrzebnych do średniej PFS, **When** użytkownik otwiera kwalifikację, **Then** widzi niekompletność i jej przyczynę; brak danych nie jest przedstawiany jako zerowy wynik ani brak startów PFS, a zależne propozycje nie są przedstawiane jako kompletne.
10. **Given** zawodnicy mają identyczną punktację KMP na granicy drużyn lub ostatniego dostępnego miejsca, **When** system prezentuje propozycje, **Then** wskazuje grupę remisującą i nie przypisuje spornych miejsc arbitralnie według nazwiska lub identyfikatora.
11. **Given** użytkownik nie jest administratorem danego klubu, **When** próbuje zmienić jego konfigurację kwalifikacji lub dostępność zawodnika, **Then** zmiana jest odrzucona, a użytkownik nadal może przeglądać opublikowane wyniki na dotychczasowych zasadach dostępu.

12. **Given** oficjalny katalog zawiera turniej w wybranym okresie PFS, **When** operator przygotowuje wykaz źródeł, a następnie usuwa z niego ten turniej i uruchamia sprawdzenie, **Then** system wykrywa pominięcie względem katalogu i nie potwierdza kompletności ani braku startów. Niedostępne lub sprzeczne źródło daje jawny raport braków.

### Edge Cases

- Dopasowanie nazwy wymaga dokładnego fragmentu `_GP` + co najmniej jedna cyfra + `_`: `_GP3_` i `_GP12_` pasują; `_GP_`, `_GP3`, `_gp3_` i samo `GP3` nie pasują. Jest to sugestia checkboxa, a nie samodzielny dowód przynależności do GP.
- Rozpoznanie działa przy wyborze obu plików niezależnie od kolejności: wystarcza dopasowanie nazwy jednego z plików turnieju. Nazwa katalogu nadal służy do ustalenia kanonicznej tożsamości turnieju według obecnych zasad importu.
- Pliki Halachy mają w nagłówku numer Blubry565, a katalog Blubry566. Obowiązująca identyfikacja według katalogu musi pozostać zachowana.
- Mniej niż siedem startów oznacza sumę wszystkich uzyskanych wyników. Nieobecność i miejsce poza punktowaną dziesiątką dają zero punktów GP, lecz muszą być rozróżnialne w widoku.
- Nowy zawodnik i zawodnik bez punktów GP nadal występują w klasyfikacji, jeśli uczestniczyli w turnieju GP. Warianty imion, np. Bartek/Bartosz Bartczak, korzystają z dotychczasowych zasad rozpoznawania osób; niejednoznaczność nie może tworzyć arbitralnego przypisania.
- Partie rozegrane w turniejach, których punkty odrzucono z sumy najlepszych siedmiu, nadal liczą się do kryteriów remisowych całego cyklu.
- Remis w partii, pauza punktowana, nieobecność i brak znanej rundy pauzy wymagają osobnego pokrycia weryfikacyjnego. Nie wolno zamieniać ich w fikcyjne zwycięstwa ani partie bezpośrednie.
- Przy braku partii rozegranych z przeciwnikiem odsetek zwycięstw i średnia punktów z takich partii są niedostępne, a nie skutkiem dzielenia przez zero. Brak partii bezpośrednich nie rozstrzyga remisu.
- Import starszego GP przelicza właściwy sezon niezależnie od kolejności wgrywania; sezon przechodzący przez styczeń nie jest dzielony na dwa lata kalendarzowe.
- Niepoprawne pliki, brak uprawnień, błąd obliczeń lub przerwany import nie mogą opublikować częściowo zaktualizowanej klasyfikacji. Awaria publikacji po zapisaniu musi wyraźnie informować o zapisie i sposobie odzyskania aktualnego widoku bez ponownego importu.

## Requirements *(mandatory)*

### Functional Requirements
- **FR-001**: System MUSI udostępniać osobny widok klubowego GP z nawigacji klubu, dostępny dla odbiorców jego wyników, czytelny na komputerze i telefonie. Widok MUSI zawierać wybór sezonu, odnośniki do turniejów i zawodników, punkty za turnieje, sumę siedmiu najlepszych wyników, miejsca. Zgodnie z końcową decyzją użytkownika tabela nie zawiera osobnej kolumny wyjaśnienia wyniku.
- **FR-002**: GP MUSI być oddzielną klasyfikacją przypisaną do klubu i sezonu. Oznaczenie turnieju jako GP nie zastępuje dotychczasowego przetwarzania wyników, statystyk i głównego rankingu klubu.
- **FR-003**: Formularz importu MUSI zawierać edytowalny checkbox „Turniej GP”. Po wyborze plików MUSI domyślnie go zaznaczyć, jeżeli nazwa przynajmniej jednego pliku zawiera fragment `_GP\d+_`; w przeciwnym razie pozostawić niezaznaczony. Ostateczny wybór użytkownika MUSI być zachowany w podglądzie i imporcie. Każda zmiana checkboxa po wyświetleniu podglądu lub podczas jego przygotowywania MUSI unieważnić poprzedni podgląd i zablokować zatwierdzenie do czasu wyświetlenia nowego podglądu zgodnego z aktualnym wyborem; spóźniona odpowiedź nie może przywrócić nieaktualnego podglądu.
- **FR-004**: Istniejące polecenie importu turnieju klubowego MUSI otrzymać jawną opcję logiczną GP, domyślnie false. Nazwa pliku nie może włączać tej opcji automatycznie.
- **FR-005**: System MUSI zachować oznaczenie GP przy turnieju i pokazać je w podglądzie, potwierdzeniu importu oraz szczegółach turnieju. Użytkownicy bez dotychczasowych uprawnień administratora danego klubu nie mogą importować jego GP.
- **FR-006**: Udany import GP obiema ścieżkami MUSI automatycznie uwzględnić turniej w klasyfikacji właściwego sezonu. Zwykły turniej MUSI pozostawić GP bez zmian. Kolejność importowania nie może zmieniać wyniku dla tego samego zestawu zawodów.
- **FR-007**: Punkty GP za miejsca 1–10 w zatwierdzonej końcowej klasyfikacji turnieju MUSZĄ wynosić odpowiednio **16, 12, 9, 7, 6, 5, 4, 3, 2, 1**. Kolejne miejsca i nieobecności dają 0. System nie wyznacza nowej kolejności turniejowej na podstawie samych zwycięstw.
- **FR-008**: Suma sezonowa MUSI obejmować maksymalnie siedem najwyższych wyników punktowych zawodnika w dziewięciu turniejach cyklu. Widok MUSI wskazywać wyniki zaliczone i odrzucone oraz odróżniać turniej jeszcze nierozegrany od zerowego dorobku w rozegranym turnieju.
- **FR-009**: Klasyfikacja MUSI być malejąca według sumy GP. Remisy MUSZĄ być rozstrzygane kolejno przez: (1) odsetek wygranych partii w całym cyklu, (2) bilans partii bezpośrednich w cyklu, (3) liczbę wygranych turniejów GP, (4) średnią małych punktów w partiach cyklu. Kryteria dotyczą wszystkich turniejów GP sezonu, nie tylko siedmiu zaliczonych wyników.
- **FR-010**: Odsetek wygranych MUSI wynosić `W / (W + L + D)` zgodnie z kolumną Q arkusza; remis zwiększa mianownik, ale nie licznik. Bilans bezpośredni oznacza zwycięstwa minus porażki w partiach między zawodnikami nadal remisującymi; przy więcej niż dwóch osobach uwzględnia się ich wzajemne partie. Średnia małych punktów obejmuje rzeczywiście rozegrane partie z przeciwnikiem. Pauzy i nieobecności nie są takimi partiami. Nierozstrzygnięty remis daje wspólne miejsce i pomija odpowiednią liczbę kolejnych miejsc (np. 1, 2, 2, 4); kolejność nazwisk nie stanowi sportowego rozstrzygnięcia.
- **FR-011**: Włączenie funkcji MUSI objąć oznaczenie i przeliczenie już obecnych GP1 Dolente z 22.09.2026 i GP2 Flogopit z 20.10.2026 jako podstawy sezonu 2026/27, bez ponownego dodawania turniejów, wyników lub zawodników. Ponowienie tego przygotowania nie może zmieniać poprawnych danych ani mnożyć punktów. Uprawniony operator MUSI również móc oznaczyć wskazane już istniejące turnieje z okresu kwalifikacyjnego jako GP na podstawie zweryfikowanych wyników źródłowych, także w dwóch sezonach, bez ponownego importowania turniejów, osób, wyników lub partii. Przed zapisem dostępny jest podgląd zmian; niezgodna lub niejednoznaczna pozycja blokuje całą operację, a ponowienie poprawnego przypisania jest bez zmian.
- **FR-012**: Wyniki GP MUSZĄ być weryfikowalne względem źródeł. Zasady opisane tekstowo w `gp blubry.xlsx` mają pierwszeństwo przed zapisanymi miejscami i wyjątkowymi formułami sprzecznymi z tym opisem. Każda rozbieżność porównania MUSI być wyjaśniona, zamiast dostosowywania algorytmu do błędnej komórki.
- **FR-013**: Błędy przed ukończeniem zapisu MUSZĄ pozostawić poprzedni spójny stan wyników i GP. Ponowny import istniejącego turnieju MUSI zachować dotychczasową ochronę przed duplikatami. Po udanym zapisie następne otwarcie widoku MUSI pokazywać aktualny wynik; ewentualna awaria publikacji po zapisie wymaga jednoznacznego komunikatu i odzyskania publikacji bez ponownego naliczania GP.
- **FR-014**: Weryfikacja odbiorowa MUSI obejmować prawdziwą parę plików Halachy na odtwarzalnej kopii danych sprzed GP3, obie ścieżki importu, niezaznaczone GP, duplikaty, błędy i kryteria remisowe. Raport MUSI porównywać każdego uczestnika, jego punkty GP3 i sumę sezonu z arkuszem oraz oddzielnie wskazywać rozbieżności miejsc i statystyk źródła.
- **FR-015**: Widok MUSI prezentować dla zawodników punkty GP, ranking klubowy, ranking PFS z wybranego okresu, łączną punktację KMP według wzoru `2 × GP + ranking klubowy + ranking PFS z wybranego okresu` oraz proponowane składy drużyn. Propozycje MUSZĄ być wyraźnie odróżnione od ostatecznego zgłoszenia reprezentacji.
- **FR-016**: Administrator klubu MUSI móc zdefiniować edycję kwalifikacji KMP i osobno ustalić początkową oraz końcową datę okresu GP i okresu PFS. Granice są włączne; data początkowa nie może być późniejsza od końcowej. Składnik GP kwalifikacji MUSI być sumą maksymalnie siedmiu najlepszych wyników GP tego klubu w zadanym okresie, również gdy obejmuje on dwa sezony. Składnik PFS MUSI pochodzić z oddzielnie wybranego okresu PFS. Zmiana zakresu MUSI przeliczyć punktację i propozycje składów danej edycji, zachowując niezależność sezonowej klasyfikacji GP.
- **FR-017**: Administrator MUSI ustalać dodatnią liczbę drużyn i dodatnią liczbę miejsc w każdej drużynie dla edycji KMP. System MUSI obsadzać propozycje kolejno zawodnikami uprawnionymi do udziału, malejąco według łącznej punktacji KMP: najpierw pierwszą drużynę, następnie kolejne. Miejsce w pierwszej trójce GP nie daje osobnej gwarancji miejsca w drużynie. Jedna osoba może zajmować najwyżej jedno miejsce; nadmiarowi uprawnieni tworzą uporządkowaną listę rezerwową, a przy niedoborze kandydatów widoczne są wolne miejsca.
- **FR-018**: Administrator MUSI ustalać dla edycji KMP nieujemne minimum rozegranych partii klubowych oraz osobny, włącznie liczony zakres dat ich zliczania. Do minimum liczą się rzeczywiście rozegrane partie danego klubu, również w turniejach spoza GP; pauzy i nieobecności nie zwiększają licznika. Administrator MUSI móc oznaczyć zawodnika jako niedostępnego dla danej edycji. System MUSI pokazywać liczbę partii, spełnienie minimum oraz powód wyłączenia; niespełnienie minimum lub niedostępność wyklucza z proponowanych drużyn i listy rezerwowej, ale nie usuwa zawodnika z klasyfikacji GP i zestawienia punktacji KMP. Zmiana ustawień lub dostępności MUSI przeliczyć propozycje.
- **FR-019**: Składniki rankingowe KMP MUSZĄ być wyznaczane automatycznie, bez ręcznych nadpisań. Ranking klubowy pochodzi z ostatniego dostępnego notowania klubu nie późniejszego niż koniec okresu GP danej kwalifikacji; widok podaje datę notowania. Ranking PFS to suma skalpów zawodnika podzielona przez liczbę odpowiadających im partii w wybranym okresie PFS, równoważnie średnia wyników rankingowych turniejów ważona liczbą ich partii. Dla potwierdzonego braku partii PFS przyjmowana jest wartość 100. Brak notowania klubowego zawodnika lub niekompletna historia PFS MUSZĄ dawać jawny status niekompletności, a nie wymyśloną wartość rankingową. Operator MUSI otrzymać powtarzalny sposób przygotowania wykazu oczekiwanych zawodów na podstawie oficjalnego kalendarza PFS dla wybranego okresu i sprawdzenia ich wyników. Weryfikacja MUSI wykryć pominięcie zawodów w dostarczonym wykazie, zamiast uznać niepełną listę za potwierdzenie braku startów.
- **FR-020**: Po imporcie lub korekcie danych wpływających na kwalifikację system MUSI automatycznie przeliczyć zależną punktację KMP, liczniki partii i proponowane składy, także gdy zmieniony turniej nie jest GP. Zmiany konfiguracji i dostępności są dozwolone wyłącznie administratorom danego klubu i MUSZĄ zachować informację o autorze oraz czasie zmiany. Widok MUSI wskazywać daty i źródła danych składników; niekompletna historia MUSI być odróżniona od potwierdzonego braku startów.
- **FR-021**: Porównania punktacji KMP MUSZĄ korzystać z wartości przed zaokrągleniem prezentacyjnym. Równa punktacja oznacza wspólne miejsce w zestawieniu KMP; nie stosuje się automatycznie kryteriów remisowych sezonowego GP. Jeżeli grupa remisująca przekracza granicę drużyny lub listy zakwalifikowanych, system MUSI pokazać sporne miejsca i kandydatów jako nierozstrzygniętych. Przy niekompletnych danych nie wolno uznać propozycji za kompletną, gdy brakujący wynik może zmienić obsadzenie miejsc.

### Key Entities *(include if feature involves data)*

- **Edycja kwalifikacji KMP**: Nazwa edycji, klub, osobne zakresy dat GP i PFS, minimum partii klubowych i okres ich zliczania, liczba drużyn oraz miejsc w każdej. Punktacja i proponowane składy są wyznaczane według tych ustawień.
- **Kandydat KMP**: Zawodnik klubu i edycja kwalifikacji; składniki punktacji z datami i źródłami, suma, liczba partii klubowych, spełnienie minimum, dostępność, przyczyna wyłączenia oraz proponowana drużyna, rezerwa lub nierozstrzygnięte miejsce.
- **Sezon GP klubu**: Klub, oznaczenie sezonu (np. 2026/27), granice dat, dziewięć turniejów cyklu i reguła siedmiu najlepszych wyników.
- **Turniej GP**: Istniejący turniej klubowy z trwałym oznaczeniem GP, datą i przynależnością do sezonu; wyniki końcowe stanowią podstawę punktów GP.
- **Wynik zawodnika w GP**: Zawodnik, turniej, miejsce końcowe, punkty GP i informacja o zaliczeniu wyniku do sumy.
- **Pozycja sezonowa**: Zawodnik i sezon, suma GP, miejsce, zwycięstwa/porażki/remisy, odsetek zwycięstw, wyniki bezpośrednie, wygrane turnieje i średnia małych punktów; podstawa wyjaśnienia kolejności.

## Success Criteria *(mandatory)*

### Measurable Outcomes
- **SC-001**: Dla wszystkich 18 uczestników Halachy punkty GP3 zgadzają się w 100% z kolumną D arkusza `2627`, a sumy po GP3 wszystkich 23 uczestników sezonu zgadzają się z kolumną K. Wszelkie różnice miejsc wobec kolumny L są opisane z użytym kryterium.
- **SC-002**: Import przez formularz z zaznaczonym GP i import konsolowy z jawną opcją GP dają identyczne punkty, statystyki i miejsca dla 100% zawodników na jednakowych kopiach danych.
- **SC-003**: We wszystkich scenariuszach zwykłego importu, odznaczenia GP, anulowania podglądu, duplikatu i nieudanego importu dorobek GP nie wzrasta ani nie traci wcześniej zapisanych punktów.
- **SC-004**: Po udanym imporcie użytkownik widzi aktualną klasyfikację przy pierwszym ponownym otwarciu widoku, bez dodatkowej czynności operatora. Widok sezonu z maksymalnie dziewięcioma turniejami i 100 zawodnikami staje się czytelny w ciągu 2 sekund w co najmniej 95% z 20 prób w środowisku odbiorowym.
- **SC-005**: Użytkownik dociera z widoku klubu do GP jednym wyborem w nawigacji i może odczytać punkty, sumę oraz miejsce dowolnego zawodnika zarówno na ekranie telefonu, jak i komputera.
- **SC-006**: Wszystkie cztery poziomy rozstrzygania remisów, nierozstrzygnięty remis, osiem i dziewięć startów oraz przejście między sezonami mają scenariusze weryfikacyjne z niezależnie ustalonym oczekiwanym wynikiem.
- **SC-007**: Dla każdego zawodnika pokazana punktacja KMP odpowiada sumie trzech wyświetlonych składników, a każda osoba w proponowanym składzie ma wskazaną podstawę kwalifikacji.
- **SC-008**: Dla edycji KMP obejmującej GP z dwóch sezonów kwalifikacyjny składnik GP odpowiada siedmiu najlepszym wynikom w wybranym okresie; wyniki poza obiema granicami są wykluczone, a sezonowe klasyfikacje pozostają niezmienione po zmianie ustawień kwalifikacji.
- **SC-009**: W scenariuszach kwalifikacyjnych 100% przypisań do drużyn i rezerwy odpowiada niezależnemu wyliczeniu sum KMP oraz warunkom dostępności i minimum partii; nie występują podwójne przypisania ani automatyczne rozstrzygnięcia remisów na granicy składu.
- **SC-010**: Po zmianie ustawień, dostępności lub imporcie danych mających wpływ na kwalifikację pierwsze ponowne otwarcie widoku pokazuje przeliczone składniki i propozycje albo jawną informację o niekompletności, bez dodatkowego przeliczania przez operatora. Testy obejmują wagi partii PFS, brak startów, brak danych i oba końce każdego okresu.

## Assumptions

- Zakres pierwszego wdrożenia obejmuje konfigurowalne kwalifikacje KMP oraz sezon GP Blubry 2026/27, automatyczna obsługa kolejnych sezonów na tych samych zasadach oraz możliwość wyboru sezonu, gdy dostępny jest więcej niż jeden. Obejmuje selektywne oznaczenie już wgranych turniejów potrzebnych do wybranego okresu kwalifikacji. Nie obejmuje pełnego przeniesienia historycznych zakładek 2019–2026, rekonstrukcji ich zmiennych regulaminów ani ciągłej synchronizacji z plikiem Excel.
- Sezon jest wyznaczany z daty turnieju: od 1 września do 31 sierpnia kolejnego roku; dziewięć turniejów odbywa się zwykle od września do maja. Oznaczenie GP bez numeru w nazwie jest dozwolone; data i jawny wybór GP wystarczają do przypisania. Zmiana formatu cyklu lub więcej niż dziewięć turniejów wymaga odrębnego ustalenia zasad; system zgłasza taki konflikt zamiast arbitralnie pomijać zawody.
- Skala punktów wynika z porównania końcowych miejsc Halachy i kolumny D arkusza oraz powtarza się w pozostałych kolumnach. Arkusz odsyła do pkt. 7 regulaminu, lecz nie zawiera jego pełnego tekstu. Przyjmujemy zatwierdzoną kolejność końcową turnieju bez dzielenia punktów między miejsca.
- Kryterium partii bezpośrednich dla więcej niż dwóch remisujących osób przyjmuje łączny bilans ich wzajemnych partii. Jeżeli bilans nie rozstrzyga podgrupy, kolejne kryteria stosuje się do niej w podanej kolejności. Brak partii bezpośrednich traktowany jest jako brak przewagi.
- Opisane wyżej kryteria remisowe obowiązują również w trakcie sezonu. Arkusz `2627` pozostawia wspólne miejsca m.in. Natalii Woźniak i Agacie Priadce przy 4 punktach oraz Hannie Brońskiej i Jarosławowi Skommerowi przy 3 punktach, mimo różnych odsetków zwycięstw. Oczekiwaniem jest zastosowanie opisanych zasad, a nie skopiowanie tych miejsc.
- Zakres obejmuje punktację KMP (`2 × GP + ranking klubowy + ranking PFS z wybranego okresu`) i wyłanianie proponowanych składów drużyn. Propozycje nie są ostatecznym zgłoszeniem reprezentacji. Zakresy dat GP i PFS określa administrator osobno dla każdej edycji KMP. Drużyny są obsadzane kolejno według punktacji KMP, przy liczbie drużyn i miejsc ustalanej przez administratora. Minimum partii klubowych, osobny okres ich zliczania i niedostępność zawodników określa administrator; próg 24 z historycznego arkusza nie jest narzucony kolejnym edycjom.
- Test Halachy wykorzystuje pliki z `Blubry_turnieje/24112026_Blubry566_GP3_Halacha/`; dokumentacja `documentation/ClubTournamentImport.md` potwierdza stan lokalny sprzed tego turnieju. W tej fazie powstaje specyfikacja: rzeczywisty import testowy i porównanie algorytmu są wymaganiem późniejszej implementacji.
- Do punktacji KMP rozpatrywani są zawodnicy powiązani z danym klubem, również bez punktów GP. Dla osoby bez wartości w wybranym notowaniu klubowym kwalifikacja pozostaje niekompletna; nie wprowadza się domyślnej wartości 100 dla rankingu klubowego ani nowej metody liczenia poczekalni. Wartość 100 z FR-019 dotyczy wyłącznie potwierdzonego braku partii PFS.
- Nierozstrzygnięty remis na granicy składu jest jawnie prezentowany jako spór o miejsca. Automatyczne propozycje nie zastępują ostatecznej decyzji klubu; ustalenie dodatkowego sportowego kryterium KMP i formalne zatwierdzanie zgłoszeń pozostają poza zakresem.
- Dotychczasowe uprawnienia, walidacja pary plików, ustalanie tożsamości turnieju według katalogu, rozpoznawanie zawodników i zasady publikacji po imporcie pozostają podstawą nowej funkcji. Brakujące dane do kryteriów muszą być jawnie oznaczone; nie wolno przedstawiać niezweryfikowanego rozstrzygnięcia jako pewnego.
