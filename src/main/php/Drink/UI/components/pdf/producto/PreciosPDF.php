<?php

namespace Drink\UI\components\pdf\producto;

use Datetime;
use Drink\UI\utils\DrinkUIUtils;

use Drink\UI\service\UIServiceFactory;

use Rasty\components\RastyComponent;
use Rasty\utils\RastyUtils;

use Rasty\utils\XTemplate;

use Drink\UI\components\filter\model\UIProductoCriteria;
use Drink\UI\components\filter\model\UIPackCriteria;
use Drink\UI\components\filter\model\UITipoProductoCriteria;
use Drink\UI\components\filter\model\UIComboCriteria;

use Rasty\utils\LinkBuilder;
use Rasty\render\DOMPDFRenderer;
use Rasty\conf\RastyConfig;
use Rasty\factory\PageFactory;

use Rasty\utils\Logger;


/**
 * para renderizar en pdf listado de precios.
 *
 * @author Marcos
 * @since 28-07-2020
 *
 */
class PreciosPDF extends RastyComponent{



	public function getType(){

		return "PreciosPDF";

	}

	public function __construct(){


	}


	protected function parseXTemplate(XTemplate $xtpl){

		$page = PageFactory::build("Productos");

		$productoCriteria = new UIProductoCriteria();

		$productoFilter = $page->getComponentById("productosFilter");

		$productoFilter->fillFromSaved($productoCriteria);
		$xtpl->assign( "APP_PATH", RastyConfig::getInstance()->getAppPath() );
		// dompdf 2.x bloquea archivos locales fuera de su chroot: embebemos el logo en base64
		$logoFile = rtrim(RastyConfig::getInstance()->getAppPath(), '/') . '/css/images/cabecera_pdf.jpg';
		$xtpl->assign( "LOGO_SRC", is_file($logoFile) ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents($logoFile)) : '' );
		$iconFile = rtrim(RastyConfig::getInstance()->getAppPath(), '/') . '/css/images/whatsapp.png';
		$xtpl->assign( "WHATSAPP_SRC", is_file($iconFile) ? 'data:image/png;base64,' . base64_encode(file_get_contents($iconFile)) : '' );
		$iconFile = rtrim(RastyConfig::getInstance()->getAppPath(), '/') . '/css/images/mail.png';
		$xtpl->assign( "MAIL_SRC", is_file($iconFile) ? 'data:image/png;base64,' . base64_encode(file_get_contents($iconFile)) : '' );
		$xtpl->assign( "fecha", DrinkUIUtils::formatDateTimeToView(new Datetime()) );
		$oVendedor = UIServiceFactory::getUIVendedorService()->get( $productoCriteria->getVendedor()->getOid() );

		if ($oVendedor->getMayorista()) {
			$productoCriteria->setPorcentajeGanancia2(1);
			$xtpl->assign( "vendedor",'<p style="font-size:12pt;"><span style="font-weight: bold;">Vendedor: </span>'.$oVendedor->getNombre().' - '.$oVendedor->getTelefono().'</p>');
		}
		$xtpl->assign("lbl_detalle_nombre", $this->localize( "venta.detalle.producto" ) );
		$xtpl->assign("lbl_detalle_precio", $this->localize( "venta.detalle.precio" ) );


