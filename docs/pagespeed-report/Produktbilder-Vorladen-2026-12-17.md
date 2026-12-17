# Ladepriorität des Hauptbilds auf Ampel-Produktseiten

Am 17.12.2026 verglich Lighthouse die unveränderte HTML-Antwort mit einer Variante, die das ursprüngliche Magento-Hauptbild im Dokumentkopf zum priorisierten Laden anmeldet. Die bestehende Galerie und ihre Bilddateien blieben gleich. Getestet wurden beide Sprachen jeweils mobil und Desktop mit drei Läufen je Variante.

| Seite | Profil | Original, drei Scores | Preload, drei Scores | LCP-Median Original → Preload |
|---|---|---|---|---|
| Ampeln DE | Mobil | 37, 65, 64 | 64, 66, 63 | 5,83 → 5,92 s |
| Ampeln DE | Desktop | 79, 89, 87 | 89, 86, 89 | 1,58 → 1,47 s |
| Ampeln EN | Mobil | 63, 64, 63 | 42, 54, 64 | 5,88 → 6,01 s |
| Ampeln EN | Desktop | 91, 88, 89 | 88, 88, 91 | 1,44 → 1,49 s |

Ein früherer Anforderungsbeginn verkürzte die mobile Darstellung nicht zuverlässig. Auf Ampeln DE lag der Anforderungsbeginn mit Preload in zwei von drei mobilen Paaren früher. In denselben Paaren endete die Anfrage einmal früher und einmal später. Auf Ampeln EN waren Anforderungsbeginn und Übertragungsende ebenfalls uneinheitlich. Der Versuch wurde im Browser durchgeführt. Die HTML-Navigation war für beide Varianten abgefangen, daher gelten die absoluten Werte ausschließlich für diesen Vergleich.

Der Preload wurde nicht in Magento aktiviert. Die browserseitige Folgeprüfung misst den Wechsel vom HTML-Platzhalter zum Fotorama-Bild auf dem unveränderten Shop.

[GitHub-Actions-Lauf](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50066730709) · [24 Einzelmessungen](produktbilder-vorladen-2026-12-17.csv)
