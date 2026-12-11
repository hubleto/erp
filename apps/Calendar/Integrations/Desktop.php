<?php

namespace Hubleto\App\Community\Calendar\Integrations;

use Hubleto\App\Community\Calendar\Services\Counter;

/**
 * Integration of the Calendar app with the Desktop app: items of the app menu and the badge number in the sidebar. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers integrations of the app with the Desktop app.
   *
   * @param \Hubleto\Erp\App $app The Calendar app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;
  }

  /**
   * Returns items of the app menu. Called by the Desktop app only when the app is activated.
   *
   * @return array<int, array{url: string, title: string, icon: string}>
   */
  public function getAppMenuItems(): array
  {
    return [
      ['url' => 'calendar', 'title' => $this->app->translate('Calendar'), 'icon' => 'fas fa-calendar'],
      ['url' => 'calendar/share', 'title' => $this->app->translate('Share'), 'icon' => 'fas fa-share'],
    ];
  }

  /**
   * Returns the number shown in the badge of the app in the sidebar. Called by the Desktop app.
   *
   * @return int
   */
  public function getSidebarBadgeNumber(): int
  {
    /** @var Counter */
    $counter = $this->getService(Counter::class);

    return
      $counter->missedIncompleteActivities(null)
    ;
  }

}
