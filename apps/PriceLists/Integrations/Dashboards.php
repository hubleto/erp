<?php

namespace Hubleto\App\Community\PriceLists\Integrations;

/**
 * Boards of the PriceLists app for dashboards (Dashboards app). Initialized by the Dashboards app when it needs it.
 */
class Dashboards extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers boards of the app in the dashboards manager.
   *
   * @param \Hubleto\Erp\App $app The PriceLists app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Dashboards\Services\Integrations $dashboardsIntegrations */
    $dashboardsIntegrations = $this->getService(\Hubleto\App\Community\Dashboards\Services\Integrations::class);
    $dashboardsIntegrations->addBoard($this->app, $this->app->translate('Expiring price lists'), 'price-lists/board/expiring');
    $dashboardsIntegrations->addBoard($this->app, $this->app->translate('Margin warnings'), 'price-lists/board/margin-warnings');
  }

}
