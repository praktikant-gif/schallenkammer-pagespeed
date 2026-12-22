# PageSpeed-Volldurchlauf · Abschlussbericht

Testshop `pagespeed.schallenkammer.de`, Branch `pagespeed-deploy`. Alle Werte sind Lighthouse-Mediane aus drei Läufen je URL und Profil.

## Paket 5 · Stand der Abnahme

20 von 30 URLs und 35 von 50 URL-/Profil-Kombinationen sind vollständig. Zehn englische Jobs starteten laut GitHub Actions wegen fehlgeschlagener Zahlungen oder eines erreichten Ausgabenlimits nicht. Die deutsche Abnahme ist abgeschlossen. Eine gezielte Wiederholung der fehlgeschlagenen Jobs bestätigte denselben Abrechnungsblock bei allen zehn EN-URLs. [Zweiter Versuch](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/51012263720/attempts/2) [Abnahmelauf und Fehlerhinweise](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/51012263720)

| Storeview | Profil | Gemessen / geplant | Ø Score der gültigen Werte | Minimum |
|---|---|---:|---:|---:|
| DE | Mobil | 15 / 15 | 73,4 | 50 |
| DE | Desktop | 10 / 10 | 95,2 | 91 |
| EN | Mobil | 5 / 15 | 81,8 | 78 |
| EN | Desktop | 5 / 10 | 95,4 | 90 |

Die laufweite Abnahme bleibt offen. Auf den fünf deutschen Referenzseiten erreicht Desktop das Ziel mit Ø 97,6 und Minimum 95. Mobil liegt diese Gruppe bei Ø 76,8.

## Fünf deutsche Referenzseiten · Paket 0 und Endstand nach Paket 4

| URL | Profil | Score vorher | Score nachher | TTFB vorher (ms) | TTFB nachher (ms) | LCP vorher (ms) | LCP nachher (ms) | TBT vorher (ms) | TBT nachher (ms) |
|---|---|---:|---:|---:|---:|---:|---:|---:|---:|---:|
| `/` | Mobil | 91 | 91 | 361 | 349 | 2797 | 2434 | 154 | 267 |
| `/` | Desktop | 97 | 97 | 304 | 422 | 987 | 848 | 0 | 8 |
| `/magnetfolien/` | Mobil | 83 | 68 | 314 | 406 | 3392 | 3235 | 187 | 901 |
| `/magnetfolien/` | Desktop | 93 | 99 | 556 | 290 | 1165 | 757 | 0 | 5 |
| `/ampeln.html` | Mobil | 82 | 62 | 627 | 373 | 3271 | 5801 | 148 | 212 |
| `/ampeln.html` | Desktop | 96 | 99 | 337 | 296 | 961 | 782 | 0 | 0 |
| `/catalogsearch/result/?q=Magnet` | Mobil | 77 | 83 | 299 | 277 | 3228 | 3269 | 486 | 229 |
| `/catalogsearch/result/?q=Magnet` | Desktop | 95 | 98 | 280 | 313 | 1357 | 912 | 8 | 0 |
| `/magnete-fuer-lean-management` | Mobil | 86 | 80 | 751 | 354 | 2843 | 2736 | 274 | 493 |
| `/magnete-fuer-lean-management` | Desktop | 90 | 95 | 867 | 323 | 1524 | 1381 | 23 | 4 |

[Baseline Paket 0](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/51006224396) · [Endstand nach Paket 4](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/51012263720)

## Ergebnis pro URL

