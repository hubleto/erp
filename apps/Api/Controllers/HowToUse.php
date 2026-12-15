<?php

namespace Hubleto\App\Community\Api\Controllers;

use Hubleto\App\Community\Auth\Services\OAuthJwksProvider;

/**
 * Documentation of the API for administrators and developers of integrations: basic principles, configuration of keys,
 * OAuth, testing with curl and examples of clients in PHP and Python.
 */
class HowToUse extends \Hubleto\Erp\Controller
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
   * Renders the documentation. The examples use the URL of this Hubleto. The OAuth status is shown in the OAuth chapter.
   *
   * @return void
   */
  public function prepareView(): void
  {
    parent::prepareView();

    $this->viewParams['isOAuthConfigured'] = $this->getService(OAuthJwksProvider::class)->isConfigured();
    $this->viewParams['issuer'] = $this->config()->getAsString('api/oauth/issuer');

    $this->setView('@Hubleto:App:Community:Api/HowToUse.twig');
  }

}
