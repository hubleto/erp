<?php

namespace Hubleto\App\Community\AiAssistent\Initializers;

use Hubleto\App\Community\AiAssistent\Controllers;

/**
 * Routes of the AiAssistent app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The AiAssistent app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    // Add app routes.
    $this->router()->get([
      '/^ai-assistant\/?$/' => Controllers\Home::class,
      '/^ai-assistant\/settings\/?$/' => Controllers\Settings::class,
    ]);

    $this->router()->get([
      '/^api\/ai-assistant\/chat\/?$/' => Controllers\Chat::class,
    ]);

    // DO NOT DELETE FOLLOWING LINE, OR `php hubleto` WILL NOT GENERATE CODE HERE
    //@hubleto-cli:routes
  }

}
