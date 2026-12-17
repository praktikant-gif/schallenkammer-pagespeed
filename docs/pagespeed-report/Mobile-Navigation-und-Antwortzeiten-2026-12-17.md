# Mobile Navigation und technische Ausgangslage

Die Messungen verwenden die isolierte, passwortgeschützte PageSpeed-Instanz. Der historische Bericht vom 14.08.2026 liefert Hinweise zu Antwortzeiten und Ladeverzögerungen. Für aktuelle Vergleiche gelten die authentifizierten Messungen und der am 17.12.2026 bestätigte Shopstand.

## Ablaufmessung

Der Browser verwendete einen mobilen Viewport mit vierfacher CPU-Drosselung. Die Werte stammen aus je einem Ablauf pro Sprache. Suche, Filter und Zurücksetzen messen die Dauer der Navigation zum jeweiligen Ergebnis bis zur sichtbaren Produktliste. Nur bei der Produktdetailseite beginnt die Messung mit einem tatsächlichen Klick. Die Werte sind keine INP-Messungen.

| Schritt bis zum sichtbaren Inhalt | Deutsch | Englisch |
|---|---:|---:|
| Startseite | 3,72 s | 3,70 s |
| Suchergebnisse „Magnet“ | 4,93 s | 4,57 s |
| Gefilterte Ergebnisse | 4,32 s | 4,76 s |
| Wiederhergestellte Ergebnisse nach Filter-Reset | 2,53 s | 2,62 s |
| Produktdetail nach Klick auf den Treffer | 4,68 s | 5,33 s |

Filterung und Zurücksetzen änderten beziehungsweise stellten die erwarteten Produktlinks in beiden Sprachen wieder her. Der erste Filteraufruf erhielt das erste Antwortbyte nach 1,68 s (DE) und 2,19 s (EN). Beim Zurücksetzen lag der Wert bei 0,30 s und 0,33 s. Die Einzelmessung ist ein Hinweis für weitere Vergleiche. Sie erlaubt keine Zuordnung zur Datenbank, zu OpenSearch oder zum Cache.

## Antwortzeiten und Initialisierung

40 authentifizierte GET-Anfragen mit jeweils neuem TLS-Aufbau ergaben pro Route einen Median von 297–361 ms zwischen Ende des TLS-Aufbaus und dem ersten Antwortbyte. Alle Aufrufe waren erfolgreich. Keine Antwort legte den Magento-Cache-Status offen. Die Zeit nach TLS umfasst Netzwerk und Verarbeitung.

Im mobilen Such- und Katalog-HTML stehen pro konfigurierbarem Treffer eigene Magento-Initialisierungen. Die native Prüfung fand 72 Optionen in der deutschen Suche, 167 in der englischen Suche und 149 in Magnetfolien DE. Beim Erfassen des Anfangszustands lag keine dieser Optionen im sichtbaren Bereich. Die Produktdetailseite besitzt zusätzliche Variantenaktionen und einen Bereich für abhängige Attribute. Diese Komponenten gehören nicht zum derzeitigen Browserversuch auf der Suche.

- [Mobile Ablaufmessung](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50076350178)
- [Antwortzeitmessung](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50076200044)
- [Varianten und Initialisierungen](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50076589079)
- [CPU-Profil der mobilen Suche](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50075395567)
- [Vergleich der Varianteninitialisierung im Browser](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50076875383)
