# Verlustfreies WebP für das erste englische Suchergebnis

Das beobachtete LCP-PNG wurde bei gleicher Auflösung von 285 × 214 Pixeln verlustfrei von 65.419 auf 37.494 Bytes komprimiert. Die Einsparung beträgt 27.925 Bytes beziehungsweise 42,7 %. Die dekodierten RGBA-Pixel und Farbprofil-Daten sind gleich. Im Browser blieben Bildposition, Größe, Pixel, Alternativtexte und Zieladressen aller 36 Karten gleich. Beide Profile forderten genau ein WebP an. Das ursprüngliche PNG blieb im HTML als Fallback. [Paritätsprüfung](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50286151737)

Commit `6a286a244` installierte die Bilddatei und die eng begrenzte Änderung in `PagespeedCriticalWhiteboards.php`. Sie galt nur für das erste passende Kartenbild der regulären englischen Suche und überprüfte den Originalhash. Die Server-Prüfsummen und die authentifizierte Auslieferung wurden bestätigt. Das Serverbackup liegt unter `var/codex-50286553753-search-webp.bak`. Alle vier Sprach-/Gerätekombinationen bestätigten die 16 Kartenansichten, den erwarteten Bildabruf sowie Suche, Filter und Rücksetzen. Der Passwortschutz blieb aktiv. [Deployment und Nachmessung](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50286553753)

| Profil | Score vorher → nachher | LCP vorher → nachher | TBT vorher → nachher |
|---|---:|---:|---:|
| Mobil | 87 → 84 | 3,26 → 3,34 s | 209 → 237 ms |
| Desktop | 96 → 98 | 1,27 → 0,89 s | 15 → 0 ms |

Je Profil lagen drei Läufe vor. Auf Mobil lauteten die Einzelwerte vorher 87/87/83 und nachher 84/87/78. Die mobile TTFB stieg im Median um rund 32 ms, daher lässt sich die Veränderung des LCP nicht eindeutig dem Bildformat zuordnen. In dieser Messreihe steht der geringeren Datenmenge kein mobiler Geschwindigkeitsgewinn gegenüber. Die WebP-Einbindung wurde mit Git-Commit `f90d2df6f` zurückgenommen. Die bestehende hohe Anfragepriorität des ursprünglichen Bildes bleibt erhalten. Der geprüfte WebP-Dateiname bleibt als unreferenziertes Artefakt im Testprojekt. [Einzelwerte vorher](measurements/search-webp-native-before.csv) · [Einzelwerte nachher](measurements/search-webp-native-after.csv) · [Vergleich](measurements/search-webp-native-comparison.csv) · [Rücknahme](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50287338463)
