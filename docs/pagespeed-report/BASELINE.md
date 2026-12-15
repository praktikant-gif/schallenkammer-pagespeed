# Ausgangsstand B0

Stand 15.12.2026, 14:55:09 UTC laut GitHub Actions. Branch `pagespeed-deploy`, Projekt `p-btsd26`, App `a-w11wuc`, Datenbank `mysql_w6ri7r`. Shop-Commit `52039b2ce99e506318c3b570eec397b441dfec4b`. [Serverinventar](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/49568744832) mit ausschließlich lesender SQL-Transaktion.

Magento Open Source 2.4.7-p10 läuft im Produktionsmodus mit 378 aktivierten Modulen. PHP-CLI 8.2.36. Web-PHP und OPcache sind damit nicht bestimmt. Konfiguration, Layout, Block-HTML und Full Page Cache sind aktiviert. Cache-Treffer und Temperatur sind unbekannt. Die gelesenen Konfigurationswerte nennen OpenSearch und aktiviertes Zusammenführen von JS und CSS. Suchlatenz, SQL-Zeiten und wirksame Store-Overrides sind offen.

## Wiederherstellung

Der Git-Vergleich mit dem Stand vor dem Test zeigt keine Differenz in app/. Der Remote-Hash für `app/design/frontend/econsor/schallenkammer/Magento_Theme/layout/cms_index_index.xml` ist `f97cc2b76fc02e607f99e162c5e9a2e2f387808a0f2d6cc0953e22ef59510127`. Er entspricht dem gesicherten Original `var/codex-49563107848-cms_index_index.xml.bak`. [Rückübertragung](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/49565542863). Der authentifizierte HTML-Test bestätigt die Entfernung. Ein Pixelvergleich liegt nicht vor.

Vor jedem Eingriff die betroffenen Dateien und Hashes auf dem Ziel sichern, bei unbekannten Abweichungen stoppen. Bei Regression nur diese Dateien aus der Sicherung über den geprüften Uploadweg zurückspielen, Hashes prüfen, betroffene Caches bereinigen und Funktionstests wiederholen. Git fixiert den Code, aber keinen vollständigen Medien-, Datenbank- oder Cache-Snapshot.

## Messbedingungen

curl 8.14.1 lieferte auf / HTTP 401. Die Zugangssperre macht öffentliches PageSpeed Insights für diese Seiten ungeeignet. Keine Weitergabe der Zugangsdaten an Google. Verwendet wurde authentifiziertes Lighthouse im Testsystem. Version von Lighthouse, Chrome, Runner, Profile, CPU- und Netzparameter beim Lauf fixieren. HTTP-Authentifizierung nur für den exakten HTTPS-Ursprung zulassen. Navigation, Redirects und Ressourcen außerhalb der freigegebenen Domain vor dem Abruf sperren und den Einfluss auf die Vergleichbarkeit vermerken.

Vor jedem Block den Zielpfad und echten Seitentyp bei HTTP 200 prüfen. Pro URL einen Aufwärmabruf, dann je drei unabhängige Läufe mit frischem Browserprofil mobil und Desktop im Wechsel. Keine Cache-Leerung zwischen den Läufen. Antwortstatus, FPC-Hinweise und Uhrzeit protokollieren. Fehlerseiten ausschließen. Rohberichte, Screenshots und HTML nicht ins Repository übernehmen. Je URL und Profil Minimum, Maximum, Median und arithmetischen Mittelwert aller numerischen Felder ausweisen. Bei grenzwertigen oder stark streuenden Ergebnissen weitere unabhängige Serien durchführen.

## Prüfhinweise

- Die Plugins PagespeedCriticalHome und PagespeedCriticalWhiteboards im Modul Econsor/Schallenkammer ändern HTML anhand von Pfad, Sprache und Mustern. Sie lesen CSS-Dateien und schreiben Stylesheet-Tags um. Die drei Critical-CSS-Dateien in pub/media enthalten 105.168 Bytes für die Startseite, 145.206 für Whiteboards und 231.395 für das Produkt. Das sind unkomprimierte Dateigrößen. Erst die Antwort zeigt, welche Variante eingebettet oder übertragen wird. HTML-Größe, TTFB bei FPC-Miss, doppelte CSS-Übertragung und Layoutverschiebungen prüfen.
- Vier gleichnamige deps-Einträge in app/design/frontend/econsor/schallenkammer/requirejs-config.js lassen im JS-Objekt nur js/scrolltovideo als letzten Wert bestehen. Ein Zusammenführen könnte zusätzliche Arbeit auslösen. Vor Änderungen Aufrufstellen, Ladeprofil und Events für Navigation, Pop-ups und Scrollen prüfen.
- Magento_Theme/layout/default_head_blocks.xml bindet Font Awesome all.css ein. Genutzte Symbole, Font-Downloads und CSS-Abdeckung nach Interaktion messen. Das Startseitenlayout priorisiert ein WebP-Sliderbild. Die Sondermagnete-Vorlage setzt getrennte Preloads bei 768 px. LCP-Element, tatsächlich geladenes Bild, Priorität, Lazy Loading und doppelte Downloads über beide Viewports abgleichen.
- Sieben events.xml-Dateien unter app/code sind kein Nachweis teurer Observer. Erst bei erhöhter TTFB Aufrufhäufigkeit, wiederholte Layoutberechnungen, SQL- und OpenSearch-Latenzen anhand verfügbarer aggregierter Diagnosen untersuchen. Keine Debug-Ausgabe im Shop einschalten.

