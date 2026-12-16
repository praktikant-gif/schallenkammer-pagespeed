# SCHALLENKAMMER® · Nachtbericht 15./16.12.2026

16.12.2026 06:42 UTC

## Stand der Optimierung

Nach der Unterbrechung sind die mobilen Mediane für Magnetfolien von 67 auf 84 und für Anwendungsbeispiele von 64 auf 90 gestiegen. Die zwei anderen Versuche wurden zurückgenommen. Alle zwölf Browserprüfungen zeigten den Hauptinhalt. Das Ziel über 91 ist offen.


- Startseite · B0 mobil 72 / Desktop 97

- Whiteboards · B0 mobil 89 / Desktop 99

- Magnetfolie 190 · B0 mobil 80 / Desktop 96

- Magnetfolien · B0 mobil 67 / Desktop 99

- Glassboards · B0 mobil 72 / Desktop 93

- Sondermagnete · B0 mobil 87 / Desktop 97

- Ampeln · B0 mobil 79 / Desktop 96

- Unternehmen · B0 mobil 85 / Desktop 89

- Anwendungen · B0 mobil 64 / Desktop 96

- Lean Management · B0 mobil 86 / Desktop 94

Lighthouse 12.8.2 · Median aus je drei Läufen je Gerät. Gleicher Testursprung, HTTP-Schutz aktiv, frisches Browserprofil und ein Vorabruf. Fremdursprünge gesperrt. Keine öffentlichen PSI-Daten. Runner, Netz und FPC-Treffer können variieren.

Abnahme erst bei mehr als 91 Punkten in jeder Wiederholung sowie bestandenen Funktions- und Designprüfungen. Punkteänderungen beziehen sich auf den Median, Prozentangaben auf den Ausgangswert. Kurze Serien zeigen Tendenzen, keine Kausalitätsgarantie.

## L1   /   Früherer Bildabruf

Teilweise erfolgreich

Das KVP-Bild auf Anwendungsbeispiele wurde trotz sichtbarer Position verzögert geladen. Magnetfolien hatte bereits hohe Priorität, aber keinen frühen Preload. Die Serverzeit schwankt stark.

Nur auf beiden Pfaden das jeweilige WebP im Kopf vorladen. Lazy Loading am KVP-Bild durch eager ersetzen. Bilddateien und sichtbare Inhalte bleiben gleich.

- Magnetfolien Mobil 67 → 84    +17 P. (+25.4 %) · LCP ms 5562 → 3161   ·   TBT ms 198 → 150   ·   Bild KiB 121 → 121

- Magnetfolien Desktop 99 → 99    +0 P. (+0.0 %) · LCP ms 755 → 764   ·   TBT ms 0 → 0   ·   Bild KiB 120 → 120

- Anwendungen Mobil 64 → 85    +21 P. (+32.8 %) · LCP ms 5182 → 3286   ·   TBT ms 257 → 208   ·   Bild KiB 150 → 150

- Anwendungen Desktop 96 → 97    +1 P. (+1.0 %) · LCP ms 1262 → 895   ·   TBT ms 0 → 0   ·   Bild KiB 149 → 149

Mobiler Median der LCP-Ladeverzögerung auf Anwendungen von 730 auf 36 ms. Ein Lauf mit 49 Punkten bleibt im Ergebnis. Magnetfolien profitierte zugleich von 689 statt jetzt 329 ms Serverantwortzeit. Effekt nicht vollständig isoliert. Beide Änderungen vorläufig beibehalten.

Beide Profile: LCP-Bilder geladen, Preload vorhanden, Navigation und Canonical vorhanden. Keine unbehandelten Seitenfehler in der Stichprobe. Kein vollständiger visueller Vergleich.

Commit 363fb594133b78691228f2f18944c7f2da9da349 · Actions 49576581046

Datei app/code/Econsor/Schallenkammer/Plugin/PagespeedCriticalWhiteboards.php

Gesichert in var/codex-49576581046-ps.bak. Hash geprüft, Full Page Cache bereinigt.

## G1   /   Glassboards im Scrolltest

Zurückgesetzt

Das Page-Builder-Hintergrundbild liegt 4.407 Pixel unter dem mobilen Seitenanfang. Die Datei enthält 2.575.700 Bytes. Lazy Loading der normalen Bild-Tags greift hier nicht.

Ein IntersectionObserver blendet das CSS-Bild zunächst aus und entfernt diese Regel in der Nähe des Sliders. Ohne Skript bleibt die ursprüngliche Darstellung.

- Glassboards Mobil 72 → 67    -5 P. (-6.9 %) · LCP ms 4195 → 4530   ·   TBT ms 166 → 176   ·   Bild KiB 5864 → 5864

