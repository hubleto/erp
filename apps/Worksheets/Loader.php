<?php

namespace Hubleto\App\Community\Worksheets;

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

    // boards of dashboards (Dashboards app)
    $this->getService(Integrations\Dashboards::class)->init($this);

    // app menu and second sidebar (Desktop app)
    $this->getService(Integrations\Desktop::class)->init($this);

    // triggers, actions and examples of automats (Automat app)
    $this->getService(Integrations\Automat::class)->init($this);
  }

  public function installApp(int $round): void
  {
    if ($round == 1) {
      $this->getModel(Models\ActivityType::class)->upgradeSchema();
      $this->getModel(Models\Activity::class)->upgradeSchema();
    }
  }
}
