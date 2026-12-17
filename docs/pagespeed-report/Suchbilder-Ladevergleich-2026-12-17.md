# Ladeverhalten der ersten Suchbilder

Der Browser zeigte auf beiden Sprachversionen der Suche „Magnet“, dass die beiden Bilder der ersten Produktreihe im mobilen Sichtbereich liegen und mit Lazy Loading geladen werden. Eines dieser Bilder war jeweils das LCP-Element. Der Vergleich änderte nur diese beiden Ladeattribute. Die 36 Treffer und 34 übrigen Lazy-Loading-Attribute wurden in jedem Lauf geprüft.

| Seite | Profil | Original, drei Scores | Eager, drei Scores | LCP-Median Original → Eager |
|---|---|---|---|---|
| Suche DE | Mobil | 53, 59, 59 | 52, 61, 60 | 11,40 → 6,79 s |
| Suche DE | Desktop | 75, 75, 73 | 86, 81, 78 | 3,22 → 2,35 s |
| Suche EN | Mobil | 58, 58, 58 | 61, 61, 60 | 12,58 → 7,24 s |
| Suche EN | Desktop | 70, 81, 74 | 81, 72, 75 | 3,40 → 2,76 s |

Der mobile LCP sank in allen sechs Vergleichspaaren. Der Desktop-Median verbesserte sich in beiden Sprachen. Auf Englisch fiel aber einer der drei Desktop-Scores. Da der Test die HTML-Antwort für beide Varianten im Browser abfing, eignen sich die absoluten Werte nur für diesen Vergleich. Die reguläre Nachmessung und die Tests von Suche, Filter und Zurücksetzen laufen separat nach der reversiblen Installation.

- [Identifizierung des LCP-Elements](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50068402656)
- [Vergleichslauf](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50068695706) und [24 Einzelmessungen](suchbilder-ladevergleich-2026-12-17.csv)
- [Installation und Nachprüfung im isolierten Shop](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50069806187)
