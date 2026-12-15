# SCHALLENKAMMER® · Nachtbericht 15./16.12.2026

15.12.2026 15:39 UTC

## Stand der Optimierung

Zwei Seiten erreichen bessere mobile Mediane. Magnetfolien steigt von 67 auf 84, Anwendungsbeispiele von 64 auf 85 Punkte. Keine der beiden Seiten erreicht mobil stabil das Ziel. Die Folgetests laufen.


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

Keine messbare Verbesserung

Das Page-Builder-Hintergrundbild liegt 4.407 Pixel unter dem mobilen Seitenanfang. Die Datei enthält 2.575.700 Bytes. Lazy Loading der normalen Bild-Tags greift hier nicht.

Ein IntersectionObserver blendet das CSS-Bild zunächst aus und entfernt diese Regel in der Nähe des Sliders. Ohne Skript bleibt die ursprüngliche Darstellung.

- Glassboards Mobil 72 → 67    -5 P. (-6.9 %) · LCP ms 4195 → 4530   ·   TBT ms 166 → 176   ·   Bild KiB 5864 → 5864

- Glassboards Desktop 93 → 93    +0 P. (+0.0 %) · LCP ms 1067 → 1058   ·   TBT ms 0 → 8   ·   Bild KiB 5957 → 5957

Lighthouse überträgt mobil weiterhin rund 5.864 KiB Bilder. Der Median fällt um fünf Punkte. Die CSS-Regel verhindert den frühen Download nicht verlässlich. Rücknahme vorgesehen.

Im mobilen Browser zunächst kein großer Download, am Desktop bereits beim Einstieg. Nach Scrollen beide Male die Originalgröße bestätigt. Keine sichtbare Qualitätsreduktion durch Neukodierung, da keine Bilddatei geändert wurde.

Commit f7f285ee8b8f7f027ac8b201767aa4ab3cc091bb · Actions 49577531495

Datei app/code/Econsor/Schallenkammer/Plugin/PagespeedCriticalWhiteboards.php

Sicherung var/codex-49577531495-ps.bak. Hash und Full Page Cache bestätigt.

## Entscheidungen und nächste Schritte

### Erfolgreich und teilweise erfolgreich

Nachweise und Medianvergleiche stehen je Versuch auf der vorigen Seite. Das Abnahmeziel ist noch offen. Visuelle Gleichheit kann aus dem Score allein nicht abgeleitet werden.

### Fehler und Rückweg

Der PHP-Syntaxcheck stoppte 5488292 vor dem Upload. Korrektur 363fb59. Je Upload wurde der Ausgangshash geprüft und eine Kopie in var angelegt. Bei Regression nur diese Plugin-Datei zurückspielen, Hash prüfen und Full Page Cache bereinigen.

### Produktseiten

Galerie und Variantenfelder sind auf beiden Produkten vorhanden. Die mobile Stichprobe fand 352 bzw. 381 geladene RequireJS-Module. Ein einzelner ungedrosselter Lauf erklärt die mobile TBT noch nicht. Preise, Staffelpreise und Warenkorb sind getrennt zu validieren.

### Prioritäten

1. LCP unter vergleichbarer Serverantwortzeit wiederholen. 2. Die große CSS-Grafik bei Glassboards erst vor der Sichtbarkeit laden. 3. Lange JS-Aufgaben mit gedrosselter CPU zuordnen. Danach erst globale Schriften und Critical CSS prüfen.

### Zeit und Ausblick

Beginn 15.12.2026 15:26 UTC. Berichtsstand in der Fußzeile. Laufzeiten umfassen Wartezeit und parallele Jobs. Gesamtplanung 60–130 Personenstunden statt 54–122 wegen zusätzlicher Streuungs- und Interaktionstests. Kein garantierter Termin.

### Grenzen

Kein Zugriff auf produktive oder alte Testsysteme. Keine Bestellungen, Zahlungen oder Formularsendungen. Noch keine Freigabe für eine Übernahme in andere Umgebungen.
