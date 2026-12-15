# Ausgangsstand B0

Stand 15.12.2026, 14:55:09 UTC laut GitHub Actions. Branch `pagespeed-deploy`, Projekt `p-btsd26`, App `a-w11wuc`, Datenbank `mysql_w6ri7r`. Shop-Commit `52039b2ce99e506318c3b570eec397b441dfec4b`. [Serverinventar](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/49568744832) mit ausschließlich lesender SQL-Transaktion.

Magento Open Source 2.4.7-p10 läuft im Produktionsmodus mit 378 aktivierten Modulen. PHP-CLI 8.2.36. Web-PHP und OPcache sind damit nicht bestimmt. Konfiguration, Layout, Block-HTML und Full Page Cache sind aktiviert. Cache-Treffer und Temperatur sind unbekannt. Die gelesenen Konfigurationswerte nennen OpenSearch und aktiviertes Zusammenführen von JS und CSS. Suchlatenz, SQL-Zeiten und wirksame Store-Overrides sind offen.

## Wiederherstellung

Der Git-Vergleich mit dem Stand vor dem Test zeigt keine Differenz in app/. Der Remote-Hash für `app/design/frontend/econsor/schallenkammer/Magento_Theme/layout/cms_index_index.xml` ist `f97cc2b76fc02e607f99e162c5e9a2e2f387808a0f2d6cc0953e22ef59510127`. Er entspricht dem gesicherten Original `var/codex-49563107848-cms_index_index.xml.bak`. [Rückübertragung](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/49565542863). Der visuelle Vergleich bleibt offen.

Vor jedem Eingriff die betroffenen Dateien und Hashes auf dem Ziel sichern, bei unbekannten Abweichungen stoppen. Bei Regression nur diese Dateien aus der Sicherung über den geprüften Uploadweg zurückspielen, Hashes prüfen, betroffene Caches bereinigen und Funktionstests wiederholen. Git fixiert den Code, aber keinen vollständigen Medien-, Datenbank- oder Cache-Snapshot.

## Messbedingungen

curl 8.14.1 lieferte auf / HTTP 401. Die Zugangssperre macht öffentliches PageSpeed Insights für diese Seiten ungeeignet. Keine Weitergabe der Zugangsdaten an Google. Geplant ist authentifiziertes Lighthouse im Testsystem. Version von Lighthouse, Chrome, Runner, Profile, CPU- und Netzparameter beim Lauf fixieren. HTTP-Authentifizierung nur für den exakten HTTPS-Ursprung zulassen. Navigation, Redirects und Ressourcen außerhalb der freigegebenen Domain vor dem Abruf sperren und den Einfluss auf die Vergleichbarkeit vermerken.

Vor jedem Block den Zielpfad und echten Seitentyp bei HTTP 200 prüfen. Pro URL einen Aufwärmabruf, dann je drei unabhängige Läufe mit frischem Browserprofil mobil und Desktop im Wechsel. Keine Cache-Leerung zwischen den Läufen. Antwortstatus, FPC-Hinweise und Uhrzeit protokollieren. Fehlerseiten ausschließen. Rohberichte, Screenshots und HTML nicht ins Repository übernehmen. Je URL und Profil Minimum, Maximum, Median und arithmetischen Mittelwert aller numerischen Felder ausweisen. Bei grenzwertigen oder stark streuenden Ergebnissen weitere unabhängige Serien durchführen.

## Prüfhinweise

- Die Plugins PagespeedCriticalHome und PagespeedCriticalWhiteboards im Modul Econsor/Schallenkammer ändern HTML anhand von Pfad, Sprache und Mustern. Sie lesen CSS-Dateien und schreiben Stylesheet-Tags um. Die drei Critical-CSS-Dateien in pub/media enthalten 105.168 Bytes für die Startseite, 145.206 für Whiteboards und 231.395 für das Produkt. Das sind unkomprimierte Dateigrößen. Erst die Antwort zeigt, welche Variante eingebettet oder übertragen wird. HTML-Größe, TTFB bei FPC-Miss, doppelte CSS-Übertragung und Layoutverschiebungen prüfen.
- Vier gleichnamige deps-Einträge in app/design/frontend/econsor/schallenkammer/requirejs-config.js lassen im JS-Objekt nur js/scrolltovideo als letzten Wert bestehen. Ein Zusammenführen könnte zusätzliche Arbeit auslösen. Vor Änderungen Aufrufstellen, Ladeprofil und Events für Navigation, Pop-ups und Scrollen prüfen.
- Magento_Theme/layout/default_head_blocks.xml bindet Font Awesome all.css ein. Genutzte Symbole, Font-Downloads und CSS-Abdeckung nach Interaktion messen. Das Startseitenlayout priorisiert ein WebP-Sliderbild. Die Sondermagnete-Vorlage setzt getrennte Preloads bei 768 px. LCP-Element, tatsächlich geladenes Bild, Priorität, Lazy Loading und doppelte Downloads über beide Viewports abgleichen.
- Sieben events.xml-Dateien unter app/code sind kein Nachweis teurer Observer. Erst bei erhöhter TTFB Aufrufhäufigkeit, wiederholte Layoutberechnungen, SQL- und OpenSearch-Latenzen anhand verfügbarer aggregierter Diagnosen untersuchen. Keine Debug-Ausgabe im Shop einschalten.

## Auswertung

`python3 measurements/summarize.py` liest results.csv. Die Gruppenfolge ist Serie, Shop-Commit, Pfad, Profil, Lighthouse-Version, Chrome-Version und Cache-Bedingung. Fehlende Messgrößen bleiben leer. Die Score-Prüfung einer Gruppe ersetzt keine vollständige Abnahme. Für LCP nur den Elementtyp und für blockierende Ressourcen sowie Fonts nur bereinigte statische Dateinamen ohne Queryparameter erfassen. Die Branchenlandingpage muss noch anhand der Navigation identifiziert werden. Die beiden Discovery-Pfade sind Einstiegspunkte, keine bestätigten Branchenziele.
