# PageSpeed auf GitHub-hosted Runnern · Aktivierung durch den Betreiber

**Noch nicht aktiviert.** [Vollständiger Workflow](pagespeed-staging.yml) ·
[Tests](Tests.txt) · [Serverwerkzeuge](server) · [Runner](runner).
Diese Fassung ersetzt für die Einrichtung den früheren Entwurf mit eigenem Runner.
Nur die Workflow-Datei wird später in den Deployment-Branch übernommen. Beide
Jobs laufen auf kurzlebigen GitHub-VMs mit `ubuntu-24.04`. Die eingerichtete
Mittwald-Verwaltung bleibt für Git-Abruf, Installation und Rollback zuständig.
Es ist kein zusätzlicher dauerhaft laufender Dienst vorgesehen.

## 1. Grenzen vor der Aktivierung

- Das Paket ist auf den unveränderlichen Commit
  `dbb94de336c6e6f3c5d412bcee2fbd3fcd68ecf8` im selben Repository festgelegt.
  Den Commit erreichbar halten. Die Verwaltung kommt aus diesem geprüften
  Stand. Shop-Code kommt ausschließlich vom Zweig `pagespeed-deploy`.
  Den Workflow und die Verwaltung unabhängig vom Shop-Code prüfen.
- Der Betreiber hat Testdatenverarbeitung **innerhalb** von p-btsd26 erlaubt.
  GitHub-hosted Chrome empfängt die öffentlichen Antworten der drei URLs.
  Daher vor Freigabe mit Betreiberrechten sicherstellen, dass diese anonymen
  Antworten, Bilder, eingebetteten Daten und Fehlerseiten keinerlei Kunden-,
  Bestell- oder Sitzungsdaten enthalten. Keine Kundenanmeldung, kein
  Warenkorb, keine Datenbankkopie, keine Magento-Logs und keine Testbestellungen
  auf GitHub. Wenn das nicht garantiert ist, darf die Messung dort nicht laufen.
- Das Einverständnis ersetzt weder die laufzeitseitige Trennung von
  Verwaltung und Shop noch die signierte Isolationsprüfung. Der Git-Lesetest
  bestätigt keine SSH-Befehlsbeschränkung und keine wirksame UID-Trennung.
  Prüfen, dass weder Web-PHP noch die vom Worker gestartete Magento-CLI die
  Verwaltungsdateien ändern oder deren Schlüssel lesen können. Der Worker
  startet PHP über den Server-PATH. Ohne geeignete getrennte Laufzeit, z. B.
  einen vom Betreiber kontrollierten CLI-Dienst mit eingeschränkten Rechten,
  teilt die CLI die UID des Workers. In diesem Fall **keine Freigabe ausstellen**.
  Falls Mittwald die Trennung oder erzwungene SSH-Kommandos nicht unterstützt,
  bleibt die Aktivierung blockiert. Auch Cron, Cache, Suchindex, Mail, ERP,
  Zahlungsanbieter und ausgehende Aufrufe des Shops müssen auf Testbetrieb
  beschränkt sein. Keine Zugriffe auf andere Shops.
- Zwei unterschiedliche Ed25519-Vertrauensanker sind erforderlich. Die
  mitgelieferte worker.php enthält leere Pins und verweigert Installationen.
  stage-admin.sh übernimmt nur bereits konfigurierte öffentliche Pins aus der
  installierten Verwaltung. Vorher deren Fingerabdrücke unabhängig prüfen.
  Leere oder nicht vertrauenswürdige Pins sind ein Blocker. Erst nach echter
  Prüfung darf der Betreiber die öffentlichen Verifikationsschlüssel in der
  geprüften Kandidatenfassung hinterlegen. Niemals einen Prüfbeleg aus dem
  Workflow selbst erzeugen. Das [Signaturformat](../../scripts/mittwald/README.md)
  bleibt unverändert. isolation.json wird von einer unabhängigen Stelle für
  höchstens 30 Tage bestätigt. Danach muss diese Stelle erneut prüfen.
  Der Release-Seed darf nur zum RELEASE_PIN gehören. Der Dienst erzeugt keinen
  Isolationsnachweis. Ein dauerhaft unbeaufsichtigter Betrieb über die
  Nachweisfrist hinaus ist mit dieser Sicherheitsvorgabe nicht möglich.

## 2. Mittwald · einmalige Vorbereitung in einer autorisierten Verwaltungssitzung

