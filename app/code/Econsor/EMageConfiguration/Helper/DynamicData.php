<?php

namespace Econsor\EMageConfiguration\Helper;

/**
 * Retrieve dynamic data for xml
 */
class DynamicData
{
	public function getData($path) {
		$dynamicData = [
			'design/footer/copyright' => 'Copyright © ' . date('Y'),
		];

        return $dynamicData[$path];
	}
}