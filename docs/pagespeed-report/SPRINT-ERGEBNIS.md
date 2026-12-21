# PageSpeed-Sprint auf pagespeed.schallenkammer.de

## Paket 0 · Deploy-Weg

- Der Workflow prüft Repository, Branch, Mittwald-Projekt, App, Pfad, Datenbank, Produktionsmodus und HTTP 401 ohne Anmeldung.
- Das Skript sichert Quelldateien, generierte Dateien und CSS-/JS-Konfigurationswerte. Es prüft Dateihashes und PHP-Syntax vor der Installation.
- DI-Kompilierung, Static Content Deploy und gezieltes Cache-Clean laufen gebündelt. Buildfehler oder fehlgeschlagene HTTP-Prüfung lösen die Rücknahme aus.
- Installation, manuelle Rücknahme und Rücknahme bei Buildfehler lokal simuliert. Der lesende Mittwald-Preflight war erfolgreich. Ein serverseitiger Build steht aus.
- Der curl-Check prüft auf fünf DE-Routen HTTP 200, HTML und ein ausgeliefertes JS-Bundle.

## Paket 1 · CSS

- Magento-Preflight: CSS-Merge und CSS-Minifizierung aktiv, Critical CSS deaktiviert. JS-Merge und JS-Minifizierung aktiv, Magento-JS-Bundling deaktiviert.
- Die erste Vorhermessung lieferte durch einen zu strikten Ergebnisfilter keine gültigen Werte. Der korrigierte Lauf nutzt den Dokumentstatus aus den Lighthouse-Netzwerkdaten.
- Vorhermessung bestanden. Ø Mobil 78,8, LCP 3,165 s, TBT 403 ms. Ø Desktop 92,4, Minimum 90. Ungenutztes CSS pro Seite und Profil rund 155–162 kB. [Messlauf](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50818488483)
- Auslieferungsprüfung: fünf synchron geladene CSS-Referenzen über die fünf Seiten, jeweils ein Merge-Stylesheet pro Seite. Das Desktop-Stylesheet wird separat mit der bestehenden Mindestbreite eingebunden. [CSS-Prüfung](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50820539989)
- Paket 1 nutzt die vorhandene, hashgeprüfte Critical-CSS-Datei auf der deutschen Startseite mobil. Die zusammengeführte CSS-Datei blockiert weiterhin wie bisher auf Desktop. Lokale PHP-Syntaxprüfung bestanden. [Deploy und Nachmessung](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50821720792)
- Installiert mit Backup `var/pagespeed-sprint-1-2`. HTTP 200, HTML und JS-Bundle für alle fünf Routen bestätigt. Mobil Ø 78,8 → 83,4 und TBT Ø 403 → 194 ms. LCP Ø 3,17 → 3,38 s. Desktop Ø 92,4 → 95,4, Minimum 90 → 92. Startseite mobil 79 → 92, LCP 3,39 → 2,55 s. Suche mobil 76 → 65 bei 2,98 → 5,37 s LCP. Das Paket ändert nur die deutsche Startseite. [Installation und Nachmessung](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50822068604)

## Paket 2 · JavaScript

- Mobile Vorhermessung über fünf deutsche Seiten: Ø 73,0 Punkte, LCP 4,09 s und TBT 420 ms. [Messlauf](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50823765756)
- Die fünf zusammengeführten Skripte liegen bei 395–510 kB gzip. Die größte Gruppe enthält Bibliotheken außerhalb der Magento-Modulpräfixe. [JS-Inventar](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50824094453)
- Magento-RequireJS lädt sechs ausgelagerte Module bei Bedarf bytegleich als Einzeldateien. Ersparnis im Startbundle: Magnetfolien 65.278 B und Suche 65.281 B gzip. [Kandidatenprüfung](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50825112431)
- Paket 2 prüft nach Deploy per curl die kleineren Bundle-URLs auf Magnetfolien und Suche. Bei Fehlschlag folgt die Rücknahme. [Deploy und Nachmessung](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50825653983)
- Erster Deploy installierte den Kandidaten, die auf Magnetfolien ausgelieferte URL blieb beim Original. Automatisches Rollback bestätigt. Der zweite Ansatz sichert und ersetzt direkt die beiden vorhandenen Magento-Merge-Dateien und prüft die ausgelieferten Hashes. [Erster Lauf](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50825653983) · [Zweiter Lauf](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50826775605)

