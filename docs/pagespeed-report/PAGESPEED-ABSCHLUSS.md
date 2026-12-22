# PageSpeed-Abschluss · Ausreißer und CookieYes

Testshop pagespeed.schallenkammer.de, Branch pagespeed-deploy. Alle Scores sind Lighthouse-Mediane aus drei Läufen je URL und Profil.

## Ergebnis

| Gruppe | Profil | URLs | Ø Score | Minimum |
|---|---|---:|---:|---:|
| DE-Referenz | mobile | 5 | 88,4 | 81 |
| DE-Referenz | desktop | 5 | 97,8 | 97 |
| DE-Ausreißer | mobile | 5 | 59,4 | 57 |
| DE-Ausreißer | desktop | 5 | 81,2 | 66 |
| EN-Stichprobe | mobile | 10 | 74,0 | 52 |
| EN-Stichprobe | desktop | 10 | 89,0 | 79 |

## Vorher und nachher · DE

Die Bildspalte zeigt die Größe der ausgelieferten Galerieplatzhalter oder ersten Produktkacheln aus dem Inventar. Ihre Zuordnung als tatsächliches LCP-Bild blieb offen. Die Dateien wurden nicht geändert. Für Ausreißer-Desktopwerte gab es keine vergleichbare Vorhermessung.

| URL | Profil | Score vorher → nachher | LCP ms vorher → nachher | TBT ms vorher → nachher | Bildinventar B vorher → nachher |
|---|---|---:|---:|---:|---:|
| `/` | desktop | 97 → 98 | 848 → 876 | 8 → 0 | — |
| `/` | mobile | 91 → 93 | 2434 → 2584 | 267 → 99 | — |
| `/alle-produkte/` | desktop | — → 92 | — → 1499 | — → 4 | 5288 → 5288 |
| `/alle-produkte/` | mobile | 70 → 66 | 7507 → 5762 | 133 → 274 | 5288 → 5288 |
| `/ampeln.html` | desktop | 99 → 97 | 782 → 864 | 0 → 3 | — |
| `/ampeln.html` | mobile | 62 → 81 | 5801 → 3242 | 212 → 314 | — |
| `/catalogsearch/result/?q=Magnet` | desktop | 98 → 98 | 912 → 844 | 0 → 0 | — |
| `/catalogsearch/result/?q=Magnet` | mobile | 83 → 88 | 3269 → 3059 | 229 → 132 | — |
| `/glas-whiteboard-premium.html` | desktop | — → 71 | — → 3337 | — → 0 | 14156 → 14156 |
| `/glas-whiteboard-premium.html` | mobile | 55 → 57 | 11386 → 7245 | 285 → 119 | 14156 → 14156 |
| `/glas-whiteboard.html` | desktop | — → 66 | — → 3208 | — → 0 | 17828 → 17828 |
| `/glas-whiteboard.html` | mobile | 61 → 57 | 7453 → 11006 | 118 → 130 | 17828 → 17828 |
| `/magnete-fuer-lean-management` | desktop | 95 → 98 | 1381 → 1064 | 4 → 0 | — |
| `/magnete-fuer-lean-management` | mobile | 80 → 93 | 2736 → 2642 | 493 → 164 | — |
| `/magnetfolien/` | desktop | 99 → 98 | 757 → 755 | 5 → 0 | — |
| `/magnetfolien/` | mobile | 68 → 87 | 3235 → 3200 | 901 → 121 | — |
| `/magnetfolien/magnetfolie-selbstklebend/` | desktop | — → 91 | — → 1525 | — → 2 | 6218 → 6218 |
| `/magnetfolien/magnetfolie-selbstklebend/` | mobile | 71 → 59 | 6716 → 5895 | 175 → 283 | 6218 → 6218 |
| `/magnethaftflachen/` | desktop | — → 86 | — → 1475 | — → 0 | 9955 → 9955 |
| `/magnethaftflachen/` | mobile | 59 → 58 | 5781 → 8374 | 271 → 174 | 9955 → 9955 |

## EN-Stichprobe

| URL | Mobil Score / LCP ms / TBT ms | Desktop Score / LCP ms / TBT ms |
|---|---:|---:|
| `/en/alle-produkte/` | 60 / 6831 / 134 | 87 / 1748 / 0 |
| `/en/anwendungsbeispiele` | 88 / 3042 / 76 | 94 / 1366 / 0 |
| `/en/magnete-zur-organisation/wertstrom-magnete/` | 52 / 7631 / 109 | 89 / 1450 / 0 |
| `/en/magnetfolien/magnetfolie-selbstklebend/` | 69 / 6349 / 265 | 82 / 1712 / 0 |
| `/en/magnethaftflachen/` | 59 / 7540 / 271 | 79 / 1749 / 0 |
| `/en/magnetic-foil-190.html` | 81 / 3123 / 250 | 90 / 1394 / 0 |
| `/en/magnetic-system-pot-magnet-with-magnetic-core-made-of-ferrite.html` | 82 / 3333 / 119 | 87 / 1486 / 0 |
| `/en/magnetsysteme/topfmagnete/` | 81 / 3151 / 280 | 91 / 1359 / 2 |
| `/en/whiteboards/glassboards/` | 80 / 3297 / 21 | 93 / 1037 / 0 |
| `/en/whiteboards/mobile-whiteboards/` | 88 / 3419 / 8 | 98 / 1027 / 0 |

## Änderungen und Sicherungen

- Bilder: Zwei Zuordnungsversuche lieferten keine sichere Bildauswahl. Keine Bilddateien oder Templates geändert. Kein neues Bildbackup erforderlich.
- CookieYes: Die Transaktion wurde zurückgenommen, da Skriptform oder Consent-Abhängigkeiten nicht zur geprüften Voraussetzung passten. Kein Loader installiert. Der Sicherungsordner `var/pagespeed-fix-cookieyes/3-501` wurde für den Versuch angelegt. Es wurden keine Konfigurationswerte geändert.
- Das bereits installierte Critical CSS der deutschen Startseite bleibt aktiv. Vorhandenes Backup `var/pagespeed-sprint-1-2`.
- Der Abschlussworkflow verlangt HTTP 401 ohne Anmeldung vor den Messungen. Der OpenSearch-Patch wurde in diesem Zyklus nicht geändert.

## Manuelle Klick-Abnahme

- Menü öffnen und Sprachwechsel prüfen.
- Suche, Trefferlinks und Filter prüfen.
- Warenkorb und Mengenänderung prüfen.
- Produktgalerie und Bildwechsel mobil sowie auf Desktop prüfen.
- Cookie-Banner mit Zustimmung, Ablehnung und Widerruf prüfen.
- Kontaktformular und Spamprüfung kontrollieren, ohne eine Nachricht auszulösen.

[Abschlussmessung](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/51039134829) · [Bildinventar](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/51037989067) · [CookieYes-Transaktion](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/51038801584)
