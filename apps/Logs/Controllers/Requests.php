<?php

namespace Hubleto\App\Community\Logs\Controllers;

class Requests extends \Hubleto\Erp\Controller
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
      [ 'url' => 'logs/requests', 'content' => $this->translate('Requests') ],
    ]);
  }

  /**
   * Prepares the view with the table of logged requests.
   *
   * @return void
   */
  public function prepareView(): void
  {
    parent::prepareView();
    $this->setView('@Hubleto:App:Community:Logs/Requests.twig');
  }
}
