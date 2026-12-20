<?php
namespace Drink\UI\pages\cajas\jornadas;

use Drink\UI\service\UIServiceFactory;
use Drink\UI\utils\DrinkUIUtils;
use Drink\UI\pages\DrinkPage;

use Rasty\utils\XTemplate;
use Rasty\Menu\menu\model\MenuGroup;

/**
 * Historial de jornadas de caja (aperturas, cierres y diferencias).
 *
 * @author Marcos
 * @since 28/11/2026
 */
class JornadasCaja extends DrinkPage{

	private $error;

	public function getMenuGroups(){
		return array( new MenuGroup() );
	}

	public function getTitle(){
		return $this->localize( "jornadaCaja.historial.title" );
	}

	public function getType(){
		return "JornadasCaja";
	}

	protected function parseXTemplate(XTemplate $xtpl){

		$service = UIServiceFactory::getUIJornadaCajaService();

		$xtpl->assign( "legend", $this->localize("jornadaCaja.historial.legend") );

		if( $service->getJornadaAbierta() != null ){
			$xtpl->assign( "lbl_accion", $this->localize("jornadaCaja.cerrar.ir") );
			$xtpl->assign( "linkAccion", $this->getLinkJornadaCajaCerrar() );
		}else{
			$xtpl->assign( "lbl_accion", $this->localize("jornadaCaja.abrir.ir") );
			$xtpl->assign( "linkAccion", $this->getLinkJornadaCajaAbrir() );
		}

		$xtpl->assign( "lbl_fecha", $this->localize("jornadaCaja.fecha") );
		$xtpl->assign( "lbl_apertura", $this->localize("jornadaCaja.apertura") );
		$xtpl->assign( "lbl_cierre", $this->localize("jornadaCaja.cierre") );
		$xtpl->assign( "lbl_montoInicial", $this->localize("jornadaCaja.montoInicial") );
		$xtpl->assign( "lbl_ingresos", $this->localize("jornadaCaja.ingresos") );
		$xtpl->assign( "lbl_egresos", $this->localize("jornadaCaja.egresos") );
		$xtpl->assign( "lbl_esperado", $this->localize("jornadaCaja.esperado") );
		$xtpl->assign( "lbl_montoCierre", $this->localize("jornadaCaja.montoCierre") );
		$xtpl->assign( "lbl_diferencia", $this->localize("jornadaCaja.diferencia") );

		$jornadas = $service->getUltimas( 60 );

		foreach ($jornadas as $jornada) {

			$xtpl->assign( "fecha", DrinkUIUtils::formatDateToView($jornada->getFecha()) );
			$xtpl->assign( "horaApertura", DrinkUIUtils::formatTimeToView($jornada->getHoraApertura()) );
			$user = $jornada->getUserApertura();
			$xtpl->assign( "userApertura", empty($user)?"":$user->getName() );
			$xtpl->assign( "montoInicial", DrinkUIUtils::formatMontoToView($jornada->getMontoInicial()) );

			$obs = $jornada->getObservacionesApertura();
			if( !empty($obs) ){
				$xtpl->assign( "obsApertura", htmlspecialchars($obs) );
				$xtpl->parse( "main.jornada.obs_ap" );
			}

			if( $jornada->isAbierta() ){

				//abierta: mostramos lo calculado hasta ahora.
				$resumen = $service->getResumen( $jornada );
				$xtpl->assign( "css", "abierta" );
				$xtpl->assign( "horaCierre", $this->localize("jornadaCaja.abierta") );
				$xtpl->assign( "userCierre", "" );
				$xtpl->assign( "ingresos", DrinkUIUtils::formatMontoToView($resumen["ingresos"]) );
				$xtpl->assign( "egresos", DrinkUIUtils::formatMontoToView($resumen["egresos"]) );
				$xtpl->assign( "esperado", DrinkUIUtils::formatMontoToView($resumen["esperado"]) );
				$xtpl->assign( "montoCierre", "" );
				$xtpl->assign( "diferencia", "" );

			}else{

				$xtpl->assign( "css", "" );
				$cierre = $jornada->getHoraCierre();
				$horaCierre = DrinkUIUtils::formatTimeToView($cierre);
				if( $cierre->format("Y-m-d") != $jornada->getHoraApertura()->format("Y-m-d") )
					$horaCierre = DrinkUIUtils::formatDateTimeToView($cierre);
				$xtpl->assign( "horaCierre", $horaCierre );
				$user = $jornada->getUserCierre();
				$xtpl->assign( "userCierre", empty($user)?"":$user->getName() );
				$xtpl->assign( "ingresos", DrinkUIUtils::formatMontoToView($jornada->getIngresos()) );
				$xtpl->assign( "egresos", DrinkUIUtils::formatMontoToView($jornada->getEgresos()) );
				$xtpl->assign( "esperado", DrinkUIUtils::formatMontoToView($jornada->getMontoEsperado()) );
				$xtpl->assign( "montoCierre", DrinkUIUtils::formatMontoToView($jornada->getMontoCierre()) );
				$xtpl->assign( "diferencia", DrinkUIUtils::formatMontoToView($jornada->getDiferencia()) );

				$obs = $jornada->getObservacionesCierre();
				if( !empty($obs) ){
					$xtpl->assign( "obsCierre", htmlspecialchars($obs) );
					$xtpl->parse( "main.jornada.obs_ci" );
				}
			}

			$xtpl->parse( "main.jornada" );
		}

		if( count($jornadas) == 0 ){
			$xtpl->assign( "msg_sin_jornadas", $this->localize("jornadaCaja.historial.vacio") );
			$xtpl->parse( "main.sin_jornadas" );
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
