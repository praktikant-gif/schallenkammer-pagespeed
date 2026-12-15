# Mittwald – Deployment von Codeänderungen

Zwei Betriebsarten verwenden denselben PHP-Worker, dieselbe Sperre und dasselbe
Backup-Format. Der Pull-Betrieb läuft vollständig auf Mittwald. Der bisherige
Push-Betrieb läuft über einen getrennten Linux-Runner mit SSH. Beide benötigen
keinen lokalen PC. Es wird kein Zeitplan eingerichtet.

## Serverseitiger Pull-Betrieb

### Getrennte Verwaltung

Nach gesonderter Freigabe die geprüften Dateien `pull.sh`, `pull.php` und
`worker.php` aus demselben vertrauenswürdigen Stand separat unter
`/home/p-btsd26/.pagespeed-a-w11wuc/admin/` bereitstellen. Das Verzeichnis und
pull.sh benötigen Modus 0700, die PHP-Dateien 0600. Eigentümer ist das
Verwaltungskonto. Die Administration muss unabhängig vom Deployment-Branch
aktualisiert werden. Der Abruf lädt niemals eine neue Fassung dieser Skripte
in das Verzeichnis admin. Die hier aufgeführten Befehle sind Beispiele für
einen später freigegebenen Betrieb.

Das private Verwaltungsverzeichnis mit Modus 0700 enthält die weiter unten
beschriebene identity.json. Für den ersten Abruf sind zusätzlich die beiden SSH-Dateien erforderlich. Die Shop-Konfiguration, current, netrc und routes.json werden
zur Installation benötigt. Eine fehlende current-Datei wird niemals automatisch
mit dem neuesten Commit befüllt. Der installierte Ausgangsstand muss bekannt sein.

| Eintrag im Verwaltungsverzeichnis | Zweck |
|---|---|
| admin/ | Separat bereitgestellte Programme |
| source.git/ | Privates Bare-Repository ohne Arbeitskopie |
| lock | Gemeinsame Sperre von Push und Pull |
| current | Tatsächlich installierte Git-SHA des Shops |
| install.sha | Optionale, einmalige Freigabe für genau eine SHA |
| pending | Sicherungs-ID einer laufenden oder unterbrochenen Installation |
| Verzeichnis mit 32 Hex-Zeichen | Originaldateien und manifest.json |

Git verwendet ausschließlich SSH zum fest hinterlegten Repository
`git@github.com:praktikant-gif/schallenkammer-pagespeed.git`. Eine vorhandene
Datei `transport` darf nur `ssh` enthalten. HTTPS ist ausgeschlossen.

| Fest vorgegebene Datei | Anforderung |
|---|---|
| `/home/p-btsd26/.pagespeed-a-w11wuc/github_readonly` | Privater Leseschlüssel, Modus 0600 oder 0400 |
| `/home/p-btsd26/.pagespeed-a-w11wuc/github_known_hosts` | Verifizierte Hostschlüssel, kein Schreibzugriff für Gruppe oder andere |

Beide Dateien müssen regulär, lesbar, nicht leer, ohne weitere Hardlinks
und Eigentum des Verwaltungskontos sein. SSH verwendet nur diese Identität
und diese Hostliste. Persönliche und globale SSH-Konfiguration, SSH-Agent,
Passwort, interaktive Rückfragen, Hostschlüsselaktualisierung und andere
Identitäten sind ausgeschlossen. Fehlende oder unsichere Dateien verhindern
den Git-Abruf. Keine Geheimnisse im Repository ablegen.

### Abruf ohne Installation

```bash
ADMIN=/home/p-btsd26/.pagespeed-a-w11wuc/admin
"$ADMIN/pull.sh" --fetch
```

Auch ein Aufruf ohne Parameter führt nur den Abruf aus, selbst wenn eine
Freigabedatei vorliegt. Er schreibt ausschließlich in den privaten Git-Cache
und verwendet die Sperre. Er führt keine Shop-Befehle aus. Git holt nur den
Branch pagespeed-deploy einschließlich seiner Historie, ohne Tags, Submodule
oder Checkout. Ausgaben sind FETCH OK mit der SHA und anschließend BASELINE
UNSET, UPDATE AVAILABLE oder UP TO DATE. Die Versionsprüfung verlangt eine
gemeinsame, vorwärts laufende Historie. Bei abweichender Historie, Abruffehler
oder unerwarteter Quelle endet der Lauf mit Fehler. Kein Rückgriff auf einen
veralteten Cache. Ein erfolgreiches Fetch prüft noch keine Dateidifferenzen.

### Installationssperre und spätere automatische Freigabe

