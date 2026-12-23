<?php
namespace Drink\UI\pages\gastos\pagar;

use Drink\UI\service\UIServiceFactory;

use Drink\Core\utils\DrinkUtils;
use Drink\UI\utils\DrinkUIUtils;

use Drink\UI\pages\DrinkPage;

use Exception;
use Rasty\utils\XTemplate;
use Drink\Core\model\Gasto;
use Rasty\Menu\menu\model\MenuGroup;
use Rasty\Menu\menu\model\MenuOption;

use Rasty\utils\LinkBuilder;

class GastoPagar extends DrinkPage{

	/**
	 * gasto a pagar.
	 * @var Gasto
	 */
	private $gasto;

	private $error;

	private $backTo;
		
	public function __construct(){
		
		//inicializamos el gasto.
		$gasto = new Gasto();
		
		
		$this->setGasto($gasto);

		
	}
	
	public function getMenuGroups(){

		//TODO construirlo a partir del usuario 
		//y utilizando permisos
		
		$menuGroup = new MenuGroup();
		
//		$menuOption = new MenuOption();
//		$menuOption->setLabel( $this->localize( "form.volver") );
//		$menuOption->setPageName("Gastos");
//		$menuGroup->addMenuOption( $menuOption );
//		
		
		return array($menuGroup);
	}
	
	public function getTitle(){
		return $this->localize( "gasto.pagar.title" );
	}

	public function getType(){
		
		return "GastoPagar";
		
	}	

	protected function parseXTemplate(XTemplate $xtpl){
		
		$xtpl->assign( "gasto_legend", $this->localize( "pagar.gasto.legend") );
		$xtpl->assign( "forma_pago_legend", $this->localize( "pagar.forma_pago.legend") );
		
		$xtpl->assign( "lbl_efectivo", $this->localize( "forma.pago.efectivo") );
		/*$xtpl->assign( "lbl_tarjeta", $this->localize( "forma.pago.tarjeta") );
		$xtpl->assign( "lbl_cajaChica", $this->localize( "forma.pago.cajaChica") );
		$xtpl->assign( "lbl_bapro", $this->localize( "forma.pago.bapro") );*/
		$xtpl->assign( "lbl_anular", $this->localize( "gasto.anular") );
		$xtpl->assign( "lbl_pendiente", $this->localize( "forma.pago.pendiente") );
		
		
			$xtpl->assign( "linkPagarEfectivo", $this->getLinkActionPagarGasto($this->getGasto(), DrinkUtils::getCuentaUnica(), $this->getBackTo()) );
			$xtpl->parse("main.forma_pago_caja");	
		//transferencia: sale de la cuenta Transferencias, no de la caja.
		try{
			$xtpl->assign( "lbl_transferencia", $this->localize( "forma.pago.transferencia") );
			$xtpl->assign( "linkPagarTransferencia", $this->getLinkActionPagarGasto($this->getGasto(), DrinkUtils::getCuentaTransferencias(), $this->getBackTo()) );
			$xtpl->parse("main.forma_pago_transferencia");
		}catch(Exception $e){
			//si no se pudo obtener la cuenta, se muestra sólo efectivo.
		}
		
		
		
		
		$xtpl->assign( "linkAnular", $this->getLinkGastoAnular($this->getGasto()) );
		
		$backTo = $this->getBackTo();
		if( empty($backTo) ){
			$backTo = "Gastos";
		}
			
		$xtpl->assign( "linkPendiente", LinkBuilder::getPageUrl( $backTo ) );
		$xtpl->parse("main.forma_pago_pendiente");
		
		$msg = $this->getError();
		
		if( !empty($msg) ){
			
			$xtpl->assign("msg", $msg);
			//$xtpl->assign("msg",  );
			$xtpl->parse("main.msg_error" );
		}
	}


	public function getGasto()
	{
	    return $this->gasto;
	}

	public function setGasto($gasto)
	{
	    $this->gasto = $gasto;
	}
	
	public function setGastoOid($gastoOid)
	{
		if(!empty($gastoOid)){
			$gasto = UIServiceFactory::getUIGastoService()->get($gastoOid);
			$this->setGasto($gasto);
		}
		
	    
	}
					
	public function getMsgError(){
		return "";
	}

	public function getError()
	{
	    return $this->error;
	}

	public function setError($error)
	{
	    $this->error = $error;
	}

	public function getBackTo()
	{
	    return $this->backTo;
	}

	public function setBackTo($backTo)
	{
	    $this->backTo = $backTo;
	}
}
?>