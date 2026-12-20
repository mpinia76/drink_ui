<?php
namespace Drink\UI\pages\cajas\jornadas;

use Datetime;
use Drink\UI\service\UIServiceFactory;
use Drink\UI\utils\DrinkUIUtils;
use Drink\UI\pages\DrinkPage;

use Rasty\utils\XTemplate;
use Rasty\utils\LinkBuilder;
use Rasty\Menu\menu\model\MenuGroup;

/**
 * Cierre (arqueo) de la jornada de caja abierta.
 *
 * @author Marcos
 * @since 28/11/2026
 */
class JornadaCajaCerrar extends DrinkPage{

	private $error;

	public function getMenuGroups(){
		return array( new MenuGroup() );
	}

	public function getTitle(){
		return $this->localize( "jornadaCaja.cerrar.title" );
	}

	public function getType(){
		return "JornadaCajaCerrar";
	}

	protected function parseXTemplate(XTemplate $xtpl){

		$xtpl->assign( "legend", $this->localize( "jornadaCaja.cerrar.legend") );
		$xtpl->assign( "lbl_historial", $this->localize("jornadaCaja.historial") );
		$xtpl->assign( "linkHistorial", $this->getLinkJornadasCaja() );

		$service = UIServiceFactory::getUIJornadaCajaService();
		$jornada = $service->getJornadaAbierta();

		if( $jornada == null ){

			$xtpl->assign( "msg_sin_abierta", $this->localize("jornadaCaja.cerrar.sin_abierta") );
			$xtpl->assign( "lbl_ir_abrir", $this->localize("jornadaCaja.abrir.ir") );
			$xtpl->assign( "linkAbrir", $this->getLinkJornadaCajaAbrir() );
			$xtpl->parse( "main.sin_abierta" );

		}else{

			$resumen = $service->getResumen( $jornada );

			$xtpl->assign( "legend_resumen", $this->localize("jornadaCaja.resumen.legend") );
			$xtpl->assign( "lbl_apertura", $this->localize("jornadaCaja.apertura") );
			$xtpl->assign( "horaApertura", DrinkUIUtils::formatDateTimeToView($jornada->getHoraApertura()) );
			$user = $jornada->getUserApertura();
			$xtpl->assign( "userApertura", empty($user)?"":$user->getName() );

			$hoy = new Datetime();
			if( $jornada->getHoraApertura()->format("Y-m-d") != $hoy->format("Y-m-d") ){
				$xtpl->assign( "msg_otro_dia", $this->localize("jornadaCaja.cerrar.otro_dia") );
				$xtpl->parse( "main.cerrar.aviso_otro_dia" );
			}

			$xtpl->assign( "lbl_concepto", $this->localize("jornadaCaja.concepto") );
			$xtpl->assign( "lbl_ingresos", $this->localize("jornadaCaja.ingresos") );
			$xtpl->assign( "lbl_egresos", $this->localize("jornadaCaja.egresos") );
			$xtpl->assign( "lbl_montoInicial", $this->localize("jornadaCaja.montoInicial") );
			$xtpl->assign( "montoInicial", DrinkUIUtils::formatMontoToView($resumen["montoInicial"]) );

			foreach ($resumen["conceptos"] as $nombre => $totales) {
				$xtpl->assign( "concepto", $nombre );
				$xtpl->assign( "concepto_ingresos", $totales["ingresos"]>0 ? DrinkUIUtils::formatMontoToView($totales["ingresos"]) : "" );
				$xtpl->assign( "concepto_egresos", $totales["egresos"]>0 ? DrinkUIUtils::formatMontoToView($totales["egresos"]) : "" );
				$xtpl->parse( "main.cerrar.concepto" );
			}
			if( count($resumen["conceptos"]) == 0 ){
				$xtpl->assign( "msg_sin_movimientos", $this->localize("jornadaCaja.sin_movimientos") );
				$xtpl->parse( "main.cerrar.sin_movimientos" );
			}

			$xtpl->assign( "lbl_esperado", $this->localize("jornadaCaja.esperado") );
			$xtpl->assign( "esperado", DrinkUIUtils::formatMontoToView($resumen["esperado"]) );
			$xtpl->assign( "esperado_js", number_format((float)$resumen["esperado"], 2, '.', '') );

			$xtpl->assign( "action", LinkBuilder::getActionUrl( "CerrarJornadaCaja" ) );
			$xtpl->assign( "jornadaOid", $jornada->getOid() );
			$xtpl->assign( "lbl_montoCierre", $this->localize("jornadaCaja.montoCierre") );
			$xtpl->assign( "lbl_diferencia", $this->localize("jornadaCaja.diferencia") );
			$xtpl->assign( "lbl_observaciones", $this->localize("jornadaCaja.observaciones") );
			$xtpl->assign( "lbl_cerrar", $this->localize("jornadaCaja.cerrar") );
			$xtpl->assign( "msg_confirmar", $this->localize("jornadaCaja.cerrar.confirmar") );

			$xtpl->parse( "main.cerrar" );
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
