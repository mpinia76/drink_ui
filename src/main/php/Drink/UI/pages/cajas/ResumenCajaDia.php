<?php
namespace Drink\UI\pages\cajas;

use Datetime;

use Drink\UI\service\UIServiceFactory;
use Drink\UI\utils\DrinkUIUtils;
use Drink\UI\pages\DrinkPage;

use Exception;
use Rasty\utils\XTemplate;
use Rasty\utils\LinkBuilder;
use Rasty\Menu\menu\model\MenuGroup;
use Throwable;

/**
 * Resumen de la caja (efectivo) por día: ingresos, egresos y neto de cada
 * día, con el total del rango. Tocando un día se ven sus movimientos.
 *
 * @author Marcos
 * @since 23-12-2026
 */
class ResumenCajaDia extends DrinkPage{

	/** máximo de días que se consultan de una vez */
	const MAX_DIAS = 93;

	private $desde;
	private $hasta;
	private $dia;
	private $error;

	public function getTitle(){
		return $this->localize( "resumenCaja.title" );
	}

	public function getMenuGroups(){
		return array( new MenuGroup() );
	}

	public function getType(){
		return "ResumenCajaDia";
	}

	/**
	 * acepta "Y-m-d" (input date) o "d/m/Y"; null si no es una fecha válida.
	 */
	private function parseFecha( $value ){
		$value = trim( (string)$value );
		if( $value === "" )
			return null;
		foreach ( array("Y-m-d", "d/m/Y") as $formato ) {
			$fecha = \DateTime::createFromFormat( "!" . $formato, $value );
			if( $fecha !== false )
				return $fecha;
		}
		return null;
	}