Die folgenden Blöcke sind für die **Betreiber-Shell im neuen Mittwald-Projekt**
bestimmt, etwa über einen dort bereitgestellten Terminalzugang. Sie benötigen
keinen lokalen Checkout und keine Verbindung aus Codex Cloud. Nur ein separates,
bereits autorisiertes Verwaltungskonto kann die Ersteinrichtung vornehmen.
Den eingeschränkten Workflow-Schlüssel nicht für die Einrichtung verwenden.
Es wurden keine dieser Serveraktionen ausgeführt.

### A. Verwaltungsstand unabhängig vom Deployment-Branch laden

Im selben Bash-Terminal ausführen. Die Befehle legen nur eine private
Verwaltungskopie an. Der Schlüssel für GitHub wird nicht ausgegeben.

```bash
set -euo pipefail
umask 077
D=/home/p-btsd26/.pagespeed-a-w11wuc
S=/home/p-btsd26/html/staging-2-kopie/shop-staging
KIT=dbb94de336c6e6f3c5d412bcee2fbd3fcd68ecf8
[[ "$(cd -P "$D" && pwd -P)" == "$D" && -O "$D" ]]
[[ "$(cd -P "$S" && pwd -P)" == "$S" ]]
cd "$D"
for f in github_readonly github_known_hosts; do
  [[ -f "$f" && ! -L "$f" && -O "$f" && -s "$f" ]]
done
[[ "$(stat -c %a github_readonly)" =~ ^(400|600)$ ]]
[[ "$(stat -c %a github_known_hosts)" =~ ^(400|600|644|444)$ ]]
[[ -d admin && ! -L admin && ! -e pending && ! -e install.sha ]]
[[ ! -e "$S/var/.maintenance.flag" ]]
mkdir "review-$KIT"
R="$D/review-$KIT"
(
  export GIT_CONFIG_NOSYSTEM=1 GIT_CONFIG_GLOBAL=/dev/null GIT_TERMINAL_PROMPT=0
  export SSH_ASKPASS_REQUIRE=never GIT_SSH_VARIANT=ssh
  export GIT_SSH_COMMAND="ssh -F /dev/null -T -oBatchMode=yes -oIdentityAgent=none -oIdentitiesOnly=yes -oCertificateFile=none -oPreferredAuthentications=publickey -oForwardAgent=no -oClearAllForwardings=yes -oStrictHostKeyChecking=yes -oUpdateHostKeys=no -oGlobalKnownHostsFile=/dev/null -oUserKnownHostsFile=$D/github_known_hosts -oIdentityFile=$D/github_readonly"
  git init -q --bare --template= "$R/kit.git"
  git --git-dir="$R/kit.git" -c core.hooksPath=/dev/null -c fetch.fsckObjects=true fetch --depth=1 --no-tags --no-recurse-submodules git@github.com:praktikant-gif/schallenkammer-pagespeed.git "$KIT"
  [[ "$(git --git-dir="$R/kit.git" rev-parse FETCH_HEAD)" == "$KIT" ]]
  git --git-dir="$R/kit.git" archive "$KIT:docs/pagespeed-hosted" | tar -xf - -C "$R"
)
php -v
git --version
php -l "$R/server/worker.php"
php -l "$R/server/pull.php"
bash -n "$R/server/forced-command.sh"
bash "$R/server/stage-admin.sh"
```

Der letzte Befehl erzeugt `admin.hosted` einmalig und übernimmt die bisherigen
öffentlichen Pins. Wenn er abbricht, den Fehler untersuchen und nicht mit
leeren Pins fortfahren. Für eine Wiederaufnahme nach einem neuen Login
D, S, KIT und R erneut setzen. admin.hosted im Betreiberterminal mit der
vorhandenen Version vergleichen, besonders eigene lokale Schutzmaßnahmen.
Keine Verwaltungsdateien, Diffs mit Geheimnissen oder private Schlüssel
in GitHub, Chat oder Ticket kopieren.

### B. Voraussetzungen, Ziel und Umschaltung

Die Dateien identity.json, current, locales.json, isolation.json, netrc,
github_known_hosts und github_readonly müssen im privaten D vorhanden sein.
current muss den nachweislich installierten Commit bezeichnen. Niemals einfach
die neueste Branch-SHA einsetzen. netrc darf nur den dedizierten HTTP-Zugang
des Testshops enthalten. Bestehende Sicherungen und das Bare-Repository
source.git werden erhalten. PHP 8.2 benötigt u. a. Sodium, proc_open,
proc_get_status, proc_close, proc_terminate, stream_select, fsync, flock
und link. Neue Dateien setzen dasselbe Dateisystem und Hardlink-Unterstützung
voraus. Das öffentliche Magento-Verzeichnis muss exakt S sein.

