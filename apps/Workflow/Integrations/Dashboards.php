<?php

namespace Hubleto\App\Community\Workflow\Integrations;

use Hubleto\App\Community\Dashboards\Services\Integrations;
use Hubleto\App\Community\Workflow\Controllers\Boards\ItemsWithNotUpdatedStep;

/**
 * Boards of the Workflow app for dashboards (Dashboards app). Initialized by the Dashboards app when it needs it.
 */
class Dashboards extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers boards of the app in the dashboards manager.
   *
   * @param \Hubleto\Erp\App $app The Workflow app.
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
      $this->app->translate('Items with not updated step'),
      'workflow/boards/items-with-not-updated-step',
      ItemsWithNotUpdatedStep::class
    );
  }

}
