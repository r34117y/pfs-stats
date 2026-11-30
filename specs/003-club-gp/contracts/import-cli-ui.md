# Import, CLI i UI contract — GP/KMP

## Rozszerzenie istniejącego multipart

POST `/api/user/tournament-results/preprocess-club-results` i `/api/user/tournament-results/import-club-results` zachowują pola `organizationId`, `results`, `standings`, `sourceDirectory`. Nowe opcjonalne `isGp`: tekst `true`/`false` lub `1`/`0`; brak=false; każda inna wartość ->400 przed zapisem. Nie stosować `(bool)` do stringa false. Serwer nie wyznacza flagi z nazwy pliku.

Preview dodaje `isGp`, `gpSeason` nullable i czytelne oznaczenie w renderowanym podglądzie. Brak zapisów turnieju, sezonu, osób, wyników lub wersji danych. W trakcie zatwierdzania ponownie sprawdzić organizację, parę plików i ostateczny isGp. UI musi przechowywać pendingIsGp wraz z pendingFiles i pendingOrganizationId; zmiana wyboru plików, checkboxa lub organizacji unieważnia cały stary preview i blokuje confirm. Żądanie preview ma lokalną rewizję formularza; UI ignoruje odpowiedź dla starszej rewizji. Po zmianie checkboxa wysyła nowy preview i umożliwia confirm dopiero po jego wyświetleniu. Samo nadpisanie pendingIsGp bez ponownego podglądu jest niedozwolone.

Import zachowuje istniejące pola odpowiedzi i dodaje `isGp`, `gpSeason`, `persisted:true`, `cachePublicationPending:boolean`. Błąd duplikatu409; niepoprawne pliki400; limit dziewięciu GP409; brak uprawnień403. Obie operacje private,no-store. Flaga domyślna false zachowuje zgodność istniejących klientów.

Przykładowe nowe wywołanie CLI (po implementacji):

```bash
php bin/console app:clubs:tournaments:import \
  Blubry_turnieje/24112026_Blubry566_GP3_Halacha/24112026_Blubry566_GP3_HalachaHH.txt \
  4 --gp
```

`--gp`: VALUE_NONE, default false. Brak automatycznego włączania z `_GP3_`. Istniejący `--standings` działa bez zmian. Wynik podaje isGp/sezon, ID zapisu i ostrzeżenia; niepowodzenie przed commit -> exit 1; poprawny zapis, także z ostrzeżeniem o publikacji cache ->exit 0 z jednoznacznym persisted/cachePublicationPending. Duplikat ->exit 1, zero dodatkowych punktów. Poprawne oba sposoby importu dają semantycznie identyczne projekcje; techniczne ID i znaczniki audytu mogą się różnić.

## Narzędzia przygotowania i weryfikacji (nowe)

- `app:clubs:gp:backfill <organization-id> [--selection=<path>] [--dry-run]`: bez selection wybiera wyłącznie GP1 Dolente i GP2 Flogopit sezonu 2026/27; selection zastępuje wybór jawną listą istniejących turniejów dowolnych sezonów. Waliduje źródła, kanoniczne tożsamości, osoby, wszystkie wyniki i rzeczywiste partie przed przypisaniem. Jedna transakcja i blokada klubu; limit 9 osobno dla każdego sezonu. Zmienia wyłącznie oznaczenie GP i osobny audyt 9010, bez naruszania audytu importu 9002. Brakujące zawody, niezgodność/hashes, niejednoznaczność lub inne istniejące przypisanie ->exit 1 bez zmian. Już poprawne przypisania są no-op. Dry-run/no-op nie publikuje cache; rzeczywista zmiana publikuje raz po commit. Nie importuje Halachy ani żadnych innych zawodów.
- `app:clubs:kmp:build-pfs-manifest <qualification-id> --output=<path> [--offline --catalog-dir=<path>]`: generuje manifest i zachowane źródła oficjalnego katalogu zgodnie z niższym opisem, bez zapisów do DB.
- `app:clubs:kmp:verify-pfs-coverage <qualification-id> --manifest=<path> [--dry-run]`: adapter istniejącego weryfikatora źródeł; odtwarza pełny katalog z zachowanych oficjalnych kalendarzy i sprawdza równość katalogu z manifestem, pokrycie okresu PFS edycji, tożsamości, exact scalps, rozłączne fazy i hashe, zapisuje wyłącznie zweryfikowany dowód. Nie importuje turniejów i nie wpisuje ręcznie rankingu. Zmiana dowodu wpływająca na odczyty publikuje cache; niepoprawny/niepełny manifest ->exit 1 z raportem braków, bez oznaczenia complete. Ścieżka lokalna tylko w CLI, bez publicznego uploadu dowolnego pliku serwera.
- Naprawa publikacji: istniejące `app:cache:refresh-after-import`, bez kolejnego importu.

## Jawna lista istniejących GP

