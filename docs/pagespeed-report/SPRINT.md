PAGESPEED-AUTOPILOT (VOLLDURCHLAUF): pagespeed.schallenkammer.de

Speichere diesen Auftrag in docs/pagespeed-report/SPRINT.md und
setze ihn als aktuelles Goal. Lies sonst nur HANDOVER.md.
Arbeite alle Pakete 0 bis 5 vollständig in einem Durchgang ab –
ohne Zwischenstopps und ohne vorzeitigen Abbruch bei Einzel-Fehlschlägen.

ZIEL (Mobile First, Desktop mitoptimieren)
- Mobil: Durchschnitt 90+, danach möglichst jede Seite 90+.
- Desktop: Durchschnitt 97+, keine Seite unter 92.
- Zuerst Deutsch, dann Englisch. Globale Hebel vor Feinschliff.

HINTERGRUND AUS PERFORMANCEBERICHT (14.08.2026, NUR ORIENTIERUNG)
- Live-CrUX (28 Tage): TTFB 5,63 s, FCP 6,06 s, LCP 6,34 s.
- Live-PSI: Mobil 49 (LCP 14,5 s, FCP 4,1 s, TBT 410 ms), Desktop 54 (LCP 2,9 s).
- Haupthebel laut Bericht: 1. Serverantwortzeit (TTFB), 2. Mobiler LCP,
  3. Render-blockierende Dateien (~2,4 s), 4. Unnötige Weiterleitung beim
  Erstaufruf, 5. JS-Bundles & Drittanbieter (CookieYes, hCaptcha, GTM),
  6. Bilder & fehlende Bildabmessungen, 7. Ungenutztes CSS (~152 KiB).

SYSTEM & UMGEBUNG (WICHTIG: PHP 8.3 UPDATE)
- PHP wurde auf Version 8.3.38 aktualisiert.
- Ermittle zu Beginn den aktiven PHP-8.3-CLI-Pfad (z. B. /usr/bin/php8.3
  oder php -v) und nutze diesen konsequent für alle Magento-CLI- und
  Linter-Befehle.
- Alle bin/magento-Befehle IMMER mit Memory-Limit ausführen:
  <PHP83_BIN> -d memory_limit=4G bin/magento ...
- Repo: praktikant-gif/schallenkammer-pagespeed, Branch: pagespeed-deploy
- Server: Mittwald p-btsd26, App a-w11wuc, DB mysql_w6ri7r
- Pfad: /home/p-btsd26/html/staging-2-kopie/shop-staging
- Nie Live-Shop, andere Stagings oder main anfassen. Passwortschutz bleibt an.
- Keine Bestellungen, Zahlungen, Mails. Keine Zugangsdaten ausgeben.

STAND AUS LAUF 1 (BEREITS INSTALLIERT)
- Paket 0 (Deploy/Backup/Rollback-Skripte) und Paket 1 (Critical CSS auf
  DE-Startseite -> Startseite mobil 79 auf 92, LCP 2,55 s) sind aktiv.
- Nicht wiederholen (gescheiterte Ansätze):
  1. Manuelles Zerschneiden/Aufsplitten der fertigen Magento-JS-Merge-Bundles.
  2. Layout-XML-Hook für CookieYes ohne vorherige Prüfung, wo das Skript
     wirklich eingebunden ist.
  3. Desktop-CSS zurückhalten, WOFF2-Preload Startseite, Preload Ampel-Bild.

MESS-STANDARD (GEGEN STREUUNG)
- Referenzseiten DE: Startseite, /magnetfolien/, /ampeln.html,
  Suche "Magnet", /magnete-fuer-lean-management.
- Jede Vorher- und Nachhermessung nutzt den MEDIAN aus 3 Läufen pro Seite
  (nicht 1 Einzellauf), um Server-/Netzwerk-Streuung zu eliminieren.
- Desktop-Messung (Median aus 3 Läufen) vor Paket 1 und nach Paket 4 sowie
  in der Endabnahme.

FREIGEGEBEN (nur hier): Theme-, Layout-, LESS-, JS-, PHP-Änderungen,
static-content:deploy, di:compile, Cache-Clean, Magento-Einstellungen
zu CSS/JS/FPC und core_config_data (nur nach Backup des alten Werts).

ABLAUF (ALLE PAKETE SELBSTSTÄNDIG OHNE RÜCKFRAGEN DURCHLAUFEN)

Paket 0 · PHP 8.3, TTFB-, Cache- & Redirect-Diagnose
- Bestehende Deploy-, Backup- und Rollback-Skripte auf <PHP83_BIN>
  -d memory_limit=4G umstellen und PHP-8.3-Syntax per php -l prüfen.
- TTFB & Caching prüfen:
  - Magento Cache-Status (<PHP83_BIN> bin/magento cache:status) und
    Full-Page-Cache-Konfiguration (Built-in vs. Varnish, Redis-Anbindung in
    app/etc/env.php) prüfen.
  - Per curl -I auf den Referenzseiten TTFB (time_starttransfer),
    Cache-Header (X-Magento-Cache-Debug: HIT/MISS) und Weiterleitungsketten
    (HTTP 301/302 beim Erstaufruf) messen.
  - Falls FPC-Cachable-Flags durch ein Layout-Block mit cacheable="false"
    versehentlich global deaktiviert werden, dies identifizieren und beheben.
- Referenz-Baseline (Median aus 3 Läufen mobil + Desktop) auf aktuellem
  Stand messen und als Ausgangswert festhalten.

