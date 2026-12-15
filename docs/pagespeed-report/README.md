# SCHALLENKAMMER® | PageSpeed-Projektbericht

## 1. Management-Zusammenfassung
Die Originalvorlage ist auf dem Testserver bestätigt. Die authentifizierte Labormessung ist in BASELINE.md dokumentiert. Das mobile Ziel ist offen.

## 2. Projektziel
Pro Seitentyp über 91 Punkte auf Mobilgeräten und Desktop in allen Wiederholungen, ohne Nachteile für Design, Funktion, Bedienbarkeit oder SEO.

## 3. Technische Ausgangslage
[Systemstand, Rückkehrpunkt und Zugriff](BASELINE.md) · [Zeit und Fortschritt](PROGRESS.md)

## 4. Ausgangsmessungen
[Messplan und Status](measurements/baseline.json) · [Einzelwerte](measurements/results.csv). Lighthouse 12.8.2 mit HTTP-Authentifizierung. Fehlende Werte sind keine Nullwerte.

## 5. Identifizierte Performance-Probleme
[Codebefunde](BASELINE.md#prüfhinweise) zeigen mögliche Ursachen. Die tatsächliche Laufzeitwirkung ist offen.

## 6. Priorisierter Maßnahmenplan
[Prüfreihenfolge und Entscheidungskriterien](ROADMAP.md). Die Reihenfolge für Eingriffe folgt erst aus der Baseline.

## 7. Erfolgreiche Optimierungen
[Nachweise](SUCCESSFUL-OPTIMIZATIONS.md). Bislang keine.

## 8. Teilweise erfolgreiche Optimierungen
Keine Bewertung ohne vollständigen Vorher-Nachher-Vergleich.

## 9. Fehlgeschlagene Optimierungen
[Fehlschläge und wirkungslose Änderungen](FAILED-OPTIMIZATIONS.md). Noch keine Eingriffe.

## 10. Zurückgesetzte Änderungen
Der frühere Testbalken wurde vor Projektbeginn entfernt. Er war ein Übertragungstest und zählt nicht als Optimierung.

## 11. Technische Schwierigkeiten und Ursachen
HTTP 401 ohne Anmeldung ist beabsichtigt. Der Messbrowser meldet sich temporär an. Der Zugangsschutz bleibt aktiv.

## 12. Vorher-Nachher-Vergleiche
Je URL und Profil absolute Differenz und relative Änderung der Mediane ausweisen. Bei einem Ausgangswert von null entfällt die relative Änderung. Zusätzlich Streuung und Einzelwerte vergleichen.

## 13. Entwicklung der Performance-Werte
B0 ist der erste Messpunkt. [Änderungsprotokoll](CHANGELOG.md)

## 14. Funktionstestergebnisse
[Testmatrix](FUNCTIONAL-TESTS.md)

## 15. Arbeitsaufwand und Projektfortschritt
[Aufwand nach Phase](PROGRESS.md)

## 16. Noch offene Maßnahmen
Erweiterte Sichtprüfung, Ursachenanalyse und zunächst eine isolierte Änderung.

## 17. Risiken und technische Einschränkungen
Abweichende Cache-Treffer, wechselnde Runner und gesperrte Fremdressourcen können Messwerte verzerren. Messungen mit unterschiedlichen Bedingungen getrennt halten.

## 18. Empfehlungen für den späteren Live-Rollout
Keine Freigabe. Nur einzeln belegte Änderungen nach unabhängiger Prüfung, separater Genehmigung und getestetem Rückweg übernehmen. Keine Testumgebungs-URLs oder Zugangsdaten übertragen.

## 19. Abschließendes Fazit
[Stand der Abnahmekriterien](FINAL-REPORT.md)
