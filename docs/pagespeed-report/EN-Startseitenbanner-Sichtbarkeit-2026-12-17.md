# Sichtbarkeit des englischen Startseitenbanners

Der Browser-Versuch prüfte, ob eine CSS-Regel die einzelne englische Bannerfolie vor der Initialisierung von Slick sichtbar macht. Der Shop-Code blieb unverändert. Drei Kontroll- und drei Versuchsläufe verwendeten dieselbe Browseransicht und Netzwerkkonfiguration.

| Messgröße | Kontrolle, Median | Versuch, Median |
|---|---:|---:|
| Erstes sichtbares Banner | 3,10 s | 2,92 s |
| LCP | 3,30 s | 3,10 s |
| Slider-Initialisierung | 9,86 s | 9,33 s |

Bereits die Kontrolle zeigte das Banner deutlich vor der Initialisierung des Sliders. Die paarweisen LCP-Differenzen lagen bei −408, +100 und −228 ms. Die Bannerabmessungen und die enthaltenen Links blieben gleich. Die Versuchsdaten belegen keinen zusätzlichen, reproduzierbaren Vorteil durch eine eigens erzwungene Sichtbarkeit. Die Regel wurde auf Mittwald nicht aktiviert.

[Browsermessungen](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50059748777)