Paket 1 · Bilder & LCP-Priorisierung (Höchster Hebel)
- Auf Startseite, Kategorie-, Such- und Produktseiten das jeweilige
  LCP-Bild identifizieren (Hero-Banner, Kategorie-Banner, erstes Produktbild).
- LCP-Bildern fetchpriority="high" und loading="eager" geben (kein
  Lazy-Loading auf Above-the-Fold-Bildern).
- Fehlende width- und height-Attribute bei Produktlisten-, Logo- und
  Banner-Bildern ergänzen (CLS & Layout-Stabilität).
- Prüfen, ob Produktbilder unnötig groß ausgeliefert werden, und ggf.
  passende Magento-Image-Resizes im Theme-View-XML nutzen.

Paket 2 · Critical CSS auf alle Seitentypen ausweiten
- Den erfolgreichen Critical-CSS-Ansatz von der DE-Startseite auf
  Kategorieseiten, Produktseiten und Suchergebnisseiten ausweiten
  (inkl. EN-Storeview).
- Sicherstellen, dass kein Flash of Unstyled Content (FOUC) entsteht und
  Desktop weiterhin sauber rendert.

Paket 3 · Drittanbieter (CookieYes, hCaptcha, Tracking) gezielt verzögern
- ZUERST per grep in app/design/, app/code/ und per SQL-Abfrage in
  core_config_data (WHERE value LIKE '%cookieyes%' OR path LIKE '%head%')
  exakt ermitteln, wo CookieYes eingebunden wird.
- CookieYes so umbauen, dass das Skript erst bei erster Nutzerinteraktion
  (scroll, pointerdown, keydown, touchstart) oder nach Idle-Timeout (z. B.
  3,5 s nach load) geladen wird – bei voller Einwilligungsfunktion.
- Prüfen, ob hCaptcha oder andere Third-Party-Skripte noch Hauptthread-Zeit
  kosten, und analog nur bei Bedarf/Interaktion laden. Keine Trackingdaten
  aus dem Testshop senden.

Paket 4 · JavaScript-Optimierung & PHP-8.3-Feinschliff
- Keine fertigen Merge-Bundles mehr zerschneiden.
- Stattdessen echte ungenutzte JS-Module/Widgets auf Seiten ohne Bedarf
  deaktivieren (z. B. Produkt-Slider, Zoom, Validatoren auf reinen
  Kategorieseiten per Layout-XML remove/exclude) oder non-critical inline-JS
  mit defer/idle ausführen.

Paket 5 · Vollständige Abnahme (DE & EN)
- Erst wenn Pakete 1–4 durchgelaufen sind:
- Abnahme über 20 DE/EN-URLs (Startseite, Kategorien, Produkte, Suche,
  CMS-Seiten in beiden Sprachen): Median aus 3 Läufen mobil und Desktop,
  plus 10 weitere Kategorie- und Produktseiten (Median aus 3 Läufen mobil).

REGELN & FEHLERTOLERANZ (KEIN VORZEITIGER ABBRUCH)
- Paket-Isolation: Jedes Paket hat eigenes Backup und eigene Prüfung.
  Verfehlt ein Paket die Behalteschwelle (+1,5 Punkte mobil im Median-Schnitt
  ODER -0,2 s LCP / -100 ms TBT ohne Desktop-/Funktionsverlust) oder schlägt
  ein Build/curl-Check fehl, wird NUR dieses Paket zurückgerollt und
  SOFORT mit dem nächsten Paket weitergemacht.
- Nichts unter 50 kB oder 200 ms erwartetem Gewinn anfassen.
- Test-Limit: Keine Headless-Browser-Skripte (Playwright/Puppeteer) bauen,
  kein DOM-Zählen. Nach Deploy per curl prüfen: HTTP 200, HTML, erwartete
  Assets/Loader im Quelltext, Passwortschutz HTTP 401 ohne Login.
- Magento-Schutz: Produktionsmodus beibehalten. Nur gezieltes
  cache:clean (layout block_html full_page config), kein cache:flush,
  kein Redis-Flush, keine PHP-FPM/OPcache-Neustarts.
- Builds (static-content:deploy, di:compile) nur gesammelt am Paketende.
- Nicht auf Workflows pollen. Nur Zusammenfassungen und Fehlerzeilen
  lesen. Scheitert ein technischer Ansatz innerhalb eines Pakets zweimal,
  Paket sauber zurückrollen und zum nächsten Paket übergehen.
- Doku: höchstens 10 Zeilen je Paket in HANDOVER.md.

GOAL ERST BEENDEN, WENN:
Alle Pakete 0 bis 5 inklusive der 30-URL-Abnahme abgeschlossen sind (oder
nur noch eine Freigabe vom Nutzer fehlt, z. B. für serverseitige Mittwald-
Einstellungen außerhalb des Shop-Verzeichnisses).

ABSCHLUSSBERICHT:
1. Gesamttabelle Vorher (Baseline Paket 0) vs. Nachher (nach Paket 4) für
   alle DE-Referenzseiten (Mobil & Desktop) inkl. TTFB.
2. Ergebnisübersicht der 30-URL-Abnahme (DE & EN).
3. Liste aller dauerhaft installierten Änderungen (mit Backup-Pfaden).
4. Liste der verworfenen Ansätze & offenen Punkte für die manuelle
   Klick-Abnahme (Menü, Suche, Warenkorb, Cookie-Banner, Kontaktformular)
   sowie ggf. Server-Hinweise für Mittwald.
