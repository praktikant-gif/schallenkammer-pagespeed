# Prüfprioritäten vor der Messung

Die Prioritäten beziehen sich auf die Untersuchung. Der Nutzen ist eine Hypothese. Über die Umsetzung entscheiden gemessener Engpass, Regressionsrisiko und der Vergleich zur Streuung von B0.

|Horizont / ID|Hypothese und Seitentyp|Nutzen bei Bestätigung|Aufwand / Risiko|Voraussetzung und Rückweg|
|---|---|---|---|---|
|Kurz P1|Bildprioritäten für Startseite, Sondermagnete und Galerie abstimmen|Früherer LCP durch kürzere Ladeverzögerung|klein / gering|LCP-Bild und Netzwerkspur belegen Fehlpriorisierung. Einzelnes Layout zurückspielen|
|Kurz P2|Schrift- und Symbolressourcen auf tatsächlichen Bedarf begrenzen|Weniger blockierende Bytes auf allen Seiten|mittel / mittel|Icons und Schriftschnitte in DE und EN testen. CSS-Einbindung wiederherstellen|
|Mittel P3|Critical CSS der drei Sonderpfade nach Abdeckung überprüfen|Kleineres HTML und früherer FCP|mittel / hoch|CSS-Abdeckung auch nach Interaktionen. Plugin und Datei gemeinsam zurücksetzen|
|Mittel P4|Seitenspezifische JS-Initialisierung und lange Tasks prüfen|Weniger TBT auf Kategorie und Produkt|hoch / hoch|Trace, Varianten-, Preis- und Warenkorbtests. Moduländerung einzeln zurücknehmen|
|Strukturell P5|FPC-Misses, Plugin-Ketten, Such- und Datenbankzeiten abgrenzen|Weniger TTFB bei nachgewiesenem Serverengpass|hoch / hoch|Vergleichbarer Cachezustand und isolierte Diagnose. Keine globalen Eingriffe ohne gesicherten Rückweg|

Bei dominanter Serverzeit P5 vorziehen. Pro Iteration nur eine Ursache ändern. Neben der Zielseite eine unveränderte Kontrollseite messen. Bei Defekt sofort zurücksetzen. Einsparungen innerhalb der Ausgangsstreuung bleiben unbewertet.

## Reihenfolge nach B0

1. Anwendungsbeispiele und Magnetfolien zuerst auf verspätete LCP-Erkennung, Bildpriorität und Serverzeit untersuchen. Mobile LCP-Mediane 5,18 und 5,56 Sekunden. Die hohe Streuung verlangt Kontrollläufe vor einem Eingriff.
2. Glassboards mit über 6 MB Bilddaten in einem Desktop-Lauf auf unterhalb des Sichtbereichs sofort geladene Bilder prüfen. Nur bestätigte Nicht-LCP-Bilder für Lazy Loading auswählen. Galerie und Scrollverhalten kontrollieren.
3. Magnetfolie 190 und Ampeln mit 435 bzw. 404 ms mobiler medianer TBT auf lange Tasks bei Galerie und Variantenauswahl prüfen. Keine Verzögerung von Preisen oder Varianten ohne Funktionstests.
4. Unternehmen erreicht auch am Desktop nur 89 im Median. Zuerst Bildentdeckung und Rendering messen. Globale CSS- oder JS-Eingriffe erst nach diesen isolierten Prüfungen.

## Fortsetzung nach RequireJS-A/B

1. Glassboards-Banner kontrolliert nachmessen. G4 bei weiterhin verschlechtertem mobilem LCP zurücknehmen.
2. JavaScript-Optimierung auf tatsächliche Bundle-Größe und die Initialisierung einzelner Komponenten ausrichten. Der Statistik-Patch allein reicht als Hebel nicht aus.
3. Wiederholte Storefront-Antwortzeiten nach Seitentyp untersuchen. Ohne Cache-Status gilt der ermittelte TTFB nur als Browser- und HTTP-Befund.

## Entscheidungsstand nach dem Backend-Vergleich

P02 bleibt als letzter akzeptierter Backend-Stand. P02b und P03 werden wegen der gemessenen Mobilwerte verworfen. Für die nächste Maßnahme eine konkrete JavaScript-Aufgabe oder Ressource isolieren. Bei Cache-Analysen Erstabrufe, Wiederholungen und die Version getrennt ausweisen und während der Zeitmessung keine weiteren Lasttests starten.
