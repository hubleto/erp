<?php

namespace Hubleto\App\Community\Calendar\Integrations;

/**
 * Boards of the Calendar app for dashboards (Dashboards app). Initialized by the Dashboards app when it needs it.
 */
class Dashboards extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers boards of the app in the dashboards manager.
   *
   * @param \Hubleto\Erp\App $app The Calendar app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $boards = $this->getService(\Hubleto\App\Community\Dashboards\Services\Integrations::class);
    $boards->addBoard(
      $this->app,
      $this->app->translate('Reminders'),
      'calendar/boards/reminders'
    );
  }

}
