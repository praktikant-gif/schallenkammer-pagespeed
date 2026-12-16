# Arbeitsstand und Aufwand

Bestandsaufnahme am 15.12.2026 laut GitHub von 14:54:18 bis 14:55:09 UTC, 51 Sekunden Joblaufzeit inklusive CLI-Vorbereitung. Lighthouse B0 lief am selben Tag von ca. 15:03 bis 15:12 UTC einschließlich paralleler Jobs. Menschliche Arbeitszeit ist daraus nicht ableitbar.

Vorläufiger Planungskorridor in Personenstunden für eine erste vollständige Runde mit acht Seitentypen und einer begrenzten Zahl isolierter Eingriffe. Die messwertbasierte Gesamtschätzung folgt nach B0. Weitere Iterationen und Wartezeiten sind offen.

|Phase|Stunden|Stand|
|---|---:|---|
|Ausgangsanalyse|5–9|Inventar und 60 Messungen vorhanden|
|Technische Ursachenanalyse|6–12|Quellcodeprüfung begonnen|
|Kurzfristige Optimierungen|3–6|Ursachenprüfung läuft|
|JavaScript|8–20|offen|
|CSS|6–14|offen|
|Server und Magento|6–18|offen|
|Bilder und Schriften|5–12|offen|
|Funktionstests|8–16|offen|
|Abschlussmessungen|3–7|offen|
|Dokumentation|4–8|begonnen|
|Gesamt|54–122|vorläufig|

Mindestens 48 gültige Einzelläufe pro vollständiger Runde. Für jeden weiteren Pfad sechs zusätzliche Läufe. Nach der ersten Serie tatsächliche Laufdauer, Wiederholungsbedarf und betroffene Templates für die Neuschätzung verwenden.

## V4 · 16. Dezember

78 B1-Läufe auf 13 URLs abgeschlossen. Kein mobiler B1-Median erreicht 92. 153 Kategoriepfade geprüft und gemäß Magento-Anzeigemodus und Aktivstatus eingeordnet. Gastwarenkorb und Checkout-Einstieg auf beiden Profilen bestätigt. Neuaufbauten wenden den OpenSearch-Patch über Composer-Skripte an.

Die aktuelle Arbeit umfasst den Lighthouse-Vergleich für das kleinere Glassboards-Hintergrundbild, den Linkabgleich für den nächsten Backend-Versuch und die offene Sollregel für Magnetfolie 190.

P02 ist nach der Nachmessung abgeschlossen und vorläufig beibehalten. 18 vergleichbare Einzelmessungen liegen vor. Die Kaufbarkeitsregel von Magnetfolie 190 und stabile 92 Punkte mobil stehen offen. Die nächste isolierte Maßnahme benötigt ein CPU-Profil für die Listen und einen Reproduktionstest unter gleichen Bedingungen.

RequireJS-Kandidat getestet und mangels konsistentem Nutzen zurückgestellt. Variante Magnetfolie 190 in DE vollständig für das sichtbare Anfrageverhalten geprüft. Glassboards-Mobiloptimierung G5 befindet sich im Deployment- und Messzyklus.

G5 ist erfolgreich übertragen und bestätigt. Die direkte Folgeprüfung zeigt bei Glassboards bessere Mobilwerte gegenüber G4, der Zielwert 92 bleibt offen. Die drei direkten TTFB-Paare pro Kategorie sind unter measurements/category-cache-pairs.csv gesichert.

P02b und P03 sind vollständig gemessen und wegen uneinheitlicher bzw. schwächerer Mobilwerte zur Rücknahme entschieden. Je 18 Vergleichsläufe samt CSV. Full Page Cache und Block-Cache sind in Magento aktiviert. Die Cache-Paare belegen schnellere Wiederholungsabrufe, der individuelle Cache-Treffer bleibt ohne Debug-Header offen.
