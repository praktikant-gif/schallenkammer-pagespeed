# PageSpeed Staging · Betreiberentwurf

**Inaktiv.** Diese Dateien gehören weder ins Magento-Webroot noch ungeprüft in
einen Workflow. Der Entwurf basiert auf dem Verwaltungsstand
[eb4d78ed4](../../scripts/mittwald/README.md). Die installierte Version auf
Mittwald wurde nicht ausgelesen. Zuerst gegen den Betreiberstand vergleichen.
Das vorhandene Git-Pull-Verfahren bleibt erhalten. Der SSH-Runner überträgt
nur die signierte Freigabe und das Prüfergebnis. Der Shop-Code kommt direkt
vom festgelegten Repository über die getrennten GitHub-Lesedateien des Dienstes.

| Datei | Zweck |
|---|---|
| [pagespeed.yml.draft](pagespeed.yml.draft) | Workflow für Push auf pagespeed-deploy |
| [server.patch](server.patch) | Änderungsvorschlag für pull.php, worker.php und deren Regressionstests |
| [runner/forced-command.sh](runner/forced-command.sh) | Einziger zulässiger SSH-Befehl der Pipeline |
| [runner/release.py](runner/release.py) | Git-Abgleich, Syntaxprüfung, Signatur und Bestätigung |
| [runner/measure.mjs](runner/measure.mjs) | Isolierter Lighthouse-Aufruf ohne Speicherung von Rohberichten |
| [runner/index.cjs](runner/index.cjs) | Job-Zusammenfassung und JSON-Artefakt |

## Was der Betreiber einmalig einrichten muss

1. **Isolation nachweisen.** Vertrauliche Verwaltungsdateien, Backups, GitHub-Schlüssel
   und Signiermaterial dürfen für die Magento-Laufzeit nicht erreichbar sein.
   Der Upload-Zugang darf keine anderen Projekte, Kundendaten oder Shop-Geheimnisse
   lesen. Das Administrationsskript muss unter einer vertrauenswürdigen Identität
   laufen. Magento-CLI und Web-PHP dürfen keine Verwaltungsrechte erben. Der
   vorhandene Worker startet php mit der aufrufenden UID. Dafür ist beispielsweise
   ein durch den Betreiber fest vorgegebener, eingeschränkter CLI-Wrapper mit
   eigener Laufzeitidentität erforderlich. Auch die PHP-Syntaxprüfung muss
   weiterhin funktionieren. Getrennte Verzeichnisse alleine reichen nicht.
   Bei fehlender Trennung **keine Freigabeschlüssel hinterlegen und keinen
   Workflow aktivieren**. Nur synthetische Shopdaten und separate Datenbank,
   Caches, Suchindex und unterbundene ausgehende Integrationen verwenden.

2. **Dienstversion angleichen.** Auf einer isolierten Kopie des Verwaltungsstands
   eb4d78ed462117c5c350cdc870d1b4ec2989d522 aus dem Repository-Stamm
   `git apply --check docs/pagespeed-entwurf/server.patch` prüfen. Erst nach
   Review dort mit `git apply` anwenden und die Tests unten wiederholen.
   Änderungen ausschließlich als separate Verwaltungsversion bereitstellen.
   Bestehende geprüfte lokale Anpassungen und Freigabeschlüssel nicht überschreiben.
   pull.sh, pull.php, worker.php und forced-command.sh gehören unter
   `/home/p-btsd26/.pagespeed-a-w11wuc/admin/`. Keine automatische Aktualisierung
   dieser Dateien aus dem Deployment-Branch. Exklusive Sperre, Hostschlüssel,
   Signaturprüfung und Einmalverwendung bleiben bestehen.
   Für neue Dateien müssen STATE und Shop dasselbe Dateisystem mit Hardlink-
   Unterstützung verwenden. Zielordner und Rechte vorab prüfen. Neue Dateien
   werden mit 0644 angelegt. Bis zur Bestätigung muss der Worker auch bei
   getrennter SSH-Verbindung weiterlaufen können. Prozesslimits und SSH-Timeouts prüfen.

