# Mobile Textdarstellung und Ressourcen

Auf Topfmagnete und Lean Management ist das größte sichtbare Element in beiden Sprachen ein PT-Sans-Absatz. Die native Stichprobe zeigte auf jeder URL denselben Zeitpunkt für FCP und LCP. Das blockierende Stylesheet war zuvor vollständig geladen, PT Sans Regular erst danach.

| Seite | FCP und LCP | Blockierendes CSS vollständig | PT Sans Regular vollständig |
|---|---:|---:|---:|
| Topfmagnete DE | 1,62 s | 1,19 s | 1,87 s |
| Topfmagnete EN | 2,12 s | 1,61 s | 2,52 s |
| Lean Management DE | 2,34 s | 1,83 s | 2,56 s |
| Lean Management EN | 2,50 s | 2,12 s | 2,83 s |

Der mobile Browser lud daneben das nicht blockierende Desktop-Stylesheet mit rund 38 kB Transfer. Ein Browserexperiment prüft separat die Übertragung bei schmaler Ansicht und die Aktivierung der Originaldatei beim Wechsel auf Desktop.

Acht authentifizierte Seitenaufrufe inventarisierten externe Anforderungen. Jeder tatsächliche Aufruf außerhalb des PageSpeed-Hosts wurde vor der Übertragung abgebrochen. Die erfassten Ziele betreffen Cookie-Einwilligung, CAPTCHA und YouTube-Vorschaubilder beziehungsweise Einbettungen. Ihre echten Übertragungszeiten wurden in dieser Stichprobe nicht gemessen.

- [Text- und Stylesheet-Zeitmessung](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50080879437)
- [Bestandsaufnahme externer Ressourcen](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50080303961) und [acht Seiten im Detail](externe-ressourcen-2026-12-17.csv)
- [Desktop-CSS-Browservergleich](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50081624909)
