# Magento-Funktionstests DE und EN

Der Browserlauf prüfte beide Sprachen jeweils mobil und auf Desktop vor weiteren Performance-Eingriffen.

| Funktion | Ergebnis |
|---|---|
| Topfmagnete | 21 Produktkarten in allen vier Ansichten |
| Suche nach Magnet | Kategorie-Filter der Ergebnisliste änderte die Produktlinks. Der gerenderte Link zum Zurücksetzen stellte die ursprüngliche Liste wieder her. |
| Magnetfolie 190 | Drei Variantenauswahlen bestätigt. Die geprüften Varianten zeigen eine Anfrageliste beziehungsweise Wish List. |
| Ampeln | Variante wählbar und sechs sichtbare Staffelpreis-Einträge in allen vier Ansichten |
| Gastwarenkorb und Checkout | Artikel in einer isolierten Testsitzung hinzugefügt. Warenkorb und Checkout-Formular wurden geöffnet. |

Der Test endet am Checkout-Formular und löst keine Bestellung, Zahlung oder E-Mail aus. Die Kategorieseiten im Stichprobentest boten keine Filterlinks an. Die Filterprüfung verwendete die vom Shop gerenderten Suchfilter und deren Reset-Ziel, einschließlich der Magento-Routen mit `/index/`.

[Browserlauf mit vier erfolgreichen Ansichten](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/50058139741)
