# Prüfprotokoll der Cloud-Einrichtung

- install.sh hat die vorhandenen Versionen weiterverwendet. Node 24.22.3,
  npm 11.19.1, Git 2.56.1, gh 2.46.0, mw 1.31.2, rsync 3.2.7.
  Der neue Debian-Fallback für fehlendes gh wurde nicht benötigt oder getestet.
- PHP 8.2.32 in der Cloud. test.sh prüfte die Bash-Syntax, den Abbruch ohne
  API-Token (Status 2), den fixierten Check-Workflow, eine unzulässige
  Basisangabe und die .mw-context.json über den offiziellen DotfileContextProvider.
  Zusätzlich YAML geparst und RELEASE_MODE=check bestätigt.
- Gepinntes Runner- und Serverpaket dbb94de336c6e6f3c5d412bcee2fbd3fcd68ecf8.
  Letzter Testlauf mit synthetischen Daten und lokaler Git-Testquelle
  einschließlich Session.test_confirm und Session.test_audit_failure.

```text
Ran 76 tests in 24.429s

OK
```

- Lokale Vorschau bb7eb6f155f20087ccb202f750c804d9ce94340d bis
  ff1704aec904f6bcc64f80d2135f4c0367bde3de ohne übertragbare Dateien.
  Einzige Änderung war der Connectivity-Workflow. Kein Serververgleich.
- API-Projektabfrage ohne Token über HTTPS ergab HTTP 401. Keine
  MITTWALD_API_TOKEN- oder MITTWALD_SSH_IDENTITY_FILE-Bindung vorhanden.
  DNS für ssh.isenstedt.project.host zweimal Errno -3 Temporary failure in name resolution.
  Kein TCP- oder SSH-Nachweis in dieser Cloud.
- GitHub Actions meldete den erfolgreichen Connectivity-Lauf 49486982630.
  Nur pagespeed-connectivity.yml aktiv. Abfrage der Environment-Variablen
  und Secret-Namen jeweils HTTP 403 Resource not accessible by integration.
- Kein echter Hosted-Check, keine Installation, keine Lighthouse-Messung
  und kein Server-Rollback durchgeführt. Keine Aussage zu realen Messwerten.
