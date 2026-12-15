<?php

namespace Hubleto\App\Community\Api\Controllers;

/**
 * Home page of the Api app: buttons to the keys, the usage log and the settings.
 */
class Home extends \Hubleto\Erp\Controller
{

  /**
   * Restricts the controller to administrators (see Loader::ADMIN_ONLY_PERMISSION).
   */
  public function __construct()
  {
    parent::__construct();
    $this->permission = \Hubleto\App\Community\Api\Loader::ADMIN_ONLY_PERMISSION;
  }

  /**
   * Renders the home page.
   *
   * @return void
   */
  public function prepareView(): void
  {
    parent::prepareView();
    $this->setView('@Hubleto:App:Community:Api/Home.twig');
  }

}
