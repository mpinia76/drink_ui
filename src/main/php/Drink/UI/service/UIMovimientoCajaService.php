<?php
namespace Drink\UI\service;

use Datetime;
use Drink\Core\criteria\MovimientoCajaCriteria;
use Drink\UI\components\filter\model\UIMovimientoCajaCriteria;
use Drink\UI\components\filter\model\UITarjetaCriteria;
use Drink\UI\components\filter\model\UICuentaCorrienteCriteria;

use Exception;
use Rasty\components\RastyPage;
use Rasty\utils\XTemplate;
use Rasty\i18n\Locale;
use Rasty\exception\RastyException;
use Cose\criteria\impl\Criteria;

use Drink\Core\model\Caja;

use Drink\Core\service\ServiceFactory;
use Drink\Core\utils\DrinkUtils;
use Cose\Security\model\User;
use Rasty\Grid\entitygrid\model\IEntityGridService;
use Rasty\Grid\filter\model\UICriteria;

/**
 * 
 * UI service para movimientos de Caja.
 * 
 * @author Marcos
 * @since 13/03/2018
 */
class UIMovimientoCajaService  implements IEntityGridService{
	
	private static $instance;
	
	private function __construct() {}
	
	public static function getInstance() {
		
		if( self::$instance == null ) {
			
			self::$instance = new UIMovimientoCajaService();
			
		}
		return self::$instance; 
	}

	
	
	public function getList( UIMovimientoCajaCriteria $uiCriteria){

		try{
			$criteria = $uiCriteria->buildCoreCriteria() ;
			
			$service = ServiceFactory::getMovimientoCajaService();
			
			$movimientos = $service->getList( $criteria );
	
			return $movimientos;
		} catch (Exception $e) {
			
			throw new RastyException($e->getMessage());
			
		}
	}
	
	public function get( $oid ){

		try{	

			$service = ServiceFactory::getMovimientoCajaService();
		
			return $service->get( $oid );

		} catch (Exception $e) {
			
			throw new RastyException($e->getMessage());
			
		}			

	}
	

	
	function getEntitiesCount($uiCriteria){

		try{
			
			$criteria = $uiCriteria->buildCoreCriteria() ;
			
			$service = ServiceFactory::getMovimientoCajaService();
			$movimientos = $service->getCount( $criteria );
			
			return $movimientos;
			
		} catch (Exception $e) {
			
			throw new RastyException($e->getMessage());
			
		}
	}
	
	function getEntities($uiCriteria){
		
		return $this->getList($uiCriteria);
	}
	
	/**
	 * total del día cobrado por transferencia (cuenta Transferencias).
	 */
	/**
	 * movimientos de la caja (efectivo) entre dos días, ambos incluidos,
	 * ordenados por fecha y hora.
	 */
	public function getMovimientosCajaRango( Datetime $desde, Datetime $hasta ){

		try {

			$inicio = new Datetime( $desde->format("Y-m-d") . " 00:00:00" );
			$fin = new Datetime( $hasta->format("Y-m-d") . " 00:00:00" );
			$fin->modify("+1 day");

			$criteria = new MovimientoCajaCriteria();
			$criteria->setCuenta( DrinkUtils::getCuentaUnica() );
			$criteria->setFechaDesde( $inicio );
			//el DAO compara "fecha <= 'Y-m-d'": le pasamos el día siguiente y
			//filtramos acá para no perder las horas del último día.
			$criteria->setFechaHasta( $fin );
			$criteria->addOrder("fecha", "ASC");

			$movimientos = ServiceFactory::getMovimientoCajaService()->getList( $criteria );

			$result = array();
			foreach ($movimientos as $movimiento) {
				$fecha = $movimiento->getFecha();
				if( $fecha >= $inicio && $fecha < $fin )
					$result[] = $movimiento;
			}
			return $result;

		} catch (Exception $e) {

			throw new RastyException( $e->getMessage() );
		}
	}

	/**
	 * resumen por día de la caja (efectivo): array( "Y-m-d" => array(
	 *   "fecha" => Datetime, "ingresos", "egresos", "neto", "cantidad" ) ),
	 * del día más nuevo al más viejo. Sólo días con movimientos.
	 */
	/**
	 * agrupa el concepto del movimiento para el resumen por día:
	 * ventas, cobros (de cta. cte.), gastos, pedidos u otros.
	 */
	public function getGrupoConcepto( $movimiento ){

		$concepto = $movimiento->getConcepto();
		$oid = empty($concepto) ? 0 : $concepto->getOid();

		switch ( $oid ) {
			case DrinkUtils::DRINK_CONCEPTO_MOVIMIENTO_VENTA:
			case DrinkUtils::DRINK_CONCEPTO_MOVIMIENTO_ANULACIONVENTA:
			case DrinkUtils::DRINK_CONCEPTO_MOVIMIENTO_DEVOLUCION:
				return "ventas";
			case DrinkUtils::DRINK_CONCEPTO_MOVIMIENTO_PAGO:
				return "cobros";
			case DrinkUtils::DRINK_CONCEPTO_MOVIMIENTO_GASTO:
			case DrinkUtils::DRINK_CONCEPTO_MOVIMIENTO_ANULACIONGASTO:
				return "gastos";
			case DrinkUtils::DRINK_CONCEPTO_MOVIMIENTO_PEDIDO:
			case DrinkUtils::DRINK_CONCEPTO_MOVIMIENTO_ANULACIONPEDIDO:
				return "pedidos";
			default:
				//comisiones (de antes de dic 2026), actualizaciones de deuda, etc.
				return "otros";
		}
	}

