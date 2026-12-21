# PAGESPEED-AUTOPILOT: pagespeed.schallenkammer.de

Dieser Auftrag ersetzt V3, V4 und alle früheren Goals. Sonst nur den aktuellen Stand in HANDOVER.md lesen.

## Ziel (Mobile First, Desktop mitoptimieren)

- Mobil: Durchschnitt 90+ (Stand 83,4), danach möglichst jede Seite 90+.
- Desktop: Durchschnitt 97+, keine Seite unter 92.
- Zuerst Deutsch, dann Englisch. Globale Hebel vor Feinschliff.

## Befunde Live-Shop, Bericht 14.08.2026 (nur Orientierung, nie dort arbeiten)

- PageSpeed mobil 49, LCP 14,5 s, FCP 4,1 s, TBT 410 ms
- PageSpeed Desktop 54, LCP 2,9 s, TBT 520 ms
- Render-blockierende Dateien: ca. 2,4 s Einsparpotenzial
- Ungenutztes CSS (Desktop): ca. 152 KiB
- JavaScript-Bundles, Bilder, fehlende Bildabmessungen
- hCaptcha, Google Tag Manager, CookieYes

Prüfe, was davon im Testshop noch besteht, und behebe es im Code.

## Umgebung und Freigabe

Repo praktikant-gif/schallenkammer-pagespeed, Branch pagespeed-deploy, Mittwald p-btsd26, App a-w11wuc, DB mysql_w6ri7r, /home/p-btsd26/html/staging-2-kopie/shop-staging.

Nie Live-Shop, andere Stagings oder main. Passwortschutz bleibt an. Keine Bestellungen, Zahlungen, Mails. Keine Zugangsdaten ausgeben.

Freigegeben nur hier: Theme-, Layout-, LESS-, JS-, PHP-Änderungen, static-content:deploy, di:compile, Cache-Clean, Magento-Einstellungen zu CSS/JS. Vorher Backup, alte Werte notieren.

## Messseiten DE

Startseite, /magnetfolien/, /ampeln.html, Suche „Magnet“, /magnete-fuer-lean-management.

Je 1 Lauf mobil vor und nach jedem Paket (Desktop nur bei Paket 1 und 5), per Skript in GitHub Actions.

## Ablauf, selbstständig ohne Rückfragen

0. Einmal einen wiederverwendbaren Deploy-Weg bauen (Zielprüfung, Backup, gebündelter Build, Cache, Rollback). Builds (static-content:deploy, di:compile) nur gesammelt am Paketende ausführen, nie nach Einzeldateien.
1. Kurzer Check der aktuellen CSS-Konfiguration, dann Critical CSS / render-blockierendes und ungenutztes CSS umsetzen.
2. JavaScript-Bundle aufteilen, Ungenutztes entfernen.
3. hCaptcha, Tag Manager, CookieYes erst so spät wie möglich laden (per Interaktion/Idle). Einwilligung und Spamschutz müssen unverändert funktionieren, keine Trackingdaten aus dem Testshop senden.
4. LCP-Bilder priorisieren (fetchpriority="high"), Größen und feste Abmessungen setzen.
5. Abnahme: 20 DE/EN-URLs, je 1 Lauf mobil und 1 Lauf Desktop, plus 10 weitere Kategorie- und Produktseiten mit je 1 Lauf mobil.

## Regeln

- Nichts unter 50 kB oder 200 ms erwartetem Gewinn.
- Behalten ab +1,5 Punkten mobil im Schnitt ODER 0,2 s weniger LCP / 100 ms weniger TBT, ohne Desktop- oder Funktionsverlust. Sonst zurücknehmen.
- Test-Limit: Keine eigenen Headless-Browser-Skripte (Playwright/Puppeteer) schreiben, kein DOM-Zählen, keine Geometrie-Vergleiche. Prüfe nach dem Deploy nur schnell per curl (HTTP 200 + JS-Bundles/HTML vorhanden). Die klickbare Abnahme (Menü, Suche, Warenkorb) übernimmt der Nutzer manuell.
- Magento-Schutz: Produktionsmodus beibehalten. Nur gezieltes cache:clean (layout block_html full_page config), kein cache:flush, kein Redis-Flush, keine PHP-FPM/OPcache-Neustarts. PHP-Syntax vor Deploy mit php -l prüfen.
- Nicht wiederholen: verzögerte Varianten, Desktop-CSS zurückhalten, WOFF2 auf der Startseite, Preload des Ampel-Bilds.
- Nicht auf Workflows pollen. Nur Zusammenfassungen und Fehlerzeilen lesen. Scheitert ein Ansatz zweimal, überspringen.
- Doku: höchstens 10 Zeilen je Paket. Dann direkt weiter.

## Goal beenden

Ziel erreicht, ODER 2 Pakete nacheinander ohne Gewinn, ODER alle Pakete erledigt, ODER nur noch eine Freigabe weiterhilft. Nicht leer weiterlaufen.

Abschlussbericht: Tabelle vorher/nachher, installierte Änderungen, offene Punkte.
