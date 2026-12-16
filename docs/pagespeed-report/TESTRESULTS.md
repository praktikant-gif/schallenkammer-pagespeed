
## Browserregression nach Wiederaufnahme

[GitHub Actions](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/49773752867)

- Topfmagnete DE und EN lieferten je 21 Karten mobil und am Desktop. Auf diesen Kategorieansichten wurde kein Filterlink angeboten.
- Die Suche zeigte 36 Karten, nach Anwendung eines Filters 20 und nach Rückkehr zur ungefilterten Suche wieder 36.
- Ampeln bestätigte zwei gewählte Optionen und drei Preiszeilen. Ein Gastartikel erreichte den Warenkorb und das Checkout-Formular in beiden Profilen. Es wurde keine Bestellung ausgelöst.
- Magnetfolie 190 bestätigte drei gewählte Optionen. Preisstaffeln und Kaufbutton blieben wie im vorherigen Test verborgen. Die kaufmännische Sollregel ist offen.

## Abdeckung der Produktlisten

Der automatisierte Scan prüfte 153 Pfade aus den Kategorieindizes. 127 Pfade lieferten Produktkarten. Je Sprache lieferten sieben Pfade HTTP 404. Je Sprache gab es sechs HTTP-200-Seiten ohne Karten. Darunter sind redaktionelle Whiteboard-Landingpages. Bei diesen Fällen sind Magento-Anzeigemodus, Rewrite und Sollinhalt einzeln zu prüfen. Aus dem Vorhandensein eines SQL-Eintrags folgt keine Pflicht zur Ausgabe eines Rasters auf einer Landingpage.

[Scan und Einzelbefunde](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/49774034880) · [URL-Abdeckung](URL-COVERAGE.csv)