Vor dem Umschalten automatische Aufrufer pausieren, zusätzliche Dateien in
admin auf notwendige lokale Anpassungen prüfen und für die nachfolgenden
Befehle eine **separate Betreiberfreigabe** erteilen. Der folgende Block
wechselt lediglich Verwaltungswerkzeuge und Testpfade. Kein Magento-Deployment.

```bash
cd "$D"
(
  flock -n 9
  [[ ! -e pending && ! -e install.sha && ! -e "$S/var/.maintenance.flag" ]]
  [[ ! -e admin.before-hosted && ! -e routes.before-hosted ]]
  [[ -f routes.json && ! -L routes.json && -d admin.hosted && ! -L admin.hosted ]]
  cp -p routes.json routes.before-hosted
  cp "$R/routes.json" routes.hosted
  chmod 600 routes.hosted
  mv admin admin.before-hosted
  if ! mv admin.hosted admin; then mv admin.before-hosted admin; exit 1; fi
  if ! mv routes.hosted routes.json || ! bash admin/verify.sh; then
    mv admin admin.hosted
    mv admin.before-hosted admin
    mv routes.before-hosted routes.json
    exit 1
  fi
) 9>>"$D/lock"
"$D/admin/pull.sh" --fetch
"$D/admin/pull.sh" --check-event
```

Erwartet wird CHECKED mit Basis-SHA, Branch-SHA und öffentlichem
Release-Verifikationsschlüssel. Der Check holt Git-Daten und prüft
cache:status sowie drei HTTPS-Seiten. Er installiert keine Shop-Dateien.
Magento kann dabei reguläre Cache- und Logeinträge anlegen. Ein leerer
oder abgelaufener Nachweis blockiert den Check absichtlich.
Für die drei Routen sind HTTP 200 ohne Weiterleitung und diese Kennungen
erforderlich. Die Zuordnung von Whiteboards folgt aus dem CMS-Layout im
Repository und muss mit der tatsächlichen Seite übereinstimmen.

| URL-Pfad | Erwartete Magento-Kennung |
|---|---|
| / | cms-index-index |
| /whiteboards | cms-whiteboards |
| /magnetfolie-190-roh.html | catalog-product-view |

### C. Restriktiver SSH-Zugang für GitHub Actions

Der Betreiber muss einen **eigenen Ereignisschlüssel** für
`ssh-uj28et@a-w11wuc` hinterlegen. Kein GitHub-Leseschlüssel, kein
Administratorschlüssel. Nur wenn Mittwald diese Beschränkung serverseitig
erzwingt, folgende authorized_keys-Option beziehungsweise das äquivalente
Mittwald-Verfahren nutzen. Bestehende Einträge nicht überschreiben.

```text
restrict,command="/home/p-btsd26/.pagespeed-a-w11wuc/admin/forced-command.sh" ssh-ed25519 <ÖFFENTLICHER-EREIGNISSCHLÜSSEL>
```

Nur pagespeed-check-v1 und pagespeed-event-v1 sind zulässig. Keine freie
Shell, kein Portforwarding, kein PTY, keine alternative unbeschränkte
Hinterlegung desselben Schlüssels. Den Hostschlüssel über eine unabhängige
Mittwald-Quelle prüfen. Die Datei github_known_hosts ist nur für GitHub
bestimmt. Das folgende Beispiel zeigt den exakten SSH-Test aus der
GitHub-Runner-Umgebung mit temporären privaten Dateien, die release.py
selbst anlegt. Die tatsächliche Ausführung erfolgt automatisch im Prüfmodus.
Der Installationsaufruf hat dasselbe Ziel und verwendet pagespeed-event-v1
mit signiertem Protokoll über stdin. Nicht von Hand als Shell starten.

```bash
ssh -T -F /dev/null -p 22 -oBatchMode=yes -oIdentityAgent=none \
  -oIdentitiesOnly=yes -oForwardAgent=no -oClearAllForwardings=yes \
  -oStrictHostKeyChecking=yes -oGlobalKnownHostsFile=/dev/null \
  -oUpdateHostKeys=no -oConnectTimeout=20 -oServerAliveInterval=30 \
  -oServerAliveCountMax=3 -oUserKnownHostsFile="$HOSTS_FILE" \
  -i "$EVENT_KEY_FILE" -l 'ssh-uj28et@a-w11wuc' \
  ssh.isenstedt.project.host pagespeed-check-v1
```