	protected function parseXTemplate(XTemplate $xtpl){

		$hoy = new Datetime( (new Datetime())->format("Y-m-d") );

		$hasta = $this->parseFecha( $this->getHasta() );
		if( $hasta == null ) $hasta = clone $hoy;

		$desde = $this->parseFecha( $this->getDesde() );
		if( $desde == null ){
			$desde = clone $hasta;
			$desde->modify("-6 days");
		}
		if( $desde > $hasta ){
			$aux = $desde; $desde = $hasta; $hasta = $aux;
		}
		$nota = $this->localize("resumenCaja.nota");
		if( $desde->diff($hasta)->days >= self::MAX_DIAS ){
			$desde = clone $hasta;
			$desde->modify("-" . (self::MAX_DIAS - 1) . " days");
			$nota .= " " . DrinkUIUtils::formatMessage( $this->localize("resumenCaja.recortado"), array(self::MAX_DIAS) );
		}

		$xtpl->assign( "legend", $this->localize("resumenCaja.legend") );
		$xtpl->assign( "action", LinkBuilder::getPageUrl("ResumenCajaDia") );
		$xtpl->assign( "desde", $desde->format("Y-m-d") );
		$xtpl->assign( "hasta", $hasta->format("Y-m-d") );
		$xtpl->assign( "lbl_desde", $this->localize("criteria.fechaDesde") );
		$xtpl->assign( "lbl_hasta", $this->localize("criteria.fechaHasta") );
		$xtpl->assign( "lbl_ver", $this->localize("resumenCaja.ver") );
		$xtpl->assign( "lbl_fecha", $this->localize("jornadaCaja.fecha") );
		foreach ( array("ventas","cobros","gastos","pedidos","otros") as $g )
			$xtpl->assign( "lbl_" . $g, $this->localize("resumenCaja.grupo." . $g) );
		$xtpl->assign( "lbl_ingresos", $this->localize("jornadaCaja.ingresos") );
		$xtpl->assign( "lbl_egresos", $this->localize("jornadaCaja.egresos") );
		$xtpl->assign( "lbl_neto", $this->localize("resumenCaja.neto") );
		$xtpl->assign( "lbl_total", $this->localize("resumenCaja.total") );
		$xtpl->assign( "lbl_hora", $this->localize("resumenCaja.hora") );
		$xtpl->assign( "lbl_concepto", $this->localize("jornadaCaja.concepto") );
		$xtpl->assign( "nota", $nota );

		$service = UIServiceFactory::getUIMovimientoCajaService();

		try {

			$dias = $service->getResumenCajaPorDia( $desde, $hasta );
			$diaSeleccionado = $this->parseFecha( $this->getDia() );

			$grupos = array("ventas","cobros","gastos","pedidos","otros");
			$total = array("ingresos"=>0, "egresos"=>0, "neto"=>0, "cantidad"=>0);
			$totalGrupos = array_fill_keys( $grupos, 0 );

			foreach ($dias as $key => $dia) {

				$params = array( "desde" => $desde->format("Y-m-d"), "hasta" => $hasta->format("Y-m-d"), "dia" => $key );
				$xtpl->assign( "linkDia", LinkBuilder::getPageUrl( "ResumenCajaDia", $params ) );
				$xtpl->assign( "css", ($diaSeleccionado != null && $diaSeleccionado->format("Y-m-d") == $key) ? "seleccionado" : "" );
				$xtpl->assign( "fecha", DrinkUIUtils::formatDateToView( $dia["fecha"], "D d/m/Y" ) );
				foreach ( $grupos as $g ){
					$xtpl->assign( "g_" . $g, $this->formatGrupo( $dia["grupos"][$g] ) );
					$totalGrupos[$g] += $dia["grupos"][$g];
				}
				$xtpl->assign( "ingresos", DrinkUIUtils::formatMontoToView( $dia["ingresos"] ) );
				$xtpl->assign( "egresos", DrinkUIUtils::formatMontoToView( $dia["egresos"] ) );
				$xtpl->assign( "neto", DrinkUIUtils::formatMontoToView( $dia["neto"] ) );
				$xtpl->parse( "main.dia" );

				foreach ( array("ingresos","egresos","neto","cantidad") as $k )
					$total[$k] += $dia[$k];
			}

			if( count($dias) == 0 ){
				$xtpl->assign( "msg_sin_dias", $this->localize("resumenCaja.vacio") );
				$xtpl->parse( "main.sin_dias" );
			}else{
				foreach ( $grupos as $g )
					$xtpl->assign( "t_" . $g, $this->formatGrupo( $totalGrupos[$g] ) );
				$xtpl->assign( "total_ingresos", DrinkUIUtils::formatMontoToView( $total["ingresos"] ) );
				$xtpl->assign( "total_egresos", DrinkUIUtils::formatMontoToView( $total["egresos"] ) );
				$xtpl->assign( "total_neto", DrinkUIUtils::formatMontoToView( $total["neto"] ) );
				$xtpl->parse( "main.total" );
			}

			//detalle del día elegido
			if( $diaSeleccionado != null ){

				$xtpl->assign( "titulo_detalle", DrinkUIUtils::formatMessage( $this->localize("resumenCaja.detalle"),
						array( DrinkUIUtils::formatDateToView( $diaSeleccionado, "D d/m/Y" ) ) ) );

				foreach ( $service->getMovimientosCajaRango( $diaSeleccionado, $diaSeleccionado ) as $movimiento ) {

					try{
						$concepto = $movimiento->getDescripcion();
					}catch(Throwable $e){
						$concepto = (string)$movimiento->getConcepto();
					}
					$haber = floatval( $movimiento->getHaber() );
					$debe = floatval( $movimiento->getDebe() );

					$xtpl->assign( "hora", $movimiento->getFecha()->format("H:i") );
					$xtpl->assign( "concepto", htmlspecialchars( (string)$concepto ) );
					$xtpl->assign( "ingreso", $haber != 0 ? DrinkUIUtils::formatMontoToView( $haber ) : "" );
					$xtpl->assign( "egreso", $debe != 0 ? DrinkUIUtils::formatMontoToView( $debe ) : "" );
					$xtpl->parse( "main.detalle.movimiento" );
				}
				$xtpl->parse( "main.detalle" );
			}

		} catch (Exception $e) {
			$xtpl->assign( "msg", $e->getMessage() );
			$xtpl->parse( "main.msg_error" );
		}
	}

	/** monto por concepto: vacío si es 0 (más fácil de leer). */
	private function formatGrupo( $monto ){
		return ( abs($monto) < 0.005 ) ? "" : DrinkUIUtils::formatMontoToView( $monto );
	}

	public function getMsgError(){ return ""; }

	public function getDesde(){ return $this->desde; }
	public function setDesde($desde){ $this->desde = $desde; }

	public function getHasta(){ return $this->hasta; }
	public function setHasta($hasta){ $this->hasta = $hasta; }

	public function getDia(){ return $this->dia; }
	public function setDia($dia){ $this->dia = $dia; }

	public function getError(){ return $this->error; }
	public function setError($error){ $this->error = $error; }
}
?>
