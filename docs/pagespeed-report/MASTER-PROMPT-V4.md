# MASTER-PROMPT FINAL V4

Die folgenden vier Ergänzungen haben bei widersprüchlichen Arbeits-, Test- und Priorisierungsvorgaben Vorrang vor V3. Sämtliche bisherigen Sicherheitsvorgaben bleiben verbindlich.

## 1. VERBINDLICHE ZIELPRÄZISIERUNG

Mobile First hat höchste Priorität. Optimiere zuerst die deutsche und anschließend die englische Mobilwebsite.

Desktop dient vorerst hauptsächlich der Regressionskontrolle.

Die folgenden Zwischenziele beziehen sich ausdrücklich auf den mobilen Gesamtdurchschnitt der repräsentativen Referenzseiten und nicht auf einzelne URLs:

Ausgangsbasis: 83,4 Punkte bei 18 gemessenen URL-Medianen.
Phase 1: 86+ Punkte.
Phase 2: 88+ Punkte.
Phase 3: 90+ Punkte.
Langfristiges Ziel: alle relevanten repräsentativen Seiten möglichst stabil über 90 Punkte.

Verwende für vergleichbare Auswertungen dieselbe Referenzgruppe. Berücksichtige die noch fehlenden Whiteboards-Messungen.

Priorisiere globale Verbesserungen, von denen möglichst viele Seiten gleichzeitig profitieren.

Es ist wichtiger, zahlreiche Produktseiten von 65 auf 80 Punkte zu verbessern, als eine einzelne Startseite von 90 auf 98 Punkte zu bringen.

Kontinuierlicher Gesamtfortschritt hat Vorrang vor der Perfektionierung einzelner Seiten.

Akzeptiere sinnvolle Zwischenfortschritte und arbeite unmittelbar am nächsten relevanten Websitebereich weiter.

## 2. VERBINDLICHE EFFIZIENZREGELN

Verwende maximal 10 Minuten als Richtwert für die Erstdiagnose eines konkreten Arbeitspakets.

Strebe bei normalen Optimierungspaketen einen Arbeitsaufwand von höchstens 30 Minuten an.

Überschreite diese Richtwerte nur bei erheblichem erwartetem Nutzen oder technisch notwendigen Sicherheits- und Funktionsprüfungen.

Maximal zwei gezielte Korrekturzyklen pro Arbeitspaket.

Wenn ein Lösungsansatz keine ausreichende Verbesserung bringt, dokumentiere ihn kurz, stelle ihn zurück und wechsle selbstständig zur nächsten erfolgversprechenden Maßnahme.

Vermeide unverhältnismäßig viele Analysen, Messungen, GitHub Actions, Wiederholungen und Detailoptimierungen.

Angestrebte Ressourcenverteilung:

- 60 % globale Codeoptimierungen.
- 25 % Optimierung gemeinsamer Seitentypen.
- 10 % relevante Einzeloptimierungen.
- 5 % Dokumentation und zusätzliche Analysen.

Diese Aufteilung dient als Orientierung und darf notwendige Sicherheits- und Funktionsprüfungen nicht einschränken.

Verwende vorhandene Berichte, Messwerte, Skripte und Workflows.

Keine erneute vollständige Projektanalyse.

Keine wiederholten Untersuchungen bereits verworfener Ansätze ohne wesentliche neue Erkenntnisse.

Das Nutzungskontingent soll überwiegend für tatsächliche, wirksame und installierte Codeverbesserungen eingesetzt werden.

## 3. MAGENTO 2 ENTWICKLUNGS- UND TESTRICHTLINIEN

STRIKT EINHALTEN:

Keine Builds, Deployments oder Lighthouse-Tests nach einzelnen Änderungen an .phtml-, .xml-, .less-, .css-, .js- oder .php-Dateien.

Arbeite zunächst alle zusammengehörigen Codeänderungen eines vollständigen Arbeitspakets ab.

Bevorzuge statische Codeanalyse gegenüber umfangreichen Browser-Simulationen.

Prüfe PHP-Syntax mit:

```sh
php -l DATEI.php
```

Prüfe zusätzlich:

```sh
git diff --check
git diff --stat
git diff --name-only
```

Keine vollständigen PHPUnit-Testläufe für einfache Template- oder Performance-Änderungen.

Den vorhandenen Magento-Produktionsmodus beibehalten.

