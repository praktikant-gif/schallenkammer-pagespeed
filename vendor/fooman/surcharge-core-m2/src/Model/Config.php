<?php
/**
 * @copyright Copyright (c) 2016 Fooman Limited (http://www.fooman.co.nz)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Fooman\Surcharge\Model;

use Magento\Framework\Config\Data;

class Config
{

    /**
     * @var Data
     */
    private $dataContainer;

    /**
     * Config constructor.
     *
     * @param Data $dataContainer
     */
    public function __construct(Data $dataContainer)
    {
        $this->dataContainer = $dataContainer;
    }

    public function getTypes()
    {
        return $this->dataContainer->get('types');
    }

    public function getType($type)
    {
        $types = $this->getTypes();

        if ($types) {
            foreach ($types as $item) {
                if ($item['type'] === $type) {
                    return $item;
                }
            }
        }

        return null;
    }
}
