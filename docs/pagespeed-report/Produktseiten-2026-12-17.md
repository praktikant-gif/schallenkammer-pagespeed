# PageSpeed-Zwischenstand für vier Produktseiten

Am 17.12.2026 wurden auf dem isolierten PageSpeed-Shop 40 authentifizierte Lighthouse-Messungen abgeschlossen. Die Abnahmeschwelle gilt für jeden der fünf Läufe je URL und Profil.

| Produkt | Mobil Bereich (Mittel) | Desktop Bereich (Mittel) | Desktop fünfmal ≥92 |
|---|---:|---:|---|
| Magnetfolie 190 DE | 75–84 (81,2) | 95–99 (97,6) | Ja |
| Magnetfolie 190 EN | 68–82 (78,6) | 95–98 (97,0) | Ja |
| Ampeln DE | 87–90 (88,8) | 86–99 (95,4) | Nein |
| Ampeln EN | 42–86 (76,8) | 97–99 (97,8) | Ja |

Keine der vier URLs erreicht das mobile Kriterium. Bei Ampeln EN hatte der schwächste Lauf 3.431 ms TBT und 6,44 s LCP. Auch die vier übrigen Läufe blieben mit 84–86 Punkten unter der Schwelle. Auf beiden Magnetfolien-Seiten liegt die mediane mobile TBT über 320 ms. Das CPU-Profil ordnet einen Teil der Arbeit jQuery-Aufrufen aus Magento-Dialogen und der Fotorama-Galerie zu. Diese Diagnose begründet weitere gezielte Tests, aber noch keine Änderung an den Komponenten.

Die Funktionsprüfung bestätigte Varianten, Quote- bzw. Staffelpreislogik sowie Gastwarenkorb und Checkout-Vorstufen für die jeweiligen Produkte. Sie löste keine Bestellung aus. Die Messung selbst änderte keine Shopdateien.

- [40 Lighthouse-Messungen](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50063301973)
- [CPU-Aufrufprofil](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50063910421)
- [Magento-Funktionstests](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50058139741)
- [Einzelmessungen](produktseiten-fuenferserien-2026-12-17.csv) und [Vergleich zur Ausgangsmessung](produktseiten-vergleich-2026-12-17.csv)