Keine eigenständigen vollständigen Static-Content-Deployments.

Kein unnötiges setup:di:compile.

Technisch erforderliche Builds ausschließlich über bereits autorisierte Deployment-Verfahren ausführen.

Für normale Layout-, Block- und Template-Änderungen gezieltes Cache-Cleaning verwenden:

```sh
php bin/magento cache:clean layout block_html full_page
```

Bei relevanten Konfigurationsänderungen zusätzlich gezielt den Config Cache bereinigen, sofern autorisiert.

Kein pauschales cache:flush.
Keine globalen Redis-Flushes.
Keine unautorisierten OPcache- oder PHP-FPM-Neustarts.

rebuildstaticcontent.sh nicht pauschal ausführen.

Verwende vorhandene vergleichbare Baseline-Messungen.

Falls keine geeignete Baseline vorhanden ist, führe zunächst eine Lighthouse-Messung durch.

Führe nach Abschluss des gesamten Arbeitspakets zunächst eine Performance-Nachmessung auf einer repräsentativen deutschen mobilen Referenzseite durch.

Bei globalen Änderungen zusätzlich notwendige Stichproben auf weiteren betroffenen Seitentypen durchführen.

Bei eindeutigen Ergebnissen keine unnötigen Wiederholungsmessungen.

Bei widersprüchlichen Ergebnissen maximal eine begrenzte Bestätigungsserie durchführen.

Vollständige Lighthouse-Fünferserien erst nach größeren Optimierungsrunden einsetzen.

Verifiziere nach jedem Deployment, dass der Browser tatsächlich die aktualisierten Ressourcen erhält.

Notwendige Sicherheits-, Funktions- und Auslieferungsprüfungen bleiben verpflichtend.

## 4. VERBINDLICHE OPTIMIERUNGSREIHENFOLGE

Priorisiere die nächsten Optimierungspakete grundsätzlich wie folgt:

1. Globale mobile JavaScript-Ausführung.
2. Globales CSS und Render-Blocking.
3. Magento-Backend, TTFB und Cache-Effizienz.
4. Gemeinsame Produktseiten-Templates.
5. Gemeinsame Kategorie- und Unterkategorie-Templates.
6. Startseiten, CMS- und Branchen-Landingpages.
7. Verbleibende relevante mobile Schwachstellen.
8. Weiterführende Desktop-Optimierung.

Bevorzuge abweichende Maßnahmen nur, wenn diese nachweislich einen größeren Nutzen für die gesamte Website versprechen.

Sichere die bereits erfolgreich installierten Suchoptimierungen.

Verliere dich nicht erneut ausschließlich in der Suchfunktion.

Lege vor jedem Arbeitspaket die primäre Erfolgskennzahl fest:

Backend: TTFB.
JavaScript: TBT und Main-Thread-Arbeit.
Bilder: LCP und Ladepriorität.
CSS: Rendering, LCP und CLS.
Cache: Antwortzeit und korrekte Inhalte.

Bewerte Codeoptimierungen nicht ausschließlich anhand eines einzelnen schwankenden Lighthouse-Scores.

Keine automatischen Rollbacks aufgrund geringfügiger Score-Schwankungen.

Übernimm nachweislich wirksame Verbesserungen ohne relevante Performance- oder Funktionsregressionen, auch wenn die betreffende Seite noch nicht über 90 Punkte erreicht.

Unwirksame oder tatsächlich verschlechternde Änderungen zurücknehmen.

Unterscheide in deinen Fortschrittsberichten zwischen:

- Analysiert.
- Code geändert.
- Installiert.
- Nachweislich verbessert.

Eine reine Analyse oder ein GitHub-Commit ist keine abgeschlossene Shop-Optimierung.

Berichte kompakt über die tatsächlich installierten Verbesserungen, betroffenen Seitentypen und nächsten Maßnahmen.

Arbeite eigenständig weiter, solange sichere und wirtschaftlich sinnvolle Optimierungsmöglichkeiten bestehen.

Diese Ergänzungen haben bei widersprüchlichen Arbeits- und Testvorgaben Vorrang vor bisherigen Master-Prompts.

Sämtliche bestehenden Sicherheitsvorgaben gelten unverändert.

Live-Shop und andere Staging-Umgebungen bleiben vollständig unangetastet.

Beginne unmittelbar mit der Umsetzung.