**Dieser Stand sperrt Installationen.** Die öffentlichen Prüfschlüssel
`ISOLATION_PIN` und `RELEASE_PIN` in worker.php sind leer. Weder install.sha,
eine Umgebungsvariable noch --execute kann diese Sperre aufheben. Der
SSH-Runner weist --base zudem vor jedem Netzwerkzugriff ab. Der lesende
Preflight, Fetch und die Rücksicherung bleiben verfügbar.

Erst nach unabhängig nachgewiesener Trennung von Verwaltungs- und PHP-Rechten
darf eine separat geprüfte Verwaltungsversion die öffentlichen Prüfschlüssel
enthalten. Vorher ist unter beiden Kennungen mit synthetischen Testdateien
nachzuweisen, dass insbesondere Schlüssel, Sicherungen und Verwaltung für
die Shop-Laufzeit unzugänglich sind und dass der Upload-Benutzer keine
vertraulichen Anwendungsdaten lesen kann. Auch die ausführbaren PHP-Dateien
brauchen eine isolierte Testumgebung. Die Signatur bestätigt eine externe
Prüfung. Das Skript kann die Isolation nicht selbst nachweisen.

Der vorbereitete Modus `--auto-install` erfordert zwei getrennte externe
Ed25519-Signaturen. Die privaten Signierschlüssel bleiben außerhalb von
Mittwald, Git und der zu testenden Anwendung. Der GitHub-Leseschlüssel
dient ausschließlich dem Abruf. Die Verifikation benötigt PHP Sodium.

1. Eine unabhängige Prüfstelle bestätigt die Isolation des Ziels für maximal
   30 Tage mit `isolation.json`. Auch die manuelle Pull-Installation und
   der gemeinsame Worker prüfen diesen Nachweis.
2. Ein geschützter Prüfprozess stellt erst nach erfolgreichen Release-Tests
   für die genaue Kombination aus Ausgangs- und Zielcommit eine höchstens
   eine Stunde gültige `release.json` aus. Die aktuelle Branch-Spitze wird
   frisch abgerufen. Ein abweichender Stand oder eine gleichzeitige manuelle
   Freigabe führt zum Abbruch. Ein bereits installierter Stand bleibt unverändert.
3. Beide Dateien liegen direkt im Verwaltungsverzeichnis, außerhalb von
   source.git. Eine vertrauenswürdige Stelle muss sie atomar bereitstellen.
   Der Prüfprozess und der Transport der Nachweise sind nicht eingerichtet.
   Vor der Installation wird `attempt-<Ziel-SHA>` exklusiv angelegt. Auch
   nach einem Fehler oder Rollback darf diese SHA nicht automatisch erneut
   installiert werden. Eine Korrektur erfordert einen neuen Commit.

Beide Nachweise sind JSON-Objekte mit den Ganzzahlen `issued` und `expires`
(Unix-Sekunden) sowie `signature` (Standard-Base64 der 64-Byte-Signatur).
Die öffentlichen Schlüssel sind jeweils 64 kleingeschriebene Hexzeichen.
Die signierten UTF-8-Felder werden mit LF ohne abschließendes LF verbunden.

```text
mittwald-v1
<isolation oder release>
p-btsd26
a-w11wuc
/home/p-btsd26/html/staging-2-kopie/shop-staging
praktikant-gif/schallenkammer-pagespeed
pagespeed-deploy
<Prüffelder>
<issued>
<expires>
```

Die Prüffelder sind für die Isolation die einzelne Zeile `isolation-verified`.
Für ein Release folgen drei Zeilen mit `checks-passed`, der aktuell installierten
SHA und der geprüften Ziel-SHA. Die Zuordnung prüft der Worker gegen seine
festen Zielwerte und den lokal ermittelten Git-Stand.

### Manuelle Freigabe nach erfolgreicher Isolation



**Standardmäßig ist die Pull-Installation deaktiviert.** Nur ein separater
Freigabeprozess darf nach Prüfung des Commits eine reguläre, private
Datei `install.sha` mit dessen vollständiger 40-stelliger SHA in Kleinbuchstaben
bereitstellen. Sie muss dem Verwaltungskonto gehören und Modus 0600 haben.
Diese Datei stammt niemals aus Git. Ohne sie bricht --install vor dem Abruf ab.

```bash
"$ADMIN/pull.sh" --install
```

Der Befehl ruft den Branch erneut ab und akzeptiert nur den freigegebenen
Stand. Git liefert die Blob-Inhalte direkt. Es gibt keinen Checkout in den
Shop und keine Verzeichnissynchronisierung. Nur geänderte, bereits vorhandene
reguläre Dateien mit unverändertem Git-Modus werden übertragen. Maximal
32 MiB neue Dateiinhalte je Paket. Änderungen unter scripts/mittwald und
.github bleiben außen vor. Ein reines Verwaltungspaket wird abgewiesen.

