<?php

namespace Hubleto\App\Community\Api;

class Loader extends \Hubleto\Erp\App
{

  /**
   * Inits the app: adds routes, settings, calendars, event listeners, menu items, ...
   *
   * @return void
   * 
   */
  public function init(): void
  {
    parent::init();

    // routes
    $this->getService(Routes::class)->init($this);

    // settings (Settings app)
    $this->getService(Integrations\Settings::class)->init($this);

    // app menu and second sidebar (Desktop app)
    $this->getService(Integrations\Desktop::class)->init($this);
  }

  // upgradeSchema
  public function installApp(int $round): void
  {
    if ($round == 1) {
      $this->getModel(Models\Key::class)->upgradeSchema();
      $this->getModel(Models\Permission::class)->upgradeSchema();
      $this->getModel(Models\Usage::class)->upgradeSchema();
    }
  }
}
