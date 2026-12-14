<?php
declare(strict_types=1);
// SCHALLENKAMMER Staging2 DE V46.12: Only create a new CSV preview, no database write.
$root = '/home/p-mj5p78/html/staging2/shop-staging';
$src = 'scripts/seo/seo_de_v46_11_2163_importvorschau.csv';
$dst = 'scripts/seo/seo_de_v46_12_2163_importvorschau.csv';
$sha = 'ffa42127e5defc4ad48547b8dbcdd53a9b6e97b1cc8f4a2f9857a8ef983a2028';
$raw = <<<'JSON'
{
"1500404": {
"old": "Arbeitsanweisungen, Dokumente und Kennzeichnungen übersichtlich bereitstellen. Praktische Lösungen für Lager, Produktion und Betriebsorganisation.",
"new": "Magnettasche für Palettenregale, 319 × 74 mm, weiß-transparent und an der Längsseite offen. Für austauschbare Lager- und Regalbeschriftungen."
},
"15230": {
"old": "Arbeitsanweisungen, Dokumente und Kennzeichnungen übersichtlich bereitstellen. Praktische Lösungen für Lager, Produktion und Betriebsorganisation.",
"new": "Transparente Magnettasche im Miniformat 110 × 58 mm. Informationen und Kennzeichnungen an geeigneten Metallflächen übersichtlich präsentieren."
},
"15263": {
"old": "Arbeitsanweisungen, Dokumente und Kennzeichnungen übersichtlich bereitstellen. Praktische Lösungen für Lager, Produktion und Betriebsorganisation.",
"new": "Magnettasche aus Hartfolie für DIN A6 quer, 150 × 105 mm. Für gut sichtbare und bei Bedarf austauschbare Kennzeichnungen im Betrieb."
},
"15104GP": {
"old": "Arbeitsanweisungen, Dokumente und Kennzeichnungen übersichtlich bereitstellen. Praktische Lösungen für Lager, Produktion und Betriebsorganisation.",
"new": "Blaue VisuFlex® Magnettasche für Dokumente und Kennzeichnungen. Zum flexiblen Anbringen und Austauschen von Informationen im Arbeitsbereich."
},
"15362GP": {
"old": "Arbeitsanweisungen, Dokumente und Kennzeichnungen übersichtlich bereitstellen. Praktische Lösungen für Lager, Produktion und Betriebsorganisation.",
"new": "Transparente VisuFlex® Magnettasche zum übersichtlichen Präsentieren von Dokumenten und Hinweisen an geeigneten metallischen Flächen."
},
"1527GP": {
"old": "Arbeitsanweisungen, Dokumente und Kennzeichnungen übersichtlich bereitstellen. Praktische Lösungen für Lager, Produktion und Betriebsorganisation.",
"new": "U-förmig gebogene VisuFlex® Magnettaschen für Kennzeichnungen und Informationen. Praktische Organisationshilfe für betriebliche Anwendungen."
},
"15352GP": {
"old": "Arbeitsanweisungen, Dokumente und Kennzeichnungen übersichtlich bereitstellen. Praktische Lösungen für Lager, Produktion und Betriebsorganisation.",
"new": "VisuFlex® Magnettasche für Rohre: Kennzeichnungen und Informationen an geeigneten Rohrflächen sichtbar und austauschbar anbringen."
},
"15372GP": {
"old": "Arbeitsanweisungen, Dokumente und Kennzeichnungen übersichtlich bereitstellen. Praktische Lösungen für Lager, Produktion und Betriebsorganisation.",
"new": "VisuFlex® Magnettasche mit Zipp-Verschluss zum Schutz eingelegter Dokumente vor Feuchtigkeit. Für Kennzeichnungen im betrieblichen Einsatz."
},
"15001GP": {
"old": "Arbeitsanweisungen, Dokumente und Kennzeichnungen übersichtlich bereitstellen. Praktische Lösungen für Lager, Produktion und Betriebsorganisation.",
"new": "GraviFlex® Magnettaschen für flexibel austauschbare Beschriftungen und Dokumente. Zur übersichtlichen Kennzeichnung in Lager und Betrieb."
},
"14590GP": {
"old": "Dokumente, Formulare und Informationsmaterial gut sichtbar bereitstellen. Für eine übersichtliche Organisation in Betrieb und Verwaltung.",
"new": "Magnethaftende VisuFlex® Prospektboxen zum sichtbaren Bereitstellen von Formularen, Flyern und Informationen an geeigneten Metallflächen."
},
"14590SKGP": {
"old": "Dokumente, Formulare und Informationsmaterial gut sichtbar bereitstellen. Für eine übersichtliche Organisation in Betrieb und Verwaltung.",
"new": "Selbstklebende VisuFlex® Prospektboxen zur übersichtlichen Präsentation von Formularen und Informationsmaterial auf geeigneten Untergründen."
},
"14590roh": {
"old": "Dokumente, Formulare und Informationsmaterial gut sichtbar bereitstellen. Für eine übersichtliche Organisation in Betrieb und Verwaltung.",
"new": "Glasklare Prospektbox für DIN A4 hoch, 218 × 245 × 32 mm. Dokumente und Formulare in Büro, Empfang und Produktion gut sichtbar bereitstellen."
},
"14592roh": {
"old": "Dokumente, Formulare und Informationsmaterial gut sichtbar bereitstellen. Für eine übersichtliche Organisation in Betrieb und Verwaltung.",
"new": "Glasklare Prospektbox für DIN A5 hoch, 156 × 162 × 34 mm. Für Informationsblätter, Formulare und Prospekte im betrieblichen Alltag."
},
"14593roh": {
"old": "Dokumente, Formulare und Informationsmaterial gut sichtbar bereitstellen. Für eine übersichtliche Organisation in Betrieb und Verwaltung.",
"new": "Glasklare Prospektbox für DIN A5 quer, 217 × 127 × 40 mm. Informationen und Formulare übersichtlich bereitstellen."
},
"14594roh": {
"old": "Dokumente, Formulare und Informationsmaterial gut sichtbar bereitstellen. Für eine übersichtliche Organisation in Betrieb und Verwaltung.",
"new": "Glasklare Prospektbox für DIN A6 hoch, 105 × 159 × 35 mm. Kleine Infoblätter und Formulare sichtbar und griffbereit präsentieren."
},
"1459507roh": {
"old": "Dokumente, Formulare und Informationsmaterial gut sichtbar bereitstellen. Für eine übersichtliche Organisation in Betrieb und Verwaltung.",
"new": "Glasklare Prospektbox für DIN A4 quer, 310 × 90 × 30 mm. Informationsmaterial im Querformat übersichtlich bereitstellen."
},
"14595roh": {
"old": "Dokumente, Formulare und Informationsmaterial gut sichtbar bereitstellen. Für eine übersichtliche Organisation in Betrieb und Verwaltung.",
"new": "Glasklare Prospektbox für DIN A6 quer oder DIN lang, 218 × 75 × 30 mm. Flyer und Formulare gut sichtbar präsentieren."
},
"14590RHGP": {
"old": "Dokumente, Formulare und Informationsmaterial gut sichtbar bereitstellen. Für eine übersichtliche Organisation in Betrieb und Verwaltung.",
"new": "VisuFlex® Prospektboxen zum Anschrauben. Für eine feste Montage und übersichtliche Bereitstellung von Formularen und Informationsmaterial."
},
"11510": {
"old": "Status, Fortschritte und Zuständigkeiten schnell sichtbar machen. Für transparente Prozesse und visuelle Organisation im betrieblichen Alltag.",
"new": "Wendemagnet MagneToni in Grün und Rot, 98 × 105 mm, beidseitig haftend. Status und Abläufe in Produktion und Organisation sichtbar markieren."
},
"11530": {
"old": "Status, Fortschritte und Zuständigkeiten schnell sichtbar machen. Für transparente Prozesse und visuelle Organisation im betrieblichen Alltag.",
"new": "Wendemagnet Pfeil in Grün und Rot, 125 mm breit und beidseitig haftend. Richtungen und Statuswechsel auf geeigneten Magnetflächen visualisieren."
},
"1154504": {
"old": "Status, Fortschritte und Zuständigkeiten schnell sichtbar machen. Für transparente Prozesse und visuelle Organisation im betrieblichen Alltag.",
"new": "Wendemagnet Smiley in Grün und Rot, Ø 50 mm, beidseitig haftend. Bewertungen und Prozessstatus schnell und anschaulich darstellen."
},
"1154701": {
"old": "Status, Fortschritte und Zuständigkeiten schnell sichtbar machen. Für transparente Prozesse und visuelle Organisation im betrieblichen Alltag.",
"new": "Wendemagnet Smiley in Grün und Rot, Ø 100 mm, beidseitig haftend. Für gut sichtbare Statusanzeigen und Bewertungen im Arbeitsbereich."
},
"30028RTGNGP": {
"old": "Status, Fortschritte und Zuständigkeiten schnell sichtbar machen. Für transparente Prozesse und visuelle Organisation im betrieblichen Alltag.",
"new": "Wendemagnet Ø 25 × 6 mm mit Neodym-Kern für starke Haftung. Kompakte magnetische Statuskennzeichnung für betriebliche Abläufe."
},
"11545GP": {
"old": "Status, Fortschritte und Zuständigkeiten schnell sichtbar machen. Für transparente Prozesse und visuelle Organisation im betrieblichen Alltag.",
"new": "Wendemagnet Kreis zur schnellen visuellen Kennzeichnung von Zuständen und Abläufen. Für übersichtliche Statusanzeigen auf Magnetflächen."
},
"12000GP": {
"old": "Kennzeichnungen flexibel anbringen und bei Bedarf verändern. Für Lagerorganisation, Regalbeschriftung und betriebliche Abläufe.",
"new": "Magnetband 160 mit einseitiger Mehrpolmagnetisierung. Für flexible Magnetbefestigungen, Kennzeichnungen und individuelle Zuschnitte."
},
"12505GP": {
"old": "Kennzeichnungen flexibel anbringen und bei Bedarf verändern. Für Lagerorganisation, Regalbeschriftung und betriebliche Abläufe.",
"new": "Magnetband 160, deckungsgleich haftend. Für paarweise aufeinander abgestimmte magnetische Verschlüsse und Befestigungslösungen."
},
"12310GP": {
"old": "Kennzeichnungen flexibel anbringen und bei Bedarf verändern. Für Lagerorganisation, Regalbeschriftung und betriebliche Abläufe.",
"new": "Magnetband 170 mit axialer Magnetisierung. Für technische Anwendungen und flexible magnetische Befestigungen im gewerblichen Einsatz."
},
"12320GP": {
"old": "Kennzeichnungen flexibel anbringen und bei Bedarf verändern. Für Lagerorganisation, Regalbeschriftung und betriebliche Abläufe.",
"new": "Selbstklebendes Magnetband 170 mit axialer Magnetisierung. Zum Ausrüsten geeigneter Oberflächen mit magnetischen Befestigungsfunktionen."
},
"12410GP": {
"old": "Kennzeichnungen flexibel anbringen und bei Bedarf verändern. Für Lagerorganisation, Regalbeschriftung und betriebliche Abläufe.",
"new": "Magnetband 160 mit Schaumkleber und einseitiger Mehrpolmagnetisierung. Für magnetische Befestigungen auf geeigneten Untergründen."
},
"38336GP": {
"old": "Für die passgenaue Integration in geeignete technische Baugruppen. Magnetische Komponenten für Konstruktion und industrielle Montage.",
"new": "Magnetsystem aus Neodym mit Passungstoleranz h6. Für passgenaue Integration in technische Baugruppen und industrielle Konstruktionen."
},
"38400GP": {
"old": "Für die passgenaue Integration in geeignete technische Baugruppen. Magnetische Komponenten für Konstruktion und industrielle Montage.",
"new": "Magnetsystem aus Samarium-Cobalt (SmCo) mit Passungstoleranz h6. Für präzise technische Montage und anspruchsvolle Magnetkonstruktionen."
},
"38475GP": {
"old": "Für die passgenaue Integration in geeignete technische Baugruppen. Magnetische Komponenten für Konstruktion und industrielle Montage.",
"new": "SmCo-Magnetsystem mit Passungstoleranz h6. Für die passgenaue Positionierung und Integration in industrielle Baugruppen."
},
"38500GP": {
"old": "Für die passgenaue Integration in geeignete technische Baugruppen. Magnetische Komponenten für Konstruktion und industrielle Montage.",
"new": "Neodym-Magnetsystem mit Passungstoleranz h6. Für konstruktive Anwendungen mit definierten Passungsanforderungen."
},
"38510GP": {
"old": "Für die passgenaue Integration in geeignete technische Baugruppen. Magnetische Komponenten für Konstruktion und industrielle Montage.",
"new": "Neodym-Magnetsystem mit Innengewinde und Passungstoleranz h6. Für präzise Montage und verschraubbare technische Baugruppen."
},
"11653GP": {
"old": "Geeignete Oberflächen für flexible Magnetorganisation ergänzen. Für wechselnde Planungs- und Präsentationsaufgaben im Betrieb.",
"new": "FerroPad® in DIN A3, farbig und selbstklebend mit lösbarer Befestigung. Haftfläche für Magnete zur flexiblen Organisation und Planung."
},
"11654GP": {
"old": "Geeignete Oberflächen für flexible Magnetorganisation ergänzen. Für wechselnde Planungs- und Präsentationsaufgaben im Betrieb.",
"new": "FerroPad® in DIN A4, farbig und selbstklebend mit lösbarer Befestigung. Für wechselnde Informationen und magnetische Kennzeichnungen."
},
"1165GP2": {
"old": "Geeignete Oberflächen für flexible Magnetorganisation ergänzen. Für wechselnde Planungs- und Präsentationsaufgaben im Betrieb.",
"new": "Farbiges FerroPad® mit lösbarer selbstklebender Befestigung. Schafft geeignete Haftflächen für Magnete in Büro und Betrieb."
},
"11663GP": {
"old": "Nichtmagnetische Bereiche um eine Haftfläche für Magnete erweitern. Für Planung, Information und Organisation im professionellen Einsatz.",
"new": "Farbiges FerroPad® DIN A3 mit selbstklebendem Schaumkleber. Für zusätzliche Haftflächen zur Organisation mit Magneten."
},
"11664GP": {
"old": "Nichtmagnetische Bereiche um eine Haftfläche für Magnete erweitern. Für Planung, Information und Organisation im professionellen Einsatz.",
"new": "Farbiges FerroPad® DIN A4 mit selbstklebendem Schaumkleber. Für flexible magnetische Kennzeichnungen und Planungsaufgaben."
},
"1166GP2": {
"old": "Nichtmagnetische Bereiche um eine Haftfläche für Magnete erweitern. Für Planung, Information und Organisation im professionellen Einsatz.",
"new": "Farbiges FerroPad® mit selbstklebendem Schaumkleber. Zum Ergänzen von Haftflächen für Magnete auf geeigneten Untergründen."
},
"13575": {
"old": "Kennzeichnungen strukturiert vorbereiten und Beschriftungssysteme effizient nutzen. Für eine klare Organisation in Lager und Produktion.",
"new": "Weißer Beschriftungsbogen im DIN-A4-Hochformat für Palettenregal-Magnettaschen, Höhe 67 mm. Für gut lesbare Regal- und Lagerkennzeichnungen."
},
"13515GP": {
"old": "Kennzeichnungen strukturiert vorbereiten und Beschriftungssysteme effizient nutzen. Für eine klare Organisation in Lager und Produktion.",
"new": "Beschriftungsbogen für C-Profil, 210 mm lang. Für austauschbare Kennzeichnungen und eine strukturierte Regalbeschriftung."
},
"13615GP": {
"old": "Kennzeichnungen strukturiert vorbereiten und Beschriftungssysteme effizient nutzen. Für eine klare Organisation in Lager und Produktion.",
"new": "Schutzstreifen für C-Profil-Beschriftungsbogen, Länge 210 mm. Zum Abdecken und Schützen von Beschriftungen im Lagerbereich."
},
"50001": {
"old": "Magnetische Polverläufe und Magnetisierungsbilder sichtbar machen. Praktisches Hilfsmittel für technische Prüfungen und Anwendungen.",
"new": "Sensorfolie zur Darstellung von Polwechseln und Magnetisierungsarten. Für die visuelle Prüfung magnetischer Polverläufe."
},
"50004": {
"old": "Magnetische Polverläufe und Magnetisierungsbilder sichtbar machen. Praktisches Hilfsmittel für technische Prüfungen und Anwendungen.",
"new": "Sensorfolie im Format 304,8 × 304,8 mm. Macht Magnetisierungsbilder und Polwechsel zur technischen Kontrolle sichtbar."
},
"50001GP": {
"old": "Magnetische Polverläufe und Magnetisierungsbilder sichtbar machen. Praktisches Hilfsmittel für technische Prüfungen und Anwendungen.",
"new": "Sensorfolie zur Sichtbarmachung magnetischer Polwechsel. Praktisches Prüfmittel zur Darstellung von Magnetisierungsverläufen."
},
"21160": {
"old": "Passendes Zubehör für die Pflege von Tafeln und Arbeitsflächen. Unterstützen Sie eine saubere und professionelle Arbeitsumgebung.",
"new": "Reinigungsspray zur Pflege geeigneter Schreib- und Tafeloberflächen. Für saubere Präsentations- und Arbeitsflächen im Büro."
},
"21161": {
"old": "Passendes Zubehör für die Pflege von Tafeln und Arbeitsflächen. Unterstützen Sie eine saubere und professionelle Arbeitsumgebung.",
"new": "Reinigungstuch aus Mikrofaser für die Pflege geeigneter Oberflächen. Praktisches Zubehör für Whiteboards und Arbeitsbereiche."
},
"21100": {
"old": "Passendes Zubehör für die Pflege von Tafeln und Arbeitsflächen. Unterstützen Sie eine saubere und professionelle Arbeitsumgebung.",
"new": "Schreib- und Reinigungs-Set für Whiteboards und geeignete Tafelflächen. Zubehör zum Beschriften und zur regelmäßigen Pflege."
},
"142210RTGNGP": {
"old": "Informationen und Markierungen flexibel gestalten, austauschen und neu anordnen. Für professionelle Planung und Betriebsorganisation.",
"new": "Beidseitig haftende Magnetfolie, 200 mm lang. Für flexible magnetische Anwendungen, Markierungen und individuelle Zuschnitte."
},
"110GP2": {
"old": "Informationen und Markierungen flexibel gestalten, austauschen und neu anordnen. Für professionelle Planung und Betriebsorganisation.",
"new": "Farbige Magnetfolie für sichtbare Kennzeichnungen, Markierungen und magnetische Organisation. Flexibel gestaltbar und austauschbar."
},
"17200GP": {
"old": "Informationen und Markierungen flexibel gestalten, austauschen und neu anordnen. Für professionelle Planung und Betriebsorganisation.",
"new": "Magnetfolie 190 für individuelle Zuschnitte und flexible magnetische Anwendungen. Für Planung, Kennzeichnung und technische Nutzung."
},
"30009GP": {
"old": "Informationen und Unterlagen auf geeigneten Magnetflächen befestigen. Praktisch für Planung, Präsentation und Organisation.",
"new": "Vernickelter Kegelmagnet aus Neodym, Ø 12 × 16 mm. Kompakter Griffmagnet zum Befestigen von Unterlagen auf geeigneten Magnetflächen."
},
"300091BLGP": {
"old": "Informationen und Unterlagen auf geeigneten Magnetflächen befestigen. Praktisch für Planung, Präsentation und Organisation.",
"new": "Farbiger Kegelmagnet aus Neodym, Ø 17 × 22,5 mm. Für gut greifbare, auffällige Befestigungen von Dokumenten und Informationen."
},
"300092BLGP": {
"old": "Informationen und Unterlagen auf geeigneten Magnetflächen befestigen. Praktisch für Planung, Präsentation und Organisation.",
"new": "Farbiger Kegelmagnet aus Neodym mit Öse, Ø 17 × 22,5 mm. Für flexible magnetische Befestigungen und Kennzeichnungen."
},
"30014SGNGP": {
"old": "Für industrielle Konstruktionen, technische Baugruppen und individuelle Magnetlösungen. Entdecken Sie das Sortiment für professionelle Anwendungen.",
"new": "Smiley-Magnete in Grün, Gelb und Rot mit stark haftendem Neodym-Kern. Für sichtbare Bewertungen, Statusanzeigen und Teamorganisation."
},
"30020GP": {
"old": "Für industrielle Konstruktionen, technische Baugruppen und individuelle Magnetlösungen. Entdecken Sie das Sortiment für professionelle Anwendungen.",
"new": "Rundmagnet mit Neodym-Kern im Stahlgehäuse. Für magnetische Befestigungen und konstruktive Anwendungen im professionellen Bereich."
},
"48710GP": {
"old": "Für industrielle Konstruktionen, technische Baugruppen und individuelle Magnetlösungen. Entdecken Sie das Sortiment für professionelle Anwendungen.",
"new": "Plattenmagnet mit Neodym-Kern für technische Befestigungen und industrielle Anwendungen. Magnetische Halterung in Plattenbauform."
},
"30116GP": {
"old": "Geeignete Gegenflächen für magnetische Befestigungen schaffen. Entdecken Sie praktische Ergänzungen für technische Anwendungen.",
"new": "Selbstklebende Metallscheiben als Gegenfläche für Magnete. Für geeignete Untergründe ohne eigene magnetische Haftfläche."
},
"30124GP": {
"old": "Geeignete Gegenflächen für magnetische Befestigungen schaffen. Entdecken Sie praktische Ergänzungen für technische Anwendungen.",
"new": "Metallscheibe mit Bohrung als Gegenfläche für Magnete. Für verschraubbare magnetische Befestigungslösungen."
},
"30127AKGP": {
"old": "Geeignete Gegenflächen für magnetische Befestigungen schaffen. Entdecken Sie praktische Ergänzungen für technische Anwendungen.",
"new": "Metallscheibe mit Bohrung und Anschlagkante. Als Gegenstück für magnetische Halterungen in technischen Anwendungen."
},
"39001GP": {
"old": "Für flexible Befestigungs- und Präsentationsaufgaben im gewerblichen Umfeld. Entdecken Sie praktische magnetische Lösungen.",
"new": "Dekorationsmagnet Ø 43 mm mit Ferrit-Magnetkern. Für dekorative und praktische Befestigungen auf geeigneten Metallflächen."
},
"39100GP": {
"old": "Für flexible Befestigungs- und Präsentationsaufgaben im gewerblichen Umfeld. Entdecken Sie praktische magnetische Lösungen.",
"new": "Runder Dekorationsmagnet mit Haken und Ferrit-Magnetkern. Für Aufhängungen an geeigneten ferromagnetischen Flächen."
},
"39113GP": {
"old": "Für flexible Befestigungs- und Präsentationsaufgaben im gewerblichen Umfeld. Entdecken Sie praktische magnetische Lösungen.",
"new": "Rechteckiger Dekorationsmagnet mit Haken und Magnetkern aus Ferrit oder Neodym. Für flexible Aufhängungen auf geeigneten Flächen."
},
"10191": {
"old": "Für individuelle Weiterverarbeitung, Zuschnitte und technische Projekte. Entdecken Sie flexible magnetische Materialien.",
"new": "Magnetfolie 190 als Rohplatte, 300 mm breit und 1,0 mm stark. Für individuelle Zuschnitte und die technische Weiterverarbeitung."
},
"17200": {
"old": "Für individuelle Weiterverarbeitung, Zuschnitte und technische Projekte. Entdecken Sie flexible magnetische Materialien.",
"new": "Magnetfolie 165 als Rohrolle, 61 m lang, 620 mm breit und 0,4 mm stark. Für Zuschnitte und flexible magnetische Anwendungen."
},
"17000GP": {
"old": "Für individuelle Weiterverarbeitung, Zuschnitte und technische Projekte. Entdecken Sie flexible magnetische Materialien.",
"new": "Magnetfolie 165 in Roh- oder Weißausführung. Flexibles magnetisches Material zur Weiterverarbeitung und für individuelle Zuschnitte."
},
"11080": {
"old": "Status und Prioritäten auf einen Blick erkennen. Für transparente Abläufe, visuelles Management und eine klare Teamkommunikation.",
"new": "Ampel-Set 120 × 300 mm mit roten, gelben und grünen Farbsymbolen. Für übersichtliche Statusanzeigen und visuelles Management."
},
"11078GP": {
"old": "Status und Prioritäten auf einen Blick erkennen. Für transparente Abläufe, visuelles Management und eine klare Teamkommunikation.",
"new": "Ampeln zur farblichen Darstellung von Status und Prioritäten. Für transparente Abläufe und schnelle Orientierung im Betrieb."
},
"11700002": {
"old": "Rückmeldungen und Stimmungen im Team anschaulich darstellen. Für offene Kommunikation und eine transparente Zusammenarbeit.",
"new": "Beschreibbares Wohlfühlbarometer 420 × 297 mm. Für visuelle Rückmeldungen und die transparente Kommunikation im Team."
},
"1288903": {
"old": "Rückmeldungen und Stimmungen im Team anschaulich darstellen. Für offene Kommunikation und eine transparente Zusammenarbeit.",
"new": "Magnetpunkte Ø 15 mm für Wohlfühlbarometer. Zur flexiblen Markierung von Rückmeldungen, Einschätzungen und Teamstimmungen."
},
"13255": {
"old": "Hinweise und Beschriftungen flexibel befestigen und bei Bedarf austauschen. Für eine übersichtliche Kennzeichnung am Arbeitsplatz.",
"new": "KVP-Streifen für Klemmschiene, 508 × 55 mm. Für wechselnde Kennzeichnungen und Informationen im kontinuierlichen Verbesserungsprozess."
},
"14555075GP": {
"old": "Hinweise und Beschriftungen flexibel befestigen und bei Bedarf austauschen. Für eine übersichtliche Kennzeichnung am Arbeitsplatz.",
"new": "VisuFlex® Klemmschiene für austauschbare Beschriftungen und Hinweise. Für flexible Kennzeichnungen in Organisation und Betrieb."
},
"15300": {
"old": "Dokumente übersichtlich präsentieren und bei Bedarf schnell austauschen. Für flexible Informationssysteme im professionellen Umfeld.",
"new": "Einsteckhülle DIN A3 quer mit Vorder- und Rücktasche, weiß-transparent. Für Dokumente und häufig wechselnde Informationen."
},
"15304BLGP": {
"old": "Dokumente übersichtlich präsentieren und bei Bedarf schnell austauschen. Für flexible Informationssysteme im professionellen Umfeld.",
"new": "Einsteckhülle DIN A4, 310 × 242 mm. Zum sichtbaren Einstecken und Austauschen von Informationen im Arbeitsbereich."
},
"22003": {
"old": "Schreibutensilien griffbereit und übersichtlich aufbewahren. Praktisches Zubehör für Whiteboards und professionelle Arbeitsbereiche.",
"new": "Magnetischer Stifthalter für Whiteboards. Hält Schreibutensilien an geeigneten magnetischen Tafelflächen griffbereit."
},
"14575": {
"old": "Schreibutensilien griffbereit und übersichtlich aufbewahren. Praktisches Zubehör für Whiteboards und professionelle Arbeitsbereiche.",
"new": "Magnetischer Stifthalter aus Metall. Für die griffbereite und übersichtliche Aufbewahrung von Schreibutensilien am Whiteboard."
},
"35559": {
"old": "Für individuelle Magnetanordnungen und technische Baugruppen. Entdecken Sie Lösungen für Konstruktion, Fertigung und Montage.",
"new": "Blockmagnet aus Neodym NdFeB N35, 40 × 25 × 10 mm, vernickelt. Für technische Konstruktionen und magnetische Befestigungen."
},
"3562102": {
"old": "Für individuelle Magnetanordnungen und technische Baugruppen. Entdecken Sie Lösungen für Konstruktion, Fertigung und Montage.",
"new": "Selbstklebender Blockmagnet aus Neodym NdFeB N35, 50 × 20 × 5 mm, vernickelt. Für geeignete magnetische Montageanwendungen."
},
"50012": {
"old": "Magnetpole erkennen und technische Prüfungen unterstützen. Entdecken Sie praktische Hilfsmittel für die Arbeit mit Magneten.",
"new": "Kardanischer Magnet-Polanzeiger zum Erkennen der Polrichtung. Prüfmittel für technische Arbeiten mit Magneten."
},
"50013": {
"old": "Magnetpole erkennen und technische Prüfungen unterstützen. Entdecken Sie praktische Hilfsmittel für die Arbeit mit Magneten.",
"new": "Magnetpolanzeiger N-S zur Unterscheidung von Nord- und Südpol. Praktisches Hilfsmittel für die Prüfung von Magneten."
},
"1115903": {
"old": "Ideen und Gedanken sichtbar sammeln und strukturieren. Für kreative Zusammenarbeit, Workshops und die betriebliche Projektarbeit.",
"new": "Ideenspeicher für Gedanken und Magnete. Zur übersichtlichen Sammlung von Anregungen und Ideen in Workshops und Teamarbeit."
},
"21101": {
"old": "Ideen und Gedanken sichtbar sammeln und strukturieren. Für kreative Zusammenarbeit, Workshops und die betriebliche Projektarbeit.",
"new": "Ideenspeicher mit Zubehör-Set für Workshops und Besprechungen. Ideen, Gedanken und Aufgaben anschaulich sammeln und ordnen."
},
"11074GP": {
"old": "Für die Herstellung individueller magnetischer Elemente durch Aufbringen auf geeignete Materialien. Für gewerbliche Projekte.",
"new": "Selbstklebende Magnetfolie als Platte. Zum magnetischen Ausrüsten geeigneter Materialien und für individuelle Zuschnitte."
},
"12GP2": {
"old": "Für die Herstellung individueller magnetischer Elemente durch Aufbringen auf geeignete Materialien. Für gewerbliche Projekte.",
"new": "Selbstklebende Magnetfolie auf Rolle. Für flexible Zuschnitte und das magnetische Ausrüsten geeigneter Materialien."
},
"15310BLGP": {
"old": "Informationen übersichtlich präsentieren und Dokumente einfach austauschen. Für Büro, Verwaltung und professionelle Informationssysteme.",
"new": "SHERPA® Sichttafel für DIN A4 hoch. Für die übersichtliche Präsentation und den schnellen Austausch von Informationsblättern."
},
"39330GP": {
"old": "Informationen übersichtlich präsentieren und Dokumente einfach austauschen. Für Büro, Verwaltung und professionelle Informationssysteme.",
"new": "SHERPA® magnetischer Wandhalter für Sichttafeln. Zur Befestigung und Organisation von Informationstafeln an geeigneten Flächen."
},
"30040GP": {
"old": "Für technische Anwendungen, Serienfertigung und gewerbliche Projekte. Entdecken Sie passende magnetische Komponenten für Ihren Bedarf.",
"new": "Magnet mit Kegelgriff und Ferrit-Magnetkern. Für gut greifbare magnetische Befestigungen und Anwendungen in Betrieb und Werkstatt."
},
"48500GP": {
"old": "Für technische Anwendungen, Serienfertigung und gewerbliche Projekte. Entdecken Sie passende magnetische Komponenten für Ihren Bedarf.",
"new": "Plattenmagnet mit Ferrit-Kern. Für robuste magnetische Befestigungen und technische Anwendungen in Plattenbauform."
},
"38240612GP": {
"old": "Magnetische Funktionen direkt in geeignete Schraubverbindungen integrieren. Für technische Montage- und Konstruktionsaufgaben.",
"new": "Madenschraube mit Neodym-Magnetspitze. Kombiniert Schraubverbindung und magnetische Haltefunktion für technische Konstruktionen."
},
"38250612GP": {
"old": "Magnetische Funktionen direkt in geeignete Schraubverbindungen integrieren. Für technische Montage- und Konstruktionsaufgaben.",
"new": "Sechskantschraube mit Neodym-Magnetkopf. Magnetische Befestigungsfunktion für verschraubte technische Baugruppen."
},
"3914601GP": {
"old": "Magnetische Halterungen bequem greifen und neu positionieren. Für flexible Befestigungsaufgaben in Werkstatt und Betrieb.",
"new": "GraviFlex® mit Griff, Ø 43 mm und 31 mm hoch. Zum komfortablen Greifen und Umpositionieren magnetischer Halterungen."
},
"3914602GP": {
"old": "Magnetische Halterungen bequem greifen und neu positionieren. Für flexible Befestigungsaufgaben in Werkstatt und Betrieb.",
"new": "GraviFlex® mit Doppelgriff, 165 mm breit. Für gut greifbare und flexibel umsetzbare magnetische Befestigungen."
},
"48000GP": {
"old": "Für die magnetische Abscheidung ferromagnetischer Partikel in geeigneten Prozessen. Entdecken Sie Lösungen für industrielle Filtersysteme.",
"new": "Magnetfilterstab mit Ferrit-Kern zur Abscheidung ferromagnetischer Partikel. Für geeignete industrielle Filterprozesse."
},
"48100GP": {
"old": "Für die magnetische Abscheidung ferromagnetischer Partikel in geeigneten Prozessen. Entdecken Sie Lösungen für industrielle Filtersysteme.",
"new": "Magnetfilterstab mit Neodym-Kern zur Abscheidung ferromagnetischer Partikel. Für industrielle Anwendungen und Filterlösungen."
},
"17600GP": {
"old": "Für flexible magnetische Komponenten, individuelle Zuschnitte und technische Anwendungen. Entdecken Sie Lösungen für Ihre Projekte.",
"new": "Magnetgummi 150 als flexibles magnetisches Material. Für individuelle Zuschnitte, technische Komponenten und gewerbliche Anwendungen."
},
"17700GP": {
"old": "Für flexible magnetische Komponenten, individuelle Zuschnitte und technische Anwendungen. Entdecken Sie Lösungen für Ihre Projekte.",
"new": "Magnetgummi 180 als flexibles magnetisches Material. Für individuelle Zuschnitte und industrielle Weiterverarbeitung."
}
}
JSON;
$tmp = null;
try {
 if (realpath(getcwd()) !== $root) throw new RuntimeException('Nicht in Staging2');
 if (!is_file($src) || hash_file('sha256',$src)!==$sha) throw new RuntimeException('V46.11 Hash abweichend');
 if (file_exists($dst)) throw new RuntimeException('V46.12 existiert bereits, kein Ueberschreiben');
 $rules=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
 if (count($rules)!==97) throw new RuntimeException('Nicht genau 97 Korrekturen');
 foreach ($rules as $sku=>$v) {
  $n=mb_strlen($v['new'],'UTF-8');
  if ($n<70 || $n>160 || $v['old']===$v['new']) throw new RuntimeException("Text ungueltig: $sku ($n)");
 }
 $a=fopen($src,'rb');
 $rawHead=fgetcsv($a,0,';','"','');
 if (!is_array($rawHead)) throw new RuntimeException('Header fehlt');
 $head=$rawHead; $head[0]=preg_replace('/^\xEF\xBB\xBF/','',$head[0]);
 $columns=array_flip($head);
 foreach (['SKU','Sichtbarkeit','Meta Description vorhanden Store 0','Meta Description geplant'] as $key)
  if (!isset($columns[$key])) throw new RuntimeException('Spalte fehlt: '.$key);
 $tmp=tempnam(dirname($dst),'.seo-v4612-');
 if ($tmp===false) throw new RuntimeException('Temp-Datei konnte nicht erstellt werden');
 $b=fopen($tmp,'wb');
 if (fputcsv($b,$rawHead,';','"','')===false) throw new RuntimeException('Header nicht geschrieben');
 $seen=[]; $changed=[]; $count=0;
 while (($row=fgetcsv($a,0,';','"',''))!==false) {
  if (count($row)!==count($rawHead)) throw new RuntimeException('Zeilenstruktur abweichend');
  $sku=$row[$columns['SKU']];
  if ($sku==='' || isset($seen[$sku])) throw new RuntimeException('Doppelte SKU: '.$sku);
  $seen[$sku]=true; $count++;
  if (isset($rules[$sku])) {
   $v=$rules[$sku];
   if (!in_array(trim($row[$columns['Sichtbarkeit']]),['3','4'],true)
      || trim($row[$columns['Meta Description vorhanden Store 0']])!==''
      || trim($row[$columns['Meta Description geplant']])!==$v['old'])
     throw new RuntimeException('Ausgangsdaten unerwartet: '.$sku);
   $row[$columns['Meta Description geplant']]=$v['new'];
   $changed[$sku]=true;
  }
  if (fputcsv($b,$row,';','"','')===false) throw new RuntimeException('CSV-Schreibfehler');
 }
 fclose($a); fclose($b);
 if ($count!==2163 || count($changed)!==97) throw new RuntimeException('Produktanzahl/Korrekturen inkorrekt');
 // Independent full cell-by-cell reread of both CSVs; exactly 97 changes in one column.
 $a=fopen($src,'rb'); $b=fopen($tmp,'rb');
 $h1=fgetcsv($a,0,';','"',''); $h2=fgetcsv($b,0,';','"','');
 if ($h1!==$h2) throw new RuntimeException('Header nach Export verändert');
 $dif=0; $rows=0;
 while (($old=fgetcsv($a,0,';','"',''))!==false) {
  $new=fgetcsv($b,0,';','"','');
  if (!is_array($new)||count($old)!==count($new)) throw new RuntimeException('Rueckvergleich Zeile');
  $sku=$old[$columns['SKU']];
  foreach ($old as $i=>$value) if ($value!==$new[$i]) {
   if ($i!==$columns['Meta Description geplant'] || !isset($rules[$sku]) || $new[$i]!==$rules[$sku]['new'])
    throw new RuntimeException('Unerlaubte Feldaenderung: '.$sku);
   $dif++;
  }
  $rows++;
 }
 if ($rows!==2163 || $dif!==97 || fgetcsv($b,0,';','"','')!==false)
  throw new RuntimeException('Rueckvergleich unvollstaendig');
 fclose($a);fclose($b);
 if (hash_file('sha256',$src)!==$sha) throw new RuntimeException('Quelldatei unerwartet veraendert');
 if (!rename($tmp,$dst)) throw new RuntimeException('Zieldatei konnte nicht erzeugt werden');
 $tmp=null;
 echo "OK: DE V46.12 erstellt\nProdukte: $rows\nIndividuelle neue Descriptions: $dif\nAndere Feldaenderungen: 0\nSHA256: ".hash_file('sha256',$dst)."\nNUR CSV - KEIN DB-IMPORT\n";
} catch (Throwable $e) {
 if ($tmp!==null && is_file($tmp)) unlink($tmp);
 fwrite(STDERR,"ABBRUCH: ".$e->getMessage()."\n");
 exit(1);
}
