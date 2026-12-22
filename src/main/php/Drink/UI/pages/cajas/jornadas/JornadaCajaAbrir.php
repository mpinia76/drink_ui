<?php
namespace Drink\UI\pages\cajas\jornadas;

use Drink\UI\service\UIServiceFactory;
use Drink\UI\utils\DrinkUIUtils;
use Drink\UI\pages\DrinkPage;

use Rasty\utils\XTemplate;
use Rasty\utils\LinkBuilder;
use Rasty\Menu\menu\model\MenuGroup;

/**
 * Apertura de la jornada de caja (caja compartida del día).
 *
 * @author Marcos
 * @since 28/11/2026
 */
class JornadaCajaAbrir extends DrinkPage{

	private $error;

	public function getMenuGroups(){
		return array( new MenuGroup() );
	}

	public function getTitle(){
		return $this->localize( "jornadaCaja.abrir.title" );
	}

	public function getType(){
		return "JornadaCajaAbrir";
	}

	protected function parseXTemplate(XTemplate $xtpl){

		$xtpl->assign( "legend", $this->localize( "jornadaCaja.abrir.legend") );

		$abierta = UIServiceFactory::getUIJornadaCajaService()->getJornadaAbierta();

		if( $abierta != null ){

			$msg = DrinkUIUtils::formatMessage( $this->localize("jornadaCaja.abrir.ya_abierta"),
					array( DrinkUIUtils::formatDateTimeToView($abierta->getHoraApertura()) ) );
			$xtpl->assign( "msg_ya_abierta", $msg );
			$xtpl->assign( "lbl_ir_cerrar", $this->localize("jornadaCaja.cerrar.ir") );
			$xtpl->assign( "linkCerrar", $this->getLinkJornadaCajaCerrar() );
			$xtpl->parse( "main.ya_abierta" );

		}else{

			//sugerimos como monto inicial lo que se contó en el último cierre.
			$montoSugerido = "";
			$ultimoCierre = 0;
			$ultima = UIServiceFactory::getUIJornadaCajaService()->getUltimaCerrada();
			if( $ultima != null ){
				$ultimoCierre = (float)$ultima->getMontoCierre();
				$montoSugerido = number_format( $ultimoCierre, 2, ',', '.' );
			}
			$xtpl->assign( "ultimoCierre_js", number_format( $ultimoCierre, 2, '.', '' ) );

			$xtpl->assign( "action", LinkBuilder::getActionUrl( "AbrirJornadaCaja" ) );
			$xtpl->assign( "montoInicial", $montoSugerido );
			$xtpl->assign( "lbl_montoInicial", $this->localize("jornadaCaja.montoInicial") );
			$xtpl->assign( "ayuda_montoInicial", $this->localize("jornadaCaja.montoInicial.ayuda") );
			$xtpl->assign( "lbl_observaciones", $this->localize("jornadaCaja.observaciones") );
			$xtpl->assign( "lbl_abrir", $this->localize("jornadaCaja.abrir") );
			$xtpl->assign( "lbl_historial", $this->localize("jornadaCaja.historial") );
			$xtpl->assign( "linkHistorial", $this->getLinkJornadasCaja() );
			$xtpl->parse( "main.form_abrir" );
		}

		$msg = $this->getError();
		if( !empty($msg) ){
			$xtpl->assign("msg", $msg);
			$xtpl->parse("main.msg_error" );
		}
	}

	public function getMsgError(){
		return "";
	}

	public function getError(){
	    return $this->error;
	}

	public function setError($error){
	    $this->error = $error;
	}
}
?>