- Der zweite Deploy lieferte beide Split-Bundles hashgenau aus. Mobil Ø 73,0 → 69,8, LCP 4,09 → 5,00 s und TBT 420 → 533 ms. Suche 70 → 81, Magnetfolien 83 → 57. Die Startseite und die anderen Vergleichsseiten erhielten keine neuen Bundles. Behalteschwelle verfehlt. Original-Bundles und curl-Prüfung nach der Rücknahme bestätigt. [Rücknahme](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50827903501) [Nachmessung](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50826775605)

## Paket 3 · Drittanbieter

- CookieYes wird auf allen fünf deutschen Messseiten synchron vom CDN geladen. hCaptcha ist im HTML referenziert, ohne direkt eingebundenes CDN-Skript. Das Kontakt-Popup lädt hCaptcha im vorhandenen Theme erst beim Öffnen oder bei Interaktion. Im HTML fanden sich keine GTM- oder Analytics-Marker. [Inventar](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50826799742)
- CookieYes-Kandidat lädt das Originalskript bei erster Interaktion oder nach dem Parsen in einem Idle-Zeitfenster. Andere direkte Drittanbieter-Skripte oder Tracking-Marker lassen die bisherige Einbindung bestehen. PHP- und XML-Prüfung bestanden. [Deploy und Nachmessung](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50828633400)
- Mobile Vorhermessung: Ø 79,4 Punkte, LCP 3,07 s, TBT 429 ms. [Messlauf](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50827903501)
- Der DI-Build des ersten Deploys überschritt das Speicherlimit. Der ursprüngliche Stand wurde automatisch wiederhergestellt. Der zweite Versuch nutzt den registrierten Layout-Hook ohne neuen DI-Build. [Rollback](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50828633400) · [Zweiter Deploy](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50830348030)
- Der zweite Deploy installierte den Kandidaten, aber auf der Startseite fehlte der erwartete CookieYes-Loader. Automatisches Rollback bestätigte die Wiederherstellung und den gezielten Cache-Clean. Es gab keine Nachmessung. [Zweiter Deploy und Rücknahme](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50830348030)

## Abschluss

Zwei Pakete in Folge ohne bestätigten Gewinn. Paket 1 bleibt im Testshop installiert. Die Original-Bundles und die ursprüngliche CookieYes-Einbindung sind wieder aktiv. Der Passwortschutz wurde am Ende mit HTTP 401 bestätigt.

| Messung auf fünf deutschen Referenzseiten | Vorher | Nachher |
|---|---:|---:|
| Paket 1 · Mobil Ø Score | 78,8 | 83,4 |
| Paket 1 · Mobil Ø LCP | 3,17 s | 3,38 s |
| Paket 1 · Mobil Ø TBT | 403 ms | 194 ms |
| Paket 1 · Desktop Ø / Minimum | 92,4 / 90 | 95,4 / 92 |
| Paket 2 · Mobil Ø Score | 73,0 | 69,8, zurückgenommen |
| Paket 2 · Mobil Ø LCP / TBT | 4,09 s / 420 ms | 5,00 s / 533 ms |
| Paket 3 · Mobil Ø Score | 79,4 | keine gültige Nachmessung |

Die letzte mobile Serie auf dem beibehaltenen Stand ermittelte vor Paket 3 79,4 Punkte, 3,07 s LCP und 429 ms TBT. Das Mobile- und Desktop-Ziel wurde in den Sprintmessungen nicht erreicht. Die Bildoptimierung, die 30-URL-Abnahme und die klickbare Abnahme sind offen. [Letzte mobile Referenz](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50827903501)