Plik JSON v1: `formatVersion:1`, `organizationId`, niepusta lista `tournaments`. Każda pozycja: `date` (ISO), `name` (kanoniczna nazwa źródłowego katalogu), `sourceDirectory` oraz `hhFile`, `standingsFile`, `hhSha256`, `standingsSha256`. Ścieżki względne do listy lub bezwzględne tylko w CLI; hashe są wymagane. Wskazane źródła nie oznaczają polecenia ponownego importu. Zduplikowane pozycje są błędem wejścia. Sezon wyznacza serwer z daty; brak możliwości wymuszenia sprzecznego sezonu. Brak globalnych lokalnych tournament IDs w przenośnym pliku. Przykład ze zweryfikowanymi GP1/GP2: `tests/Fixtures/club_gp/selection-2026-27.json`; osobny fixture obejmuje istniejące zawody dwóch sezonów.

## Manifest PFS od generatora do weryfikatora

Generator bierze okres PFS z edycji; oficjalne kalendarze pobiera istniejącym klientem PFS i zapisuje wraz z URL, retrievedAt, rokiem i SHA-256 w katalogu źródeł obok output. Oficjalne wyniki pochodzą ze zweryfikowanego archiwum lub klienta PFS. Offline wymaga catalog-dir z tymi kalendarzami i dostępnym lokalnym archiwum wyników; nie pobiera sieci. Manifest v1 zawiera `qualificationId`, `organizationId` PFS, `from`, `to`, `catalogSources[]`, `expectedEvents[]`, `verifiedThroughDate`, `status` oraz `issues[]`. Zdarzenia mają kanoniczne PFS IDs/rozłączne fazy, daty, source refs/hashes, dopasowane DB IDs i tożsamości. Jawne wyłączenia posiadają źródło i powód; sama nieobecność w DB nie jest wyłączeniem.

Generator tworzy kandydacki dokument, nie certyfikat. Exit0 oznacza brak wykrytych braków przy generowaniu, exit 1 oznacza incomplete z zapisanym raportem; błąd niepozwalający odczytać edycji lub zapisać pliku kończy się błędem bez udawania gotowego manifestu. Odtwarzalne wyniki w trybie offline są równe semantycznie; techniczne daty wygenerowania nie są składnikiem porównania sportowego.

Weryfikator ponownie parsuje oryginalne kalendarze i porównuje zbiór oczekiwanych zdarzeń z manifestem. Pominięcie jednego eventu, także po przeliczeniu manifestSha256, musi dać exit 1 i brak zapisu certyfikatu. Następnie sprawdza importy, źródła, fazy, dokładne agregaty i tożsamości. Tryb dry-run nie modyfikuje DB/audytu/cache. Poprawny zapis dowodu publikuje cache po commit; identyczny dowód jest no-op. Nie importuje brakujących turniejów — operator uzupełnia wskazane braki istniejącymi narzędziami i ponawia build/verify.

## Strony i obsługa

| Route strony | Rola |
| --- | --- |
| `/clubs/{organizationId}/gp` | publiczny szkielet GP, domyślnie najnowszy sezon |
| `/clubs/{organizationId}/kmp/{qualificationId}` | publiczny szkielet kwalifikacji i propozycji |
| `/user/clubs/{organizationId}/kmp` | chroniony szkielet konfiguracji edycji i dostępności |

GP i KMP osiągalne z nawigacji klubu; edycja KMP także z GP. Kontrolery renderują szkielety; Alpine pobiera dane z API. Nie umieszczać kalkulacji w kontrolerach ani HTML.

Checkbox „Turniej GP” jest widoczny w istniejącym formularzu wgrywania. Przy każdej zmianie wyboru plików ustawienie początkowe to regex `/_GP\d+_/` w nazwie któregokolwiek pliku, case-sensitive; ręczna decyzja pozostaje wiążąca do kolejnej zmiany plików. Wybór kolejności HH/final nie zmienia rezultatu. Sam `_gp3_` lub katalog zawierający GP przy niedopasowanych nazwach nie włącza flagi.

Etykiety i komunikaty po polsku. Loading, empty, error i incomplete mają odrębne komunikaty; błąd nie pokazuje poprzedniego sezonu jako bieżącego. Tabele GP pokazują nieobecność odrębnie od startu bez punktów i wyniku odrzuconego. KMP pokazuje trzy okresy, datę notowania, minimum, dokładne podstawy punktacji i jawnie nierozstrzygnięte miejsca. Konfiguracja ma opisane pola, obsługę klawiatury i walidację serwera; statusy ogłaszane przez aria-live. Telefon: przewijanie tabeli lub rozwijany wiersz zachowuje nazwę zawodnika i wszystkie składniki, bez poziomego przewijania całej strony.

Po zapisie konfiguracji lub importu ponowne pobranie projekcji z rewalidacją. Nie wymagać od operatora dodatkowego uruchomienia kalkulatora. Widok otwarty przed zmianą po ponownym wejściu musi uzyskać nową wersję.
