<?php

namespace Hubleto\App\Community\Leads\Controllers;

use Hubleto\App\Community\Desktop\Services\Integrations;
use Hubleto\App\Community\Leads\Loader as LeadsApp;

class Leads extends \Hubleto\Erp\Controller
{
  public function getBreadcrumbs(): array
  {
    return array_merge(parent::getBreadcrumbs(), [
      // [ 'url' => '', 'content' => $this->translate('Leads') ],
    ]);
  }

  public function prepareView(): void
  {
    parent::prepareView();

    $leadsApp = $this->appManager()->getApp(LeadsApp::class);

    /** @var Integrations */
    $desktopIntegrations = $this->getService(Integrations::class);
    $this->viewParams['alertsHtml'] = $desktopIntegrations->renderAlerts($leadsApp);
 
    $this->setView('@Hubleto:App:Community:Leads/Leads.twig');
  }
}
