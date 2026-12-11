<?php

namespace Hubleto\App\Community\CalendarSync;


class Loader extends \Hubleto\Erp\App
{
  public const DEFAULT_INSTALLATION_CONFIG = [
    'sidebarOrder' => 0,
  ];

  /**
   * Inits the app: adds routes, settings, calendars, event listeners, menu items, ...
   *
   * @return void
   * 
   */
  public function init(): void
  {
    parent::init();

    $this->setConfigAsInteger('sidebarOrder', 0);

    // routes
    $this->getService(Routes::class)->init($this);

    // settings (Settings app)
    $this->getService(Integrations\Settings::class)->init($this);

    // calendars (Calendar app)
    $this->getService(Integrations\Calendar::class)->init($this);
  }

  public function installApp(int $round): void
  {
    if ($round == 1) {
      $this->getModel(Models\Source::class)->upgradeSchema();
    }
  }

}
