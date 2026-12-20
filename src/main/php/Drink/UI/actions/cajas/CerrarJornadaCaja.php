<?php
namespace Drink\UI\actions\cajas;

use Drink\UI\utils\DrinkUIUtils;
use Drink\Core\utils\DrinkUtils;
use Drink\UI\service\UIServiceFactory;

use Rasty\actions\Action;
use Rasty\actions\Forward;
use Rasty\utils\RastyUtils;
use Rasty\exception\RastyException;
use Rasty\security\RastySecurityContext;
use Rasty\i18n\Locale;

/**
 * cierra (arqueo) la jornada de caja abierta.
 *
 * @author Marcos
 * @since 28/11/2026
 */
class CerrarJornadaCaja extends Action{

	public function execute(){

		$forward = new Forward();

		try {

			$service = UIServiceFactory::getUIJornadaCajaService();

			$jornada = $service->getJornadaAbierta();
			if( $jornada == null )
				throw new RastyException("jornadaCaja.cerrar.sin_abierta");

			//por si dos personas tenían la pantalla abierta: cerramos la que se estaba mirando.
			$jornadaOid = RastyUtils::getParamPOST("jornadaOid");
			if( !empty($jornadaOid) && $jornadaOid != $jornada->getOid() )
				throw new RastyException("jornadaCaja.cerrar.cambio");

			$montoCierre = DrinkUIUtils::parseMontoFromView( RastyUtils::getParamPOST("montoCierre") );
			if( $montoCierre === null )
				throw new RastyException("jornadaCaja.montoCierre.invalido");

			$observaciones = trim( (string)RastyUtils::getParamPOST("observaciones") );

			$user = RastySecurityContext::getUser();
			$user = DrinkUtils::getUserByUsername($user->getUsername());

			$service->cerrar( $jornada, $montoCierre, $user, empty($observaciones)?null:$observaciones );

			$forward->setPageName( "JornadasCaja" );

		} catch (RastyException $e) {

			$forward->setPageName( "JornadaCajaCerrar" );
			$forward->addError( Locale::localize($e->getMessage()) );
		}

		return $forward;
	}
}
?>
