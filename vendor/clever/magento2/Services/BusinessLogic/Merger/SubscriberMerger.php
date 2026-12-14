<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Merger;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Receiver;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Merger\Merger;

/**
 * Class SubscriberMerger
 *
 * @package CleverReach\CleverReachIntegration\Services\BusinessLogic\Merger
 */
class SubscriberMerger extends Merger
{
    public const CLASS_NAME = __CLASS__;

    protected static $instance;

    /**
     * @param Receiver $from
     * @param Receiver $to
     */
    public function merge(Receiver $from, Receiver $to): void
    {
        if (empty($to->getEmail())) {
            $to->setEmail($from->getEmail());
        }

        $to->setSource($from->getSource());

        if (empty($to->getShop())) {
            $to->setShop($from->getShop());
        }

        if (empty($to->getCustomerNumber())) {
            $to->setCustomerNumber($from->getCustomerNumber());
        }

        $to->setActivated($from->getActivated());
        $to->setRegistered($from->getRegistered());
        $to->addTags($from->getTags());
        $to->addModifiers($from->getModifiers());
        $to->setSalutation($from->getSalutation());
        $to->setLanguage($from->getLanguage());

        if ($to->getBirthday() === null) {
            /** @var \DateTime $birthday */
            $birthday = $from->getBirthday();
            $to->setBirthday($birthday);
        }

        if (empty($to->getPhone())) {
            $to->setPhone($from->getPhone());
        }

        if (empty($to->getFirstName()) || empty($to->getLastName())) {
            $to->setLastName($from->getLastName());
            $to->setFirstName($from->getFirstName());
        }

        if (!empty($to->getStreet()) || !empty($to->getZip()) || !empty($to->getCity())
            || !empty($to->getState()) || !empty($to->getCountry())) {
            return;
        }

        $to->setStreet($from->getStreet());
        $to->setStreetNumber($from->getStreetNumber());
        $to->setZip($from->getZip());
        $to->setCity($from->getCity());
        $to->setCompany($from->getCompany());
        $to->setState($from->getState());
        $to->setCountry($from->getCountry());
    }
}
