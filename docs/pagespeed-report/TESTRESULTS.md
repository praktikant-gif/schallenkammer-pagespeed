
## Browserregression nach Wiederaufnahme

[GitHub Actions](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/49773752867)

- Topfmagnete DE und EN lieferten je 21 Karten mobil und am Desktop. Auf diesen Kategorieansichten wurde kein Filterlink angeboten.
- Die Suche zeigte 36 Karten, nach Anwendung eines Filters 20 und nach Rückkehr zur ungefilterten Suche wieder 36.
- Ampeln bestätigte zwei gewählte Optionen und drei Preiszeilen. Ein Gastartikel erreichte den Warenkorb und das Checkout-Formular in beiden Profilen. Es wurde keine Bestellung ausgelöst.
- Magnetfolie 190 bestätigte drei gewählte Optionen. Preisstaffeln und Kaufbutton blieben wie im vorherigen Test verborgen. Die kaufmännische Sollregel ist offen.

## Abdeckung der Produktlisten

Der automatisierte Scan prüfte 153 Pfade aus den Kategorieindizes. 127 Pfade lieferten Produktkarten. Je Sprache lieferten sieben Pfade HTTP 404. Je Sprache gab es sechs HTTP-200-Seiten ohne Karten. Darunter sind redaktionelle Whiteboard-Landingpages. Bei diesen Fällen sind Magento-Anzeigemodus, Rewrite und Sollinhalt einzeln zu prüfen. Aus dem Vorhandensein eines SQL-Eintrags folgt keine Pflicht zur Ausgabe eines Rasters auf einer Landingpage.

[Scan und Einzelbefunde](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/49774034880) · [URL-Abdeckung](URL-COVERAGE.csv)

Der Abgleich ist vollständig. Die 14 HTTP-404-Pfade gehören zu deaktivierten Kategorien. Die zwölf Seiten ohne Produktkarten verwenden den Magento-Anzeigemodus PAGE und liefern den CMS-Inhalt. Damit ist für alle 153 gescannten Pfade entweder die Produktausgabe oder das konfigurierte Verhalten bestätigt. Die Abdeckung betrifft die SQL-Inventur mit sichtbaren Kategorieindexeinträgen.

[Anzeigemodus Whiteboards und Passungstoleranz](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/49775033588) · [Übrige acht Pfade](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/49775342450)

## Produktlistenoptimierung nach Deployment

Der erneute Browserlauf bestätigte identische Prüfsummen aller Kartenlinks bei Topfmagnete DE und EN sowie in der deutschen Suche, jeweils mobil und Desktop. Anzahl, Suchfilter und Rücksetzen blieben bei 21, 21 und 36 → 20 → 36 Karten. Der Gastkaufpfad für Ampeln erreichte erneut das Checkout-Formular. Magnetfolie 190 blieb bei den geprüften Auswahlen ohne Preisstaffeln und kaufbaren Button.

[Browserlauf nach Deployment](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/49776656293)

## Magnetfolie 190

SQL bestätigte fünf verknüpfte und vorrätige Varianten, vier mit Gast-Staffelpreisdatensätzen und keine mit positivem Endpreis im Gastpreisindex. Alle fünf im Browser durchgespielten Varianten pro Profil zeigten eine Anfrageliste, keine sichtbaren Preise und keinen Kaufbutton. Der Theme-Code zeigt den Kaufbutton erst bei einer gerenderten Staffelpreiszeile. Die Kombination ist mit einer Anfragekonfiguration vereinbar. Für eine Preis- oder Kaufbarkeitsänderung fehlt der Nachweis eines technischen Fehlers.

[Konfigurationsprüfung](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/49817698127) · [Browserprüfung](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/49817968056)

## Glassboards G5

Die Browserprüfung bestätigte dasselbe Banner als LCP und einen erfolgreichen Abruf per Link-Preload. Start im Browserprofil bei 888 statt 1.537 ms in der vorherigen Stichprobe. Übertragung 21.370 Byte in beiden Prüfungen. Die kontrollierten Lighthouse-Läufe bestätigten weiterhin rund 3,56 MB mobile Bilddaten. Ein mobiler Score von 50 wurde zusammen mit über drei Sekunden TBT beobachtet und bleibt im Datensatz.

[Browserprüfung](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/49818423502)

## Backend-Versuche P02b und P03

Die Browserläufe bestätigten 21 Karten auf beiden Topfmagnete-Routen, 36 Karten in der Suche, 20 nach Filter und erneut 36 nach Rücksetzen. Links waren bytegenau gleich. Bei P03 stimmten zusätzlich alle getesteten Kategoriebezeichnungen. Ampeln erreichte mobil und Desktop den Gast-Checkout. Die Rücknahmen erfolgten aufgrund der Lighthouse-Abnahme und nicht aufgrund eines festgestellten Funktionsfehlers.
