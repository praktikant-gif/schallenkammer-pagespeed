# Whiteboards-Logo im Browser

Die Browserdiagnose identifizierte das bestehende SVG-Logo als mobiles LCP-Element der deutschen und englischen Whiteboards-Seiten. Der Versuch sollte auf der englischen Seite dieselben SVG-Bytes als Bildquelle einsetzen und den bestehenden Link zur Startseite beibehalten.

Der nach dem Upload ausgeführte Browsertrace zeigte weiterhin den separaten SVG-Abruf von 12.502 Byte. Das Logo und der Startseitenlink waren funktionsfähig. Die getestete Optimierung wurde im Browser nicht wirksam und wurde aus dem aktiven PHP-Code entfernt.

| Englisch | Baseline Ø | Versuch Ø | Nach Rücknahme Ø | Nach Rücknahme Min–Max |
|---|---:|---:|---:|---:|
| Mobil | 90,00 | 78,67 | 90,33 | 89–92 |
| Desktop | 99,00 | 97,33 | 97,67 | 97–98 |

Jeder Wert beruht auf drei authentifizierten Läufen. Das unterschiedliche Niveau der Läufe lässt sich dem nicht aktivierten Inline-Logo nicht kausal zuordnen. In der deutschen Kontrolle lag der mobile Median nach Rücknahme bei 90 Punkten. Der Mittelwert von 77,33 wurde durch einen Lauf mit 52 Punkten beeinflusst. Das Abnahmeziel bleibt offen.

[Logo-Versuch](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50048325311) · [Rücknahme mit Nachmessung](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50049286747)
