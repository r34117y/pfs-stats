# Admin API contract — kwalifikacja KMP (v1)

Projektowane operacje API Platform Resource/Processor, bez bezpośredniego zapisywania encji przez formularz. Wszystkie operacje wymagają sesji ROLE_USER i `UserOrganizationAdminChecker` dla rzeczywistego klubu zasobu. Właściciel edycji jest niemutowalny; ignorowanie/przepinanie organizationId przy PATCH zabronione.

## Routes i dane

| Method | Path | Input / output |
| --- | --- | --- |
| GET | `/api/user/clubs/{organizationId}/kmp/configuration` | lista edycji, ustawienia, revision i CSRF token; admin-only |
| POST | `/api/user/clubs/{organizationId}/kmp` | utworzenie edycji; konfiguracja poniżej |
| PATCH | `/api/user/clubs/{organizationId}/kmp/{qualificationId}` | pełna nowa konfiguracja + expectedRevision |
| PATCH | `/api/user/clubs/{organizationId}/kmp/{qualificationId}/availability/{playerId}` | `{unavailable:boolean,expectedRevision:integer}` |

Konfiguracja create/update: `name`, `gpFrom`, `gpTo`, `pfsFrom`, `pfsTo`, `clubGamesFrom`, `clubGamesTo`, `minClubGames`, `teamSizes:[5,5]`. Nazwa trim niepusta do120; ISO poprawne daty, granice włączne i from<=to, minimum integer>=0, niepusta lista dodatnich integerów. Nie stosować domyślnego progu24; administrator podaje go jawnie. Nie przyjmować ręcznych wartości clubRank/pfsRank/total ani playerIds jako gotowych drużyn. Brak operacji formalnego zatwierdzania lub usuwania historii w tym zakresie.

Mutation `Content-Type: application/json`, `X-CSRF-Token` związany z sesją i akcją edycji KMP. JSON boolean jest wymagany; string false nie jest bool. Revision integer z poprzedniego GET lub odpowiedzi zapisu. Walidacja i autoryzacja następują ponownie na serwerze.

## Wyniki i konflikty

- 201 po create; 200 po zmianie/no-op. JSON: `{qualificationId,revision,persisted:true,changed:boolean,cachePublicationPending:boolean,message}`. Frontend odczytuje nową projekcję z publicznego API i aktualizuje expectedRevision.
- 400: niepoprawny JSON/typ/daty; 422: poprawny strukturalnie, ale niedozwolony zakres lub konfiguracja; błędy zawierają wskazanie pola. Nie ujawniać SQL.
- 401 dla żądania API bez sesji, 403 dla zalogowanego bez uprawnień albo błędnego CSRF; nie wykonywać zapisu. Stosować JSON odpowiedź API, bez przekierowania HTML do logowania.
- 404 dla nieistniejącej edycji lub edycji, która nie należy do klubu podanego w ścieżce; nie ujawniać jej konfiguracji.
- 409 dla nieaktualnej expectedRevision lub nazwy już zajętej w klubie. UI zachowuje wpisane wartości, pobiera nową wersję i pozwala użytkownikowi ponownie świadomie zapisać zmianę. Nie stosować automatycznego last-write-wins.
- 422 dla zawodnika spoza klubu edycji. Zmiana dostępności nie modyfikuje powiązania z klubem.
- Gdy commit się uda, a publikacja cache nie: 200/201 z persisted=true, cachePublicationPending=true i komunikatem naprawy; nie500 zachęcające do powtórzenia zapisu. Operator używa `app:cache:refresh-after-import`.

## Spójność i prywatność

Jedna transakcja: blokada/warunek revision edycji → walidacja → konfiguracja/dostępność → audit → revision+1. Dataset version po commicie. Zmiana konfiguracji i dostępności współdzieli revision, aby równoległe zmiany nie przeliczały składu według nieaktualnego widoku. No-op zachowuje revision, audit i wersję danych.

Wszystkie odpowiedzi admina, także błędy: `Cache-Control: private, no-store, max-age=0, s-maxage=0`. Brak public, SWR, przechowywania CSRF w publicznym DTO lub cache. Publiczna kwalifikacja pokazuje kod niedostępności bez autora zmiany i bez treści audytu. Logi zapisują identyfikator edycji, zmienioną revision i typ działania, nigdy cookies/CSRF.

## Obowiązkowe testy

Uprawnienia poprawny/obcy klub, członek bez admina, anonimowy, wymuszona zmiana organizationId, zawodnik spoza klubu; CSRF brak/zły/poprawny; walidacja granic i typów; stale revision, równoległa konfiguracja/dostępność; rollback audytu i konfiguracji; no-op; błąd publikacji po commicie; cache/no-store bez pól prywatnych w publicznym odczycie.