		$tipoProductoCriteria = new UITipoProductoCriteria();
		$tipoProductoCriteria->setNombre($productoCriteria->getTipoProducto());
		$tipoProductoCriteria->addOrder('nombre','ASC');
		$tipos = UIServiceFactory::getUITipoProductoService()->getList($tipoProductoCriteria);
		$html ='';
		$packs=array();
		$arrTipos=array();
		$arrProductos=array();
		foreach ($tipos as $tipo) {
			$xtpl->assign( "tipoproducto", $tipo );
			$productoCriteria->addOrder('marcaProducto','ASC');
			$productoCriteria->setTipoProducto($tipo);
			$productos = UIServiceFactory::getUIProductoService()->getList($productoCriteria);
			foreach ($productos as $producto) {
				$arrProductos[]=$producto->getOid();
				$xtpl->assign( "producto", $producto->getMarcaProducto().' '.$producto->getNombre() );

				$xtpl->assign( "precio", DrinkUIUtils::formatMontoToView( ($oVendedor->getMayorista())?$producto->getPrecioLista():$producto->getPrecioEfectivo() ) );

				$xtpl->parse( "main.productos.detalle" );
				$uiCriteria = new UIPackCriteria();
				$uiCriteria->setProducto($producto);

				$oPacks = UIServiceFactory::getUIPackService()->getList( $uiCriteria );
				if (count($oPacks)>0) {
					//Logger::log('Codigo tipo: '.$tipo->getOid());
					if (!in_array($tipo,$arrTipos)){
						//Logger::log('Pone: '.$tipo->getOid());
						$arrTipos[]=$tipo;

					}

					foreach ($oPacks as $oPack) {
						$packs[]=$oPack;
					}
				}

			}
			if ($productos) {
				$xtpl->parse( "main.productos" );
			}

		}
		$html ='';
		//Logger::logObject($arrTipos);
		if (count($packs)>0) {
			$html.='<div class="box_details" id="divPacks"><hr />
    <table>
	<tr>
	<td colspan="2">
		<span style="font-size:16pt;font-weight: bold;">LISTA DE PRECIOS</span>
	</td>
	</tr>

</table>
<hr />
					<table cellspacing="0" cellpadding="0" border="1">
						<thead><tr><th colspan="3" align="center">'.$this->localize( "menu.productos.packs" ).'</th></tr></thead>';
			foreach ($arrTipos as $arrTipo) {
				$html.='

						<thead><tr><th colspan="3" align="center">'.$arrTipo->getNombre().'</th></tr></thead>
							<thead><tr><th width="450px">'.$this->localize( "venta.detalle.producto" ).'</th><th>'.$this->localize( "venta.detalle.cantidad" ).'</th><th width="100px">'.$this->localize( "venta.detalle.precio" ).'</th></tr></thead>';


				foreach ($packs as $pack) {
					if ($arrTipo->getOid()==$pack->getProducto()->getTipoProducto()->getOid()) {
						$html.='<tr><td>'.$pack->getProducto()->getMarcaProducto().' '.$pack->getProducto()->getNombre().' '.$pack->getNombre().'</td><td style="text-align: right;">'.$pack->getCantidad().'</td><td style="text-align: right;">'.DrinkUIUtils::formatMontoToView(($oVendedor->getMayorista())?$pack->getPrecioLista():$pack->getPrecioEfectivo()).'</td></tr>';
					}


				}
			}

			$html.='</table></table>
					</div>';
		}



			$xtpl->assign( "htmlPacks", $html );


			$html ='';
		//Logger::logObject($arrTipos);
			if (!$oVendedor->getMayorista()) {
				$uiCriteria = new UIComboCriteria();



				$uiCriteria->addOrder("nombre", "ASC");
				$combos = UIServiceFactory::getUIComboService()->getList($uiCriteria);

				$mostrarCombo=0;
				$arrayCombos=array();
				foreach ($combos as $combo) {
					$contieneProducto=0;
					foreach ($combo->getProductos() as $value) {
						if (in_array($value->getProducto()->getOid(),$arrProductos)){
							//Logger::log('Pone: '.$value->getProducto()->getOid());
							$contieneProducto=1;
							$mostrarCombo=1;

						}

					}
					if ($contieneProducto) {
							$arrayCombos[]=$combo;
						}
				}
			//Logger::logObject($arrayCombos);
			if ($mostrarCombo) {
				$html.='<div class="box_details" id="divCombos"><hr />
				    <table>
					<tr>
					<td colspan="2">
						<span style="font-size:16pt;font-weight: bold;">LISTA DE PRECIOS</span>
					</td>
					</tr>

				</table>
				<hr />
									<table cellspacing="0" cellpadding="0" border="1">
										<thead><tr><th colspan="2" align="center">'.$this->localize( "menu.combos" ).'</th></tr></thead>';

								$html.='


											<thead><tr><th width="450px">'.$this->localize( "venta.detalle.producto" ).'</th><th width="100px">'.$this->localize( "venta.detalle.precio" ).'</th></tr></thead>';


								foreach ($arrayCombos as $combo) {
									$productos='(';
									foreach ($combo->getProductos() as $value) {
										$productos.= $value->getCantidad(). ' '.$value->getProducto()->getNombre().' '.$value->getProducto()->getMarcaProducto().' '.DrinkUIUtils::formatMontoToView($value->getPrecioUnitario()).'-';
									}
									$productos.=')';
										$html.='<tr><td>'.$combo->getNombre().' '.$productos.'</td><td style="text-align: right;">'.DrinkUIUtils::formatMontoToView( $combo->getPrecio() ).'</td></tr>';



								}


							$html.='</table>
									</div>';
			}

		}



			$xtpl->assign( "htmlCombos", $html );



	}







	public function getPDFRenderer(){

		$renderer = new DOMPDFRenderer();
		return $renderer;
	}
}
?>
