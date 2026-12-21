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
