<?php

namespace Econsor\UpdateChildAttributes\ViewModel;

use Magento\Framework\Serialize\SerializerInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Class JsonSerializer
 * @package Econsor\UpdateChildAttributes\ViewModel
 */
class JsonSerializer implements ArgumentInterface
{
    /**
     * @var SerializerInterface
     */
    protected $serializer;

    /**
     * JsonSerializer constructor.
     * @param SerializerInterface $serializer
     */
    public function __construct(
        SerializerInterface $serializer
    )
    {
        $this->serializer = $serializer;
    }

    /**
     * @param mixed $value
     * @return bool|string
     */
    public function serialize($value)
    {
        return $this->serializer->serialize($value);
    }

    /**
     * @param string $value
     * @return array|bool|float|int|string|null
     */
    public function unserialize($value)
    {
        return $this->serializer->unserialize($value);
    }
}
