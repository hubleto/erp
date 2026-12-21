<?php

namespace Hubleto\App\Community\Invoices\Controllers;

use Hubleto\App\Community\Desktop\Services\Integrations;
use Hubleto\App\Community\Invoices\Loader as InvoicesApp;

class Invoices extends \Hubleto\Erp\Controller {


  public function getBreadcrumbs(): array
  {
    return array_merge(parent::getBreadcrumbs(), [
      // [ 'url' => '', 'content' => $this->translate('Invoices') ],
    ]);
  }

  public function prepareView(): void
  {
    parent::prepareView();

    $invoicesApp = $this->appManager()->getApp(InvoicesApp::class);

    /** @var Integrations */
    $desktopIntegrations = $this->getService(Integrations::class);
    $this->viewParams['alertsHtml'] = $desktopIntegrations->renderAlerts($invoicesApp);
 
    $this->setView('@Hubleto:App:Community:Invoices/Invoices.twig');
  }

}