# Funktionstests nach der Suchreparatur

|Prüfung|Ergebnis|
|---|---|
|OpenSearch DE|HTTP 200, 2.053 Dokumente|
|OpenSearch EN|HTTP 200, 296 Dokumente|
|Topfmagnete EN, mobil und Desktop|Je 21 Karten und 21 Produktbilder, HTTP 200|
|Suche nach Magnet, mobil und Desktop|1.430 Ergebnisse laut Toolbar, je 36 Karten auf der ersten Seite|
|Allgemeine Shopabnahme|Weitere Kategorien, Filterkombinationen, Warenkorb und Checkout separat prüfen|

Die Dokumentzahlen im Suchindex stammen aus dem OpenSearch-Alias. Sie belegen für sich allein keine vollständige Übereinstimmung mit den Store-Zuordnungen. Der englische Kategorieabgleich bestätigt die 21 zuvor ermittelten SQL-Einträge auf dieser Seite.

[Serverprüfung](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/49771060110) · [Browserprüfungen](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/49762606623)
