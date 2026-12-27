<?php

namespace Hubleto\App\Community\Tasks\Integrations;

use Hubleto\App\Community\Dashboards\Services\Integrations;
use Hubleto\App\Community\Tasks\Controllers\Boards\MyRecentTasks;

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

    /** @var Integrations */
    $boards = $this->getService(Integrations::class);
    $boards->addBoard(
      $this->app,
      $this->app->translate('My recent tasks'),
      'tasks/boards/my-recent-tasks',
      MyRecentTasks::class
    );
  }

}
