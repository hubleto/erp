<?php

namespace Hubleto\App\Community\Developer\Initializers;

use Hubleto\App\Community\Developer\Controllers;

/**
 * Routes of the Developer app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The Developer app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->get([
      '/^developer\/?$/' => Controllers\Dashboard::class,
      '/^developer\/check-db-consistency\/?$/' => Controllers\CheckDbConsistency::class,
      '/^developer\/upgrade-models\/?$/' => Controllers\UpgradeModels::class,
      '/^developer\/form-designer\/?$/' => Controllers\FormDesigner::class,
    ]);
  }

}