Die Freigabe wird unmittelbar vor dem Aufruf des Workers verbraucht. Fehler
vor diesem Punkt können die Datei bestehen lassen. Dann Freigabe prüfen oder
widerrufen. Nach einem Installationsversuch mit automatischem Rollback
erfolgt keine erneute Installation ohne neue Freigabe. Der Worker prüft die
Zieldateien, sichert sie, installiert, testet und aktualisiert current erst bei
Erfolg. Fehlgeschlagene Läufe liefern einen Fehlerstatus, auch wenn der
automatische Rollback erfolgreich war.

### Rücksicherung ohne GitHub-Verbindung

```bash
"$ADMIN/pull.sh" --rollback "$BACKUP_ID"
```

Die Sicherungs-ID stammt aus der Ausgabe BACKUP oder aus pending. Eine
Rücksicherung führt keinen Fetch aus und benötigt keine Installationsfreigabe.
Die HTTPS-Funktionsprüfung des Shops bleibt erforderlich. Die Grenzen des
Datei-Rollbacks und die Behandlung einer abgebrochenen Wiederherstellung sind
unten beschrieben.

Die Trennung der Verzeichnisse verhindert eine automatische Aktualisierung
der Verwaltung über die Dateiauswahl. Sie trennt keine Unix-Rechte. Unter
derselben UID ausgeführter PHP-Code könnte die Verwaltung und Freigaben
ändern. Deshalb ausschließlich geprüfte Änderungen freigeben. Die weiter
unten beschriebenen organisatorischen und technischen Grenzen gelten auch
für den Pull-Betrieb. Die SSH-Installation bleibt zusätzlich im Runner gesperrt.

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

- Nur für Push und SSH-Preflight erforderlich ist ein vertrauenswürdiger Runner mit Python ab 3.10, Git, OpenSSH, vollständiger
  Git-Historie und unverändertem Checkout des aktuellen pagespeed-deploy-Tipps.
  Skript aus geprüftem Stand verwenden. CI-Zugriff auf Secrets auf diesen
  freigegebenen Zweig beschränken. Keine Secrets in Git oder Kommandoargumenten.
- Auf Mittwald Bash, curl und PHP 8.2 als php im nichtinteraktiven PATH,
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

## Lesende Kompatibilitätsprüfung

Erst nach Freigabe der Serverprüfung aus einem geprüften Checkout aufrufen.
Der einzige akzeptierte Benutzer ist `ssh-uj28et@a-w11wuc`. OpenSSH erhält den
Namen vollständig über `-l` und das Ziel als eigenes Argument.

```sh
scripts/mittwald/deploy.py --preflight --user 'ssh-uj28et@a-w11wuc' \
  --identity "$KEY_FILE" --known-hosts "$KNOWN_HOSTS_FILE"
```

Der Runner benötigt Python 3.10+. Auf dem Ziel startet der Preflight mit
POSIX sh und prüft Bash, PHP-CLI mit aktiver Konfiguration, curl mit HTTPS, physische Verzeichnisse, Berechtigungsindikatoren
und Dateimetadaten. Er funktioniert vor dem Anlegen des privaten Verzeichnisses
und meldet dessen Fehlen. Er liest weder env.php noch netrc aus, startet kein
Magento, ruft keine Shop-URL auf und legt keine Sperren oder Sicherungen an.
SSH-Anmeldung und serverseitige Systemprotokollierung gehören zur Verbindung.
--execute ist im Preflight unzulässig.

Status 1 zeigt fehlende Voraussetzungen an. Auf dem Ziel wird kein Python
benötigt. Der Runner übermittelt worker.php als festes Argument an Bash und
die JSON-Daten über die Standardeingabe. Bash liefert die effektive UID.
Der PHP-Worker prüft vor der Sperre die CLI-Version und die Verfügbarkeit von
proc_open, proc_get_status, proc_terminate, proc_close, fsync und flock.
Die PHP-Sperre verwendet dieselbe lock-Datei wie die frühere Version.
Es gibt keine zusätzliche Abhängigkeit von rsync oder einem Git-Checkout auf
Mittwald. Sicherungen, manifest.json, current und pending bleiben kompatibel.

Bei verfügbaren pcntl-Signalfunktionen behandelt der Worker SIGHUP, SIGTERM
und SIGINT als Fehler. Bei hartem Prozessabbruch oder fehlender Signalunterstützung
kann ein manueller Wiederanlauf über die Sicherungs-ID in pending nötig sein.
Das gilt auch bei Verbindungsverlust. Vor einem erneuten Aufruf den Zustand prüfen.

