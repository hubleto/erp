<?php

namespace Hubleto\App\Community\Deals\Integrations;

/**
 * Boards of the Deals app for dashboards (Dashboards app). Initialized by the Dashboards app when it needs it.
 */
class Dashboards extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers boards of the app in the dashboards manager.
   *
   * @param \Hubleto\Erp\App $app The Deals app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Dashboards\Services\Integrations */
    $dashboardsIntegrations = $this->getService(\Hubleto\App\Community\Dashboards\Services\Integrations::class);
    $dashboardsIntegrations->addBoard($this->app, $this->app->translate('Deal warnings'), 'deals/boards/deal-warnings');
    $dashboardsIntegrations->addBoard($this->app, $this->app->translate('Most valuable deals'), 'deals/boards/most-valuable-deals');
    $dashboardsIntegrations->addBoard($this->app, $this->app->translate('Deal value by result'), 'deals/boards/deal-value-by-result');
  }

}
