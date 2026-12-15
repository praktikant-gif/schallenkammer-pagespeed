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
