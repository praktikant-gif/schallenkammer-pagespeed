<?php

namespace Econsor\Schallenkammer\Cron;

class RemoveOldRequests
{
    protected $_webformsResultsFactory;
    protected $_webformsFilesFactory;
    protected $_webformsValuesFactory;

    public function __construct(
        \Econsor\Schallenkammer\Model\Webforms\ResultsFactory $resultsFactory,
        \Econsor\Schallenkammer\Model\Webforms\FilesFactory $filesFactory,
        \Econsor\Schallenkammer\Model\Webforms\ValuesFactory $valuesFactory
    )
    {
        $this->_webformsResultsFactory = $resultsFactory;
        $this->_webformsFilesFactory = $filesFactory;
        $this->_webformsValuesFactory = $valuesFactory;
    }

    public function execute()
    {
        $webformsResults = $this->_webformsResultsFactory->create()->getCollection();
        $webformsAttachments = $this->_webformsFilesFactory->create()->getCollection();
        $webformsValues = $this->_webformsValuesFactory->create()->getCollection();

        $today = new \DateTime;
        $threeMonths = new \DateInterval("P3M");
        $threeMonthsAgo = $today->sub($threeMonths);

        foreach ($webformsResults as $result) {
            $updateTime = new \DateTime($result->getUpdateTime());

            if ($updateTime < $threeMonthsAgo) {

                // Table: webview_results_values
                $matchingValues = $webformsValues->getItemsByColumnValue("result_id", $result->getId());
                foreach ($matchingValues as $value) {
                    $value->delete();
                }
                //Table: webforms_files
                $matchingAttachments = $webformsAttachments->getItemsByColumnValue("result_id", $result->getId());
                foreach ($matchingAttachments as $attachment) {
                    $attachment->delete();
                }
                //Delete request last because of foreign key constraints on the other two tables
                $result->delete();
            }
        }
    }
}
