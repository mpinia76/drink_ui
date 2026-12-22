<?php
namespace Drink\UI\actions\ventas;

use Drink\Core\utils\DrinkUtils;

use Drink\UI\service\UIServiceFactory;

use Exception;
use Rasty\actions\Action;
use Rasty\actions\Forward;
use Rasty\utils\RastyUtils;
use Rasty\exception\RastyException;

use Rasty\security\RastySecurityContext;

use Rasty\i18n\Locale;

/**
 * se cobra una venta (o una seña, con un monto parcial) por transferencia.
 * La plata va a la cuenta "Transferencias", no a la caja: no cuenta
 * para el efectivo esperado del cierre de caja, por eso no exige caja abierta.
 *
 * @author Marcos
 * @since 22/12/2026
 */
class CobrarVentaTransferencia extends Action{

	public function execute(){

		$forward = new Forward();

		$ventaOid = RastyUtils::getParamGET("ventaOid");
		$forward->addParam( "ventaOid", $ventaOid );

		try {

			$venta = UIServiceFactory::getUIVentaService()->get( $ventaOid );

			$monto = str_replace(',', '.', (string)RastyUtils::getParamGET("monto"));
			$montoActualizado = str_replace(',', '.', (string)RastyUtils::getParamGET("montoActualizado"));

			$cuenta = DrinkUtils::getCuentaTransferencias();

			$user = RastySecurityContext::getUser();
			$user = DrinkUtils::getUserByUsername($user->getUsername());

			UIServiceFactory::getUIVentaService()->cobrar($venta, $cuenta, $user, $monto, $montoActualizado);

			$forward->setPageName( "Ventas" );

		} catch (RastyException $e) {

			$forward->setPageName( "VentaCobrar" );
			$forward->addError( Locale::localize($e->getMessage()) );

		} catch (Exception $e) {

			//p.ej. si falla la creación de la cuenta Transferencias.
			$forward->setPageName( "VentaCobrar" );
			$forward->addError( Locale::localize($e->getMessage()) );
		}

		return $forward;
	}
}
?>