3. **Serverzustand prüfen.** identity.json muss exakt Projekt p-btsd26, App
   a-w11wuc, Pfad /home/p-btsd26/html/staging-2-kopie/shop-staging,
   Repository praktikant-gif/schallenkammer-pagespeed und Branch pagespeed-deploy
   enthalten, wie in der [Basisanleitung](../../scripts/mittwald/README.md).
   current muss die tatsächlich installierte SHA enthalten. Keine offene
   Wiederherstellung, keine install.sha, keine fremde Wartungsdatei.
   Die vorhandenen Dateien github_readonly, github_known_hosts, netrc und
   locales.json sowie PHP 8.2 mit Sodium, proc_open, flock, fsync und
   stream_select prüfen. routes.json auf Server und Runner identisch halten.
   Genau drei echte, direkt mit HTTP 200 erreichbare relative Testpfade
   verwenden. Die folgenden Werte für Kategorie und Produkt sind Platzhalter.

   ```json
   {"cms-index-index":"/","catalog-category-view":"/testkategorie.html","catalog-product-view":"/testprodukt.html"}
   ```

4. **Schlüssel und Nachweise trennen.** Erst nach unabhängiger Prüfung die
   beiden unterschiedlichen öffentlichen Ed25519-Schlüssel als ISOLATION_PIN
   und RELEASE_PIN in der separat geprüften Verwaltungsversion binden.
   Leere Pins bleiben eine harte Sperre. isolation.json extern signieren und
   gemäß Basisanleitung bereitstellen. Sie gilt höchstens 30 Tage. Der
   Isolationsschlüssel bleibt außerhalb von GitHub und Mittwald. Die Pipeline
   erzeugt nur den Release-Nachweis für genau Basis und Ziel mit 900 Sekunden
   Gültigkeit. Ein separater Betreiberprozess muss die Isolation vor Ablauf
   erneut prüfen. Es gibt keine automatische Selbstbestätigung.
   Den vorhandenen PUSH_INSTALL_ENABLED-Schalter nicht ändern.

5. **Geschützte Ereignisverbindung bereitstellen.** Für den eingeschränkten
   SSH-Zugang ssh-uj28et@a-w11wuc an ssh.isenstedt.project.host:22 einen
   eigenen Schlüssel mit serverseitig erzwungenem forced-command.sh vorsehen.
   Ausschließlich SSH_ORIGINAL_COMMAND gleich pagespeed-event-v1 akzeptieren.
   Keine freie Shell, kein PTY, keine Weiterleitungen, kein Agent, keine
   benutzerdefinierten Startbefehle. Hostschlüssel unabhängig prüfen.
   Falls Mittwald keine durchsetzbare Beschränkung erlaubt, ist dies ein
   Blocker. Der bereits funktionierende GitHub-Lesezugriff ersetzt diese
   Ereignisverbindung nicht. Der Runner erhält den GitHub-Leseschlüssel nie.

6. **Runner bereitstellen.** Einmalig ein kurzlebiges, abgeschottetes Linux-x64-
   Runner-Image mit Label pagespeed-staging vorbereiten. Nur für den freigegebenen
   Workflow dieses Repositorys zulassen. Keine Nutzung für fremde Jobs oder
   Pull Requests. Aktueller GitHub-Actions-Runner mit node24, /usr/bin/python3
   ab 3.10, PHP 8.2 CLI mit Sodium, Node 24 unter /usr/bin/node, Git, OpenSSH,
   sudo und ein sandboxfähiges Chrome/Chromium. PATH muss die geprüften Werkzeuge
   auflösen. Das geprüfte Verzeichnis runner unter /opt/pagespeed/runner
   unveränderbar für den Job bereitstellen. Im Image dort
   `npm ci --ignore-scripts --no-audit --no-fund` mit der beiliegenden
   Lockdatei verwenden. Nicht bei jedem Release neu installieren.
   Die Action lädt kein anderes Repository, nutzt keine Checkout-Action
   und führt keine npm-, Composer- oder Testscripte des Kandidaten aus.

