# Übergabe V4

P01 läuft. Der Betreiber meldete die Wiederherstellung der Produktlisten nach Einschränkung von OpenSearch-Aliasabfragen auf das Projektpräfix. Der Serverabgleich und die erneute Baseline wurden in 3101e3150 gestartet.

- [Server- und Indexprüfung](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/49771060110)
- [Authentifizierte Lighthouse-Reihe B1](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/49771060177)

Der Workflow prüft die Produktlisten auf Topfmagnete DE und EN. Die Messdaten sind als B1-Annotationen abrufbar. Nach Abschluss Einzelwerte in CSV übernehmen und nur erfolgreiche Läufe aggregieren. Die frühere Reihe B0 ist für Seiten mit leeren Produktlisten eingeschränkt. Als Nächstes den bestätigten Vendor-Diff sichern, nachgelagerte Shopfunktionen testen und die Ursachenanalyse anhand B1 priorisieren.

Die installierte Datei wurde bytegenau übernommen. SHA-256 626ce1b4aa102ebae12a5e25621887146bf63de2090ca9d852b6b4a34be9f8fe. Beide Projektindizes lieferten HTTP 200 mit 2.053 DE- und 296 EN-Dokumenten. Der Diff betrifft ausschließlich existsAlias und getAlias.

Für einen frischen Vendor-Build liegt patches/opensearch-pagespeed-alias.patch vor. Der Patch wurde mit -p1 im Paketverzeichnis getestet. Das Ergebnis entsprach der Serverdatei. Vendor-Rebuilds müssen gegen diesen Patch geprüft werden. Der normale dateibasierte Deployment-Stand enthält die Korrektur bereits. Eine automatische Composer-Patch-Ausführung wurde in dieser Phase noch nicht eingerichtet.
