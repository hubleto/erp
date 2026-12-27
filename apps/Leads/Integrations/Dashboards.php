<?php

namespace Hubleto\App\Community\Leads\Integrations;

use Hubleto\App\Community\Dashboards\Services\Integrations;
use Hubleto\App\Community\Leads\Controllers\Boards\LeadValueByScore;
use Hubleto\App\Community\Leads\Controllers\Boards\LeadWarnings;

/**
 * Boards of the Leads app for dashboards (Dashboards app). Initialized by the Dashboards app when it needs it.
 */
class Dashboards extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers boards of the app in the dashboards manager.
   *
   * @param \Hubleto\Erp\App $app The Leads app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var Integrations */
    $dashboardsIntegrations = $this->getService(Integrations::class);
    $dashboardsIntegrations->addBoard(
      $this->app,
      $this->app->translate('Lead value by score'),
      'leads/boards/lead-value-by-score',
      LeadValueByScore::class
    );
    $dashboardsIntegrations->addBoard(
      $this->app,
      $this->app->translate('Lead warnings'),
      'leads/boards/lead-warnings',
      LeadWarnings::class
    );
  }

}
