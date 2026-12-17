# RequireJS-Statistik im Browser-Leerlauf

Der Browser-Versuch sammelte RequireJS-Diagnosestatistik während des Seitenstarts im Speicher und schrieb sie erst nach Abschluss des Ladevorgangs im Leerlauf. Unmittelbare Statistikabfragen, die Sicherung bei `pagehide` und das Löschen der Statistik bestanden die lokalen Tests.

Der Vergleich verwendete in beiden Varianten unkomprimierte, im Testbrowser bereitgestellte Antworten. Die absoluten Lighthouse-Werte entsprechen daher keiner Messung der regulären Netzauslieferung. GitHub Actions meldete alle vier Jobs erfolgreich. Von den 24 Kontroll- und Testläufen waren 16 Lighthouse-Ergebnisse im Annotationsabruf verfügbar. Die Produktkarten blieben mit 21 Einträgen und identischen, je Sprache geprüften Linksignaturen erhalten.

| Topfmagnete | Punkte Median Kontrolle | Punkte Median Versuch | TBT Median Kontrolle | TBT Median Versuch |
|---|---:|---:|---:|---:|
| DE mobil | 64,50 | 53,00 | 165,5 ms | 160,5 ms |
| DE Desktop | 76,50 | 76,50 | 34,5 ms | 24,0 ms |
| EN mobil | 55,00 | 63,00 | 336,5 ms | 365,0 ms |
| EN Desktop | 82,00 | 70,00 | 21,0 ms | 185,5 ms |

Der Versuch reduzierte die gemessenen Zugriffe auf den lokalen Speicher von 249 auf zwei Lese- und von 249 auf zwei Schreibvorgänge. Die anderen Performancewerte zeigen keinen durchgängigen Vorteil. Die Änderung bleibt ein Browser-Versuch und wurde auf Mittwald nicht aktiviert.

[GitHub-Actions-Vergleich](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50050047781)
