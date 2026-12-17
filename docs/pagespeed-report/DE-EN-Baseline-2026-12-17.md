# Authentifizierte DE/EN-Baseline

Die Messreihe vom 17. Dezember 2026 umfasst 120 Läufe auf 20 URLs. Pro URL wurden je drei mobile und drei Desktop-Läufe mit Lighthouse 12.8.2 durchgeführt. Die Testumgebung blieb durchgehend passwortgeschützt. Für die Abnahme sind pro URL und Profil fünf Läufe mit jeweils mindestens 92 Punkten und bestandene Magento-Funktionstests erforderlich.

[GitHub-Actions-Messreihe](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50040832229)

| Profil | Durchschnitt | Alle drei Läufe ≥ 92 | Mindestens ein Lauf < 92 |
|---|---:|---:|---:|
| Mobil | 75,47 | 0/20 (0 %) | 20/20 (100 %) |
| Desktop | 95,03 | 13/20 (65 %) | 7/20 (35 %) |

| URL | Mobil Ø (Min–Max) | Desktop Ø (Min–Max) | LCP Mobil / Desktop |
|---|---:|---:|---:|
| `/` | 77,00 (63–85) | 95,00 (94–97) | 3,26 s / 0,93 s |
| `/ampeln.html` | 73,33 (63–79) | 97,00 (95–98) | 3,30 s / 0,88 s |
| `/anwendungsbeispiele` | 73,67 (60–88) | 98,00 (97–99) | 5,16 s / 0,78 s |
| `/catalogsearch/result/?q=Magnet` | 59,67 (54–65) | 91,67 (89–95) | 6,23 s / 1,68 s |
| `/en/` | 58,00 (44–68) | 93,00 (89–96) | 5,83 s / 1,41 s |
| `/en/anwendungsbeispiele` | 72,00 (68–76) | 97,00 (96–98) | 6,46 s / 1,18 s |
| `/en/catalogsearch/result/?q=Magnet` | 61,00 (54–66) | 94,67 (94–95) | 7,90 s / 1,40 s |
| `/en/magnete-fuer-lean-management` | 89,00 (86–91) | 92,00 (91–93) | 2,98 s / 1,59 s |
| `/en/magnetfolien/` | 57,67 (46–71) | 92,00 (91–93) | 7,53 s / 1,49 s |
| `/en/magnetic-foil-190.html` | 73,67 (50–86) | 95,00 (91–98) | 3,04 s / 0,91 s |
| `/en/magnetic-system-pot-magnet-with-magnetic-core-made-of-ferrite.html` | 79,33 (72–84) | 95,00 (92–98) | 3,16 s / 1,23 s |
| `/en/traffic-lights.html` | 86,67 (85–88) | 94,67 (92–97) | 3,08 s / 1,00 s |
| `/en/whiteboards/` | 90,00 (89–91) | 99,00 (99–99) | 3,19 s / 0,83 s |
| `/en/whiteboards/glassboards/` | 78,00 (67–84) | 95,00 (93–97) | 3,30 s / 0,92 s |
| `/magnete-fuer-lean-management` | 79,00 (69–85) | 91,67 (87–94) | 2,92 s / 1,57 s |
| `/magnetfolie-190-roh.html` | 81,00 (73–86) | 96,67 (95–98) | 3,11 s / 0,88 s |
| `/magnetfolien/` | 73,67 (62–84) | 96,67 (95–98) | 3,30 s / 0,95 s |
| `/magnetsystem-topfmagnet-mit-magnetkern-aus-ferrit.html` | 79,33 (73–83) | 94,67 (91–97) | 3,02 s / 0,83 s |
| `/whiteboards/` | 90,67 (90–92) | 98,33 (97–99) | 2,93 s / 0,87 s |
| `/whiteboards/glassboards/` | 76,67 (73–79) | 93,67 (93–94) | 3,30 s / 1,10 s |

Die CSV-Auswertung enthält zusätzlich die verfügbaren B1-Vergleiche, den Zielabstand bezogen auf den schwächsten Lauf und die Mediane für FCP, TBT, CLS und TTFB.
