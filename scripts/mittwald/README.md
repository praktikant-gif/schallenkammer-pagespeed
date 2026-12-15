# Mittwald – Deployment von Codeänderungen

Das ausführbare Skript läuft auf einem getrennten Linux-Runner. Es überträgt die
Differenz zwischen zwei Git-Commits über SSH. Die vorliegende Version richtet
keine Automatisierung ein. Sie benötigt keinen lokalen PC.

## Grenzen

Nur bestehende reguläre Dateien unter app/code und app/design/frontend werden
ersetzt. Die Positivliste steht in allowed(). Unterstützt werden unter anderem
PHP, PHTML, Layout-XML und statische Ressourcen. Änderungen unter .github und
scripts/mittwald werden übersprungen. Andere nicht unterstützte Änderungen
brechen das Paket ab. Neue Dateien, Löschungen, Umbenennungen, Änderungen an
Modulregistrierung, Setup, etc, vendor, Composer oder Datenbankschema erfordern
eine separate Release-Strategie. Git-Dateimodi werden nicht übertragen.

Nur für geprüfte Änderungen ohne Datenmigration, geänderte DI-Signaturen oder
erforderliche Neukompilierung. Der Runner führt Code des freigegebenen Commits
aus. Er kann Nebenwirkungen von PHP-Code nicht ausschließen. Es gibt keine
Datenbanksicherung. Medien, env.php und Datenbank werden nicht aus Git eingespielt.
Der Dateitausch ist pro Datei atomar. Während der Änderungen sperrt die
Magento-Wartungsdatei reguläre Storefront-Zugriffe. Cron, Consumer, andere
Dateischreiber und ausgenommene IPs müssen separat berücksichtigt werden.
Der SSH-Benutzer muss auch Eigentümer der neu geschriebenen Dateien sein dürfen.
ACLs und erweiterte Attribute werden nicht rekonstruiert.

## Voraussetzungen vor dem ersten echten Einsatz

- Vertrauenswürdiger Runner mit Python ab 3.10, Git, OpenSSH, vollständiger
  Git-Historie und unverändertem Checkout des aktuellen pagespeed-deploy-Tipps.
  Skript aus geprüftem Stand verwenden. CI-Zugriff auf Secrets auf diesen
  freigegebenen Zweig beschränken. Keine Secrets in Git oder Kommandoargumenten.
- Auf Mittwald Python ab 3.10, curl, PHP 8.2 als php im nichtinteraktiven PATH,
  installierter Shop, funktionierende Magento-CLI und genügend Platz. Statische
  Inhalte müssen aus den Quellen reproduzierbar sein. OPcache muss Änderungen
  erkennen. Gültige TLS-Zertifikate und direkter HTTPS-Zugriff auf die Testdomain.
- Nur den getrennten SSH-Benutzer für p-btsd26 einsetzen. Hostschlüssel über
  einen unabhängigen vertrauenswürdigen Kanal prüfen und in dedizierter
  known_hosts hinterlegen. Die SSH-Optionen verhindern interaktive Anmeldung
  und automatisches Akzeptieren unbekannter Hosts.
- Vorab über die Mittwald-Projektverwaltung die Zuordnung von App, Document Root,
  Domain, Datenbank, Cache und Suchindex zur isolierten Umgebung prüfen. Die
  lokale Identitätsdatei bestätigt diese Zuordnung administrativ. Das Skript
  fragt keine Mittwald-API ab. Verzeichnis und Shop dürfen keine Symlinks in den
  geprüften Zielpfaden enthalten.
- Nur nach dieser Prüfung auf dem Ziel außerhalb des Webroots das private
  Verzeichnis /home/p-btsd26/.pagespeed-a-w11wuc mit Modus 0700 für den
  SSH-Benutzer bereitstellen. Folgende Dateien mit Modus 0600 werden benötigt.

