<?php

namespace Hubleto\App\Community\Drive\Controllers;

class Home extends \Hubleto\Erp\Controller
{
  public function prepareView(): void
  {
    parent::prepareView();
    $this->setView('@Hubleto:App:Community:Drive/Home.twig');
  }

}
