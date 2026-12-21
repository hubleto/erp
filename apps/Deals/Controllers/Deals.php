<?php

namespace Hubleto\App\Community\Deals\Controllers;


use Hubleto\App\Community\Deals\Models\Deal;
use Hubleto\App\Community\Desktop\Services\Integrations;
use Hubleto\App\Community\Deals\Loader as DealsApp;

class Deals extends \Hubleto\Erp\Controller
{
  public function getBreadcrumbs(): array
  {
    return array_merge(parent::getBreadcrumbs(), [
      // [ 'url' => '', 'content' => $this->translate('Deals') ],
    ]);
  }

  public function prepareView(): void
  {

    /** @var Deal */
    $mDeal = $this->getModel(Deal::class);

    $result = $mDeal->record
      ->selectRaw("COUNT(id) as count, SUM(price_excl_vat) as price_excl_vat")
      ->where("id_owner", $this->authProvider()->getUserId())
      ->first()
      ->toArray()
    ;

    parent::prepareView();

    $this->viewParams['result'] = $result;
    if ($this->router()->isUrlParam('add')) {
      $this->viewParams['recordId'] = -1;
    }


    $dealsApp = $this->appManager()->getApp(DealsApp::class);

    /** @var Integrations */
    $desktopIntegrations = $this->getService(Integrations::class);
    $this->viewParams['alertsHtml'] = $desktopIntegrations->renderAlerts($dealsApp);
 
    $this->setView('@Hubleto:App:Community:Deals/Deals.twig');
  }

}
