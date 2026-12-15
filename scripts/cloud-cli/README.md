# Codex Cloud für den PageSpeed-Testshop

Nur für praktikant-gif/schallenkammer-pagespeed, Projekt p-btsd26, App a-w11wuc.
Der Sollpfad ist /home/p-btsd26/html/staging-2-kopie/shop-staging auf
ssh.isenstedt.project.host (Port 22). Testdomain https://pagespeed.schallenkammer.de/
und Datenbankname mysql_w6ri7r dienen nur zur Zuordnung. Kein Datenbankzugriff.

## Wiederholbare Einrichtung

Im geprüften Cloud-Image mit Bash, Node ab 22.12, npm, Git, [GitHub CLI](https://cli.github.com/),
OpenSSH und Debian amd64 mit curl, sha256sum und dpkg-deb aus dem Repository ausführen.

```bash
bash scripts/cloud-cli/install.sh
source scripts/cloud-cli/env.sh
gh api repos/praktikant-gif/schallenkammer-pagespeed --jq '[.permissions.pull,.permissions.push]'
```

Der offizielle Erstinstallationsbefehl lautet `npm install -g @mittwald/cli`.
Das Skript fixiert die geprüfte CLI-Version 1.31.2, deaktiviert npm-Lifecycle-Skripte
und verwendet einen eigenen globalen Präfix unter /workspace/work/cloud-cli.
Transitive npm-Abhängigkeiten sind nicht gesperrt. Fehlendes rsync wird mit
SHA-256-Prüfung aus Debian-Paketen lokal entpackt. Sind Pakete nicht mehr
verfügbar, Version und Hash über signierte Debian-Paketlisten aktualisieren.
gh kommt aus dem Cloud-Image. GitHub-Authentifizierung über die bestehende
Cloud-Integration beibehalten. Keine Login-Datei erzeugen.

Für künftige Tasks das Installationsskript im Cloud-Setup nach dem Checkout
ausführen. In jeder neuen Bash-Shell env.sh laden. Setup-Exporte allein
überdauern keinen Shell-Wechsel. Falls der Arbeitsbranch diese Dateien nicht
enthält, im Setup den geprüften vollständigen Commit als CLOUD_CLI_SHA
hinterlegen und ausschließlich diese Dateien aus dem autorisierten Origin beziehen.

```bash
set -euo pipefail
[[ "$CLOUD_CLI_SHA" =~ ^[0-9a-f]{40}$ ]]
git fetch --no-tags origin refs/heads/setup/cloud-cli
git merge-base --is-ancestor "$CLOUD_CLI_SHA" FETCH_HEAD
mkdir -p /workspace/work/cli-setup
git archive "$CLOUD_CLI_SHA" scripts/cloud-cli | tar -x -C /workspace/work/cli-setup
bash /workspace/work/cli-setup/scripts/cloud-cli/install.sh
```

Dann je Shell `source /workspace/work/cli-setup/scripts/cloud-cli/env.sh`.
Bei flachem Checkout muss der geprüfte Commit im Fetch enthalten sein.
Niemals ungeprüfte Branch-Skripte mit Secrets starten. Keine privaten Daten
in Caches oder Repository übernehmen. Das Setup verändert keine Cloud-Richtlinien.

## Mittwald-Zugriff

1. Für API-Aufrufe muss der Betreiber api.mittwald.de über HTTPS (443)
   freigeben. Direkte SSH-Verbindungen benötigen zusätzlich funktionierendes
   DNS und TCP 22 aus genau dieser Cloud.
2. In [mStudio unter API-Tokens](https://studio.mittwald.de/app/profile/api-tokens)
   einen befristeten Lese-Token für eine Identität mit ausschließlich dem
   Projekt p-btsd26 und Leserechten für Projekt und App anlegen. Geerbte
   Rechte prüfen. Das geprüfte API-Schema für persönliche Tokens kennt
   api_read und api_write, keine Projektbindung im Erstellungsaufruf.
   Nur api_read für Projekt- und App-Metadaten vorsehen. Keine Schreib-,
   Datenbank- oder SSH-Verwaltungsrechte erforderlich. Ohne bestätigte
   Beschränkung der Identität keinen breiteren Token einsetzen.
3. MITTWALD_API_TOKEN ausschließlich über geschützte Laufzeit-Injektion
   bereitstellen. Keine Übergabe im Befehl, kein mw login token, kein
   Shell-Tracing. Falls Secrets nur im Setup verfügbar sind, steht die
   API später ohne sichere Laufzeit-Injektion nicht zur Verfügung.
4. Der lokale CLI-Kontext ist eine Vorauswahl. Vor jeder Aktion explizite
   IDs verwenden und auf abweichende .mw-context.json achten. Erst nach
   Freigabe mit `mw app ssh a-w11wuc --info` die API-Verbindungsdaten ohne
   SSH-Anmeldung prüfen. Bei abweichendem Host, Benutzer oder Pfad abbrechen.

## SSH und Übertragung

Die CLI hängt die App-ID selbst an MITTWALD_SSH_USER=ssh-uj28et an.
Vollständiger Benutzer für OpenSSH ist ssh-uj28et@a-w11wuc.
SSH-Berechtigungen sind unabhängig vom API-Token. Nur eine geschützte,
passende Schlüsseldatei über MITTWALD_SSH_IDENTITY_FILE einbinden.
Hostschlüssel vorab unabhängig bestätigen und in einer geschützten
known_hosts-Datei hinterlegen. Keine automatische Hostannahme.

Nur falls ein eigener Cloud-Schlüssel nötig ist, in einer geschützten
Schlüsselverwaltung mit dauerhaftem Speicher außerhalb des Checkouts
erzeugen. SECURE_DIR muss ein privates Verzeichnis sein. Nur die .pub-Datei
beim bestehenden SSH-Benutzer hinterlegen.

```bash
(
  set -eu
  umask 077
  key="${SECURE_DIR:?}/pagespeed-cloud"
  test ! -e "$key" && test ! -e "$key.pub" || exit 1
  ssh-keygen -q -t ed25519 -a 100 -C pagespeed-cloud -f "$key"
  cat "$key.pub"
)
```

Lokal geprüfte Befehlsformen der [Mittwald CLI](https://www.npmjs.com/package/@mittwald/cli)
sind nachfolgend aufgeführt. Nur die Hilfe wurde geprüft. Auch dry-run
öffnet eine Verbindung und kann Dateinamen offenlegen. Keine Shopdaten abrufen.

| Befehl | Funktion |
|---|---|
| `mw app ssh a-w11wuc --test` | Anmeldung testen |
| `mw app ssh a-w11wuc` | SSH-Sitzung |
| `mw app exec pwd -i a-w11wuc` | Befehl über SSH |
| `mw app upload a-w11wuc --source DIR --dry-run` | rsync-Vorschau zum App-Pfad |
| `mw app download a-w11wuc --target DIR --dry-run` | rsync-Vorschau vom App-Pfad |
| `mw stack deploy`, `mw experimental deploy` | Container-Funktionen, für diesen Magento-Dienst ungeeignet |

Keine Synchronisation des gesamten Repositories. Upload oder SSH-Ausführung
ersetzen weder Freigaben noch Backup, Funktionstests und Rollback des
bestehenden Deployment-Dienstes. Der Installationsmodus bleibt unverändert.

## Betrieb mit dem vorhandenen Mittwald-Dienst

Die Konfiguration in .mw-context.json gilt im Checkout dieses Branches.
Die CLI-Einrichtung und der Deployment-Zweig bleiben getrennt. Bei der
Einrichtung anderer Branches die Datei nur in ein isoliertes Arbeitsverzeichnis
mitnehmen. Die Prüfskripte aus dem Setup-Checkout am Repository-Stamm ausführen.
Die Versionen und die beiden unveränderlichen Referenzen stehen in versions.env.
Fehlt gh, versucht install.sh den Bezug der fixierten Debian-Version aus
den signierten Paketlisten des Images. Falls sie fehlt, das bestehende Image
mit gh verwenden. Für die Tests PHP 8.2 mit Sodium, Python 3, rsync und Node
bereitstellen. Python läuft nur im Testtreiber auf der Cloud bzw. dem Runner.

### Erstprüfung ohne Serverzugriff

```bash
git fetch --no-tags origin refs/heads/setup/mittwald-deployment:refs/remotes/origin/setup/mittwald-deployment refs/heads/pagespeed-deploy:refs/remotes/origin/pagespeed-deploy
bash scripts/cloud-cli/install.sh
bash scripts/cloud-cli/test.sh
bash scripts/cloud-cli/verify.sh preview bb7eb6f155f20087ccb202f750c804d9ce94340d
```

Der letzte Befehl vergleicht den lokalen Stand von origin/pagespeed-deploy
mit dem damaligen main-Stand. Bei späteren Prüfungen die SHA des tatsächlich
installierten, bestätigten Vorgängers einsetzen. Der lokale Vergleich führt
keine SSH-Befehle aus und beweist keinen Serverstand. Die Tests laden aus
dem lokalen Git-Objektspeicher exakt denselben Prüfcode wie der Hosted-Runner.
Keine Kandidatenskripte ausführen. Neue und geänderte reguläre Dateien unter
app/code und app/design/frontend werden nach Pfad, Typ, Git-Modus und
Gesamtgröße geprüft. PHP, JavaScript und XML erhalten zusätzliche Syntaxprüfungen.
Die Verwaltung und .github gehören nicht zum Shop-Paket. Die Autorisierung
für eine Installation erfolgt separat im Dienst.

### API-Prüfung bei Bedarf

Das Cloud-System unterstützt Vault-Referenzen als Laufzeitvariablen sowie
domänenbeschränkte Netzwerk-Secrets. Für MITTWALD_API_TOKEN bevorzugt eine
Netzwerkbindung nur für api.mittwald.de einrichten und die CLI-Kompatibilität
mit dem Projekt-Lesetoken verifizieren. Beim Einsatz einer direkten
Vault-Laufzeitvariable ist der Wert für Prozesse lesbar. Dafür nur einen
isolierten Prüf-Task mit geprüftem Setup und ohne Shop-Codeausführung verwenden.
Keine Klartextvariable oder persistente Token-Datei. auth.env.example enthält
ausschließlich die Namen. Die persönliche API-Identität vorher in mStudio
auf p-btsd26 begrenzen. Der Hosted-Weg benötigt diesen Token nicht.

```bash
bash scripts/cloud-cli/preflight.sh
```

Die Prüfung unterdrückt Kontodaten und verwendet einen temporären Schreibkontext.
Nur bei bestätigtem Ziel, direktem SSH-Netz, verifizierter Host-Bindung und
separater zulässiger Testidentität kommt mw app ssh a-w11wuc --test infrage.
CLI 1.31.2 startet dafür /bin/true und wertet in der untersuchten Implementierung
den spawnSync-Status nicht aus. Ein Exitcode 0 allein ist kein SSH-Nachweis.
Den eingeschränkten Ereignisschlüssel niemals dafür umwidmen.

### GitHub Actions als Übertragungsweg

[Verbindliche Einrichtung des bestehenden Dienstes](https://github.com/praktikant-gif/schallenkammer-pagespeed/blob/5a7c0083ad3e61b5dfdb33fcc21ed5de854d62f6/docs/pagespeed-hosted/README.md)
einschließlich SSH-Zwangsbefehl, getrennten Schlüsseln, Isolationsprüfung,
Branchschutz und Schutz der anonymen Testantworten anwenden. Den vorhandenen
Dienst zuerst auf Kompatibilität mit dem gepinnten Kit prüfen. Keine alte
Installation ungeprüft überschreiben. Ohne echten Nachweis keine Freigabe.

Nur nach diesen Prüfungen kann der Betreiber pagespeed-check.yml als
.github/workflows/pagespeed-check.yml ausschließlich auf pagespeed-deploy
übernehmen. Das löst einen echten Hosted-Check aus. Er holt den Branch in
den Verwaltungscache, liest den Basisstand, prüft Release-Pin, Shoprouten
und Änderungen. Er installiert keine Shop-Dateien. Der Modus check ist
fest kodiert, der Folgejob entfernt. Der Check ist kein rein lokaler Dry-Run.
Erwartet wird das Artefakt pagespeed-SHA-RUN-VERSUCH mit status checked.

Im Environment pagespeed-staging die sechs Zielvariablen und vier Secrets
exakt gemäß Abschnitt 3 der verlinkten Anleitung prüfen. PAGESPEED_MODE=check,
PAGESPEED_CODEX_ENABLED=false. Für den späteren Betrieb nach ausdrücklicher
Freigabe den Check durch den dort fixierten vollständigen Workflow ersetzen,
keine parallelen Release-Jobs einrichten. Dieser nutzt den Server-Pull,
signierte Freigaben, Backup, Funktionstests, sechs Lighthouse-Kombinationen
und Rollback. Die drei Routen sind /, /whiteboards und /magnetfolie-190-roh.html.
Eine Folgeschleife benötigt zusätzlich die in Abschnitt 6 genannten Einstellungen.
Keine Aktivierung in der Einrichtungsphase.

Offizielle Referenzen für [Installation](https://developer.mittwald.de/de/docs/v2/cli/usage/install/),
[CLI](https://developer.mittwald.de/de/docs/v2/cli/usage/intro/) und
[API-Zugriff](https://developer.mittwald.de/de/docs/api/intro/#obtaining-an-api-token).

[Aktuelle Cloud-Einrichtung, CLI-Abgleich und Betreibercheck](CHECK.md)

## Offizielle Upload-Vorschau für die Cloud

Nur bei freigegebener API-Prüfung in einem vertrauenswürdigen Setup-Checkout
mit der installierten CLI 1.31.2 verwenden. Windows-Konfigurationen werden
nicht automatisch in diese Cloud übernommen.

1. MITTWALD_API_TOKEN durch den Cloud-Betreiber aus dem Vault zur Laufzeit
   bereitstellen. Bevorzugt Netzwerk-Secret nur für api.mittwald.de, sofern
   mit der CLI kompatibel. Identität auf p-btsd26 beschränken, api_read für
   Projekt- und App-Metadaten. Keine Admin-Identität oder Setup-Datei mit Token.
2. Nur wenn codex_pagespeed für diesen Zweck freigegeben ist, den passenden
   privaten Schlüssel über eine geschützte kurzlebige Dateibereitstellung
   außerhalb von Checkout und Cache einbinden. MITTWALD_SSH_IDENTITY_FILE
   auf ihren absoluten Pfad ohne Leer- oder Shell-Sonderzeichen setzen.
   Eigentümer ist der ausführende Benutzer, Modus 0400 oder 0600. Keine
   Symlinks oder Hardlinks. Keine Schlüssel in Konfigurationstext kopieren.
   Wenn keine geschützte Dateibereitstellung existiert, hier stoppen.
3. Cloud-DNS und direkte TCP-Unterstützung für ssh.isenstedt.project.host:22
   durch den Betreiber klären. Die HTTPS-Freigabe allein genügt nicht.
   Hostschlüssel unabhängig bestätigen. Nur die vorgesehene Identität,
   strikte Hostprüfung und nichtinteraktive Anmeldung verwenden. Ein reiner
   Ereignisschlüssel mit Zwangsbefehl eignet sich nicht für rsync.
4. Ab Repository-Wurzel bash scripts/cloud-cli/preflight.sh --prepare aufrufen.
   Es erfolgen API-Lesezugriffe und eine temporäre lokale Kontextsetzung.
   Die Vorlage wird nur bei übereinstimmenden Projekt- und App-IDs, Host,
   Benutzer, App-Verzeichnis und geeigneten Dateirechten ausgegeben.
   Die lokale Prüfung umfasst Metadaten und den Fingerabdruck. Keine SSH-Anmeldung.
5. Die Vorlage jetzt nicht ausführen. Erst nach Freigabe ausschließlich ein
   temporäres, geprüftes Verzeichnis ohne Filterdatei, Links, Konfiguration
   oder Kundendaten als VERIFIED_SOURCE_DIRECTORY verwenden. Der abschließende
   Schrägstrich erhält die relative Struktur. Der App-Basispfad darf genau
   /home/p-btsd26/html/staging-2-kopie oder dessen Unterordner shop-staging
   sein. Nur im ersten Fall wird --remote-sub-directory shop-staging ergänzt.
   Der tatsächliche Remote-Pfad und die Authentifizierung sind unbestätigt.
   Der Test benötigt keinen Datenbankzugriff.

### Geschützte Cloud-Bereitstellung für die offizielle CLI

Vor dem Einsatz der obigen Vorlage erforderlich:

- Die Cloud muss die freigegebene Mittwald-Identität ausschließlich für
  p-btsd26 zur Laufzeit über MITTWALD_API_TOKEN bereitstellen. Keinen
  Hauptkonto-Token verwenden. CLI-Kontext und erfolgreicher Projektabruf
  belegen keine ausschließliche Projektberechtigung.
- Die Zuordnung von codex_pagespeed anhand des öffentlichen Fingerabdrucks
  und der Rechte des separaten SSH-Benutzers unabhängig bestätigen.
  Nur über eine geschützte kurzlebige Dateibereitstellung unter /run, /tmp
  oder /dev/shm in einem eigenen Verzeichnis mit Modus 0700 einbinden.
  Der absolute Pfad in MITTWALD_SSH_IDENTITY_FILE darf ausschließlich
  Buchstaben (ASCII), Ziffern, Punkt, Schrägstrich, Unterstrich und Bindestrich
  enthalten. Die Prüfung kontrolliert Pfad und Metadaten. Der Betreiber
  muss die automatische Entfernung nach dem Task sicherstellen.
- Für TCP über den verwalteten Cloud-Proxy ist eine aktive Tailscale-Anbindung
  mit einer passenden Route zum SSH-Host nötig. Die lokale Namensauflösung
  ist dafür kein Nachweis. Erst nach Freigabe den tatsächlichen OpenSSH-
  und rsync-Transport über HTTP CONNECT mit Zielhostnamen prüfen.
  Die CLI-Option --ssh-identity-file richtet kein ProxyCommand ein.
  Weder Exitcode 0 von mw app ssh --test noch die Befehlsvorlage beweisen
  eine erfolgreiche Anmeldung. Keine abweichenden Hostschlüssel akzeptieren.

Offline-Tests ab Repository-Wurzel mit python3 -IB scripts/cloud-cli/test-prepare.py.

### Bestehendes Schlüsselpaar codex_pagespeed

Der über Windows und mStudio bestätigte öffentliche Fingerabdruck ist in
prepare-upload.py fixiert. Der Schalter --prepare prüft zusätzlich mit
ssh-keygen -y lokal die Übereinstimmung der geschützten Schlüsseldatei.
Es wird kein Schlüssel erzeugt. Die Prüfung erwartet einen ohne Interaktion
lesbaren Schlüssel. Bei einem passwortgeschützten Schlüssel bricht sie ab.
Den Schlüsselschutz nicht entfernen. Der Vergleich ersetzt weder die Prüfung
des Mittwald-Hostschlüssels noch den Nachweis der Benutzerberechtigungen.

Nur im geprüften Setup-Checkout mit einem geschützten MITTWALD_API_TOKEN
der auf p-btsd26 begrenzten Identität ausführen. Kein mw login token im Runner.

- bash scripts/cloud-cli/preflight.sh prüft die API-Zuordnung.
- bash scripts/cloud-cli/preflight.sh --prepare prüft zusätzlich die Identität
  und gibt die Vorlage für mw app upload aus. Keine Übertragung.

Projekt und App werden mit -o json abgefragt. Für login status, context set
und app ssh --info bietet die installierte CLI 1.31.2 laut Hilfe keine
JSON-Option. Ihre Rohdaten werden nicht ausgegeben.

GitHub-hosted Ubuntu kann die offizielle CLI mit kompatiblem Node, npm,
OpenSSH und rsync ausführen. Die Cloud-Installation wird nicht übernommen.
Der vorhandene Connectivity-Workflow enthält keine CLI-Aufrufe. Erst nach
Betreiberfreigabe wäre dafür ein eigener Schritt im vorhandenen Ablauf nötig.
Nur das geschützte Environment pagespeed-staging verwenden. Den Schlüssel
nur während des freigegebenen Schritts in einem privaten temporären
Verzeichnis bereitstellen und danach entfernen. Vorher den verifizierten
Server-Hostschlüssel, die Beschränkung auf den vorgesehenen SSH-Benutzer
und die Zulässigkeit von rsync prüfen. Bestehende Zwangsbefehle beibehalten.

### Passphrasegeschütztes codex_pagespeed in GitHub Actions

Der frühere dateibasierte Test preflight.sh --prepare erwartet einen ohne
Passphrase lesbaren Schlüssel. Für codex_pagespeed den Schutz beibehalten.
agent-check.sh prüft separat die Entsperrung mit OpenSSH. Er wird von keinem
Workflow aufgerufen. Er akzeptiert keine Folgekommandos und beendet den Agenten
beim Verlassen des Schritts. Keine SSH-Verbindung oder Übertragung.

**Vor dem Hinterlegen der beiden neuen Secrets** muss der Betreiber anhand der
Mittwald-Benutzerzuordnung und Rechte oder einer Bestätigung durch Mittwald
feststellen, dass ssh-uj28et@a-w11wuc ausschließlich den freigegebenen
Testzugriff in p-btsd26 hat. Den Schlüssel-Fingerabdruck diesem Zugang zuordnen,
weitere Berechtigungen desselben Schlüssels ausschließen und die wirksame
Schreibgrenze des SSH-Zugangs prüfen. Ein Startverzeichnis oder ein erfolgreicher
Login belegt keine Zugriffsbeschränkung. Keine fremden Verzeichnisse testen.
Bei unklarer Isolation, unzulässigem rsync oder Konflikt mit einer bestehenden
Befehlssperre keine Bereitstellung. Kein Wechsel auf einen weiter berechtigten
Benutzer. MITTWALD_KNOWN_HOSTS muss unabhängig bestätigte Hostschlüssel für
ssh.isenstedt.project.host enthalten.

Ausschließlich im geschützten Environment pagespeed-staging für pagespeed-deploy
MITTWALD_SSH_PRIVATE_KEY (vollständige verschlüsselte OpenSSH-Datei, mehrzeilig)
und MITTWALD_SSH_PASSPHRASE (Passphrase unverändert) getrennt hinterlegen.
Nur zusammen für den geprüften Schritt auf einem frischen GitHub-hosted
Ubuntu-Runner zulassen. Wer einen solchen Schritt ändern darf, könnte beide
Geheimnisse verwenden. Deshalb Freigabe und Kontrolle des Workflow-Codes
vorher sicherstellen. Keine PR-Ausführung, fremden Actions, Shop-Skripte,
Debug-Ausgaben, Artefakte oder Caches mit Secrets. Der reine Agententest
benötigt nur diese beiden Secrets und MITTWALD_KNOWN_HOSTS. MITTWALD_API_TOKEN
erst bei den offiziellen mw-Befehlen verwenden.

Nach gesonderter Freigabe den geprüften Skriptstand aus setup/cloud-cli per
vollständiger Commit-ID referenzieren. Job an pagespeed-staging binden.
RUNNER_ENVIRONMENT aus runner.environment setzen. GITHUB_REPOSITORY,
GITHUB_REF und GITHUB_EVENT_NAME kommen vom Runner. Der Check erwartet push
auf pagespeed-deploy. Die lokalen Prüfungen ersetzen keinen GitHub-Schutz.

OpenSSH lädt die verschlüsselte Datei über einmaliges SSH_ASKPASS und ssh-add
in einen leeren Agenten mit 300 Sekunden Schlüssellebensdauer. ssh-add -H/-h
bindet die Nutzung an den verifizierten Zielhost. OpenSSH ab 8.9 mit
Unterstützung für Zielbeschränkungen erforderlich. Kein unbeschränkter Fallback.
Diese Bindung begrenzt keine Serverpfade. Nach dem Laden wird der Fingerabdruck
der einzigen Agentenidentität geprüft. Die Passphrase steht weder im Hilfsskript
noch in der Kommandozeile. Das temporäre Verzeichnis wird beim regulären Ende
und bei behandelten Signalen gelöscht. Der Runner muss kurzlebig sein.

Mittwald CLI 1.31.2 übergibt die Identität an OpenSSH und startet rsync mit
geerbter Umgebung. Die Agentenverwaltung ist OpenSSH-Funktionalität, kein
mw-Unterbefehl. Für eine spätere separat freigegebene Nutzung müsste mw
innerhalb derselben Agentenlaufzeit mit SSH_AUTH_SOCK, MITTWALD_SSH_USER=ssh-uj28et
und MITTWALD_SSH_IDENTITY_FILE auf die verschlüsselte Datei laufen. Dabei
strikte Hostprüfung mit dem verifizierten known_hosts, BatchMode,
IdentitiesOnly und deaktivierte Agentenweiterleitung sicherstellen.
Das bisherige --prepare prüft keinen Agenten. Ein Folgeschritt kann den
beendeten Agenten nicht übernehmen. Für das echte Ziel ist noch kein
Authentifizierungsnachweis erbracht.

Offline-Test mit bash scripts/cloud-cli/test-agent.sh ohne Laufzeit-Secrets.
Sechs synthetische Fälle lokal bestanden, darunter falscher Fingerabdruck,
falsche Passphrase, unverschlüsselter Schlüssel, falscher Hosteintrag,
falscher Branch und der erfolgreiche verschlüsselte Testfall.

### Inaktiver Schritt für den offiziellen Dry-Run

Der Standardaufruf von agent-check.sh bleibt lokal. Nur die Option --preview
ruft innerhalb der Agentenlaufzeit mw login status, Kontext, JSON-Prüfungen,
mw app ssh --info und mw app upload --dry-run auf. Die zusätzliche lokale
rsync-Argumentprüfung akzeptiert nur den geprüften vollständigen Zielpfad und
eine feste synthetische Textdatei. Sie erzwingt die verifizierten Hostschlüssel
und übergibt keine API-Zugangsdaten an rsync. Kein Schreibmodus implementiert.

Erst nach Entzug aller weitergehenden Codex-Schreibzugriffe und Bestätigung
der SSH-Isolation vom Betreiber in den bestehenden GitHub-hosted Ablauf
integrieren. Ausschließlich aus diesem geprüften Commit per vollständiger SHA
die drei Dateien agent-check.sh, prepare-upload.py und preview-rsync.py nach
$RUNNER_TEMP/mw-kit laden. Kein Checkout oder Code aus dem veränderbaren
Shop-Branch im privilegierten Job. CLI 1.31.2, kompatibles Node, OpenSSH,
Python 3 und /usr/bin/rsync vorher ohne Secrets bereitstellen und überprüfen.
Nur in einem separaten, sauberen Job mit environment: pagespeed-staging,
permissions: contents: read und dem bestehenden Push-Filter verwenden.

Inaktiver Auszug für den Betreiber, keine Workflow-Aktivierung:

```yaml
- name: Mittwald CLI preview
  shell: bash
  timeout-minutes: 5
  env:
    RUNNER_ENVIRONMENT: ${{ runner.environment }}
    MITTWALD_API_TOKEN: ${{ secrets.MITTWALD_API_TOKEN }}
    MITTWALD_KNOWN_HOSTS: ${{ secrets.MITTWALD_KNOWN_HOSTS }}
    MITTWALD_SSH_PRIVATE_KEY: ${{ secrets.MITTWALD_SSH_PRIVATE_KEY }}
    MITTWALD_SSH_PASSPHRASE: ${{ secrets.MITTWALD_SSH_PASSPHRASE }}
  run: bash "$RUNNER_TEMP/mw-kit/agent-check.sh" --preview
```

Dieser Schritt ist nur für die Vorschau. Ein späterer Einzeldateitest
erfordert gesonderte Zustimmung, Ausschluss einer vorhandenen gleichnamigen
Datei und Prüfung des Inhalts am Ziel. Kein Entfernen einer Sperre.
