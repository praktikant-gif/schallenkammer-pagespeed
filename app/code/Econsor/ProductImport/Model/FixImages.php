<?php

namespace Econsor\ProductImport\Model;

use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Catalog\Api\ProductAttributeMediaGalleryManagementInterface;
use Econsor\ProductImport\Logger\Logger;
use \Imagick;
use Magento\Framework\App\ResourceConnection;

class FixImages
{
    private const MEDIA_PATH = BP . '/pub/media/catalog/product';

    /**
     * @var CollectionFactory
     */
    protected CollectionFactory $productCollectionFactory;
    /**
     * @var ProductAttributeMediaGalleryManagementInterface
     */
    protected ProductAttributeMediaGalleryManagementInterface $productAttributeMediaGallery;
    /**
     * @var Logger
     */
    private Logger $logger;

    protected array $problematicImages;
    private array $removedImages;
    private ResourceConnection $resourceConnection;

    /**
     * @param CollectionFactory $productCollectionFactory
     * @param ProductAttributeMediaGalleryManagementInterface $productAttributeMediaGallery
     * @param Logger $logger
     * @param ResourceConnection $resourceConnection
     */
    public function __construct(
        CollectionFactory                               $productCollectionFactory,
        ProductAttributeMediaGalleryManagementInterface $productAttributeMediaGallery,
        Logger                                          $logger,
        ResourceConnection                               $resourceConnection
    )
    {
        $this->productCollectionFactory = $productCollectionFactory;
        $this->productAttributeMediaGallery = $productAttributeMediaGallery;
        $this->logger = $logger;
        $this->resourceConnection = $resourceConnection;
        $this->problematicImages = [];
        $this->removedImages = [];
    }

