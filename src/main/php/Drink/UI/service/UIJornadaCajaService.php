<?php
namespace Drink\UI\service;

use Exception;
use Rasty\exception\RastyException;

use Drink\Core\model\JornadaCaja;
use Drink\Core\service\ServiceFactory;

use Cose\Security\model\User;

/**
 * UI service para JornadaCaja (apertura / cierre diario de caja).
 *
 * @author Marcos
 * @since 28/11/2026
 */
class UIJornadaCajaService {

	private static $instance;

	private function __construct() {}

	public static function getInstance() {

		if( self::$instance == null ) {
			self::$instance = new UIJornadaCajaService();
		}
		return self::$instance;
	}

	public function get( $oid ){
		try{
			return ServiceFactory::getJornadaCajaService()->get( $oid );
		} catch (Exception $e) {
			throw new RastyException($e->getMessage());
		}
	}

	public function abrir( $montoInicial, User $user, $observaciones=null ){
		try{
			return ServiceFactory::getJornadaCajaService()->abrir( $montoInicial, $user, $observaciones );
		} catch (Exception $e) {
			throw new RastyException($e->getMessage());
		}
	}

	public function cerrar( JornadaCaja $jornada, $montoCierre, User $user, $observaciones=null ){
		try{
			return ServiceFactory::getJornadaCajaService()->cerrar( $jornada, $montoCierre, $user, $observaciones );
		} catch (Exception $e) {
			throw new RastyException($e->getMessage());
		}
	}

	/**
	 * @return JornadaCaja|null
	 */
	public function getJornadaAbierta(){
		try{
			return ServiceFactory::getJornadaCajaService()->getJornadaAbierta();
		} catch (Exception $e) {
			throw new RastyException($e->getMessage());
		}
	}

	/**
	 * @return JornadaCaja|null
	 */
	public function getUltimaCerrada(){
		try{
			return ServiceFactory::getJornadaCajaService()->getUltimaCerrada();
		} catch (Exception $e) {
			throw new RastyException($e->getMessage());
		}
	}

	public function getResumen( JornadaCaja $jornada ){
		try{
			return ServiceFactory::getJornadaCajaService()->getResumen( $jornada );
		} catch (Exception $e) {
			throw new RastyException($e->getMessage());
		}
	}

	public function getUltimas( $cantidad=60 ){
		try{
			return ServiceFactory::getJornadaCajaService()->getUltimas( $cantidad );
		} catch (Exception $e) {
			throw new RastyException($e->getMessage());
		}
	}
}
?>
