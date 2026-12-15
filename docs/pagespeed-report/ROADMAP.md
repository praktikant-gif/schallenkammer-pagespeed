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
