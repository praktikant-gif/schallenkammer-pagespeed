# Übergabe V4

P01 läuft. Der Betreiber meldete die Wiederherstellung der Produktlisten nach Einschränkung von OpenSearch-Aliasabfragen auf das Projektpräfix. Der Serverabgleich und die erneute Baseline wurden in 3101e3150 gestartet.

- [Server- und Indexprüfung](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/49771060110)
- [Authentifizierte Lighthouse-Reihe B1](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/49771060177)

Der Workflow prüft die Produktlisten auf Topfmagnete DE und EN. Die Messdaten sind als B1-Annotationen abrufbar. Nach Abschluss Einzelwerte in CSV übernehmen und nur erfolgreiche Läufe aggregieren. Die frühere Reihe B0 ist für Seiten mit leeren Produktlisten eingeschränkt. Als Nächstes den bestätigten Vendor-Diff sichern, nachgelagerte Shopfunktionen testen und die Ursachenanalyse anhand B1 priorisieren.

Die installierte Datei wurde bytegenau übernommen. SHA-256 626ce1b4aa102ebae12a5e25621887146bf63de2090ca9d852b6b4a34be9f8fe. Beide Projektindizes lieferten HTTP 200 mit 2.053 DE- und 296 EN-Dokumenten. Der Diff betrifft ausschließlich existsAlias und getAlias.

Für einen frischen Vendor-Build liegt patches/opensearch-pagespeed-alias.patch vor. Der Patch wurde mit -p1 im Paketverzeichnis getestet. Das Ergebnis entsprach der Serverdatei. Vendor-Rebuilds müssen gegen diesen Patch geprüft werden. Der normale dateibasierte Deployment-Stand enthält die Korrektur bereits. Eine automatische Composer-Patch-Ausführung wurde in dieser Phase noch nicht eingerichtet.

## Weiterarbeit am 16. Dezember

B1 ist mit 78 erfolgreichen Messungen abgeschlossen. Der Composer-Hook 8355107 prüft den Original- oder Zielhash und wendet den Patch nur auf die erwartete Originaldatei an. Lokal wurden frischer Originalstand, zweiter Lauf und Abbruch bei abweichender Datei getestet. Ein vollständiger Abhängigkeits-Neuaufbau auf Mittwald wurde ausgelassen, weil die aktuelle Vendor-Datei bereits bestätigt ist.

Der Katalogscan fand auf 127 von 153 Pfaden sichtbare Produktkarten. 26 Fälle sind in URL-COVERAGE.csv markiert. Der Gastkaufpfad für Ampeln erreichte in beiden Profilen das Checkout-Formular. Magnetfolie 190 bleibt offen. Magnetfolien schwankte in fünf direkten HTTP-Abrufen zwischen 722 und 1.901 ms. Es fehlten Cache-Statusheader.

Der Glassboards-Versuch G2 legte eine verkleinerte WebP-Datei an und bestätigte die Plugin-Prüfsumme. Der Browser lud dennoch das Original. G3 korrigiert die Behandlung des Page-Builder-Attributs. Die Änderung ist anhand Browserabruf und Lighthouse zu bewerten. Der Serverbackup-Pfad des Ausgangsstands ist var/codex-49773875991-ps.bak. Der ungeänderte Git-Pluginstand vor G2 ist 8d51bb3f7.

Der Kategorieabgleich klassifiziert jetzt alle 153 Pfade. 127 zeigen Karten, zwölf aktive Seiten sind als PAGE konfiguriert und 14 inaktive Kategorien liefern HTTP 404. Der gezielte Backend-Kandidat ist die Parent-URL-Auflösung in Magento_Catalog/templates/product/list.phtml. Sie lädt aktuell alle konfigurierbaren Produkte und dekodiert dieselbe JSON-Map für jede betroffene Karte. Zusätzlich erfolgt eine Parent-Abfrage pro einfachem Produkt. Eingriffe sollten alte Parent-Auswahl, Store-URL und Variantenparameter anhand identischer Kartenziele prüfen.

G4 ist auf Mittwald installiert und per Hash verifiziert. Der erste G2-Lauf lud die alte Datei. G3 ersetzte die serialisierten Bilddaten, aber eine CSS-Regel forderte weiterhin das Original an. G4 beschränkt die zweite Ersetzung auf die Style-Blöcke derselben Seite. Der Browser bestätigte in beiden Profilen 138.438 Byte und keinen Abruf der Originaldatei. [Deployment](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/49775119663) · [Browserprüfung](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/49774460586)