    /**
     * @return void
     * @throws \ImagickException
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     * @throws \Magento\Framework\Exception\StateException
     */
    public function execute()
    {

        $skipArray = ['1152088','11545','1154504','15304BL','15304GE','15304GN','15304RT','15304WS','21510','21511','1720010','17340'];

        #region Fix Image Labels
        $connection = $this->resourceConnection->getConnection();
        $connection->beginTransaction();
        $query = "SELECT value_id
       FROM catalog_product_entity_varchar
           JOIN eav_attribute
               ON eav_attribute.attribute_id = catalog_product_entity_varchar.attribute_id
       WHERE store_id != 0
       AND eav_attribute.attribute_code IN ('image', 'small_image', 'thumbnail', 'gallery', 'swatch_image')
       AND eav_attribute.entity_type_id = 4";
        $valueIds = $connection->query($query)->fetchAll();
        $connection->delete('catalog_product_entity_varchar', ['value_id IN (?)' => $valueIds ]);
        $connection->commit();


        #endregion
#region remove flipped gp images
        $productCollection = $this->productCollectionFactory->create()->setStore(0);
        $productCollection->addFieldToFilter('type_id', ['neq' => 'simple']);
        foreach ($productCollection as $notSimpleProduct) {
            $images = $this->productAttributeMediaGallery->getList($notSimpleProduct->getSku());
            $hasFlippedImage = false;
            $potentialDeletes = [];
            foreach ($images as $image) {
                if (strpos($image->getFile(), 'flipped.') !== false) {
                    $potentialDeletes[] = $image;
                    $hasFlippedImage = true;
                }
            }
            if ($hasFlippedImage) {
                foreach($potentialDeletes as $image) {
                    $imgFile = $image->getFile();
                    $sku = $notSimpleProduct->getSku();
                    $this->removeImg($image, $notSimpleProduct, "Image $imgFile ($sku) was flipped.");
                }
            }
        }

        #endregion
        #region remove flipped images from server
        $importImgDirectory = BP.'/var/import/images/Fotos_e_Kataloge_Shop/rgb-color';
        $imageNames = scandir($importImgDirectory);
        foreach ($imageNames as $link) {
            if (stripos($link, "flipped.") !== false) {
                $this->logger->addNotice("Removed Imagefile '$link' from Server as it was a flipped Image");
                unlink($importImgDirectory.'/'.$link);
            }


        }


        #endregion
        #region Remove Images from Child Product if in Parent Product
        $productCollection = $this->productCollectionFactory->create()
            ->setStore(0);
        //$productCollection->addFieldToFilter('sku', ['like' => '128785%']);
        $productCollection->addFieldToFilter('type_id', 'configurable');
        foreach ($productCollection as $configurableProduct) {
            $childProducts = $configurableProduct->getTypeInstance()->getUsedProducts($configurableProduct);
            $configurableSku = $configurableProduct->getSku();
            $parentImages = $this->productAttributeMediaGallery->getList($configurableSku);

            foreach ($childProducts as $childProduct) {
                if(in_array($childProduct->getSku(), $skipArray)) continue;
                $childImages = $this->productAttributeMediaGallery->getList($childProduct->getSku());
                foreach ($parentImages as $parentImage) {
                    $parentImagePath = self::MEDIA_PATH . $parentImage->getFile();
                    try {
                        $pImage = new Imagick($parentImagePath);
                    } catch (\Throwable $e) {
                        $this->removeImg($parentImage, $configurableProduct, "Image $parentImagePath ($configurableSku) not available.");
                        continue;
                    }
                    $pGeometry = $pImage->getImageGeometry();
                    $removedTypedImage = false;
                    foreach ($childImages as $childImage) {
                        $childImagePath = self::MEDIA_PATH . $childImage->getFile();
                        if (file_exists($childImagePath)) {
                            $cImage = new Imagick($childImagePath);
                            $cGeometry = $cImage->getImageGeometry();
                            if (empty(array_diff($pGeometry, $cGeometry))) {
                                if ($pImage->getImageType() != $cImage->getImageType()) {
                                    $cImage->setImageType($pImage->getImageType());
                                }
                                try {
                                    $result = $pImage->compareImages($cImage, \Imagick::METRIC_MEANSQUAREERROR);
                                } catch (\Exception $e) {

                                }
                                if ($result[1] == 0) {
                                    if(!empty($childImage->getTypes()))
                                    {
                                        $removedTypedImage = true;
                                    }
                                    $this->removeImg($childImage, $childProduct, "Parent ($configurableSku) had same Image");

                                }
                            }

                        } else {
                            if(!empty($childImage->getTypes()))
                            {
                                $removedTypedImage = true;
                            }
                            $this->removeImg($childImage, $childProduct, 'File doesn\'t exist.');
                        }
                    }

                    if($removedTypedImage)
                    {
                        $images = $this->productAttributeMediaGallery->getList($childProduct->getSku());
                        if(count($images))
                        {
                            $images[0]->setTypes(['image', 'small_image', 'thumbnail', 'swatch_image']);
                            $this->productAttributeMediaGallery->update($childProduct->getSku(), $images[0]);
                        }
                    }

                }
            }
        }
        #endregion

        #region Remove Placeholder Images
        $productCollection = $this->productCollectionFactory->create()
            ->setStore(0);
        //$productCollection->addFieldToFilter('sku', ['like' => '128785%']);

        foreach ($productCollection as $product) {
            $productSku = $product->getSku();
            $images = $this->productAttributeMediaGallery->getList($productSku);
            $typedImageRemoved = false;
            foreach ($images as $image) {
                if (str_contains(strtolower($image->getFile()), 'placeholder-logo-schallenkammer')) {
                    if(!empty($image->getTypes()))
                    {
                        $typedImageRemoved = true;
                    }
                    $this->removeImg($image, $product, "Placeholder Image");
                }
            }
            if($typedImageRemoved)
            {
                $images = $this->productAttributeMediaGallery->getList($productSku);
                $i = 0;
                $keepTrying = true;
                do {
                    try{
                        //$images[$i]->setTypes(['image', 'small_image', 'thumbnail', 'swatch_image']);
                        //$this->productAttributeMediaGallery->update($productSku, $images[$i]);
                    } catch (\Throwable $e) {
                        echo $e->getMessage().PHP_EOL;
                        echo $i.PHP_EOL;
                        echo json_encode($images);
                    }
                    $i++;
                    $keepTrying = $i<count($images);
                } while ($keepTrying);


            }
        }
        #endregion

        #region Remove Duplicate Images From Products
        $productCollection = $this->productCollectionFactory->create()
            ->setStore(0);
        //$productCollection->addFieldToFilter('sku', ['like' => '128785%']);

        foreach ($productCollection as $product) {
            $productSku = $product->getSku();
            $images = $this->productAttributeMediaGallery->getList($productSku);
            $imagesToRemove = [];
            $comparedImages = [];
            foreach ($images as $image) {
                foreach ($images as $compareImage) {
                    if ($image->getId() == $compareImage->getId() || in_array($compareImage->getId(), $comparedImages)) {
                        continue;
                    }
                    $imagePath = self::MEDIA_PATH . $image->getFile();
                    try {
                        $imageObj = new Imagick($imagePath);
                    } catch (\Throwable $e) {
                        $this->removeImg($image, $product, "Image $imagePath ($productSku) not available on server.");
                        break;
                    }
                    $geometry = $imageObj->getImageGeometry();

                    $compareImagePath = self::MEDIA_PATH . $compareImage->getFile();
                    $compareImageObj = new Imagick($compareImagePath);
                    $compareGeometry = $compareImageObj->getImageGeometry();

                    if (empty(array_diff($geometry, $compareGeometry))) {
                        $result = $imageObj->compareImages($compareImageObj, \Imagick::METRIC_MEANSQUAREERROR);
                        if ($result[1] <= 0.001) {
                            if(!empty($compareImage->getTypes()))
                            {
                                $imagesToRemove[] = $compareImage;
                            }
                            else {
                                $imagesToRemove[] = $image;
                            }
                        }
                    }

                    $imageName = explode('_', $image->getFile());
                    $compareName = explode('_',$compareImage->getFile());
                    if($imageName[0] == $compareName[0])
                    {
                        $imgIndex = explode('.', $imageName[1]);
                        $compareIndex = explode('.', $compareName[1]);

                        if($imgIndex[0] > $compareIndex[0])
                        {
                            $imagesToRemove[] = $compareImage;
                        }
                        else {
                            $imagesToRemove[] = $image;
                        }
                    }



                }
                $comparedImages[] = $image->getId();
            }

            foreach ($imagesToRemove as $imageToRemove) {
                $this->removeImg($imageToRemove, $product, "Duplicate Image");
            }
        }
        #endregion

        #region Set Image Roles if not set anymore
        $productsWithoutImages = [];
        $productCollection = $this->productCollectionFactory->create()
            ->setStore(0);
        //$productCollection->addFieldToFilter('sku', ['like' => '128785%']);

        foreach ($productCollection as $product) {
            $images = $this->productAttributeMediaGallery->getList($product->getSku());
            $hasImageRoles = [];
            //'image'=>false, 'thumbnail'=>false, 'small_image'=>false, 'swatch_image'=>false
            foreach($images as $image)
            {
                if(isset($hasImageRoles['image']) && isset($hasImageRoles['thumbnail']) && $hasImageRoles['small_image'] && $hasImageRoles['swatch_image'])
                {
                    break;
                }
                $roles = $image->getTypes();

                if(in_array('image', $roles))
                {
                    $hasImageRoles['image']=$image->getId();
                }
                if(in_array('thumbnail', $roles))
                {
                    $hasImageRoles['thumbnail']=$image->getId();
                }
                if(in_array('small_image', $roles))
                {
                    $hasImageRoles['small_image']=$image->getId();
                }
                if(in_array('swatch_image', $roles))
                {
                    $hasImageRoles['swatch_image']=$image->getId();
                }
            }
            if(empty($hasImageRoles) && count($images))
            {

                $images[0]->setTypes(['image', 'small_image', 'swatch_image', 'thumbnail']);
                $this->productAttributeMediaGallery->update($product->getSku(), $images[0]);
                $product->setImage($images[0]->getFile());
                $product->setSmallImage($images[0]->getFile());
                $product->setSwatchImage($images[0]->getFile());
                $product->setThumbnail($images[0]->getFile());
                $product->save();
            }
            else if(!count($images))
            {
                $productsWithoutImages[] = $product->getSku();
            }

        }
        #endregion

        $mailTo = 'markus.schmitt@econsor.de';
        $subject = 'Image Removal';

        $message = 'Removed Images:' . PHP_EOL;
        foreach ($this->removedImages as $sku => $images) {
            $message .= 'for Sku: ' . $sku . PHP_EOL;
            $message .= implode(",\r\n" . PHP_EOL, $images);

        }

        $message .= PHP_EOL . 'Not removable Images:' . PHP_EOL;
        foreach ($this->problematicImages as $sku => $images) {
            $message .= 'for Sku: ' . $sku . PHP_EOL;
            $message .= implode(",\r\n", $images);
        }

        $message .= PHP_EOL . 'Products without Images:' . PHP_EOL;
        $message .= implode(",\r\n", $productsWithoutImages);

        $message .= PHP_EOL . 'Child Products Skipped:' . PHP_EOL;
        $message .= implode(",\r\n", $skipArray);


        $header = 'From: markus.schmitt@econsor.de' . "\r\n" .
            'Reply-To: markus.schmitt@econsor.de' . "\r\n" .
            'X-Mailer: PHP/' . phpversion();
        mail($mailTo, $subject, $message, $header);

    }

    public function removeImg($image, $product, $reason = null)
    {

        $imgId = $image->getId();
        $productSku = $product->getSku();
        $imgName = explode('/', $image->getFile());
        $imgName = end($imgName);
        try{
            if ($this->productAttributeMediaGallery->remove($productSku, $imgId)) {
                try {
                    $this->productAttributeMediaGallery->get($productSku, $imgId);
                    $this->logger->addWarning("Could not remove Imagefile $imgName from Product with SKU $productSku - Reason: $reason");
                    $this->problematicImages[$productSku][] = $imgName;
                } catch (\Exception $e) {
                    $this->removedImages[$productSku][] = $imgName;
                    $this->logger->addNotice("Removed Imagefile $imgName from Product with SKU $productSku - Reason: $reason");
                }
            }
        }
        catch (\Exception $e)
        {
            $this->logger->addNotice("Could not remove Imagefile $imgName from Product with SKU $productSku - Reason:");
            $this->logger->addNotice($e->getMessage());
        }

    }
}
