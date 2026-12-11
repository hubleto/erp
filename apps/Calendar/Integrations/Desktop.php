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
   * Registers items of the app menu in the app menu manager.
   * Items are shown in the menu of the app only when the app is activated.
   *
   * @param \Hubleto\Erp\App $app The Calendar app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Desktop\Services\Integrations */
    $desktopIntegrations = $this->getService(\Hubleto\App\Community\Desktop\Services\Integrations::class);
    $desktopIntegrations->addAppMenuItem($this->app, 'calendar', $this->app->translate('Calendar'), 'fas fa-calendar');
    $desktopIntegrations->addAppMenuItem($this->app, 'calendar/share', $this->app->translate('Share'), 'fas fa-share');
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
