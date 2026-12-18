# Fehlgeschlagene und zurückgenommene Optimierungen

## Kompakte, vollständige Altimage-Datensätze

Die Auslieferung kompakterer, inhaltlich identischer Bildmetadaten reduzierte das modellierte gzip-HTML um rund 10 kB pro regulärer Suchantwort. Die mobile Kurzserie zeigte niedrigere Mediane und einen höheren LCP in beiden Sprachversionen. Das ursprüngliche Template wurde bytegenau wiederhergestellt. [Messwerte und Rücknahme](Suchantwort-und-Altimage.md)

## Verlustfreies WebP für die englische Suche

Die verlustfreie Bilddatei war um 27.925 Bytes kleiner, die mobile Kurzserie fiel nach der Installation jedoch von 87 auf 84 Punkte und der LCP stieg um 73 ms. Desktop verbesserte sich um zwei Punkte. Die Maßnahme wurde wegen des mobilen Ergebnisses zurückgenommen und die ursprüngliche Serverdatei bestätigt. Die Testergebnisse belegen keinen isolierten kausalen Effekt des Dateiformats auf den LCP. [Messwerte und Rücknahme](WebP-Suchbild.md)

## Bildmetadaten der gefilterten Suche

Die Magento-Suche übertrug vier JavaScript-Maps mit je 2.172 Katalogprodukten. Ein Browserversuch mit drei gepaarten Durchläufen je Sprache bestätigte identische Bild-URLs, Alternativtexte und Produktlinks nach Entfernen der Maps im Testbrowser. Die modellierte gzip-Größe des HTML sank um 40.033 Bytes (DE) bzw. 40.483 Bytes (EN). Das ist ein Labornachweis des möglichen Einsparpotenzials. [Inventur](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50278306631) · [A/B-Versuch](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50278612449)

Commit `471dccdf3` begrenzte die Daten auf Produkte der geladenen Standard-Ergebnisliste. Die Installation auf `p-btsd26` und der Serverhash sind bestätigt. Das Original-Backup liegt unter `var/codex-50279316114-altimage-filter.bak`. Alle 16 Kartenansichten und die Filter- und Rücksetztests entsprachen der Referenz. Die reguläre Suche behielt ihre bisherigen Bilddaten. Die kombinierte Prüfung auf Bildsignatur und tatsächliche Begrenzung schlug in allen vier Profilen auf der gefilterten Suche fehl. Die Annotationsdaten unterscheiden die fehlgeschlagenen Einzelbedingungen nicht. Der vollständige Logdownload war aus diesem Executor mit HTTP 403 gesperrt. Der Lighthouse-Job wurde infolge der Browserprüfung übersprungen. [Versuchsinstallation](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50279316114)

Commit `5a96e8958` stellt die ursprüngliche Blockdatei wieder her. Rücknahme auf Mittwald per SHA-256 bestätigt. Das Backup des Versuchstands liegt in `var/codex-50279704040-altimage-filter-rollback.bak`. Passwortschutz (HTTP 401) und alle 16 Kartenansichten bestanden. Nach der Rücknahme ergaben zwölf Lighthouse-Läufe die Mediane DE 81 mobil und 97 Desktop sowie EN 78 mobil und 94 Desktop. Ein gültiger EN-Mobillauf lag bei 52. Die Werte beschreiben den wiederhergestellten Stand. [Einzelwerte](measurements/altimage-filter-rollback.csv) · [Vergleich zum letzten wiederhergestellten Stand](measurements/altimage-filter-rollback-comparison.csv) [Rücknahme](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50279704040)

## Autocomplete-URL-Auflösung

Die gebündelte Auflösung sparte in isolierten Paarmessungen Zeit und lieferte dieselben URLs. Nach der Installation waren die Lighthouse-Mediane in allen vier gefilterten Stichproben niedriger. Wegen schwankender Serverantwortzeiten bleibt die Ursache der Verschlechterung offen. Commit `cb22eddbc` stellte den früheren Code wieder her. [Nachmessung](measurements/autocomplete-lighthouse-restored.csv) · [Rücknahme](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50277445509)