Status 0 bestätigt nur die abgefragten Eigenschaften. Warnungen zur Lesbarkeit
von env.php müssen separat bewertet werden. Es erfolgen weder ein Schreibtest
noch eine Prüfung der Inhalte der Identitätsdatei, der PHP-Erweiterungen oder
der tatsächlichen Rechte anderer Prozesse.

## Sicherheitsgrenzen und vertrauliche Daten

**Befund:** Der Runner kann derzeit Shell-Befehle unter der SSH-Kennung
ausführen. Eine Pfadliste, das feste Login und ein Verzeichnis mit Modus 0700
schützen nicht vor Code unter derselben UID. Insbesondere Magento-CLI und
installierte PHP-Dateien können auf die für den Shop verfügbaren Daten zugreifen.
Auch ein erfolgreiches Preflight-Ergebnis bescheinigt keine Isolation.

Der Client schaltet Agent- und Portweiterleitung aus und verwendet eine
explizite Schlüsseldatei. Magento und curl erben nur PATH, HOME, LANG und
LC_ALL aus der Sitzung. Die Tests prüfen diese Beschränkung. Der aktuelle
Worker benötigt Zugriff auf Sicherungen und netrc. Eine getrennte
Sicherheitsdomäne ist damit noch nicht eingerichtet.

Für echte Trennung vor Freigabe mit Mittwald klären und separat umsetzen:

1. Build und Freigabe trennen. Im Build keine Deployment-Schlüssel bereitstellen.
   Ein unabhängiger, geschützter Runner prüft Commit und signiertes Artefakt.
   Kein vom zu installierenden Branch verändertes Skript mit Secrets ausführen.
2. SSH-Schlüssel serverseitig auf einen festen, administrativ installierten
   Empfänger begrenzen. Keine freie Shell, kein PTY, keine Weiterleitungen.
   Nur geprüfte Datenpakete akzeptieren. Dafür muss der aktuelle dynamische
   PHP- und Shell-Aufruf durch ein festes Protokoll ersetzt werden.
3. Eigene Betriebssystemidentitäten für Upload, Release-Verwaltung und PHP
   verwenden. Upload nur in ein isoliertes Eingangsverzeichnis erlauben.
   Der Upload-Benutzer darf weder env.php und Medien noch Sicherungen,
   HTTP-Zugangsdaten oder Datenbankdateien lesen. Eine separate Instanz
   hält die Backups außerhalb des Schreibzugriffs der PHP-Laufzeit.
4. HTTPS-Prüfungen mit eigener Identität und getrenntem Secret ausführen.
   Magento nur mit separater Testdatenbank, synthetischen Daten und minimalen
   Rechten betreiben. Selbst getrennte Unix-Konten verhindern nicht, dass
   veröffentlichter PHP-Code die eigenen Laufzeitdaten des Shops liest.
5. Mit Testdateien pro Identität nachweisen, dass verbotene Lese- und
   Schreibzugriffe tatsächlich scheitern. Falls der Tarif keine getrennten
   Identitäten zulässt, die Anwendung in einem eigenen isolierten Projekt
   ohne vertrauliche Fremddaten betreiben. Bis zur Prüfung bleibt die
   serverseitige Trennung offen.

## Aufruf des SSH-Runners

Offline-Tests aus dem Repository-Stamm. TEST_PHP kann auf einen PHP-8.2-Wrapper zeigen.

```sh
python3 -B -m unittest discover -s scripts/mittwald -v
scripts/mittwald/deploy.py --help
```

Nur für einen später autorisierten Echtbetrieb. Die Variablen für Schlüssel und
Hostliste enthalten Dateipfade. Deployment und Rollback erfordern --execute. Der separate Preflight öffnet eine SSH-Verbindung ohne dieses Flag.

```sh
scripts/mittwald/deploy.py --base "$BASE_SHA" --user 'ssh-uj28et@a-w11wuc' \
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
scripts/mittwald/deploy.py --rollback "$BACKUP_ID" --user 'ssh-uj28et@a-w11wuc' \
  --identity "$KEY_FILE" --known-hosts "$KNOWN_HOSTS_FILE" --execute
```

Bei fremder Wartungsdatei, Prüfsummenabweichung oder veralteter Sicherung wird
abgebrochen. Bei fehlgeschlagener Funktionsprüfung nach Rücksicherung wird der
Wartungsmodus wieder aktiviert. pending und Wartungsdateien nicht blind löschen.
