# PageSpeed-Umsetzung · Abschluss

Die Bildpriorisierung ist auf den fünf deutschen Zielseiten im HTML bestätigt. CookieYes bleibt synchron eingebunden. Für diesen Durchlauf wurden keine neuen Performancewerte erhoben.

## Deployments und Rücknahme

| Paket | Ergebnis | Sicherung und Wiederherstellung |
|---|---|---|
| 1 · Banner für Magnethaftflächen DE/EN | Installiert mit `ddb146b6e`. [Deploy](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/51060261049) | `var/pagespeed-sprint-1-601` |
| 1 · Erste Galerie- und Listingbilder auf vier DE-Routen | Installiert mit `e3c2040b3`. [Deploy](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/51060717315) | `var/pagespeed-sprint-1-602`. Für die Rücknahme den passenden Gegencommit auf dem autorisierten Staging über das Deploy-Manifest veröffentlichen. |
| 2 · CookieYes für Storeviews 1 und 2 | Der Transaktionsschutz hat den Kandidaten wegen nicht passender Skriptform oder Consent-Abhängigkeiten verworfen. [Deploy](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/51060804693) | Verzeichnis `var/pagespeed-fix-cookieyes/3-601`. Kein geänderter DB-Wert aktiv. |

Die Bildänderungen liegen in `PagespeedCriticalWhiteboards.php`. Sie ergänzen Ladeattribute für die ausgewählten Bilder und beim Magnethaftflächen-Banner gegebenenfalls Bilddimensionen. Die Ursprungsdateien blieben erhalten. Eine neue Komprimierung oder responsive Variante wurde nicht deployt. Der OpenSearch-Patch blieb unverändert.

## Einmaliger Abschluss-Check

Der Check lief mit den bestehenden Staging-Zugangsdaten aus GitHub Actions. In der lokalen Sitzung waren keine Basic-Auth-Zugangsdaten verfügbar. Ohne Anmeldung wurde HTTP 401 bestätigt. [Curl-Abnahme](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/51061281677)

| URL | Status | JS | Bildpriorität | Dimensionen | CookieYes-Loader | CookieYes-Skript |
|---|---|---|---|---|---|---|
| /glas-whiteboard-premium.html | HTTP 200 | JS ja | Bildpriorität ja | Dimensionen ja | CookieYes-Loader nein | CookieYes-Skript ja |
| /glas-whiteboard.html | HTTP 200 | JS ja | Bildpriorität ja | Dimensionen ja | CookieYes-Loader nein | CookieYes-Skript ja |
| /alle-produkte/ | HTTP 200 | JS ja | Bildpriorität ja | Dimensionen ja | CookieYes-Loader nein | CookieYes-Skript ja |
| /magnethaftflachen/ | HTTP 200 | JS ja | Bildpriorität ja | Dimensionen ja | CookieYes-Loader nein | CookieYes-Skript ja |
| /magnetfolien/magnetfolie-selbstklebend/ | HTTP 200 | JS ja | Bildpriorität ja | Dimensionen ja | CookieYes-Loader nein | CookieYes-Skript ja |
| /en/ | HTTP 200 | JS ja | Bildpriorität offen | Dimensionen offen | CookieYes-Loader nein | CookieYes-Skript ja |
| /en/alle-produkte/ | HTTP 200 | JS ja | Bildpriorität offen | Dimensionen ja | CookieYes-Loader nein | CookieYes-Skript ja |
| /en/magnethaftflachen/ | HTTP 200 | JS ja | Bildpriorität ja | Dimensionen ja | CookieYes-Loader nein | CookieYes-Skript ja |
| /en/magnetfolien/magnetfolie-selbstklebend/ | HTTP 200 | JS ja | Bildpriorität offen | Dimensionen ja | CookieYes-Loader nein | CookieYes-Skript ja |
| /catalogsearch/result/?q=Magnet | HTTP 200 | JS ja | Bildpriorität ja | Dimensionen ja | CookieYes-Loader nein | CookieYes-Skript ja |

Die beiden englischen Produktentsprechungen wurden in diesem Check nicht zugeordnet. HTTP, Quelltext und Asset-Einbindung sind bestätigt. Ausführung und Interaktion bleiben manuell zu prüfen.

## Manuelle Klick-Abnahme

- Menü, Sprachwechsel, Suche und Ergebnislinks prüfen.
- Warenkorb, Mengenänderung und Produktvarianten prüfen.
- Produktgalerie und Bildwechsel mobil sowie auf Desktop prüfen.
- Cookie-Banner mit Zustimmung, Ablehnung und Widerruf prüfen.
- Kontaktformular und Spamprüfung kontrollieren, ohne eine Nachricht auszulösen.
