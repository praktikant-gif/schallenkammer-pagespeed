<?php
namespace Econsor\DynamicConfigurableInformation\Plugin\ConfigurableProduct\Product\View\Type;

use Magento\Framework\Json\EncoderInterface;
use Magento\Framework\Json\DecoderInterface;
use Magento\CatalogInventory\Api\StockRegistryInterface;

class ConfigurableInformation
{

    protected $jsonEncoder;
    protected $jsonDecoder;
    protected $stockRegistry;
    protected $productloader;


    public function __construct(
        EncoderInterface $jsonEncoder,
        DecoderInterface $jsonDecoder,
        \Magento\Catalog\Model\ProductFactory $_productloader,
        StockRegistryInterface $stockRegistry
    ) {
        $this->jsonDecoder = $jsonDecoder;
        $this->jsonEncoder = $jsonEncoder;
        $this->stockRegistry = $stockRegistry;
        $this->productloader = $_productloader;

    }

    /**
     * @param ResultPage $subject
     * @param ResponseInterface $response
     * @return array
     */

// Adding Quantitites (product=>qty)
    public function afterGetJsonConfig(

    //public function aroundGetJsonConfig(
        \Magento\ConfigurableProduct\Block\Product\View\Type\Configurable $subject,
        $result
    )
    {

        $description = []; //Description
        $short_description = []; // Short description
        $mengeneinheit = []; //Mengeneinheit
        $packungsinhalt = []; //Packungsinhalt
        $laenge = [];  //Länge
        $breite =[];  //Breite
        $hoehe = [];  //Höhe
        $stuck_je_PG  = []; //Stück je PG
        $ral  = []; //ral
        $weight = []; //weight
        $deliveryTime = []; //delivery time
        //$ursprungsland = []; //$ursprungsland
        $color = [];  //Farbe
        $ausfuehrung = [];  //Ausfuehrung
        $material = []; //Material
        $gewinde = [];  //Gewinde
        $magnetwerkstoff = [];  //Magnetwerkstoff
        $oberflaeche = [];  //Oberfläche
        $einsatztemp_maxin_ = [];  //Einsatztemp. max.in
        $durchmesser_d1_in = [];  //Durchmesser (d1) in
        $durchmesser_D_in_m = [];  //Durchmesser (D) in m
        $hoehe_H_in_mm = [];  //Höhe (H) in mm
        $breite_B_in_mm = [];  //Breite (B) in mm
        $laenge_L_in_mm = [];  //Länge (L) in mm
        $laenge_l_in_mm = [];  //Länge (l) in mm
        $nut_in_mm = [];  //Nut in mm
        $profil_in_mm = [];  //Profil in mm
        $haftkraft_in_Newton = [];  //Haftkraft in Newton
        $manufacturer = [];         //Manufacturer
        $gesammtdurchlass_in = [];  //Gesamtdurchlass in
        $staerke_dicke_in_mm = [];         //Stärke/Dicke in mm
        $breite_b1_in_mm =[];         //Breite (b1) in mm
        $magnetisiert_ueber_Ma = [];//Magnetisiert_ueber_Ma
        $haftkraft_in_N = [];//Haftkraft_in_N
        $haftkraft_in_g_cm2 = [];//Haftkraft in g/cm2
        $magnetisierung = [];//Magnetisierung
        $vorzugsrichtung = [];//Vorzugsrichtung
        $tiefe_t_in_mm = [];//Tiefe (T) in mm
        $hoehe_h_in_mm = [];//Höhe (h) in mm
        $breite_b_in_mm = [];//Breite (b) in mm
        $toleranz_zu_d1_in = [];//Toleranz zu (d1) in
        $toleranz_zu_d_in_m = [];//Toleranz zu (d) in m
        $toleranz_zu_L_in_m = [];//Toleranz zu (L) in m
        $toleranz_zu_d2_in = [];//Toleranz zu (d2) in
        $durchmesser_d2_in = [];//Durchmesser (d2) in
        $toleranz_zu_D = [];//Toleranz zu (D)
        $toleranz_zu_H_in_m = [];//Toleranz zu (H) in m
        $toleranz_zu_B_in_m = [];//Toleranz zu (B) in m
        $durchmesser_d_in_m = [];//Durchmesser (d) in m
        $toleranz_zu_l_in_m = [];//Toleranz zu (l) in m
        $sku = [];//Sku


        $labels = [];
        $config = $result;
        $config = $this->jsonDecoder->decode($config);





        foreach ($subject->getAllowProducts() as $product) {
            //$stockitem = $this->stockRegistry->getStockItem(
            //    $product->getId(),
            //    $product->getStore()->getWebsiteId()
            //);

            $products = $this->productloader->create()->load($product->getId());
            $sku[$product->getId()]=$products->getSku();
            $description[$product->getId()] = $products->getDescription(); //Description
            $short_description[$product->getId()] = $products->getAttributeText('short_description'); // Short description
            $mengeneinheit[$product->getId()] = $products->getAttributeText('mengeneinheit'); //Mengeneinheit
            $packungsinhalt[$product->getId()] = $products->getAttributeText('packungsinhalt'); //Packungsinhalt
            $laenge[$product->getId()] = $products->getLaengeL();  //Länge
            $breite[$product->getId()] = $products->getAttributeText('breite');  //Breite
            $hoehe[$product->getId()] = $products->getAttributeText('hoehe');  //Höhe
            $stuck_je_PG [$product->getId()] =  $products->getData('Stueck_je_PG'); //Stück je PG
            $ral [$product->getId()] = $products->getData('RAL');
            $weight[$product->getId()] = $products->getWeight(); //weight
            $deliveryTime[$product->getId()] = $products->getDeliveryTime();//$products->getAttributeText('delivery_time'); //delivery time
            //$ursprungsland[$product->getId()] = $products->getAttributeText('ursprungsland'); //urpsrungsland
            $color[$product->getId()] = $products->getAttributeText('color');  //Farbe
            $ausfuehrung[$product->getId()] = $products->getAttributeText('ausfuehrung');  //Ausfuehrung
            $material[$product->getId()] = $products->getAttributeText('material'); //Material
            $gewinde[$product->getId()] = $products->getAttributeText('gewinde');  //Gewinde
            $magnetwerkstoff[$product->getId()] = $products->getAttributeText('magnetwerkstoff');  //Magnetwerkstoff
            $oberflaeche[$product->getId()] = $products->getAttributeText('oberflaeche');  //Oberfläche
            $einsatztemp_maxin_[$product->getId()] = $products->getAttributeText('einsatztemp_maxin_');  //Einsatztemp. max.in
            $durchmesser_d1_in[$product->getId()] = $products->getAttributeText('durchmesser_d1_in_');  //Durchmesser (d1) in
            $durchmesser_D_in_m[$product->getId()] = $products->getAttributeText('durchmesser_d_in_m');  //Durchmesser (D) in m
            $hoehe_H_in_mm[$product->getId()] = $products->getAttributeText('hoehe_h_in_mm');  //Höhe (H) in mm
            $breite_B_in_mm[$product->getId()] = $products->getAttributeText('breite_b_in_mm');  //Breite (B) in mm
            $laenge_L_in_mm[$product->getId()] = $products->getAttributeText('laenge_l_in_mm');  //Länge (l) in mm
            $laenge_l_in_mm[$product->getId()] = $products->getAttributeText('laenge_l_klein_in_mm');  //Länge (l) in mm
            $nut_in_mm[$product->getId()] = $products->getAttributeText('nut_in_mm');  //Nut in mm
            $profil_in_mm[$product->getId()] = $products->getAttributeText('profil_in_mm');  //Profil in mm
            $haftkraft_in_Newton[$product->getId()] = $products->getAttributeText('haftkraft_in_newton');  //Haftkraft in Newton
            $manufacturer[$product->getId()] = $products->getAttributeText('manufacturer');         //Manufacturer
            $gesammtdurchlass_in[$product->getId()] = $products->getAttributeText('gesamtdurchlass_in_c');  //Gesamtdurchlass in
            $staerke_dicke_in_mm[$product->getId()] = $products->getAttributeText('staerke_dicke_in_mm');         //Stärke/Dicke in mm
            $breite_b1_in_mm[$product->getId()] = $products->getAttributeText('breite_b1_in_mm');         //Breite (b1) in mm
            $magnetisiert_ueber_Ma[$product->getId()] = $products->getAttributeText('magnetisiert_ueber_ma');//Magnetisiert_ueber_Ma
            $haftkraft_in_N[$product->getId()] = $products->getAttributeText('haftkraft_in_n');//Haftkraft_in_N
            $haftkraft_in_g_cm2[$product->getId()] = $products->getAttributeText('haftkraft_in_g_cm2');//Haftkraft in g/cm2
            $magnetisierung[$product->getId()] = $products->getAttributeText('magnetisierung');//Magnetisierung
            $vorzugsrichtung[$product->getId()] = $products->getAttributeText('vorzugsrichtung');//Vorzugsrichtung
            $tiefe_t_in_mm[$product->getId()] = $products->getAttributeText('tiefe_t_in_mm');//Tiefe (T) in mm
            $hoehe_h_in_mm[$product->getId()] = $products->getAttributeText('hoehe_h_klein_in_mm');//Höhe (h) in mm
            $breite_b_in_mm[$product->getId()] = $products->getAttributeText('breite_b_klein_in_mm');//Breite (b) in mm
            $toleranz_zu_d1_in[$product->getId()] = $products->getAttributeText('toleranz_zu_d1_in_');//Toleranz zu (d1) in
            $toleranz_zu_d_in_m[$product->getId()] = $products->getAttributeText('toleranz_zu_d_klein_in_m');//Toleranz zu (d) in m
            $toleranz_zu_L_in_m[$product->getId()] = $products->getAttributeText('toleranz_zu_l_in_m');//Toleranz zu (L) in m
            $toleranz_zu_d2_in[$product->getId()] = $products->getAttributeText('toleranz_zu_d2_in_');//Toleranz zu (d2) in
            $durchmesser_d2_in[$product->getId()] = $products->getAttributeText('durchmesser_d2_in_');//Durchmesser (d2) in
            $toleranz_zu_D[$product->getId()] = $products->getAttributeText('toleranz_zu_d');//Toleranz zu (D)
            $toleranz_zu_H_in_m[$product->getId()] = $products->getAttributeText('toleranz_zu_h_in_m');//Toleranz zu (H) in m
            $toleranz_zu_B_in_m[$product->getId()] = $products->getAttributeText('toleranz_zu_b_in_m');//Toleranz zu (B) in m
            $durchmesser_d_in_m[$product->getId()] = $products->getAttributeText('durchmesser_d_klein_in_m');//Durchmesser (d) in m
            $toleranz_zu_l_in_m[$product->getId()] = $products->getAttributeText('toleranz_zu_l_klein_in_m');//Toleranz zu (l) in m


        }





        $config['attributeInformation'] = [];
        $config['attributeInformation'][$product->getResource()->getAttribute('ausfuehrung')->getStoreLabel()] = $ausfuehrung;
        $config['attributeInformation'][$product->getResource()->getAttribute('magnetwerkstoff')->getStoreLabel()] =$magnetwerkstoff;

        $config['attributeInformation'][$product->getResource()->getAttribute('material')->getStoreLabel()] = $material;
        $config['attributeInformation'][$product->getResource()->getAttribute('vorzugsrichtung')->getStoreLabel()] = $vorzugsrichtung ;
        $config['attributeInformation'][$product->getResource()->getAttribute('magnetisierung')->getStoreLabel()] = $magnetisierung ;
        $config['attributeInformation'][$product->getResource()->getAttribute('oberflaeche')->getStoreLabel()] =$oberflaeche;
        $config['attributeInformation'][$product->getResource()->getAttribute('color')->getStoreLabel()] = $color;
        $config['attributeInformation'][$product->getResource()->getAttribute('einsatztemp_maxin_')->getStoreLabel()] =$einsatztemp_maxin_;
        $config['attributeInformation'][$product->getResource()->getAttribute('durchmesser_D_in_m')->getStoreLabel()] =$durchmesser_D_in_m;
        $config['attributeInformation'][$product->getResource()->getAttribute('toleranz_zu_d')->getStoreLabel()] = $toleranz_zu_D ;
        $config['attributeInformation'][$product->getResource()->getAttribute('durchmesser_d_klein_in_m')->getStoreLabel()] = $durchmesser_d_in_m ;
        $config['attributeInformation'][$product->getResource()->getAttribute('toleranz_zu_d_klein_in_m')->getStoreLabel()] = $toleranz_zu_d_in_m ;
        $config['attributeInformation'][$product->getResource()->getAttribute('durchmesser_d1_in_')->getStoreLabel()] =$durchmesser_d1_in;
        $config['attributeInformation'][$product->getResource()->getAttribute('toleranz_zu_d1_in_')->getStoreLabel()] = $toleranz_zu_d1_in ;
        $config['attributeInformation'][$product->getResource()->getAttribute('durchmesser_d2_in_')->getStoreLabel()] = $durchmesser_d2_in ;
        $config['attributeInformation'][$product->getResource()->getAttribute('toleranz_zu_d2_in_')->getStoreLabel()] = $toleranz_zu_d2_in ;
        $config['attributeInformation'][$product->getResource()->getAttribute('laenge_l')->getStoreLabel()] = $laenge ;
        $config['attributeInformation'][$product->getResource()->getAttribute('laenge_L_in_mm')->getStoreLabel()] =$laenge_L_in_mm;
        $config['attributeInformation'][$product->getResource()->getAttribute('laenge_l_klein_in_mm')->getStoreLabel()] =$laenge_l_in_mm;
        $config['attributeInformation'][$product->getResource()->getAttribute('toleranz_zu_l_in_m')->getStoreLabel()] = $toleranz_zu_L_in_m ;
        $config['attributeInformation'][$product->getResource()->getAttribute('toleranz_zu_l_klein_in_m')->getStoreLabel()] = $toleranz_zu_l_in_m ;
        $config['attributeInformation'][$product->getResource()->getAttribute('breite')->getStoreLabel()] = $breite ;
        $config['attributeInformation'][$product->getResource()->getAttribute('breite_b_klein_in_mm')->getStoreLabel()] = $breite_b_in_mm ;
        $config['attributeInformation'][$product->getResource()->getAttribute('breite_B_in_mm')->getStoreLabel()] =$breite_B_in_mm;
        $config['attributeInformation'][$product->getResource()->getAttribute('breite_b1_in_mm')->getStoreLabel()] = $breite_b1_in_mm ;
        $config['attributeInformation'][$product->getResource()->getAttribute('hoehe')->getStoreLabel()] = $hoehe ;
        $config['attributeInformation'][$product->getResource()->getAttribute('toleranz_zu_h_in_m')->getStoreLabel()] = $toleranz_zu_H_in_m ;
        $config['attributeInformation'][$product->getResource()->getAttribute('hoehe_H_in_mm')->getStoreLabel()] =$hoehe_H_in_mm;
        $config['attributeInformation'][$product->getResource()->getAttribute('hoehe_h_klein_in_mm')->getStoreLabel()] = $hoehe_h_in_mm ;
        $config['attributeInformation'][$product->getResource()->getAttribute('tiefe_t_in_mm')->getStoreLabel()] = $tiefe_t_in_mm ;
        $config['attributeInformation'][$product->getResource()->getAttribute('staerke_dicke_in_mm')->getStoreLabel()] = $staerke_dicke_in_mm ;
        $config['attributeInformation'][$product->getResource()->getAttribute('gewinde')->getStoreLabel()] = $gewinde;
        $config['attributeInformation'][$product->getResource()->getAttribute('haftkraft_in_n')->getStoreLabel()] = $haftkraft_in_N ;
        $config['attributeInformation'][$product->getResource()->getAttribute('haftkraft_in_g_cm2')->getStoreLabel()] = $haftkraft_in_g_cm2 ;
        $config['attributeInformation'][$product->getResource()->getAttribute('haftkraft_in_Newton')->getStoreLabel()] = $haftkraft_in_Newton;
        $config['attributeInformation'][$product->getResource()->getAttribute('gesamtdurchlass_in_c')->getStoreLabel()] = $gesammtdurchlass_in ;
        $config['attributeInformation'][$product->getResource()->getAttribute('manufacturer')->getStoreLabel()] = $manufacturer ;
        $config['attributeInformation'][$product->getResource()->getAttribute('description')->getStoreLabel()] = $description;
        $config['attributeInformation'][$product->getResource()->getAttribute('short_description')->getStoreLabel()] = $short_description ;
        $config['attributeInformation'][$product->getResource()->getAttribute('mengeneinheit')->getStoreLabel()] = $mengeneinheit ;
        $config['attributeInformation'][$product->getResource()->getAttribute('packungsinhalt')->getStoreLabel()] = $packungsinhalt ;
        $config['attributeInformation'][$product->getResource()->getAttribute('Stueck_je_PG')->getStoreLabel()] = $stuck_je_PG  ;
        $config['attributeInformation'][$product->getResource()->getAttribute('ral')->getStoreLabel()] = $ral;
        $config['attributeInformation'][$product->getResource()->getAttribute('weight')->getStoreLabel()] = $weight ;
        //$config['attributeInformation'][$product->getResource()->getAttribute('ursprungsland')->getStoreLabel()] = $ursprungsland ;
        $config['attributeInformation'][$product->getResource()->getAttribute('magnetisiert_ueber_ma')->getStoreLabel()] = $magnetisiert_ueber_Ma ;
        $config['attributeInformation'][$product->getResource()->getAttribute('toleranz_zu_b_in_m')->getStoreLabel()] = $toleranz_zu_B_in_m ;
        $config['attributeInformation'][$product->getResource()->getAttribute('delivery_time')->getStoreLabel()] = $deliveryTime ;
        $config['attributeInformation'][$product->getResource()->getAttribute('profil_in_mm')->getStoreLabel()] =$profil_in_mm;
        $config['attributeInformation'][$product->getResource()->getAttribute('nut_in_mm')->getStoreLabel()] =$nut_in_mm;
        $config['attributeInformation'][$product->getResource()->getAttribute('sku')->getStoreLabel()] = $sku ;





        return $this->jsonEncoder->encode($config);
    }
}
