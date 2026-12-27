<?php

namespace Hubleto\App\Community\Notifications\Integrations;

use Hubleto\App\Community\Dashboards\Services\Integrations;
use Hubleto\App\Community\Notifications\Controllers\Boards\DailyDigest;

/**
 * Boards of the Notifications app for dashboards (Dashboards app). Initialized by the Dashboards app when it needs it.
 */
class Dashboards extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers boards of the app in the dashboards manager.
   *
   * @param \Hubleto\Erp\App $app The Notifications app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var Integrations $dashboardsIntegrations */
    $dashboardsIntegrations = $this->getService(Integrations::class);
    $dashboardsIntegrations->addBoard(
      $this->app,
      $this->app->translate('Daily digest'),
      'notifications/boards/daily-digest',
      DailyDigest::class
    );
  }

}
