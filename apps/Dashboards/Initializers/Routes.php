<?php

namespace Hubleto\App\Community\Dashboards\Initializers;

use Hubleto\App\Community\Dashboards\Controllers;

/**
 * Routes of the Dashboards app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The Dashboards app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->get([
      '/^dashboards\/api\/sort-panels\/?$/' => Controllers\Api\SortPanels::class,
      '/^dashboards\/api\/set-panel-width\/?$/' => Controllers\Api\SetPanelWidth::class,
      '/^dashboards\/api\/describe-board\/?$/' => Controllers\Api\DescribeBoard::class,

      '/^dashboards\/~(\/(?<dashboardSlug>[^\/]+))?\/?$/' => Controllers\Dashboard::class,
      '/^dashboards(\/(?<recordId>\d+))?\/?$/' => Controllers\Dashboards::class,
      '/^dashboards\/add\/?$/' => ['controller' => Controllers\Dashboards::class, 'vars' => ['recordId' => -1]],
    ]);
  }

}
