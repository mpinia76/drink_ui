<?php
namespace Drink\UI\pages\cajas;

use Drink\UI\components\filter\model\UIMovimientoCajaCriteria;
use Drink\UI\components\grid\model\MovimientoCajaGridModel;
use Drink\UI\pages\DrinkPage;

use Drink\Core\utils\DrinkUtils;

use Exception;
use Rasty\utils\XTemplate;
use Rasty\exception\RastyException;
use Rasty\Menu\menu\model\MenuGroup;

/**
 * Movimientos de la cuenta "Transferencias" (cobros de ventas y de cuentas
 * corrientes hechos por transferencia; no pasan por la caja).
 *
 * @author Marcos
 * @since 22-12-2026
 */
class MovimientosTransferencias extends DrinkPage{

	public function getTitle(){
		return $this->localize( "transferencias.movimientos.title" );
	}

	public function getMenuGroups(){
		return array( new MenuGroup() );
	}

	public function getType(){
		return "MovimientosTransferencias";
	}

	public function getModelClazz(){
		return get_class( new MovimientoCajaGridModel() );
	}

	public function getUicriteriaClazz(){
		return get_class( new UIMovimientoCajaCriteria() );
	}

	protected function parseXTemplate(XTemplate $xtpl){
		$xtpl->assign("legend_operaciones", $this->localize("grid.operaciones") );
		$xtpl->assign("legend_resultados", $this->localize("grid.resultados") );
	}

	public function getCuentaTransferencias(){
		try{
			return DrinkUtils::getCuentaTransferencias();
		}catch(Exception $e){
			throw new RastyException( $e->getMessage() );
		}
	}
}
?>