## 3. GitHub-Einstellungen

Repository **praktikant-gif/schallenkammer-pagespeed** in GitHub öffnen.
Die aktuelle Integration erhielt HTTP 403 auf die Namen der Variablen und
Secrets. Die Namen unten sind der Vertrag des Workflows. Vorhandene
abweichende Namen auf der rechten Seite der env-Zuordnung anpassen.

- Settings → Actions → General. GitHub-hosted Linux zulassen, Workflow
  permissions auf Lesen belassen. Keine Fremd-Actions oder weiteren
  Repositories erforderlich. Die lokale Action wird aus dem oben
  fixierten Management-Commit bereitgestellt.
- Settings → Environments → pagespeed-staging. Deployment branches and tags
  auf genau den Branch pagespeed-deploy einschränken, keine Tags.
  Vorhandene Freigaberegeln beibehalten. Verlangt das Environment für jeden
  Job eine manuelle Prüfung, wartet auch der automatisierte Ablauf darauf.
- Settings → Rules → Rulesets. Force-Pushes und Löschung blockieren.
  Änderungen an .github/workflows und den Freigaberegeln nur durch
  vertrauenswürdige Betreiber zulassen. Der optionale Bot darf keine
  Workflows, kein main und keine anderen Branches schreiben. Kein Bypass
  von Branch-Regeln. Ist eine solche Einschränkung nicht durchsetzbar,
  den Folgejob ausgeschaltet lassen.
- Aktive Automationen auf Doppelausführung prüfen. Der vorhandene
  Connectivity-Workflow bleibt unverändert.

### Environment-Variablen

| Name | Wert |
|---|---|
| MITTWALD_PROJECT_ID | p-btsd26 |
| MITTWALD_APP_ID | a-w11wuc |
| MITTWALD_SSH_HOST | ssh.isenstedt.project.host |
| MITTWALD_SSH_USER | ssh-uj28et@a-w11wuc |
| MAGENTO_PATH | /home/p-btsd26/html/staging-2-kopie/shop-staging |
| PAGESPEED_URL | https://pagespeed.schallenkammer.de/ |
| PAGESPEED_MODE | check |
| PAGESPEED_CODEX_ENABLED | false |

### Environment-Secrets

| Name | Zweck |
|---|---|
| MITTWALD_SSH_PRIVATE_KEY | Dedizierter, nichtinteraktiver privater Ereignisschlüssel mit serverseitigem Zwangsbefehl |
| MITTWALD_KNOWN_HOSTS | Unabhängig verifizierte known_hosts-Zeile für ssh.isenstedt.project.host an Port 22 |
| PAGESPEED_RELEASE_SEED | Standard-Base64 des 32-Byte-Ed25519-Seeds passend zu RELEASE_PIN, niemals der Isolationsschlüssel |
| PAGESPEED_HTTP_AUTH | Vollständiger HTTP-Headerwert Basic plus Leerzeichen und Base64 des technischen Testshop-Zugangs |

Keine Schlüssel, Kundenkonten oder Passwörter in YAML oder Git eintragen.
GitHub stellt github.token mit contents:read automatisch bereit.

## 4. Einmalige Aktivierung ohne lokalen Rechner

1. Im GitHub-Webeditor auf pagespeed-deploy die Datei
   `.github/workflows/pagespeed-staging.yml` aus dem
   [vollständigen Workflow](pagespeed-staging.yml) anlegen. Nur diese eine
   Datei übernehmen. Keinen kompletten Setup-Branch mergen. Vor dem Commit
   prüfen, dass PAGESPEED_MODE auf check und der Codex-Schalter auf false steht.
2. Der Push startet die erste Prüfung. GitHub Actions muss auf ubuntu-24.04
   PHP 8.2 mit Sodium, Node 24 im Toolcache, Python 3, Chrome, npm, sudo und
   netfilter bereitstellen. Fehlt etwas, bricht der Auftrag ab. Kein eigener
   Runner und kein Cron. Der Check prüft auch den öffentlichen Release-Pin
   gegen den GitHub-Seed, den tatsächlichen Codeunterschied und die drei
   Shoprouten. Erwartetes Ergebnis im Artefakt ist checked.
