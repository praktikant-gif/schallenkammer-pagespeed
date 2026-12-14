<?php
namespace Econsor\CustomBodyClass\Plugin\Result;

use \Magento\Framework\App\Http\Context as HttpContext;
use \Econsor\EProcurement\Model\EProc;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\View\Element\Context;
use Magento\Framework\View\Result\Page as ResultPage;
use Magento\Framework\Registry;
use Magento\Catalog\Model\CategoryFactory;

class Page
{

    /**
     * @var \Magento\Framework\App\Http\Context
     */
    protected $httpContext;

    private $eProc;
    /**
     * @var Context
     */
    protected $context;
    /**
     * @var Registry
     */
    protected $registry;

    protected $_page;

    protected $staticBlock;

    protected $categoryFactory;
	protected $category;
    /**
     * @param Context $context
     * @param Registry $registry
     */
    public function __construct(
        HttpContext $httpContext,
        EProc $eProc,
        \Magento\Cms\Model\Block $staticBlock,
        \Magento\Cms\Model\Page $page,
        Context $context,
        Registry $registry,
        CategoryFactory $categoryFactory
    ) {
        $this->httpContext = $httpContext;
        $this->eProc = $eProc;
        $this->staticBlock = $staticBlock;
        $this->_page = $page;
        $this->context = $context;
        $this->registry = $registry;
        $this->categoryFactory = $categoryFactory;
    }

    /**
     * @param ResultPage $subject
     * @param ResponseInterface $response
     * @return array
     */
    public function beforeRenderResult(
        ResultPage $subject,
        ResponseInterface $response
    ){

        $category= $this->registry->registry('current_category');
        if($category==null)
        {
            $product = $this->registry->registry('current_product');
            if($product!=null)
            {
                $category = $product->getCategoryIds();
                if($category!=null && count($category)>0)
                {
                    $category = $this->getCategory($category[0]);
                }

            }
        }
        if (isset($_COOKIE['WescaleUser'])){
            $subject->getConfig()->addBodyClass('wescale-eprocurement');
        }

        if($category!=null)
            $subject->getConfig()->addBodyClass('category-'.$category->getName().'-color');

//        if($product!=null && $product->getTypeId()=='simple' && count($product->getTierPrice())==1)
//        {
//            $subject->getConfig()->addBodyClass('product-simple-1-tier');
//        }
        return [$response];
    }

    public function getCategory($categoryId)
    {
        $this->category = $this->categoryFactory->create();
        $this->category->load($categoryId);
        return $this->category;
    }
}