## Auswertung

`python3 measurements/summarize.py` liest results.csv. Die Gruppenfolge ist Serie, Shop-Commit, Pfad, Profil, Lighthouse-Version, Chrome-Version und Cache-Bedingung. Fehlende Messgrößen bleiben leer. Die Score-Prüfung einer Gruppe ersetzt keine vollständige Abnahme. Für LCP nur den Elementtyp und für blockierende Ressourcen sowie Fonts nur bereinigte statische Dateinamen ohne Queryparameter erfassen. Als fachbezogene Landingpage dient Lean Management aus der Navigation der Anwendungsbeispiele. Eine ausdrücklich als Branche gekennzeichnete Seite wurde nicht identifiziert.

## Authentifizierte Labormessung B0

[Hauptserie](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/49570670109) und [ergänzende Landingpage](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/49572071404). Lighthouse 12.8.2, Chrome 158.0.8127.88, Puppeteer Core 24.15.0, GitHub Ubuntu 24.04. Mobile Standardkonfiguration und Desktop-Preset mit simulierter Drosselung. GET zum Aufwärmen, danach Mobil und Desktop dreimal abwechselnd in frischen Profilen. Bis zu drei Hauptjobs parallel, die zusätzliche Landingpage lief teilweise gleichzeitig. Die Runner sind nicht hardwareidentisch. Kein Nachweis einzelner FPC-Treffer.

Die Anmeldedaten gingen nur an den exakten Testursprung. Der Browser blockierte Fremdursprünge und Schreibmethoden. Die Werte sind deshalb interne Vergleiche, keine öffentlichen PSI- oder CrUX-Daten. Seiten mit fremden Integrationen können in der Realität langsamer sein. HTML-Inhalte und Anmeldedaten wurden nicht in den Messbericht übernommen.

Einheiten gemäß CSV-Kopf. ttfb_ms ist der Serverantwortzeit-Audit von Lighthouse. Die beobachteten LCP-Phasen sind getrennt von simulierten Zeiten auszuwerten und summieren sich nicht zum simulierten LCP. Bei Text-LCP entfallen Ressourcenverzögerung und Download. Der LCP-Tag identifiziert keinen eindeutigen DOM-Knoten. Übertragungsgrößen und Anfragen stammen aus network-requests. Fehlgeschlagene Requests können mitgezählt sein. Unused-Werte sind Schätzungen möglicher Einsparungen. Null bedeutet keinen ausgewiesenen Einsparbetrag und beweist keine vollständige Nutzung.

|Pfad|Profil|Min|Median|Mittel|Max|LCP ms|TBT ms|Bild-KiB|
|---|---|---:|---:|---:|---:|---:|---:|---:|
|/|desktop|88.0|97.0|94.0|97.0|928|0|294|
|/|mobile|62.0|72.0|73.0|85.0|3357|213|194|
|/ampeln.html|desktop|86.0|96.0|93.0|97.0|973|8|216|
|/ampeln.html|mobile|66.0|79.0|75.33|81.0|3068|404|217|
|/anwendungsbeispiele|desktop|96.0|96.0|96.67|98.0|1262|0|149|
|/anwendungsbeispiele|mobile|62.0|64.0|67.33|76.0|5182|257|150|
|/magnete-fuer-lean-management|desktop|88.0|94.0|93.0|97.0|1422|0|353|
|/magnete-fuer-lean-management|mobile|77.0|86.0|84.33|90.0|3017|162|354|
|/magnetfolie-190-roh.html|desktop|95.0|96.0|96.33|98.0|918|9|178|
|/magnetfolie-190-roh.html|mobile|60.0|80.0|73.33|80.0|3137|435|179|
|/magnetfolien/|desktop|98.0|99.0|98.67|99.0|755|0|120|
|/magnetfolien/|mobile|62.0|67.0|71.33|85.0|5562|198|121|
|/sondermagnete/|desktop|97.0|97.0|97.33|98.0|929|0|250|
|/sondermagnete/|mobile|70.0|87.0|81.33|87.0|3336|141|161|
|/unternehmen|desktop|85.0|89.0|88.0|90.0|1992|0|1151|
|/unternehmen|mobile|84.0|85.0|85.0|86.0|3152|246|1151|
|/whiteboards/|desktop|98.0|99.0|98.67|99.0|835|0|47|
|/whiteboards/|mobile|67.0|89.0|82.33|91.0|3268|56|48|
|/whiteboards/glassboards/|desktop|90.0|93.0|92.0|93.0|1067|0|5957|
|/whiteboards/glassboards/|mobile|63.0|72.0|71.0|78.0|4195|166|5864|
