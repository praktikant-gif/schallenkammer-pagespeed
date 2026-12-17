# Bildoptimierungen für drei englische Seiten

Die englischen Seiten für Magnetfolien und Anwendungsbeispiele verwenden den Bild-Preload der deutschen Fassungen. Glassboards verwendet auf Englisch zusätzlich dieselbe bereits erprobte, verkleinerte Sliderdatei. Die deutschen Fassungen dienten als Kontrollseiten.

| Pfad | Profil | Ø vorher | Ø nachher | Δ Punkte | Min–Max nachher | LCP-Median nachher |
|---|---|---:|---:|---:|---:|---:|
| `/anwendungsbeispiele` | Desktop | 98,00 | 96,33 | -1,67 | 93–99 | 1,11 s |
| `/anwendungsbeispiele` | Mobil | 73,67 | 74,33 | 0,67 | 66–79 | 3,45 s |
| `/en/anwendungsbeispiele` | Desktop | 97,00 | 99,00 | 2,00 | 99–99 | 0,73 s |
| `/en/anwendungsbeispiele` | Mobil | 72,00 | 88,67 | 16,67 | 86–90 | 3,05 s |
| `/en/magnetfolien/` | Desktop | 92,00 | 94,67 | 2,67 | 90–98 | 1,02 s |
| `/en/magnetfolien/` | Mobil | 57,67 | 77,00 | 19,33 | 63–86 | 3,32 s |
| `/en/whiteboards/glassboards/` | Desktop | 95,00 | 96,00 | 1,00 | 95–97 | 1,02 s |
| `/en/whiteboards/glassboards/` | Mobil | 78,00 | 84,33 | 6,33 | 83–86 | 3,27 s |
| `/magnetfolien/` | Desktop | 96,67 | 97,00 | 0,33 | 95–98 | 0,79 s |
| `/magnetfolien/` | Mobil | 73,67 | 71,67 | -2,00 | 53–81 | 3,17 s |
| `/whiteboards/glassboards/` | Desktop | 93,67 | 93,33 | -0,33 | 93–94 | 1,12 s |
| `/whiteboards/glassboards/` | Mobil | 76,67 | 81,33 | 4,67 | 79–83 | 3,29 s |

Die Messung umfasst 36 Läufe. Für die Abnahme sind pro URL und Profil fünf Läufe mit jeweils mindestens 92 Punkten und bestandene Magento-Funktionstests erforderlich.

## Browserdiagnose

| Englische Seite | LCP-Ressource | Preload im Vergleich |
|---|---|---|
| `/en/anwendungsbeispiele` | `/media/iopt/wysiwyg/KVP-Dokumentation-Magnetfolie-beschreibbar-1107601001-01-web-1_1.webp` | Bestätigt |
| `/en/magnetfolien/` | `/media/iopt/uploads/2018/02/magnetfolie-165-170.webp` | Bestätigt |
| `/en/whiteboards/glassboards/` | `/media/iopt/wysiwyg/glassboard/banner-glassboard.webp` | Bestätigt |

Vorher übertragene Bytes der Glassboards-Sliderdatei: 2.576.000.

Nachher übertragene Bytes der Glassboards-Sliderdatei: 138.738.

Die installierte PHP-Datei wurde nach dem Upload bytegenau bestätigt. Die Sicherung des Ausgangsstands liegt im isolierten Projekt unter `var/codex-50045063751-ps.bak`.

[Originaldiagnose](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50042961096) · [Deployment und Nachmessung](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50045063751)
