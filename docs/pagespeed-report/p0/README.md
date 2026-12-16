# P0 · Leere Magento-Produktlisten

Untersuchung am 16. Dezember 2026 im Projekt p-btsd26. App a-w11wuc, Datenbank mysql_w6ri7r, Branch pagespeed-deploy.

## Befund

Die OpenSearch-Verbindung funktioniert lesend. Der bestätigte Projektcontainer meldet für beide Magento-Suchaliase HTTP 404 mit index_not_found_exception. Die Kategorie Topfmagnete zeigt in beiden Store-Views null Karten bei HTTP 200. Die Datenbank liefert je 21 sichtbare und aktive Produkte mit Website-Zuordnung, Lagerstatus und Gastpreisindex. Die Suchseite zeigte ebenfalls keine Produktkarten.

| Kategorie | Sichtbare SQL-Einträge DE und EN | Frontend vor Reparatur |
|---|---:|---|
| Topfmagnete und Flachgreifer | 21 je Ansicht | 0 mobil und Desktop |
| Magnetfolien | 16 je Ansicht | Keine separate P0-Zählung |
| Whiteboards | 10 je Ansicht | Keine separate P0-Zählung |

89 deutsche und 88 englische Kategoriepfade sind in URL-Rewrites erfasst. Der klassische Lagerindex enthält 2.172 vorrätige Zeilen. MSI-Module sind in diesem Projekt deaktiviert. Der Magento-Status valid verdeckt das Fehlen der OpenSearch-Indizes. Die Protokollstichprobe enthielt 40 Treffer für index_not_found_exception.

## Reparaturverlauf

- Die erste Diagnose brach bei der Abfrage einer nicht vorhandenen MSI-Tabelle ab. Die Folgeabfrage prüfte jede Tabelle einzeln.
- Der erste Neuaufbau brach nach der Sicherung ab. Der direkte Magento-CLI-Aufruf erreichte zunächst das PHP-Speicherlimit.
- Mit einem prozessbezogenen Speicherlimit von 1.024 MB erreichte Magento den Schreibvorgang. OpenSearch antwortete mit HTTP 403. Der Erfolg ist offen.
- Die Sicherung var/p0-search-before-20261216-092327.json hält den vorherigen Indexstatus und die fehlenden Suchaliase fest. Es gab keine vorhandenen Suchindizes für einen Snapshot dieser beiden Aliase.
- Die Diagnose- und Reparaturschritte liegen in .github/workflows/p0.yml. Der Magento-Anwendungscode wurde für P0 nicht geändert.

## Nachweise

- [Indexstatus und Kategorien](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/49745348980)
- [Fehlende Aliase und Produktabgleich](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/49745632638)
- [Frontend vor der Reparatur](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/49745817675)
- [Indexaufbau und HTTP 403](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/49763128353)

Neue Lighthouse-Vergleiche setzen gefüllte Produktlisten voraus. Ältere Werte für möglicherweise leere Listen sind eingeschränkt vergleichbar. Die vollständige Funktionsabnahme einschließlich Filterkombinationen, Warenkorb und Magnetfolie 190 steht aus.