7. **Messumgebung begrenzen.** Eigene unprivilegierte Kennung pagespeed-audit
   mit lesbarer /opt/pagespeed/routes.json. Ausschließlich
   `/usr/bin/sudo -n -H -u pagespeed-audit /usr/bin/node /opt/pagespeed/runner/measure.mjs`
   als festes Kommando ohne weitere Argumente erlauben. Kein Zugriff dieser UID
   auf Job-Secrets, SSH-Dateien oder Runner-Home. Frisches Runner-Image pro Job.
   Egress der Messumgebung technisch auf HTTPS zur exakten Testdomain
   begrenzen, einschließlich DNS, direkter IP-Verbindungen, IPv6 und Umleitungen.
   Lokale DevTools und den lokalen CONNECT-Proxy zulassen. Der Entwurf blockiert
   fremde CONNECT-Ziele sowie unverschlüsseltes HTTP und deaktiviert QUIC.
   Der Proxy ersetzt keine Firewall. Dasselbe Zielprinzip für serverseitige
   Shop-Aufrufe durchsetzen. GitHub und Mittwald brauchen separate, eng
   begrenzte Steuerverbindungen. Externe Shop-Ressourcen bleiben gesperrt,
   was die Vergleichbarkeit mit öffentlichen Messungen einschränkt.

8. **Environment zuordnen und Workflow schützen.** Für pagespeed-staging nur
   den geschützten Branch pagespeed-deploy zulassen. Kritische Workflow- und
   Runner-Änderungen brauchen unabhängige Prüfung. Keine Secrets in ungeschützten
   Jobs. Signieren erst nach den vorgeschalteten Prüfungen. Die tatsächlichen
   Environment-Namen waren mit der verfügbaren GitHub-Integration nicht
   auflistbar (HTTP 403). In der env-Zuordnung der Entwurfsdatei nur die
   rechte Seite an existierende Namen anpassen. Fehlende Werte vom Betreiber
   sicher hinterlegen. Keine Werte ins Repository übernehmen.

| Vorgeschlagener Name | Erwartung |
|---|---|
| vars.MITTWALD_SSH_HOST | ssh.isenstedt.project.host |
| vars.MITTWALD_SSH_USER | ssh-uj28et@a-w11wuc |
| vars.MITTWALD_PROJECT_ID | p-btsd26 |
| vars.MITTWALD_APP_ID | a-w11wuc |
| vars.MAGENTO_PATH | /home/p-btsd26/html/staging-2-kopie/shop-staging |
| vars.PAGESPEED_URL | https://pagespeed.schallenkammer.de/ |
| secrets.MITTWALD_SSH_PRIVATE_KEY | Separater privater Schlüssel für den eingeschränkten Ereignisaufruf |
| secrets.MITTWALD_KNOWN_HOSTS | Unabhängig verifizierter Mittwald-Hosteintrag |
| secrets.PAGESPEED_RELEASE_SEED | Base64 eines 32-Byte-Ed25519-Seeds passend zum RELEASE_PIN, kein Isolationsschlüssel |
| secrets.PAGESPEED_HTTP_AUTH | Vollständiger Basic-Authorization-Headerwert für den Testshop, einschließlich Basic und Leerzeichen |
| github.token | Automatisch, nur contents:read |

9. **Abnahme und einmalige Aktivierung.** Vorher die echte Trennung,
   SSH-Beschränkung, Git-SHAs, ausreichende Laufzeit, Hostprüfung, PHP-Rechte,
   Cache-/OPcache-Verhalten, Browser-Egress und eine Rücksicherung auf
   synthetischer Testinstallation nachweisen. Erst danach die geprüfte
   pagespeed.yml.draft als .github/workflows/pagespeed-staging.yml auf
   pagespeed-deploy übernehmen. Keine sonstigen Entwurfsdateien in den
   Deployment-Branch kopieren. Der vorhandene Connectivity-Workflow ist
   unabhängig davon. Keine Zeitsteuerung und kein Merge nach main.

## Ablauf und Grenzen

- Ein Push startet den Job, sofern er keine Löschung und kein Force-Push ist.
  GitHub darf wartende Läufe zusammenfassen. Laufende Installationen werden
  nicht durch den nächsten Push abgebrochen. Der Runner vergleicht den
  Branch-Tipp mit dem Ereignis und der Server prüft ihn bei Freigabe erneut.
  Maßgeblich ist die Differenz ab current, nicht nur der letzte Commit.
