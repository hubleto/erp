<?php

namespace Hubleto\App\Community\About\Initializers;

use Hubleto\App\Community\About\Controllers;

/**
 * Routes of the About app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The About app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->get([ '/^about\/?$/' => Controllers\About::class ]);
  }

}
