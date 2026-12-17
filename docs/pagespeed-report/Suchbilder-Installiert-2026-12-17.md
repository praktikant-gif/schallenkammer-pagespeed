# Suchbilder im isolierten Shop

Die regulären authentifizierten Fünferserien nach Installation bestätigen die Verbesserung auf beiden Suchseiten. Die Vergleichsbasis ist der unmittelbar vorher gemessene Shopstand mit identischem Suchbegriff, Browserprofil und Lighthouse-Setup.

| Seite | Profil | Punkte Mittel vorher → nachher | Nachher Min–Max | LCP-Median vorher → nachher |
|---|---|---|---|---|
| Suche DE | Mobil | 58,0 → 71,4 | 54–80 | 7,97 → 3,16 s |
| Suche EN | Mobil | 63,2 → 85,2 | 77–88 | 7,75 → 3,23 s |
| Suche DE | Desktop | 95,2 → 96,2 | 95–97 | 1,48 → 1,24 s |
| Suche EN | Desktop | 94,8 → 98,6 | 98–99 | 1,45 → 0,83 s |

Desktop erreicht in allen zehn Läufen mindestens 92 Punkte. Mobil bleibt die Schwelle offen. Die mediane Total Blocking Time lag nach der Installation bei 456 ms in DE und 206 ms in EN. Der nächste Diagnosezyklus untersucht JavaScript- und Rendering-Kosten bei regulären authentifizierten Seitenaufrufen. Historische Live-Shop-Messdaten vom 14.08.2026 dienen als Diagnosehinweis, die Vergleichsbasis für Änderungen bleibt der isolierte Shop.

Die Suchtests bestanden in beiden Profilen und Sprachen. Sie bestätigten 36 Treffer, zwei sofort geladene Bilder, 34 weiterhin verzögert geladene Bilder sowie Filterung und Wiederherstellung der Treffer. Die Ziel- und Prüfsummenkontrollen, das Backup und der Passwortschutz wurden im Workflow bestätigt.

[Installation und Nachmessung](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50069806187) · [Einzelmessungen](suchbilder-installiert-2026-12-17.csv) · [Vergleich](suchbilder-installiert-vergleich-2026-12-17.csv)
