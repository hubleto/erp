<?php

namespace Hubleto\App\Community\Automat\Controllers;

class Logs extends \Hubleto\Erp\Controller
{
  public function getBreadcrumbs(): array
  {
    return array_merge(parent::getBreadcrumbs(), [
      [ 'url' => 'automats', 'content' => $this->translate('Automats') ],
      [ 'url' => 'automats/logs', 'content' => $this->translate('Log') ],
    ]);
  }

  public function prepareView(): void
  {
    parent::prepareView();
    $this->setView('@Hubleto:App:Community:Automat/Logs.twig');
  }
}
