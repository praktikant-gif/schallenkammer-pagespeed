# Einmalige Einrichtung und installationsfreier Check

## Cloud-Setup und Wartung

Die Instanz erlaubt in dieser Sitzung keine Veröffentlichung eines dauerhaften
Setup-Hooks. Im regulären Setup- und Wartungsschritt den geprüften vollständigen
Commit als CLOUD_CLI_SHA fixieren. Das Image muss wie bisher Bash, Git, Node
mit npm, OpenSSH, curl, tar und Debian-amd64-Werkzeuge mitbringen.
Die vorhandene Installation wird weiterverwendet. Erforderliche Paketquellen
sind npm und bei fehlendem rsync Debian. Mit der bereits autorisierten
GitHub-Verbindung im Checkout ausführen, ohne Mittwald-Zugangsdaten.

```bash
set -euo pipefail
umask 077
[[ "$CLOUD_CLI_SHA" =~ ^[0-9a-f]{40}$ ]]
[[ $(git remote get-url origin) == https://github.com/praktikant-gif/schallenkammer-pagespeed.git ]]
git fetch --no-tags origin refs/heads/setup/cloud-cli
git merge-base --is-ancestor "$CLOUD_CLI_SHA" FETCH_HEAD
mkdir -p /workspace/work
kit=$(mktemp -d /workspace/work/cli.XXXXXXXX)
git archive "$CLOUD_CLI_SHA" scripts/cloud-cli | tar -xf - -C "$kit"
bash "$kit/scripts/cloud-cli/setup-session.sh"
```

Je neuer Bash-Shell `source /workspace/work/cloud-cli/session.env` ausführen.
Wenn das Cloud-Profil BASH_ENV unterstützt, diesen Pfad nur bei vorhandenem
vertrauenswürdigem Setup und ohne Überschreiben einer bestehenden Konfiguration
als BASH_ENV hinterlegen. Sonst explizit laden. Der Commit muss lokal verfügbar
sein. Das Setup installiert keine Workflows und schreibt keine Secrets.

