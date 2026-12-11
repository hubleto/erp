<?php

namespace Hubleto\App\Community\Tasks\Integrations;

/**
 * Boards of the Tasks app for dashboards (Dashboards app). Initialized by the Dashboards app when it needs it.
 */
class Dashboards extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers boards of the app in the dashboards manager.
   *
   * @param \Hubleto\Erp\App $app The Tasks app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Dashboards\Services\Integrations */
    $boards = $this->getService(\Hubleto\App\Community\Dashboards\Services\Integrations::class);
    $boards->addBoard( $this->app, $this->app->translate('My recent tasks'), 'tasks/boards/my-recent-tasks');
  }

}
