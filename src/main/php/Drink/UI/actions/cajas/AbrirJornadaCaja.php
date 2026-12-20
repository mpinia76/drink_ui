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
 * abre la jornada de caja del día.
 *
 * @author Marcos
 * @since 28/11/2026
 */
class AbrirJornadaCaja extends Action{

	public function execute(){

		$forward = new Forward();

		try {

			$montoInicial = DrinkUIUtils::parseMontoFromView( RastyUtils::getParamPOST("montoInicial") );
			if( $montoInicial === null )
				throw new RastyException("jornadaCaja.montoInicial.invalido");

			$observaciones = trim( (string)RastyUtils::getParamPOST("observaciones") );

			$user = RastySecurityContext::getUser();
			$user = DrinkUtils::getUserByUsername($user->getUsername());

			UIServiceFactory::getUIJornadaCajaService()->abrir( $montoInicial, $user, empty($observaciones)?null:$observaciones );

			$forward->setPageName( DrinkUIUtils::isAdminLogged()?"AdminHome":"VentasHome" );

		} catch (RastyException $e) {

			$forward->setPageName( "JornadaCajaAbrir" );
			$forward->addError( Locale::localize($e->getMessage()) );
		}

		return $forward;
	}
}
?>