- Glassboards Desktop 93 → 93    +0 P. (+0.0 %) · LCP ms 1067 → 1058   ·   TBT ms 0 → 8   ·   Bild KiB 5957 → 5957

Lighthouse überträgt mobil weiterhin rund 5.864 KiB Bilder. Der Median fällt um fünf Punkte. Die CSS-Regel verhindert den frühen Download nicht verlässlich. Mit R1 zurückgenommen.

Im mobilen Browser zunächst kein großer Download, am Desktop bereits beim Einstieg. Nach Scrollen beide Male die Originalgröße bestätigt. Keine sichtbare Qualitätsreduktion durch Neukodierung, da keine Bilddatei geändert wurde.

Commit f7f285ee8b8f7f027ac8b201767aa4ab3cc091bb · Actions 49577531495

Datei app/code/Econsor/Schallenkammer/Plugin/PagespeedCriticalWhiteboards.php

Sicherung var/codex-49577531495-ps.bak. Hash und Full Page Cache bestätigt.

## P1   /   Galeriebilder der Produkte

Zurückgesetzt

Die Bildpriorisierung war an ein älteres CSS-Muster gebunden. Das erste Galeriebild wurde mit normaler Priorität geladen. In der CPU-Stichprobe dominierte require.load unter den benannten Funktionen.

Das erste Galeriebild wurde auf zwei Pfaden unabhängig vom CSS-Hash vorab angefordert. Keine Änderungen an Preisen oder Auswahl.

- Magnetfolie 190 Mobil 80 → 78    -2 P. (-2.5 %) · LCP ms 3137 → 3324   ·   TBT ms 435 → 364   ·   Bild KiB 179 → 179

- Magnetfolie 190 Desktop 96 → 96    +0 P. (+0.0 %) · LCP ms 918 → 1018   ·   TBT ms 9 → 12   ·   Bild KiB 178 → 178

- Ampeln Mobil 79 → 63    -16 P. (-20.3 %) · LCP ms 3068 → 5874   ·   TBT ms 404 → 455   ·   Bild KiB 217 → 217

- Ampeln Desktop 96 → 94    -2 P. (-2.1 %) · LCP ms 973 → 1257   ·   TBT ms 8 → 14   ·   Bild KiB 216 → 216

Mobil fiel Ampeln auf 63 Punkte und Magnetfolie 190 auf 78. Kein belastbarer Vorteil. Die zusätzliche Priorisierung wurde mit R1 entfernt.

Variantenwahl und Galerie geprüft. Ampeln zeigte drei Preiszeilen und die Warenkorbschaltfläche. Auf Magnetfolie 190 fehlten diese bereits vorher. Kein Kaufabschluss, keine Prüfung der Preisarithmetik.

Commit e07d6026dd1d0b64ccf349419ae83bcacd376fba · Actions 49578441496

Datei app/code/Econsor/Schallenkammer/Plugin/PagespeedCriticalWhiteboards.php

Sicherung var/codex-49578441496-ps.bak. Prüfsumme nach dem Upload bestätigt.

## R1   /   Nach der Rücknahme

Erfolgreich

G1 und P1 verfehlten die Ziele. Das geprüfte L1-Plugin wurde wiederhergestellt und der Full Page Cache bereinigt.

Die Serverprüfsumme entspricht L1. Die Unterschiede zu B0 auf diesen drei unveränderten Seiten zeigen die Messstreuung.

- Glassboards Mobil 72 → 78    +6 P. (+8.3 %) · LCP ms 4195 → 3319   ·   TBT ms 166 → 176   ·   Bild KiB 5864 → 5864

- Glassboards Desktop 93 → 94    +1 P. (+1.1 %) · LCP ms 1067 → 1011   ·   TBT ms 0 → 4   ·   Bild KiB 5957 → 5957

- Magnetfolie 190 Mobil 80 → 88    +8 P. (+10.0 %) · LCP ms 3137 → 3045   ·   TBT ms 435 → 148   ·   Bild KiB 179 → 179

- Magnetfolie 190 Desktop 96 → 92    -4 P. (-4.2 %) · LCP ms 918 → 1295   ·   TBT ms 9 → 2   ·   Bild KiB 178 → 178

- Ampeln Mobil 79 → 69    -10 P. (-12.7 %) · LCP ms 3068 → 3386   ·   TBT ms 404 → 257   ·   Bild KiB 217 → 217

- Ampeln Desktop 96 → 98    +2 P. (+2.1 %) · LCP ms 973 → 796   ·   TBT ms 8 → 0   ·   Bild KiB 216 → 216