| URL | Mobil Score | Mobil TTFB (ms) | Mobil LCP (ms) | Desktop Score | Desktop TTFB (ms) | Desktop LCP (ms) |
|---|---:|---:|---:|---:|---:|---:|
| `/` | 87 | 281 | 3496 | 94 | 480 | 1196 |
| `/ampeln.html` | 81 | 386 | 3306 | 98 | 702 | 797 |
| `/anwendungsbeispiele` | 69 | 524 | 3252 | 98 | 316 | 733 |
| `/catalogsearch/result/?q=Magnet` | 82 | 336 | 3395 | 98 | 311 | 821 |
| `/magnete-fuer-lean-management` | 84 | 588 | 2703 | 93 | 332 | 1528 |
| `/magnetfolie-190-roh.html` | 80 | 515 | 3257 | 95 | 496 | 964 |
| `/magnetfolien/` | 80 | 303 | 3265 | 97 | 413 | 1082 |
| `/magnetsystem-topfmagnet-mit-magnetkern-aus-ferrit.html` | 76 | 870 | 3140 | 97 | 329 | 771 |
| `/magnetsysteme/topfmagnete/` | 80 | 956 | 3045 | 91 | 332 | 1682 |
| `/whiteboards/glassboards/` | 82 | 458 | 3297 | 91 | 437 | 1147 |
| `/alle-produkte/` | 70 | 299 | 8103 | — | — | — |
| `/glas-whiteboard-premium.html` | 50 | 332 | 11740 | — | — | — |
| `/glas-whiteboard.html` | 61 | 317 | 5029 | — | — | — |
| `/magnetfolien/magnetfolie-selbstklebend/` | 62 | 894 | 6742 | — | — | — |
| `/magnethaftflachen/` | 57 | 1190 | 7294 | — | — | — |
| `/en/` | 78 | 429 | 3253 | 97 | 542 | 977 |
| `/en/anwendungsbeispiele` | offen | — | — | offen | — | — |
| `/en/catalogsearch/result/?q=Magnet` | 78 | 341 | 3322 | 97 | 328 | 1202 |
| `/en/magnete-fuer-lean-management` | 88 | 313 | 2661 | 95 | 316 | 1401 |
| `/en/magnetfolien/` | 79 | 476 | 3331 | 90 | 333 | 1438 |
| `/en/magnetic-foil-190.html` | offen | — | — | offen | — | — |
| `/en/magnetic-system-pot-magnet-with-magnetic-core-made-of-ferrite.html` | offen | — | — | offen | — | — |
| `/en/magnetsysteme/topfmagnete/` | offen | — | — | offen | — | — |
| `/en/traffic-lights.html` | 86 | 301 | 3346 | 98 | 481 | 763 |
| `/en/whiteboards/glassboards/` | offen | — | — | offen | — | — |
| `/en/alle-produkte/` | offen | — | — | — | — | — |
| `/en/magnete-zur-organisation/wertstrom-magnete/` | offen | — | — | — | — | — |
| `/en/magnetfolien/magnetfolie-selbstklebend/` | offen | — | — | — | — | — |
| `/en/magnethaftflachen/` | offen | — | — | — | — | — |
| `/en/whiteboards/mobile-whiteboards/` | offen | — | — | — | — | — |

Desktop ist für die 20 Haupt-URLs vorgesehen. Die zehn Zusatzseiten werden mobil gemessen. „Offen“ bezeichnet einen wegen des Abrechnungsblocks nicht gestarteten Lauf.

## Installierte Änderungen und Sicherungen

- Das Critical CSS der deutschen Startseite aus dem früheren Sprint bleibt aktiv. Sicherung `var/pagespeed-sprint-1-2`.
- Die Deploy-Skripte verwenden die bestätigte Mittwald-CLI `/usr/local/bin/php` (8.3.38), für Magento mit `-d memory_limit=4G`. Deploys und Rücknahmen bleiben paketweise abgesichert.

## Verworfene Ansätze und offene Prüfung

- GitHub Actions muss für die fehlenden EN-Jobs wieder freigegeben sein. Der bestehende Lauf enthält die erfolgreichen Jobs und erlaubt die gezielte Wiederholung der fehlgeschlagenen Jobs.

- Paket 1, Bilder. Der Mobil-Schnitt sank von 83,8 auf 75,2 Punkte. Bildpriorisierung und Logo-Änderung wurden aus `var/pagespeed-sprint-1-4` zurückgenommen. [Messlauf](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/51006987778)
- Paket 2, Critical CSS für weitere Seitentypen. Der Mobil-Schnitt sank von 85,4 auf 78,6 Punkte. Die Erweiterung wurde aus `var/pagespeed-sprint-2-3` zurückgenommen. [Messlauf](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/51008070359)
- Paket 3, CookieYes. Die Quelle wurde für die Storeviews 1 und 2 bestätigt. Der erste Deploy stoppte vor dem Schreiben, der zweite brach in der Konfigurationstransaktion ab. Die bisherige Einbindung blieb aktiv. [Zweiter Deploy](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/51010796180)
- Paket 4, Alttext-Skript im Leerlauf. Die Änderung verfehlte die Behaltekriterien und wurde aus `var/pagespeed-sprint-4-251` zurückgenommen. [Kandidatenmessung](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/51011218649)

- Manuell offen sind Menü, Suche, Warenkorb, Cookie-Banner und Kontaktformular. Die automatisierten Auslieferungsprüfungen verwendeten curl. Die Lighthouse-Messungen blockierten Drittanbieter-Aufrufe.
- Mittwald-Befund. Full-Page-Cache aktiv, Magento-Standard Built-in, kein Redis-Backend in der geprüften Cache-Konfiguration. Die fünf HEAD-Stichproben zeigten keinen Redirect und keinen Magento-Cache-Debug-Header. Der serverseitige HIT/MISS-Anteil bleibt deshalb offen. [Diagnose](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/51006224396)
