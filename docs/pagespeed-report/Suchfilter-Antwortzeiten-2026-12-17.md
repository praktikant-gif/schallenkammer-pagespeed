# Antwortzeit gefilterter Suchergebnisse

In der mobilen Browsersitzung wurden pro Sprache der erste Filteraufruf und drei Wiederholungen gemessen. Die Navigation benutzte die vom Shop gerenderten Filter- und Reset-Links. Alle Aufrufe änderten beziehungsweise stellten die erwarteten Treffer wieder her.

| Suche „Magnet“ | Filter, TTFB erster Aufruf | Filter, TTFB Wiederholungen | Reset, TTFB Wiederholungen |
|---|---:|---:|---:|
| DE | 2,56 s | 1,42–1,87 s | 0,29–0,34 s |
| EN | 1,88 s | 1,47–1,80 s | 0,33–0,35 s |

Die Verzögerung tritt bei derselben gefilterten URL auch nach der ersten Navigation auf. Der Magento-Suchcontroller nimmt nur Suchanfragen ohne zusätzliche Parameter in den potenziell cachefähigen Pfad auf, vorausgesetzt der Begriff ist als cachefähig eingestuft. Ein Kategorieparameter führt im Magento-Code in den Pfad mit expliziten No-Cache-Headern. Das ist eine plausible Erklärung dafür, dass gefilterte URLs wiederholt mehr Serverarbeit auslösen. Wie sich diese Zeit auf Suchabfrage, Layout, Filteraggregation und weitere Verarbeitung verteilt, wurde damit noch nicht gemessen.

Die Cache-Konfiguration der isolierten Umgebung wurde im früheren V4-Lauf mit aktiviertem Full Page Cache und aktiviertem Block-HTML-Cache bestätigt. Die Messung rechtfertigt keine pauschale Cache-Freigabe für gefilterte Ergebnisse. Der Test änderte weder Cache-Einstellungen noch SQL- oder OpenSearch-Konfiguration.

- [Wiederholte Filtermessung](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50077553683) und [Einzelwerte](suchfilter-antwortzeiten-2026-12-17.csv)
- [Früherer Full-Page-Cache-Status](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/49822329858)
- [Magento-Suchcontroller](https://github.com/praktikant-gif/schallenkammer-pagespeed/blob/19ad3b3412ecc9280444fd16c5fa95ea11bd611a/vendor/magento/module-catalog-search/Controller/Result/Index.php#L95)
