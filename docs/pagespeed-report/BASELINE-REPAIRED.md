# Ausgangsmessung B1 nach der Suchreparatur
78 erfolgreiche kontrollierte Lighthouse-Läufe, 13 URLs, drei Wiederholungen je Profil. Passwortschutz aktiv, Fremdursprünge gesperrt.
[Messlauf](https://github.com/praktikant-gif/schallenkammer-pagespeed/actions/runs/49771060177)
|Pfad|Profil|Min|Median|Max|LCP ms|TTFB ms|TBT ms|Bild-KiB|
|---|---|---:|---:|---:|---:|---:|---:|---:|
|/|desktop|83|88|95|1496|618|2|294|
|/|mobile|85|87|88|3214|293|120|194|
|/ampeln.html|desktop|85|94|97|1320|510|0|216|
|/ampeln.html|mobile|65|83|86|3292|300|234|217|
|/anwendungsbeispiele|desktop|99|99|99|737|280|0|149|
|/anwendungsbeispiele|mobile|69|86|86|3040|299|248|150|
|/en/|desktop|92|93|96|1482|380|12|1134|
|/en/|mobile|75|79|83|3695|311|238|670|
|/en/magnetsysteme/topfmagnete/|desktop|94|96|96|1248|279|8|228|
|/en/magnetsysteme/topfmagnete/|mobile|54|82|83|2884|397|358|193|
|/magnete-fuer-lean-management|desktop|95|95|96|1338|273|0|353|
|/magnete-fuer-lean-management|mobile|78|87|88|2965|275|245|354|
|/magnetfolie-190-roh.html|desktop|80|93|95|1076|1055|12|178|
|/magnetfolie-190-roh.html|mobile|81|83|83|3112|286|340|179|
|/magnetfolien/|desktop|87|88|89|1377|905|10|255|
|/magnetfolien/|mobile|61|69|79|3402|1668|221|256|
|/magnetsysteme/topfmagnete/|desktop|87|89|92|1691|760|0|451|
|/magnetsysteme/topfmagnete/|mobile|66|76|76|2917|564|304|417|
|/sondermagnete/|desktop|91|94|97|1250|503|0|250|
|/sondermagnete/|mobile|74|85|86|3373|789|158|161|
|/unternehmen|desktop|90|90|90|1893|370|0|1151|
|/unternehmen|mobile|82|88|89|3205|366|130|1151|
|/whiteboards/|desktop|91|97|99|946|490|0|47|
|/whiteboards/|mobile|78|90|91|3116|314|107|48|
|/whiteboards/glassboards/|desktop|89|90|94|951|612|0|5957|
|/whiteboards/glassboards/|mobile|73|74|80|3370|845|99|5864|

Glassboards überträgt mobil rund 5.864 KiB Bilder. Magnetfolien zeigt mit 1.668 ms medianer Serverantwortzeit einen Backend-Schwerpunkt. B0 ist bei zwischenzeitlich leeren Listen eingeschränkt vergleichbar.
