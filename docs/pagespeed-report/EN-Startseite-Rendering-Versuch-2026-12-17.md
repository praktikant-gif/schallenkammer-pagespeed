# Späteres Rendering auf der englischen Startseite

Der Browser-Versuch aktivierte `content-visibility: auto` auf zwei PageBuilder-Bereichen weit unterhalb des sichtbaren Ausschnitts. Die Vergleiche bestätigten die Bilddarstellung beim Scrollen und dieselben Linkziele und Beschriftungen in beiden Bereichen.

| Messgröße | Kontrolle | Versuch |
|---|---:|---:|
| Native Layoutdauer, Median aus drei Läufen | 225 ms | 206 ms |
| Native Gesamtdauer der Aufgaben, Median | 1.679 ms | 1.408 ms |
| Nativer LCP, Median | 3,23 s | 3,34 s |
| Lighthouse-Mobilscore, Median aus fünf Läufen | 69 | 79 |
| Lighthouse-LCP, Median | 5,39 s | 3,87 s |
| Lighthouse-TBT, Median | 186 ms | 192 ms |
| Lighthouse-CLS, Median | 0,049 | 0,057 |

Der Lighthouse-Score pro Paar änderte sich um +18, +28, −3, 0 und −21 Punkte. Der Median der paarweisen Punktedifferenzen ist null. Die native Messung zeigt kürzere Aufgaben und einen leicht langsameren LCP. Aufgrund dieser Streuung bleibt der Versuch außerhalb des aktiven Magento-Codes.

[Native Browsermessung](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50052478875) · [Fünf Lighthouse-Vergleichspaare](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50052938172)
