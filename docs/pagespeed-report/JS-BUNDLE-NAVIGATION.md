# Wiederverwendung des Magento-JavaScript-Bundles bei der Navigation

Die Startseite, Magnetfolien und die Suche liefern je Sprachversion drei große, unterschiedliche zusammengeführte JavaScript-Dateien aus. Die identischen Modulquellen darin entsprechen rund 310 kB in Deutsch und 307 kB in Englisch bei separater gzip-Komprimierung. Diese Größen geben das Volumen der wiederholten Modulquellen an. Sie sind keine gemessenen Einsparungen des Shops.

| Sprache | Gemeinsame Module | Entpackte Modulquellen | Separat gzip-komprimiert | Vorhandene Default-Datei bytegleich eingebettet |
| --- | ---: | ---: | ---: | --- |
| Deutsch | 217 | 1.235.722 B | 309.611 B | Suche |
| Englisch | 216 | 1.219.254 B | 306.941 B | Startseite, Magnetfolien, Suche |

Das vorhandene versionierte `bundle_default.min.js` antwortet auf der Testdomain mit `Cache-Control: max-age=31536000, public`. Der bestehende Passwortschutz antwortete bei den Prüfungen anonym mit HTTP 401. Die deutsche Startseite und Magnetfolien enthalten dieselben Modulquellen im gemeinsamen Pool, jedoch weichen die Bytes der ausgelieferten Pool-Anweisung ab.

Ein lokaler PHP-Entwurf trennt die gemeinsame Datei beim Magento-Merge in drei Abschnitte. Der Entwurf erhält die ursprüngliche Reihenfolge und hat sechs lokale Prüfungen für Reihenfolge, leere Nachbarsegmente, mehrdeutige Pfade und CSS bestanden. Er ist auf Mittwald noch nicht registriert oder installiert.

## Browserprüfung

Die synthetische Prüfung ersetzt für die Variante das zusammengeführte Skript durch drei aufeinanderfolgende Skripte und verwendet dabei die echte Default-Datei der Testdomain. Sie kontrolliert Modulquellen, sichtbare Katalogelemente, JavaScript-Fehler und die Wiederverwendung des gemeinsamen Assets. Ladezeiten dieses Versuchs dienen der Orientierung. Für einen belastbaren Lighthouse-Vergleich sind Messungen auf tatsächlich ausgeliefertem Shopcode erforderlich.

Die deutsche Suche bestand den Vergleich für beide Geräteprofile. Auf Mobil betrug der LCP-Median im Kontrolllauf 1.628 ms und in der Variante 2.016 ms. Eine erste einzelne Navigation profitiert in diesen drei Messpaaren nicht vom separaten Bundle. Bei der Suche waren jeweils 257 Module und 36 Produktkarten verfügbar, ohne aufgezeichnete JavaScript-Seitenfehler. Für die deutsche Startseite und Magnetfolien lagen keine bytegleichen Default-Dateien für diesen Versuch vor.

- [Assetprüfung](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50260803475)
- [Browservergleich](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50261303916)

Die Folgeseiten Magnetfolien und Suche luden die englische Default-Datei in den verfügbaren Browser-Annotationen aus dem Cache. Auf der ersten englischen Seite wurden 360.717 Byte übertragen. Im ersten vollständig sichtbaren mobilen Vergleich waren die LCP-Zeiten auf Magnetfolien mit 964 → 1.056 ms und auf der Suche mit 608 → 804 ms höher. Die Actions-Jobs bestanden ihre Paritätsprüfungen in beiden Profilen. Aufgrund des schlechteren deutschen Mobilmedians und des fehlenden belastbaren Geschwindigkeitsgewinns bleibt das Bundling auf dem Shop unverändert. Deshalb bleiben die bestehenden Lighthouse-Werte in der zentralen Matrix gültig.
