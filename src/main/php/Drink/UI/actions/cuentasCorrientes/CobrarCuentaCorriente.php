<?php
namespace Drink\UI\actions\cuentasCorrientes;

use Drink\UI\conf\DrinkUISetup;

use Drink\UI\utils\DrinkUIUtils;
use Drink\Core\utils\DrinkUtils;

use Drink\Core\model\CuentaCorriente;

use Drink\UI\service\UIServiceFactory;

use Exception;
use Rasty\actions\Action;
use Rasty\actions\Forward;
use Rasty\utils\RastyUtils;
use Rasty\exception\RastyException;

use Rasty\security\RastySecurityContext;

use Rasty\i18n\Locale;
use Rasty\factory\PageFactory;
use Rasty\exception\RastyDuplicatedException;
use Rasty\Forms\input\InputNumber;

/**
 * se cobra deuda de una cuenta corriente
 *
 * Es una transferencia entre la cuenta corriente seleccionada y la cuenta destino (caja chica o caja del día)
 *
 * @author Marcos
 * @since 23-03-2018
 */
class CobrarCuentaCorriente extends Action{


	public function execute(){

		$forward = new Forward();

		//tomamos el monto a depositar
		$number = new InputNumber();
		$monto = $number->formatValue( RastyUtils::getParamPOST("monto") );
		$observaciones = RastyUtils::getParamPOST("observaciones");
		$clienteOid = RastyUtils::getParamPOST("cliente");
		//$destinoOid = RastyUtils::getParamPOST("destino");

		try {

			$cliente = UIServiceFactory::getUIClienteService()->get($clienteOid);
			//efectivo -> caja (exige caja abierta); transferencia -> cuenta Transferencias.
			$formaPago = RastyUtils::getParamPOST("formaPago");
			if( $formaPago == "transferencia" ){
				try{
					$destino = DrinkUtils::getCuentaTransferencias();
				}catch(Exception $ex){
					throw new RastyException( $ex->getMessage() );
				}
			}elseif( $formaPago == "efectivo" ){
				DrinkUIUtils::checkJornadaCajaAbierta();
				$destino = UIServiceFactory::getUICuentaService()->get(1);
			}else{
				throw new RastyException("cobrarCtaCte.formaPago.required");
			}

			UIServiceFactory::getUICuentaCorrienteService()->cobrarDeuda($cliente, $destino, $monto, $observaciones);

            if( DrinkUIUtils::isAdminLogged()) {
                $forward->setPageName( "AdminHome" );
            }
            else{
                $forward->setPageName( "VentasHome" );
            }



		} catch (RastyException $e) {

			$forward->setPageName( "CobrarCtaCte" );
			$forward->addParam( "monto", $monto );
			$forward->addParam( "observaciones", $observaciones );


			$forward->addError( Locale::localize($e->getMessage())  );

		}

		return $forward;

	}

}
?>
