# PT Sans auf Produktseiten

Im authentifizierten Browservergleich vom 17.12.2026 wurden bei zwei Produktseiten ausschließlich die Antworten für PT Sans Regular und Bold ausgetauscht. Pro Seite und Profil lief Lighthouse dreimal je Variante. Die HTML- und CSS-Dateien sowie die Shop-Installation blieben unverändert.

Die WOFF2-Dateien waren zusammen 80.152 Bytes kleiner (25,9 %). Beide Schnitte behielten ihre Glyphenumrisse und Metriken. Im Browser war die Textbreite für den Prüfsatz mit deutschen Sonderzeichen und Ziffern in allen 24 Läufen identisch.

| Seite | Profil | WOFF, drei Scores | WOFF2, drei Scores | Median LCP WOFF → WOFF2 |
|---|---|---|---|---|
| Magnetfolie 190 DE | Mobil | 60, 73, 71 | 76, 64, 76 | 4,71 → 4,25 s |
| Magnetfolie 190 DE | Desktop | 96, 96, 96 | 95, 96, 96 | 0,98 → 0,94 s |
| Ampeln EN | Mobil | 68, 64, 67 | 52, 72, 60 | 4,77 → 6,93 s |
| Ampeln EN | Desktop | 97, 97, 96 | 98, 98, 97 | 1,00 → 0,94 s |

Die Variante blieb im Shop unveröffentlicht. Auf Ampeln EN fiel die mobile Wertung in zwei Vergleichspaaren, obwohl die Schriften weniger Bytes übertragen. Die Desktop-Werte blieben in beiden Varianten über 92. Die künstlich ausgetauschten Schriftantworten dienen dem relativen Vergleich. Für die Abnahme sind reguläre authentifizierte Shopaufrufe erforderlich.

[GitHub-Actions-Lauf](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50066337921) · [24 Einzelmessungen](produktseiten-schriftvergleich-2026-12-17.csv)
