<?php

namespace Drink\UI\components\pdf\presupuesto;

use Drink\UI\utils\DrinkUIUtils;

use Drink\UI\service\UIServiceFactory;

use Rasty\components\RastyComponent;
use Rasty\utils\RastyUtils;

use Rasty\utils\XTemplate;

use Drink\Core\model\Presupuesto;

use Rasty\utils\LinkBuilder;
use Rasty\render\DOMPDFRenderer;
use Rasty\conf\RastyConfig;

/**
 * para renderizar en pdf la plantilla de contrato
 * de un presupuesto.
 * 
 * @author Marcos
 * @since 01-04-2019
 * 
 */
class PresupuestoPDF extends RastyComponent{
		
	private $presupuesto;
	
	public function getType(){
		
		return "PresupuestoPDF";
		
	}

	public function __construct(){
		
		
	}

	
	protected function parseXTemplate(XTemplate $xtpl){
		
		$presupuesto = $this->getPresupuesto();
		$xtpl->assign( "APP_PATH", RastyConfig::getInstance()->getAppPath() );
		// dompdf 2.x bloquea archivos locales fuera de su chroot: embebemos el logo en base64
		$logoFile = rtrim(RastyConfig::getInstance()->getAppPath(), '/') . '/css/images/cabecera_pdf.jpg';
		$xtpl->assign( "LOGO_SRC", is_file($logoFile) ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents($logoFile)) : '' );
		$iconFile = rtrim(RastyConfig::getInstance()->getAppPath(), '/') . '/css/images/whatsapp.png';
		$xtpl->assign( "WHATSAPP_SRC", is_file($iconFile) ? 'data:image/png;base64,' . base64_encode(file_get_contents($iconFile)) : '' );
		$iconFile = rtrim(RastyConfig::getInstance()->getAppPath(), '/') . '/css/images/mail.png';
		$xtpl->assign( "MAIL_SRC", is_file($iconFile) ? 'data:image/png;base64,' . base64_encode(file_get_contents($iconFile)) : '' );
		if( !empty($presupuesto )){
			
			$oVendedor = UIServiceFactory::getUIVendedorService()->get( $presupuesto->getVendedor()->getOid() );
			if ($oVendedor->getMayorista()) {
				$xtpl->assign( "vendedor",'<p style="font-size:12pt;"><span style="font-weight: bold;">Vendedor: </span>'.$oVendedor->getNombre().' - '.$oVendedor->getTelefono().'</p>');
			}
			/*$contrato = html_entity_decode( $presupuesto->getDetalleFalla() );
			
			$xtpl->assign("contrato",  $contrato );*/
			$xtpl->assign( "oid", $presupuesto->getOid() );
			$xtpl->assign( "fecha", DrinkUIUtils::formatDateTimeToView($presupuesto->getFecha()) );
			$observaciones = ($presupuesto->getObservaciones())?' - '.$presupuesto->getObservaciones():'';
			$xtpl->assign( "cliente", $presupuesto->getCliente().$observaciones);
			$xtpl->assign( "direccion", $presupuesto->getCliente()->getDireccion() );
			$xtpl->assign( "celular", $presupuesto->getCliente()->getCelular() );
			$xtpl->assign( "telefono", $presupuesto->getCliente()->getTelefono() );
			$xtpl->assign( "email", $presupuesto->getCliente()->getMail() );
			
			$xtpl->assign("lbl_detalle_nombre", $this->localize( "presupuesto.detalle.producto" ) );
			$xtpl->assign("lbl_detalle_precio", $this->localize( "presupuesto.detalle.precio" ) );
			$xtpl->assign("lbl_detalle_cantidad", $this->localize( "presupuesto.detalle.cantidad" ) );
			$xtpl->assign("lbl_detalle_subtotal", $this->localize( "presupuesto.detalle.subtotal" ) );
			
			$xtpl->assign("lbl_totales",  $this->localize( "presupuesto.detalles.total" ) );
			
			$cantidadTotal = 0;
			foreach ($presupuesto->getDetalles() as $detalle) {
				$xtpl->assign( "producto", $detalle->getProducto() );
				$xtpl->assign( "cantidad", $detalle->getCantidad() );
				$xtpl->assign( "precio", DrinkUIUtils::formatMontoToView( $detalle->getPrecioUnitario() ) );
				$xtpl->assign( "subtotal", DrinkUIUtils::formatMontoToView( $detalle->getSubtotal() ) );
				$xtpl->parse( "main.detalle" );
				
				$cantidadTotal += $detalle->getCantidad();
			}
			
			$xtpl->assign( "total", DrinkUIUtils::formatMontoToView( $presupuesto->getMonto() ) );
			$xtpl->assign( "cantidad_total", $cantidadTotal );
		
		
				
		}else{
			$xtpl->assign("contrato",  "no existe la plantilla" );
		}
						
	}
	
	
	public function setPresupuestoOid($oid){
		if( !empty($oid) ){
			$presupuesto = UIServiceFactory::getUIPresupuestoService()->get($oid);
			$this->setPresupuesto($presupuesto);
		}
	}   
    

	public function getPresupuesto()
	{
	    return $this->presupuesto;
	}

	public function setPresupuesto($presupuesto)
	{
	    $this->presupuesto = $presupuesto;
	}
	
	public function getPDFRenderer(){
		
		$renderer = new DOMPDFRenderer();
		return $renderer;
	}
}
?>