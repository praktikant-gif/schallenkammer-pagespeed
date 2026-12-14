<?php

$row = 1;
$rfp = fopen("links_result.csv", "w");
echo "opened";
if (($handle = fopen("links_orig.csv", "r")) !== FALSE) {
  while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
    $num = count($data);
    $row++;
    for ($c=0; $c < $num; $c++) {
      $handle2 = curl_init($data[$c]);
  		$response = curl_exec($handle2);

  		$httpCode = curl_getinfo($handle2, CURLINFO_HTTP_CODE);
  		if ($httpCode != 200) {
          	echo $data[$c] . " : statuscode: " . $httpCode . "\n";
            fputcsv($rfp, array($data[$c], $httpCode), ',');
  		}
    }
  }
  fclose($rfp);
  fclose($handle);
}
