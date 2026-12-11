<?php

namespace Hubleto\App\Community\Tools\Controllers;

class Dashboard extends \Hubleto\Erp\Controller
{
  public function getBreadcrumbs(): array
  {
    return array_merge(parent::getBreadcrumbs(), [
      // [ 'url' => 'tools', 'content' => $this->translate('Tools') ],
    ]);
  }

  public function prepareView(): void
  {
    parent::prepareView();
    // tools registered by apps in Integrations/Tools.php
    /** @var \Hubleto\App\Community\Tools\Services\Manager */
    $toolsManager = $this->getService(\Hubleto\App\Community\Tools\Services\Manager::class);
    $this->viewParams['tools'] = $toolsManager->getTools();
    $this->setView('@Hubleto:App:Community:Tools/Dashboard.twig');
  }

}
