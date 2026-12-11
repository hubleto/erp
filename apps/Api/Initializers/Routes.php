<?php

namespace Hubleto\App\Community\Api\Initializers;

use Hubleto\App\Community\Api\Controllers;

/**
 * Routes of the Api app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The Api app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->get([
      '/^api\/?$/' => Controllers\Home::class,
      '/^api\/call?$/' => Controllers\Call::class,
      '/^api\/oauth?$/' => Controllers\OAuth::class,
      '/^api\/keys(\/(?<recordId>\d+))?\/?$/' => Controllers\Keys::class,
      '/^api\/keys\/add?\/?$/' => ['controller' => Controllers\Keys::class, 'vars' => [ 'recordId' => -1 ]],
      '/^api\/permissions(\/(?<recordId>\d+))?\/?$/' => Controllers\Permissions::class,
      '/^api\/permissions\/add?\/?$/' => ['controller' => Controllers\Permissions::class, 'vars' => [ 'recordId' => -1 ]],
      '/^api\/usages(\/(?<recordId>\d+))?\/?$/' => Controllers\Usages::class,
      '/^api\/usages\/add?\/?$/' => ['controller' => Controllers\Usages::class, 'vars' => [ 'recordId' => -1 ]],
    ]);
  }

}
