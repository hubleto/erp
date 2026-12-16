<?php

namespace Hubleto\App\Community\Logs\Controllers;

class Home extends \Hubleto\Erp\Controller
{

  /**
   * Returns breadcrumbs of the controller.
   *
   * @return array
   */
  public function getBreadcrumbs(): array
  {
    return array_merge(parent::getBreadcrumbs(), [
      [ 'url' => 'logs', 'content' => $this->translate('Logs') ],
    ]);
  }

  /**
   * Prepares the dashboard of the Logs app.
   *
   * @return void
   */
  public function prepareView(): void
  {
    parent::prepareView();
    $this->viewParams['isAutomatAppEnabled'] = $this->appManager()->isAppEnabled('Hubleto\App\Community\Automat');
    $this->viewParams['isApiAppEnabled'] = $this->appManager()->isAppEnabled('Hubleto\App\Community\Api');
    $this->setView('@Hubleto:App:Community:Logs/Home.twig');
  }
}