3. Vor dem ersten Installationslauf das Wiederherstellungsverfahren im
   Testprojekt abnehmen. Nur nach dokumentierter Sicherheitsfreigabe
   PAGESPEED_MODE auf active setzen. Ein Variablenwechsel löst keinen Push aus.
   Der nächste zulässige Code-Push startet die Installation. Das Setzen von
   active ersetzt weder Signaturen noch Serverprüfungen. Kein manueller
   Erstlauf durch vorgetäuschte Nachweise.
4. Zum Stoppen auf check und false zurückstellen. Einen laufenden Deployment-
   Job nicht absichtlich abbrechen. Die Änderung wirkt erst für folgende Jobs.

**Kein Produktiv-Fallback.** Der Branch-Tipp muss beim Runner und auf
Mittwald der Ereignis-SHA entsprechen. Die Differenz wird gegen den
installierten Stand current berechnet. Geänderte und neue reguläre Dateien
in bestehenden Verzeichnissen unter app/code und app/design/frontend sind
erlaubt. Keine Umbenennungen, Löschungen, neuen Verzeichnisbäume, Datenbank-
migrationen, Composer- oder DI-Änderungen. PHP, JavaScript und XML werden
syntaktisch geprüft. Der Dienst prüft Dateihashes, legt Sicherungen an,
setzt den Wartungsmodus, erstellt benötigte statische Inhalte und prüft
die Storefront. Ein unveränderter Shop führt zu unchanged oder no-shop-diff.

## 5. Lighthouse, Ergebnisse und Rollback

Die Runner-VM legt die temporäre Kennung pagespeed-audit an. Browser und
Messprogramm erhalten nur den technischen HTTP-Zugang über stdin.
SSH-Key und Signier-Seed werden nicht an Chrome weitergegeben. Ausgehender
Verkehr der Audit-UID wird auf Loopback und die aufgelöste öffentliche
IPv4-Adresse der Testdomain an Port 443 beschränkt. Ein zusätzlicher
CONNECT-Proxy erlaubt nur den exakten Testhost. DNS-Auflösung und gemeinsame
Hosting-IP vor Freigabe prüfen. Drittdienste sind blockiert. Diese Messung
ist daher nicht mit einem uneingeschränkten öffentlichen PageSpeed-Test
gleichzusetzen. Keine Browser-Sandbox abschalten.

Pro Testseite drei Kaltstarts je Geräteprofil, insgesamt 18 Messungen.
report.json enthält SHA, Status, gegebenenfalls Phase, Dateipfade,
Rücksicherungsstatus und Einzelwerte sowie Median von Score, LCP, FCP,
CLS, TBT, Speed Index und server-response-time als TTFB-Näherung.
Die Job Summary und das Artefakt pagespeed-<SHA>-<Run>-<Attempt> halten
Ergebnisse für die weitere Analyse bereit. Artefaktaufbewahrung 14 Tage.
Keine Rohberichte, HTTP-Header, HTML, Screenshots oder Datenbankinhalte.

Erst die erfolgreiche Messung und PASS mit der richtigen SHA schließen
die Installation ab. Bei einem Fehler im laufenden Worker, einer fehlerhaften
Seite, Messabbruch oder ausbleibender Bestätigung wird die Sicherung
wiederhergestellt. Eine neue Datei wird nur bei übereinstimmender Prüfsumme
entfernt. Das Ziel über 91 ist eine Auswertungsregel und allein kein
Rollback-Auslöser. Ein Artefaktfehler nach PASS markiert den Job als
fehlgeschlagen und lässt den bestätigten Shopstand bestehen.

Bei hartem Prozessverlust oder unbestätigter Rücksicherung auf Mittwald
den Status prüfen. Nur bei vorhandenem pending und nach Fehlerbehebung
im Betreiberterminal wiederaufnehmen. Bei einem unterbrochenen Deployment
muss die vorherige SHA mit den tatsächlichen Sicherungen übereinstimmen.

```bash
D=/home/p-btsd26/.pagespeed-a-w11wuc
if [[ -f "$D/pending" && ! -L "$D/pending" ]]; then
  id=$(cat "$D/pending")
  [[ "$id" =~ ^[0-9a-f]{32}$ ]] && "$D/admin/pull.sh" --rollback "$id"
fi
```

Bei einer späteren bewussten manuellen Rücksicherung die bestätigte
Sicherungs-ID aus dem privaten Verwaltungsverzeichnis verwenden. Keine
Sperrdateien löschen. Veraltete Sicherungen oder abweichende Dateien
stoppen die Wiederherstellung. Es gibt keine Datenbanksicherung.

