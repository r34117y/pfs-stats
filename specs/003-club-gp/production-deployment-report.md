# Wdrożenie GP/KMP — 2026-11-30

Wdrożono na `ubuntu@54.38.54.56`, `/var/www/pfs-stats`, gałąź `main`, przez push do GitHuba, serwerowy `git pull --ff-only` i `bin/deploy-prod.sh`. Kod funkcji: `51fc32d`; poprawka zgodności encji z produkcyjnymi proxy Doctrine: `6e79937`.

Publiczny widok: https://pfs-stats.wordsontheboards.com/clubs/4/gp.

## Wynik

Zgodnie z końcowym poleceniem użytkownika usunięto kolumnę wyjaśnienia wyniku. Na serwerze tabela ma pięć kolumn: miejsce, zawodnik, GP1, GP2, **Suma GP**. Sprawdzono rzeczywisty render w Chrome na ekranach1365×900 i390×844:18 wierszy, brak usuniętej kolumny, brak poziomego scrolla całego dokumentu i brak błędów JavaScript.

Oznaczono istniejące GP1 Dolente iGP2 Flogopit sezonu2026–2027. Wszystkie punkty, miejsca, statystyki i wyniki cząstkowe18/18 osób zgadzają się z niezależnie sprawdzoną kopią lokalną. Dry-run niczego nie zapisał; zapis zwrócił changed=true/persisted=true/cachePublicationPending=false; ponowienie changed=false bez ponownego naliczania. Halacha pozostaje niezaimportowana na produkcji (COUNT=0).

Potwierdzono publicznie:

- GP200, sezon2026–2027,2 turnieje,18 osób;
- JSON iJSON-LD z poprawnym media type/kontekstem;
- ETag304 i `must-revalidate`;
- admin configuration bez sesji:401 i `private,no-store`;
- listę sezonów i listę kwalifikacji KMP;
- dotychczasowe rankingi Blubry iPFS:200.

## Zależności, migracje i naprawa warmupu

Zainstalowano zależności z composer.lock w montowanym katalogu aplikacji, z `--no-dev --optimize-autoloader --no-scripts`, przed produkcyjnym cache. Serwerowy PHP8.5.13, bez Xdebug. Obrazy przebudowano przez skrypt wdrożeniowy; usługi PostgreSQL/Redis zachowały istniejące wolumeny.

Pierwszy warmup zatrzymał się przed migracjami: nowe encje były `final`, co uniemożliwia generowanie lazy ghost proxy w produkcji. Usunięto `final` z pięciu nowych encji ORM, dodano trwały test rzeczywistego generatora Symfony ProxyHelper i wykonano lokalny `cache:clear --env=prod`. Test przeszedł od red do green. Po puszu poprawki i ponownym pullu uruchomiono ponownie pełny `bin/deploy-prod.sh`; cache:clear, cache:warmup i obie migracje zakończyły się poprawnie.

Wykonano `Version20261130000100` i `Version20261130000200`:2 migracje,8 instrukcjiSQL. Następnie wykonano zweryfikowany backfill GP1/GP2, dry-run i ponowienie no-op. Nie tworzono certyfikatu rzeczywistego pokrycia PFS2025; historyczne KMP wymaga jego odrębnej weryfikacji.

Przed pushem wykryto lokalną normalizację CRLF przez core.autocrlf=input. Dodano `.gitattributes` zachowujące oryginalne bajty źródeł GP; wszystkie sześć hashy źródeł potwierdzono ponownie po pullu na serwerze. Istniejące modyfikacje archiwów PFS na serwerze zachowano.

## Kopia i dowody

Przed zmianami schematu wykonano pełny dump custom PostgreSQL i sprawdzono jego katalog przez pg_restore:

- `/home/ubuntu/club-gp-release-20261130/before-gp.dump`;
- katalog700, plik600,73587111 bajtów;
- SHA-256 `9152ea01d1de45144aa6a098af482135170cace9a0e3554de247b5395e88f610`.

Na serwerze ten sam katalog zawiera `composer-install.log`, `git-pull.log`, `git-pull-proxy-fix.log`, pierwszy `deploy.log`, poprawny `deploy-proxy-fix.log` i trzy raporty backfillu. Kopia dowodów lokalnie: `var/club-gp-validation/server-evidence/`. Publiczny odbiór: `production-smoke.json`, `production-parity.json` i screenshoty `production-gp-1365.png`/`production-gp-390.png`.

Po poprawce produkcyjnej ponownie przeszła cała suite: **305 testów,6377 asercji**, bez błędów, pominięć i notices; JUnit/log: `phpunit-post-deploy-fix.xml`/`.log`. Zmieniony widok przeszedł browser test i benchmark100 osób/9GP/4500 perspektyw:20/20 wejść≤2s.
