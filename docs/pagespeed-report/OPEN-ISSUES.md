# Offene Befunde

- RequireJS. Der Entwurf zeigt keinen über die Profile belastbaren TBT-Vorteil. Einen Folgetest mit regulär komprimierter Netzauslieferung getrennt von Browser-Interception messen.
- Magnetfolie 190. Anfrageliste für alle fünf Varianten bestätigt. Die vorgesehene Gast-Kaufbarkeit ist fachlich offen. Keine Änderung an Produktdaten.
- Das Ziel stabiler 92 Punkte mobil und Desktop ist weiterhin offen.
- Glassboards G5 verbessert den mobilen Median gegenüber G4, zeigt aber weiterhin einen einzelnen 50-Punkte-Lauf mit über drei Sekunden TBT. Ursachen und Reproduzierbarkeit prüfen.
- Kategorie-TTFB. Neue Probe-URLs waren auf allen drei Seiten deutlich langsamer als Wiederholungen. Cache-Hits sind anhand der HTTP-Header nicht nachgewiesen.
- Die zwei Backend-Varianten bestanden die Funktionsprüfungen, aber nicht die mobile Performance-Abnahme. Die nachfolgenden Maßnahmen sollen Mobil-CPU und Ressourcenstart getrennt vom PHP-Rendering untersuchen.
