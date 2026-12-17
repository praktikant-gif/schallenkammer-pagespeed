# Englisches Startseitenbild

Die englische Startseite lädt das sichtbare Hero-Bild auf kleinen Bildschirmen mit hoher Priorität. Der Browser ordnete den Abruf dem neuen Preload zu und startete ihn nach rund 511 ms. In der vorigen Diagnose startete die Anforderung nach rund 1.102 ms aus dem CSS.

| URL und Profil | Baseline Ø | Versuch Ø | Baseline Min–Max | Versuch Min–Max | LCP-Median vorher | LCP-Median nachher |
|---|---:|---:|---:|---:|---:|---:|
| Deutsch, mobil | 77,00 | 88,00 | 63–85 | 86–91 | 3,26 s | 3,16 s |
| Englisch, mobil | 58,00 | 84,33 | 44–68 | 80–89 | 5,83 s | 3,65 s |
| Deutsch, Desktop | 95,00 | 97,67 | 94–97 | 97–98 | 0,93 s | 0,89 s |
| Englisch, Desktop | 93,00 | 92,00 | 89–96 | 86–96 | 1,41 s | 1,33 s |

Je URL und Profil erfolgten drei authentifizierte Lighthouse-Läufe. Der gleichzeitige Anstieg auf der deutschen Kontrollseite zeigt, dass sich der gesamte englische Punktezuwachs dem Preload nicht eindeutig zuordnen lässt. Der englische Desktop-Median blieb bei 94 Punkten. Die mobilen Abrufdaten stützen die vorläufige Beibehaltung. Die Abnahme mit fünf Läufen je Profil ist offen.

Der Workflow bestätigte die Serverdatei bytegenau und sicherte den Ausgangsstand in `var/codex-50044157391-ps.bak`. Der separate Funktionstest bestätigte die Darstellung der einen englischen Folie, den Folienwechsel auf der deutschen Seite und Produktsuche auf beiden Startseiten, jeweils mobil und Desktop. Die unabhängigen HTTP-Prüfungen bestätigten den aktiven Passwortschutz.

[Deployment und Vergleich](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50044157391) · [Funktionstest](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50044876359)