- Die Codeprüfung erlaubt reguläre Änderungen und neue Dateien in bestehenden
  geprüften Zielordnern unter app/code und app/design/frontend. PHP/PHTML und
  JavaScript werden syntaktisch überprüft, XML und SVG auf Wohlgeformtheit.
  CSS, LESS, Bilder und Schriften unterliegen Pfad-, Größen- und Hashprüfungen.
  Das ist keine fachliche oder vollständige Sicherheitsprüfung. Die
  Deployment-Tests werden beim Aufbau des vertrauenswürdigen Images ausgeführt.
  Keine Löschungen, Umbenennungen, neuen Verzeichnisbäume, Moduswechsel,
  Datenbankmigrationen, Composer- oder DI-Änderungen. Maximal 32 MiB Nutzdaten.
- Das erweiterte Dienstprotokoll hält die gemeinsame Sperre bis zum Abschluss.
  Nach READY folgt der signierte Nachweis. Nach Installation, Cache-Bereinigung
  und drei erfolgreichen Shopprüfungen meldet der Server VERIFY. Erst PASS mit
  genau der Ziel-SHA schließt die Installation ab. Für neue Dateien gibt es
  einen Abwesenheitsmarker im Manifest. Die exklusive Anlage überschreibt keine
  fremde Datei. Das Rollback entfernt nur Dateien mit passender neuer Prüfsumme.
- HTTP-Fehler, falsche Seitenkennung, Build-Fehler, fehlende Bestätigung,
  negativer Messstatus und Timeout führen im laufenden Worker zur Rücksicherung.
  Messbudget 22 Minuten, serverseitiges Bestätigungsfenster 25 Minuten.
  Ein harter Prozessabbruch, Stromausfall oder zerstörte Sicherung kann manuelle
  Wiederaufnahme über pending erfordern. Unbestätigten Rollback immer prüfen.
  Ein fehlgeschlagener Artefakt-Upload nach erfolgreichem Abschluss markiert den
  Job als fehlerhaft, ändert aber den bestätigten Shopstand nicht.
- Je drei Kaltstarts für Mobil und Desktop auf drei Seiten ergeben 18 geplante
  Läufe. Der Bericht enthält Einzelwerte und Mediane von Performance-Score,
  LCP, FCP, CLS, TBT, Speed Index und server-response-time als Lighthouse-
  Näherung für TTFB. Zeiten in Millisekunden, CLS dimensionslos.
  Die Kennzeichnung above91 verlangt in allen drei Läufen mehr als 91 Punkte.
  Ohne belastbare Baseline ist das Ziel informativ. Eine niedrige Punktzahl
  allein löst keinen Rollback aus. Messfehler dagegen schon.
- GitHub Actions stellt report.json im Artefakt pagespeed-<SHA>-<Run>-<Attempt>
  für 14 Tage und als Job Summary bereit. Für Codex genau diesen Bericht und
  den zugehörigen Commit verwenden. Er enthält Phase, Status, gegebenenfalls
  Rücksicherungsstatus, Dateiliste und Messwerte. Keine Roh-HTML-Seiten,
  Lighthouse-Rohberichte, Header, Schlüssel oder Sicherungs-IDs veröffentlichen.
  Kein automatischer Schreibzugriff von Codex und keine Folgeoptimierung.

## Offline-Tests

[Protokoll der 69 bestandenen Tests](Tests.txt). Zusätzlich bestanden die lokalen Prüfungen der URL- und Proxyregeln, der Berichtsauswertung und der Modulimporte. Keine Ausführung auf GitHub Actions oder Mittwald und keine echten Lighthouse-Messungen.

In einer Wegwerfkopie den Patch anwenden, runner/release.py und
runner/test_session.py neben die Tests in scripts/mittwald kopieren und dort
mit Python 3.10+, Git, PHP 8.2 mit Sodium, Node und OpenSSH
`python3 -B -m unittest discover -v` ausführen. Im separaten, vorbereiteten
Runner-Verzeichnis `node check.mjs` ausführen. Der Test verwendet synthetische
Daten und keine echten Zugangsdaten. Die Messfunktion wird im Protokolltest
simuliert. Der Browser wird im Offline-Test nicht gestartet.