Keine zusätzlichen Performancegewinne aus der Rücknahme abgeleitet. Bild- und Preislogik entsprechen hier wieder dem Ausgangsstand.

Glassboards nach Scrollen sichtbar. Bei Ampeln drei Preiszeilen und Warenkorbknopf. Bei Magnetfolie 190 fünf Auswahlen ohne Kaufbutton. Browserlauf 49736618033.

Commit 95d085896d404a0f03526e5a53f5e6a0814110b4 · Actions 49736462865

Datei app/code/Econsor/Schallenkammer/Plugin/PagespeedCriticalWhiteboards.php

Backup var/codex-49736462865-ps.bak. Der Rückweg zu L1 ist geprüft.

## L2   /   Morgenkontrolle LCP

Weitere Untersuchung notwendig

Wiederholung auf dem Stand L1 am 16.12.2026 nach der Unterbrechung. Identische Profile wie bei B0. UTC-Zeiten und einzelne Messwerte stehen in der CSV-Datei.

Keine neue Shopänderung. Frühere Bildanforderung bleibt auf den zwei freigegebenen Pfaden aktiv.

- Magnetfolien Mobil 67 → 84    +17 P. (+25.4 %) · LCP ms 5562 → 3195   ·   TBT ms 198 → 280   ·   Bild KiB 121 → 121

- Magnetfolien Desktop 99 → 99    +0 P. (+0.0 %) · LCP ms 755 → 777   ·   TBT ms 0 → 0   ·   Bild KiB 120 → 120

- Anwendungen Mobil 64 → 90    +26 P. (+40.6 %) · LCP ms 5182 → 3078   ·   TBT ms 257 → 108   ·   Bild KiB 150 → 150

- Anwendungen Desktop 96 → 98    +2 P. (+2.1 %) · LCP ms 1262 → 856   ·   TBT ms 0 → 0   ·   Bild KiB 149 → 149

Die Reihe ist eine unabhängige Kontrolle. Änderungen der Serverantwortzeit und parallel laufende Prüfungen können die Scores beeinflussen.

Je Seite zwei Browserprofile. HTTP 200, sichtbarer Hauptinhalt, Navigation und keine defekten sichtbaren Bilder erkannt. Kein pixelgenauer Vergleich.

Commit ae17dc0bec7ae0a9da6a2d8cd28117b5334c5351 · Actions 49736707145

Datei app/code/Econsor/Schallenkammer/Plugin/PagespeedCriticalWhiteboards.php

Messstand R1, ursprüngliches Plugin vor L1 in var/codex-49576581046-ps.bak.

## Entscheidungen und nächste Schritte

### Status und Unterbrechung

Die Ausführung endete am 15.12. am Nutzungslimit. Laufende GitHub-Jobs liefen zu Ende. Die Rücknahme und der Abschlussbericht folgten nach Wiederaufnahme am 16.12. nach 07:30 MEZ. Keine durchgehende Nachtarbeit.

### Fehler und Rückweg

Der PHP-Syntaxcheck stoppte 5488292 vor dem Upload. Korrektur 363fb59. Je Upload wurde der Ausgangshash geprüft und eine Kopie in var angelegt. Bei Regression nur diese Plugin-Datei zurückspielen, Hash prüfen und Full Page Cache bereinigen.

### Produktseiten

Das CPU-Profil mit vierfacher Verlangsamung zeigt require.load als häufigste benannte Funktion. 352 bzw. 381 geladene RequireJS-Module. Die Galerie lud. Die Warenkorbfunktion bis zur tatsächlichen Übernahme wurde nicht getestet.

### Prioritäten für den Arbeitstag

1. Bei Magnetfolie 190 klären, für welche Varianten Anfrage statt Kauf vorgesehen ist. 2. Glassboards mit passender Bildgröße für 372 bzw. 545 CSS-Pixel testen. Das Original hat 6.272 × 5.397 Pixel. 3. LCP-Änderung mit kontrollierten Serverzeiten bestätigen.

### Zeit und Aufwand

Erste Arbeitsphase 15.12. ca. 15:26 bis 15:41 UTC. Wiederaufnahme am 16.12. ca. 06:37 UTC. Die Unterbrechung zählt nicht als Arbeitszeit. Planungsrahmen 60–130 Personenstunden statt 54–122 wegen Streuung und zusätzlicher Funktionstests.

### Grenzen

Kein Zugriff auf produktive oder alte Testsysteme. Keine Bestellungen, Zahlungen oder Formularsendungen. Noch keine Freigabe für eine Übernahme in andere Umgebungen.