	public function getResumenCajaPorDia( Datetime $desde, Datetime $hasta ){

		$dias = array();

		foreach ( $this->getMovimientosCajaRango($desde, $hasta) as $movimiento ) {

			$key = $movimiento->getFecha()->format("Y-m-d");
			if( !array_key_exists($key, $dias) ){
				$dias[$key] = array( "fecha" => new Datetime($key), "ingresos" => 0, "egresos" => 0, "neto" => 0, "cantidad" => 0,
					"grupos" => array( "ventas" => 0, "cobros" => 0, "gastos" => 0, "pedidos" => 0, "otros" => 0 ) );
			}
			$haber = floatval( $movimiento->getHaber() );
			$debe = floatval( $movimiento->getDebe() );
			$dias[$key]["ingresos"] += $haber;
			$dias[$key]["egresos"] += $debe;
			$dias[$key]["neto"] += $haber - $debe;
			$dias[$key]["cantidad"]++;
			$dias[$key]["grupos"][ $this->getGrupoConcepto($movimiento) ] += $haber - $debe;
		}

		krsort( $dias );
		return $dias;
	}

	public function getTotalesTransferenciasDia( Datetime $fecha ){

		try {

			$service = ServiceFactory::getMovimientoCajaService();

			return $service->getTotales(DrinkUtils::getCuentaTransferencias(), $fecha );

		} catch (Exception $e) {

			throw new RastyException( $e->getMessage() );

		}
	}

	public function getTotalesDia( Datetime $fecha ){
		
		try {
			
			$service = ServiceFactory::getMovimientoCajaService();
			
			return $service->getTotales(DrinkUtils::getCuentaUnica(), $fecha );

		} catch (Exception $e) {
			
			throw new RastyException( $e->getMessage() );
			
		}
				
	}
	
	public function getTotalesTarjetasDia( Datetime $fecha ){
		
		try {
			$tarjetas = UIServiceFactory::getUITarjetaService()->getList( new UITarjetaCriteria() );
			$arrayTarjetas = array();
			foreach ($tarjetas as $tarjeta) {
				$arrayTarjetas[] = $tarjeta->getOid();
            }
			$service = ServiceFactory::getMovimientoCajaService();
			
			return $service->getTotalesTarjetas($arrayTarjetas, $fecha );

		} catch (Exception $e) {
			
			throw new RastyException( $e->getMessage() );
			
		}
				
	}
	
	public function getTotalesCtasCtesDia( Datetime $fecha ){
		
		try {
			$ctasctes = UIServiceFactory::getUICuentaCorrienteService()->getList( new UICuentaCorrienteCriteria() );
			$arrayCtasctes = array();
			foreach ($ctasctes as $ctacte) {
				$arrayCtasctes[] = $ctacte->getOid();
            }
			$service = ServiceFactory::getMovimientoCajaService();
			
			return $service->getTotalesTarjetas($arrayCtasctes, $fecha );

		} catch (Exception $e) {
			
			throw new RastyException( $e->getMessage() );
			
		}
				
	}
	
	
	public function getTotalesCtasCtes( Datetime $fecha ){
		
		try {
			$ctasctes = UIServiceFactory::getUICuentaCorrienteService()->getList( new UICuentaCorrienteCriteria() );
			$arrayCtasctes = array();
			foreach ($ctasctes as $ctacte) {
				$arrayCtasctes[] = $ctacte->getOid();
            }
			$service = ServiceFactory::getMovimientoCajaService();
			
			return $service->getTotalesTarjetas($arrayCtasctes, $fecha );

		} catch (Exception $e) {
			
			throw new RastyException( $e->getMessage() );
			
		}
				
	}
	
	public function getTotalesCuentas( UIMovimientoCajaCriteria $criteria ){
		
		try {
			$ctasctes = UIServiceFactory::getUICuentaCorrienteService()->getList( new UICuentaCorrienteCriteria() );
			$arrayCtasctes = array();
			foreach ($ctasctes as $ctacte) {
				$arrayCtasctes[] = $ctacte->getOid();
            }
			$service = ServiceFactory::getMovimientoCajaService();
			
			return $service->getTotalesCuentas($arrayCtasctes, $criteria->getFechaDesde(), $criteria->getFechaHasta() );

		} catch (Exception $e) {
			
			throw new RastyException( $e->getMessage() );
			
		}
				
	}
	
	
	
	public function getTotalesTarjetas( UIMovimientoCajaCriteria $criteria ){
		
		try {
			$tarjetas = UIServiceFactory::getUITarjetaService()->getList( new UITarjetaCriteria() );
			$arrayTarjetas = array();
			foreach ($tarjetas as $tarjeta) {
				$arrayTarjetas[] = $tarjeta->getOid();
            }
			$service = ServiceFactory::getMovimientoCajaService();
			
			return $service->getTotalesCuentas($arrayTarjetas, $criteria->getFechaDesde(), $criteria->getFechaHasta() );

		} catch (Exception $e) {
			
			throw new RastyException( $e->getMessage() );
			
		}
				
	}
	
	
}
?>