Der nächste TTFB-Kandidat ist lokal vorbereitet. Er lädt nur die für sichtbare Produktkarten benötigten Parent-Produkte und lässt die bestehende Auswahl des ersten Parents unverändert. Vor einem Deployment zuerst die Baseline-Prüfsummen der Kartenziele aus Lauf 49775893821 sichern. Die gezielte TTFB-Messung umfasst Magnetfolien und Topfmagnete mit wiederholten Abrufen ohne Eingriff in die Caches.

G4-Lighthouse abgeschlossen. Je drei Läufe pro Profil. Mobil blieb der Median bei 74, Desktop stieg von 90 auf 93. Die mediane Bildmenge sank auf beiden Profilen um 2,44 MB. Der mobile LCP stieg in dieser kurzen Serie von 3.370 auf 4.031 ms. G4 bleibt für die nächste kontrollierte Wiederholung vorläufig aktiv. Eine stabile Leistungsverbesserung ist damit nur für den Bildtransfer nachgewiesen. Die vorläufige Backend-Änderung ist lokal im Arbeitsverzeichnis vorbereitet und noch nicht installiert.

Die Produktlistenänderung 7e0532079 ist nach erfolgreicher PHP-Syntaxprüfung auf Mittwald übertragen. Beide Serverdateien sind per SHA-256 bestätigt. Backup var/v4-parent-urls-49776387577. Programmcode wurde vor der Darstellung der Liste geändert, der bisherige erste Parent je Kind und der Variantenparameter bleiben erhalten. Die alte Helper-Methode für Autocomplete blieb unverändert. Die Folgeläufe 49776656293 und 49776656431 prüfen identische Kartenlinks, Gastkaufpfad und TTFB. [Deployment](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/49776387577)

P02 ist installiert und geprüft. Die 18 Nachmessungen stehen in measurements/p02.csv, Medianvergleiche in measurements/p02-comparison.csv. Alle drei geprüften Routen zeigen höhere mobile und Desktop-Mediane. Mobile TBT liegt bei Magnetfolien bei 369 ms und Topfmagnete DE bei 432 ms. Die nächste Untersuchung sollte lange Tasks dieser zwei Routen den auslösenden JavaScript-Modulen zuordnen. B1 bleibt die verbindliche Referenz. Die direkte HTTP-Wiederholung enthält keine Cache-Statusheader und weist keine Kausalität nach.

Die mobilen CPU-Profile zeigen require.load als häufigste benannte Funktion im laufenden Bundle. Der isolierte Browserzähler erfasste je 249 synchrone Lese- und Schreibzugriffe auf die Statistikschlüssel all und used, rund 1,25 Millionen geschriebene Zeichen und 36 bis 57 ms direkten Storage-Aufwand bei vierfacher CPU-Drosselung. Die Werte erfassen die Serialisierung außerhalb der Storage-Aufrufe nicht. [Profil](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/49777595395)

experiments/requirejs-statistics.patch und der Node-Test enthalten einen lokal geprüften Entwurf. Die aktive Storefront lädt zusammengeführte, gehashte JS-Dateien, die das Repository nicht enthält. Ein bloßer Upload der Theme-Quelldatei würde die gemessene Browserdatei nicht verlässlich ändern. Vor dem Deployment den Build des tatsächlich ausgelieferten DE- und EN-Bundles und dessen Rückweg überprüfen. Der Entwurf wurde daher nicht in den aktiven Magento-Code übernommen.

RequireJS-Vergleich am 16. Dezember. Beide ausgelieferten Bundles und die identische Statistikdefinition sind hashgenau dokumentiert. tools/pagespeed/build-requirejs.mjs erstellt bei passenden Original- und Modul-Hashes deterministisch eine separate Datei und überschreibt keine bestehende. In den Browserläufen wurde nur die Definition ersetzt. Die beiden Server-Bundles blieben unverändert und benötigen daher keine Rücksicherung. Keine Freigabe für einen Produktiv- oder Testshop-Upload des Kandidaten aus diesen Messungen ableiten.

Glassboards G5 priorisiert ausschließlich mobil das gemessene Banner. Deployment und Messung in Lauf 49818801679. G4-Wiederholung lag mobil bei 65 Punkten und 5,74 s LCP. Bei weiter bestehender Regression Rückkehr zur PHP-Datei vor G2 anhand var/codex-49773875991-ps.bak. Der unabhängige Browserbefund identifizierte banner-glassboard.webp als LCP.
