# WOFF2-Schriftversuch auf der englischen Startseite

Der Versuch ersetzte fünf geladene Glober- und PT-Sans-Dateien durch WOFF2. Der Workflow verglich die Kandidaten mit den aktuell vom isolierten Shop ausgelieferten Schriften. Die fünf Vergleiche der Glyphenkonturen und Metriken bestanden. Die Browserdiagnose bestätigte die WOFF2-Abrufe. Die gesamten Schrifttransfers sanken im mobilen Lighthouse-Median von 766.229 auf 479.190 Byte.

| Profil auf der englischen Startseite | Hero-Fix | Mit WOFF2 |
|---|---:|---:|
| Mobil, Punkte im Mittel | 84,33 | 59,33 |
| Mobil, LCP-Median | 3,65 s | 5,54 s |
| Mobil, TBT-Median | 51 ms | 511 ms |
| Desktop, Punkte im Mittel | 92,00 | 92,67 |

Je Seite und Profil wurden drei authentifizierte Läufe gemessen. Die mobile Kontrollseite auf Deutsch fiel zugleich um 2,33 Punkte. Die CPU-Arbeit auf der englischen Startseite nahm im WOFF2-Versuch deutlich zu. Diese Läufe zeigen den beobachteten Rückgang, die auslösende CPU-Arbeit ist noch nicht identifiziert.

Der Shop-Funktionstest bestätigte Slider und Suche in beiden Sprachen und Profilen. Wegen der mobilen Regression wurde der PHP-Stand mit dem Banner-Fix wiederhergestellt. Die Serverprüfung bestätigte die Datei bytegenau. Die fünf Versuchsdateien wurden aus dem aktiven Git-Branch entfernt. Der wiederhergestellte CSS-Stand verweist auf die ursprünglichen Schriften.

Nach der Rücknahme stieg der englische Mobil-Durchschnitt auf 76,00 Punkte und der LCP-Median sank auf 3,97 s. Desktop erreichte im Mittel 97,67 Punkte. Die deutsche Kontrolle fiel gleichzeitig mobil von 88,00 auf 76,33 Punkte. Die Unterschiede zwischen den Messreihen bleiben relevant für die nächste CPU-Analyse.

[WOFF2-Versuch](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50046804141) · [Rücknahme und Nachmessung](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50047605497)
