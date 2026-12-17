# Ausgeblendete Varianten in der Suche

Auf den mobilen Suchseiten blendet das Theme die Listenvarianten aus. Trotzdem erzeugt Magento bei der Suche nach „Magnet“ 72 deutsche beziehungsweise 167 englische Optionen. Die Produktdetailseite für Ampeln zeigte im nativen Test sechs sichtbare und bedienbare Optionen und gehörte nicht zur Änderungsvariante.

Der abschließende Browservergleich verwendete einen festen Viewport von 412 beziehungsweise 1350 CSS-Pixeln, eine vierfache CPU-Drosselung für Mobilgeräte und je drei Läufe pro Variante. Der Kandidat erzeugte die ausgeblendeten Optionen mobil nicht. Die 36 sichtbaren Produktkarten, Preise und Links entsprachen je Vergleichspaar der Kontrolle. Desktop wurden die Optionen weiterhin initialisiert.

| Suche | Profil | LCP-Median Original → Kandidat | Median blockierender Zeit langer Aufgaben |
|---|---|---:|---:|
| DE | Mobil | 1,35 → 1,28 s | 255 → 293 ms |
| EN | Mobil | 1,09 → 1,31 s | 127 → 128 ms |
| DE | Desktop | 1,08 → 0,82 s | 0 → 0 ms |
| EN | Desktop | 1,00 → 1,10 s | 0 → 0 ms |

Die ausgelassene Arbeit führte mobil zu keinem konsistenten Nutzen, auf Englisch verzögerte sich die Darstellung. Die Variante wurde nicht installiert. Die absoluten Werte stammen aus fest eingestellten Vergleichsbrowsern mit abgefangener HTML-Antwort. Sie zählen nicht als Lighthouse-Abnahme. Beim früheren Lighthouse-Versuch griff die vorgesehene CSS-Grenze im Testviewport nicht. Dessen Kandidatenwerte wurden nicht verwendet.

- [Native Variantenprüfung](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50077763115)
- [Vergleich bei festen Viewports](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50078969644) und [24 Einzelmessungen](suchvarianten-browservergleich-2026-12-17.csv)