Die [offizielle README](https://github.com/mittwald/cli) und das installierte
npm-Paket nennen Node >=22.12.0 und warnen vor Laufzeitabhängigkeiten der
globalen npm-Installation. Die konkrete Formulierung des Hinweises zu Node 24
war online nicht prüfbar. Auf Node 24.22.3 bestehen Hilfe- und lokale
rsync-Tests der CLI 1.31.2. Das ist keine Zusicherung für Remote-Funktionen.
Bei Inkompatibilität die CLI isoliert mit Node 22 ab 22.12 prüfen.
Das bestehende Lighthouse-Kit braucht separat Node 24. Auf einem GitHub-hosted
Linux-Runner ist eine optionale npm-Installation mit kompatiblem Node und rsync
möglich. Der hier verwendete SSH-Dienst benötigt weder mw noch einen API-Token.

## Lokale CLI-Referenz und Upload-Entscheidung

Für alle vier App-Befehle sind --ssh-user und --ssh-identity-file sowie
MITTWALD_SSH_USER und MITTWALD_SSH_IDENTITY_FILE dokumentiert. Nur den
Benutzerstamm ssh-uj28et verwenden. Der App-Suffix wird ergänzt.

| Befehlsform | Relevante Optionen |
|---|---|
| mw app ssh a-w11wuc | --info, --test, --cd, --no-cd, --generate-intellij-config |
| mw app upload a-w11wuc | --source VERZEICHNIS, --dry-run, --exclude, --remote-sub-directory, -q |
| mw app download a-w11wuc | --target VERZEICHNIS, --dry-run, --exclude, --remote-sub-directory, -q |
| mw app exec BEFEHL | -i/--installation-id a-w11wuc, -w/--workdir, -e/--env, -q |

Keine dedizierte Einzeldateioption. Eine Datei ist über ein isoliertes
Quellverzeichnis mit genau einem relativen Pfad darstellbar. Der Parser
erhält den Schrägstrich. Nur ein abschließendes / am Quellverzeichnis
überträgt dessen Inhalt ohne zusätzlichen Ordner. Der Zielpfad entsteht aus
dem Web-Verzeichnis des Projekts und dem Installationspfad der App.
API-Daten wurden ausschließlich simuliert. Jede Abweichung vom Sollpfad
muss vor einer realen Übertragung zum Abbruch führen. Kein Unterverzeichnis
überschreiben, keine Löschoption, keine Filterdatei aus dem Kandidaten übernehmen.
Auch die Vorschau benötigt SSH und eine API-Abfrage.

Die CLI reicht rsync-Archivoptionen durch. Sie überschreibt bestehende Dateien
und erzwingt weder die Dateifreigabe noch ein Backup oder Rollback. Der
eingeschränkte Ereignisschlüssel ist kein rsync-Schlüssel. Der Test verwendet
nur synthetisches Material, keinen Upload-Wrapper für echte Shop-Dateien.
Der Server-Pull bleibt verbindlich.

## Betreiberprüfung vor Freigabe

In [pagespeed-staging](https://github.com/praktikant-gif/schallenkammer-pagespeed/settings/environments)
auf den Deployment-Branch beschränkte Verwendung prüfen. Keine Rechte für den
Cloud-Token erweitern. Diese acht Variablen exakt prüfen.

```text
MITTWALD_PROJECT_ID=p-btsd26
MITTWALD_APP_ID=a-w11wuc
MITTWALD_SSH_HOST=ssh.isenstedt.project.host
MITTWALD_SSH_USER=ssh-uj28et@a-w11wuc
MAGENTO_PATH=/home/p-btsd26/html/staging-2-kopie/shop-staging
PAGESPEED_URL=https://pagespeed.schallenkammer.de/
PAGESPEED_MODE=check
PAGESPEED_CODEX_ENABLED=false
```

Nur die Existenz der Environment-Secrets prüfen. Keine Werte ausgeben.

- MITTWALD_SSH_PRIVATE_KEY für den eingeschränkten Ereigniszugang
- MITTWALD_KNOWN_HOSTS für den unabhängig verifizierten Hostschlüssel
- PAGESPEED_RELEASE_SEED passend zum Release-Pin, getrennt vom Isolationsschlüssel
- PAGESPEED_HTTP_AUTH für den technischen Testshop-Zugang

Bei ausreichendem Lesezugriff prüft `python3 -IB scripts/cloud-cli/check-environment.py`
die Variablen und Secret-Namen. Eine erfolgreiche Prüfung bestätigt keine
Schlüsselgültigkeit. Der Workflow ist auf check festgelegt. Die beiden
Modusschalter sind zusätzliche Betreiberprüfungen.

Vor Freigabe die [bestehenden Serveranforderungen](https://github.com/praktikant-gif/schallenkammer-pagespeed/blob/5a7c0083ad3e61b5dfdb33fcc21ed5de854d62f6/docs/pagespeed-hosted/README.md)
einschließlich UID-Trennung, gültiger Isolationsbescheinigung, Release-Pin,
SSH-Zwangsbefehl pagespeed-check-v1, geprüftem Basisstand, Shop-Ziel und
anonymen Antworten ohne Kundendaten bestätigen. Keine Sperre aufheben.

Erst nach ausdrücklicher Freigabe ausschließlich [pagespeed-check.yml](pagespeed-check.yml)
im GitHub-Webeditor auf pagespeed-deploy unter .github/workflows/pagespeed-check.yml
übernehmen. Der Push startet den Runner. Er erstellt einen Verwaltungscache
bzw. aktualisiert ihn, prüft die drei Shoprouten, den Git-Stand und die Signaturzuordnung.
Er installiert keine Shop-Dateien. Die Übernahme selbst ist bereits der Start.
Ergebnis über gh run list --workflow pagespeed-check.yml --branch pagespeed-deploy
abrufen und im Artefakt den Status checked sowie die erwartete SHA prüfen.