## 6. Optionale Codex-Folgeschritte · noch ausgeschaltet

Ein GitHub-Artefakt startet keinen neuen Turn in diesem Chat. Der zweite
GitHub-hosted Job kann später ein Codex-Modell über die OpenAI Responses API
aufrufen. Das benötigt gesonderten API-Zugang mit Abrechnung, kein zusätzliches
Compute-System. Ohne Freigabe dieser API bleibt es beim Bericht. Die
optionale Funktion ist bewusst enger als eine allgemeine Magento-Optimierung.

- Erst nach ausdrücklichem Optimierungsstart PAGESPEED_CODEX_ENABLED auf
  true setzen. PAGESPEED_START_SHA bezeichnet den vollständigen Zielcommit
  einer freigegebenen neuen Serie. Diese SHA und alle Folgecommits müssen
  echte, zulässige Änderungen enthalten. Da ein Push bereits beim Veröffentlichen
  auslöst, den Anker vor dem Push festlegen oder nach einem ersten erfolgreichen
  Lauf die erneute Messung mit einem neuen, vorab bekannten Commit einplanen.
- PAGESPEED_CSS_PATH auf genau eine geprüfte CSS- oder LESS-Datei innerhalb
  app/design/frontend/econsor/schallenkammer/ setzen. PAGESPEED_CODEX_MODEL
  auf ein im API-Projekt verfügbares Codex-Modell mit Responses und
  strukturierten Ausgaben setzen. OPENAI_API_KEY und PAGESPEED_BOT_TOKEN
  nur als Environment-Secrets. Für den Bot ist ein dediziertes, befristetes
  Fine-grained Token mit nur diesem Repository und Contents read/write
  erforderlich. Berechtigungen und Branch-Schutz unabhängig prüfen.
  Ein Commit mit dem normalen GITHUB_TOKEN löst keinen neuen Push-Lauf aus.
- Nur wenn mindestens eine Messreihe nicht durchgehend über 91 liegt,
  erhält der zweite Job aggregierte Werte. Zum Modell gehen nur numerische
  Mediane, Geräte- und Seitentypen sowie eine Liste zulässiger CSS-Werte.
  Kein Rohcode oder Seiteninhalt. Der Job kann eine einzelne bestehende
  Deklaration für font-display, content-visibility oder text-rendering
  ändern. Er akzeptiert ausschließlich fest definierte Werte. Beliebige
  Codeausführung und freie Patches sind ausgeschlossen.
- Der Bot veröffentlicht höchstens drei Folgecommits pro Start-SHA und
  bricht bei fremden Zwischencommits, Wiederholungen, geändertem Branch-Tipp,
  unzureichender Evidenz, fehlenden Kandidaten oder gesperrtem Push ab.
  Jeder erfolgreiche Bot-Push durchläuft die ganze Pipeline erneut.
  Größere Magento- und PHP-Änderungen benötigen weiter eine gesonderte
  Entwicklungsfreigabe. Kein autonomer Zugriff dieses Chats auf GitHub-Artefakte
  wird vorausgesetzt.

## 7. Tatsächlicher Prüfstand

[76 synthetische Tests](Tests.txt) in der Cloud. Dazu kamen die Syntax-
und Modulprüfungen sowie die lokalen Tests der Proxy- und Messwertlogik.
Git, PHP und Bash liefen tatsächlich. Mittwald, die GitHub-Runner-VM,
echte Lighthouse-Messungen, Artefakt-Upload und Modellaufrufe wurden
nicht ausgeführt. Die Verbindung zu den echten Secrets und der installierte
Dienststand bleiben dadurch ausdrücklich unbestätigt.

Der Abruf der exakten KIT-SHA aus dem autorisierten GitHub-Repository
wurde separat bestätigt. npm ci installierte 313 Pakete aus der Lockdatei.
npm meldet eine Deprecation-Warnung für glob 10.5.0 über
@actions/artifact → archiver → archiver-utils. Vor Aktivierung nach den
eigenen Abhängigkeitsrichtlinien bewerten. Die Vorbereitung mit stage-admin.sh
wurde zusätzlich in zwei temporären Verzeichnissen geprüft. Fehlende Pins
stoppten den Vorgang, zwei separate synthetische öffentliche Schlüssel wurden
übernommen. Die aktive Version blieb in beiden Fällen unverändert.
