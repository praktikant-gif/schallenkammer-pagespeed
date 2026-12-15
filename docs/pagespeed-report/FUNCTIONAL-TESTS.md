# Funktionstests

Der Dateivergleich der Startseite ist bestanden. Anonym HTTP 401, authentifiziert HTTP 200. Der Testbalken fehlt im Startseiten-HTML. Variantenkonfiguration auf Ampeln bestätigt. [Seitentypen](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/49570405932) und [Navigation](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/49571944843) wurden lesend geprüft. Sämtliche nachstehenden Browserprüfungen stehen aus. Jeweils DE und EN, mobil und Desktop vor und nach Eingriffen vergleichen.

|Bereich|Prüfkriterium|
|---|---|
|Startseite und CMS|Kein Testbalken, unveränderte Inhalte, Slider, Header, Footer, Pop-ups und mobile Umbrüche|
|Navigation|Megamenü mit Tastatur und Touch, Sprachwechsel nur auf freigegebenem Host|
|Kategorie und Suche|Treffer, Filter, Listen, Sortierung und leere Ergebnisse|
|Produkt|Galerie, Varianten, Preisberechnung, Staffelgrenzen, Verfügbarkeit|
|Warenkorb|Nur synthetische Testsession, Menge und Summe prüfen, keine Bestellung oder Zahlung|
|Kontakt|Felder und lokale Validierung ohne Absenden oder E-Mail|
|SEO und Technik|Titel, H1, Canonical und strukturierte Daten vergleichen, Konsolenfehler und HTTP-Fehler aggregieren|

Keine externen Links aufrufen. Keine Formularwerte, Kundeninformationen oder HTML-Antworten speichern.