| Datei | Inhalt |
|---|---|
| identity.json | Die unten angegebene JSON-Liste |
| current | Vollständige 40-stellige Git-SHA des nachweislich installierten Ausgangsstands |
| routes.json | Drei echte relative Pfade im Testshop gemäß Beispiel |
| netrc | Geschützte curl-netrc nur für pagespeed.schallenkammer.de, ohne default-Eintrag |
| locales.json | Bei statischen Änderungen alle aktiven Sprachcodes als JSON-Liste, z. B. ["de_DE"] |

identity.json

```json
["p-btsd26","a-w11wuc","/home/p-btsd26/html/staging-2-kopie/shop-staging","praktikant-gif/schallenkammer-pagespeed","pagespeed-deploy"]
```

routes.json mit synthetischen Beispielpfaden

```json
{"cms-index-index":"/","catalog-category-view":"/testkategorie.html","catalog-product-view":"/testprodukt.html"}
```

Für jede geänderte Datei muss die SHA-256-Summe auf dem Ziel zum Basis-Commit
passen. current darf nicht geraten werden. Das Skript prüft keinen vollständigen
Shop-Abgleich. Der Basis-Commit muss Vorgänger des aktuellen Branch-Tipps sein.
Ein reiner Setup-Commit ohne Shop-Differenz wird abgewiesen.

## Aufruf

Offline-Tests aus dem Repository-Stamm. TEST_PHP kann auf einen PHP-8.2-Wrapper zeigen.

```sh
python3 -B -m unittest discover -s scripts/mittwald -v
scripts/mittwald/deploy.py --help
```

Nur für einen später autorisierten Echtbetrieb. Die Variablen für Schlüssel und
Hostliste enthalten Dateipfade. Ohne --execute startet kein Netzwerkzugriff.

```sh
scripts/mittwald/deploy.py --base "$BASE_SHA" --user "$SSH_USER" \
  --identity "$KEY_FILE" --known-hosts "$KNOWN_HOSTS_FILE" --execute
```

Vor und nach der Installation laufen cache:status und drei HTTPS-GETs ohne
Weiterleitungen. Erforderlich sind HTTP 200 und die passende Seitenkennung.
Das sind Smoke-Tests. Sie prüfen weder Warenkorb noch JavaScript noch die
tatsächlich vom Browser genutzte Asset-Version. Statische Änderungen lösen
setup:static-content:deploy -f aus. Anschließend wird cache:clean ausgeführt.

## Wiederherstellung

Die Ausgabe BACKUP enthält die Sicherungs-ID. Unter dieser ID liegen im privaten
Verzeichnis Originaldateien, SHA-256-Summen, Dateimodi und Commit-Zuordnung.
Die Sicherung umfasst nur ersetzte Quelldateien. Statische Ausgaben werden beim
Rollback neu erzeugt. Sicherungen verbleiben auf demselben Dateisystem und
müssen nach einer geeigneten Aufbewahrungsfrist separat verwaltet werden.

Bei Fehlern während der Installation wird automatisch zurückgerollt. Auch nach
erfolgreichem Auto-Rollback endet der fehlgeschlagene Deployment-Aufruf mit
Fehlerstatus. Bei Prozessverlust oder gescheiterter Wiederherstellung blockiert
pending den nächsten Release. Wartungsstatus und Sicherung prüfen, Ursache
beheben und die in pending vermerkte ID mit folgendem Aufruf wiederherstellen.
Der Aufruf funktioniert auch für den zuletzt erfolgreich installierten Stand.

```sh
scripts/mittwald/deploy.py --rollback "$BACKUP_ID" --user "$SSH_USER" \
  --identity "$KEY_FILE" --known-hosts "$KNOWN_HOSTS_FILE" --execute
```

Bei fremder Wartungsdatei, Prüfsummenabweichung oder veralteter Sicherung wird
abgebrochen. Bei fehlgeschlagener Funktionsprüfung nach Rücksicherung wird der
Wartungsmodus wieder aktiviert. pending und Wartungsdateien nicht blind löschen.
