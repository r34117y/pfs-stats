# Public API contract — GP i KMP (v1)

Projekt interfejsów do implementacji. API Platform Resource DTO + Provider; JSON `application/json` i istniejący format JSON-LD. Należy utrzymać taki sam zestaw pól domenowych w obu formatach. Publiczne dane nie zawierają sekretów, autora zmian ani prywatnych komentarzy. ID są dodatnimi integerami; daty ISO; ułamki i wartości decimal przesyłane jako stringi, nie float.

## Routes

| Method | Path | Zachowanie |
| --- | --- | --- |
| GET | `/api/clubs/{organizationId}/gp/seasons` | `{organizationId, defaultSeason, seasons:[{season,startDate,endDate,tournamentCount}]}`; sezon malejąco |
| GET | `/api/clubs/{organizationId}/gp?season=2026-2027` | klasyfikacja sezonu; bez query najnowszy sezon z GP |
| GET | `/api/clubs/{organizationId}/kmp` | `{organizationId, qualifications:[{id,name,revision}]}` |
| GET | `/api/clubs/{organizationId}/kmp/{qualificationId}` | konfiguracja publiczna, punktacja, propozycje i podstawa kwalifikacji |

Nieistniejący klub ->404. Zasób edycji innego klubu ->404. Niepoprawny format season ->400. Poprawny, ale pusty sezon ->200 z `rows:[]`, `tournaments:[]`, `empty:true`; brak jakiegokolwiek sezonu -> season:null. Brak kwalifikacji -> pusta lista, nie pomyłkowy fallback do obcego klubu. Niekompletne dane sportowe ->200 z jawnym statusem, nie500.

## GP response

| Pole | Kontrakt |
| --- | --- |
| organizationId, season, ruleVersion | klub; np. `2026-2027`; `club-gp-v1` |
| empty | bool |
| tournaments[] | id, name, date, label `GP1` itp., url, chronologicznie `(dt,id)`; label z kolejności, numer z nazwy jest sugestią, nie globalnym ID |
| rows[] | playerId, name, slug, place nullable, tieGroupId nullable, totalPoints integer, results[], statistics, tieBreakCriterion nullable |
| results[] | tournamentId, place nullable, points integer, status `played`/`absent`, counted bool, discarded bool |
| statistics | wins, losses, draws, playedGames, winRatio nullable Exact, smallPointsSum, smallPointsAverage nullable Exact, tournamentWins, directBalance nullable |
| completeness | status `complete`/`incomplete`, issues[] kodów i powiązanych turniejów/osób |

`Exact={numerator:string,denominator:string,display:string}` z dodatnim mianownikiem; display 2 miejsca half-up. GP countable results wybierane po punktach malejąco i stabilnym `(date,id)` przy identycznych wartościach; sumę sportową porównuje się dokładnie. `tieBreakCriterion`: `win_ratio`, `head_to_head`, `tournament_wins`, `small_points_average`, `unresolved` lub null gdy suma GP rozstrzyga.

API zwraca rozegrane turnieje, nie wymyślone daty przyszłych GP. UI pokazuje liczbę rozegranych/max9 i nie traktuje pozostałych slotów jako rozegranych z zerem; jeżeli prezentuje puste planowane sloty, mają odrębny status `scheduled` i bez daty wyniku.

## KMP response

- `qualification`: id, organizationId, name, revision, gpFrom/gpTo, pfsFrom/pfsTo, clubGamesFrom/clubGamesTo, minClubGames, teamSizes.
- `sources`: clubRanking {tournamentId,date,sourceType,sourceReference} nullable, pfsCoverage {from,to,verifiedThroughDate,status,manifestSha256}.
- `rows[]`: playerId/name/slug, gpPoints, gpResults[] (punkty i zaliczenie), clubRank nullable Exact, pfsRank nullable Exact, pfsScalps nullable string, pfsGames nullable integer, total nullable Exact, place nullable, clubGames, unavailable, eligible, exclusionCodes[], incompleteCodes[].
- `teams[]`: number, capacity, playerIds[] jednoznacznie przypisanych, vacantSlots, unresolvedSlots.
- `reserves[]`: playerId, place; remisowa kolejność prezentacyjna jest stabilna, nie sportowym rozstrzygnięciem.
- `unresolvedGroups[]`: id, playerIds[], affectedSlots[] {teamNumber,slot} oraz crossesReserveBoundary bool.
- `completeness`: status, rosterComplete bool, issues[]. `hasUnresolvedSlots` oddziela brak rozstrzygnięcia od braku źródeł.

Publiczne powody: `below_minimum`, `unavailable`, `missing_club_ranking`, `incomplete_pfs_history`, `missing_pfs_scalps`, `unresolved_boundary`. Brak partii PFS i potwierdzone pełne pokrycie -> Exact100 i pfsGames0; brak pokrycia ->null i incomplete. Wykluczona osoba pozostaje w tabeli; brak jej rankingu nie musi blokować składu innych uprawnionych. Osoba mogąca wpłynąć na granicę składu z brakującym wynikiem blokuje ogłoszenie kompletnej propozycji.

## HTTP/cache

Publiczny sukces i304: `Cache-Control: public, max-age=0, s-maxage=0, must-revalidate`; bez SWR. ETag zawiera hash reprezentacji/dataset version/rewizji i uwzględnia season. Endpoint-level Redis keys:

- `api.club_gp.seasons.v1.{org}`
- `api.club_gp.standings.v1.{org}.{season}`
- `api.kmp.list.v1.{org}`
- `api.kmp.result.v1.{org}.{qualification}.{revision}`

Każdy prefiksowany `dataset.<version>.` przez DatasetCache. Puste i niekompletne odpowiedzi także są wersjonowane. Bez wycieku pól admina do cache publicznego. Nie używać helpera czyszczącego cache przy dowodzie invalidacji.

## Testy kontraktu

Nowe GET muszą wejść do `ApiGetEndpointInventoryTest::COVERED_GET_ROUTES`. Testować JSON/JSON-LD, shape, null vs0, 200/400/404, porządek i izolację klubu/sezonu/edycji; ETag304 przed zmianą i200 po commit+dataset bump; brak starych danych po primed cache; stare endpointy zachowują swoje dotychczasowe nagłówki.
