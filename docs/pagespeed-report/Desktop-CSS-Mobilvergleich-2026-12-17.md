# Desktop-Stylesheet im mobilen Browservergleich

Die mobile Prüfung hielt nur das vorhandene Desktop-Stylesheet zurück. Beim Wechsel auf eine passende Desktop-Breite wurde dieselbe Datei aktiv. Alle Läufe prüften den sichtbaren Seiteninhalt, die Produktlinks und die Position der ersten Produktkarten. Das Experiment änderte keine Shopdateien.

| Seite bei 412 CSS-Pixeln | CSS-Abrufe Original → Kandidat | LCP-Median | Blockierzeit langer Aufgaben, Median |
|---|---:|---:|---:|
| Topfmagnete DE | 1 → 0 | 1,26 → 1,08 s | 198 → 144 ms |
| Suche EN | 1 → 0 | 1,25 → 1,48 s | 25 → 74 ms |

Die englische Suche war mit dem Kandidaten in allen drei Vergleichspaaren langsamer beim LCP. Das ausgelassene Stylesheet spart zwar rund 38 kB bei kleinem Viewport, die Variante wird aufgrund dieser Verschlechterung nicht ausgerollt. Die Zahlen stammen aus einem Vergleich mit abgefangener HTML-Antwort und sind keine reguläre Lighthouse-Abnahme.

[Browservergleich](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50081624909)
