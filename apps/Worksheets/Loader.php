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

    // listener of the trigger of automats (Automat app)
    $this->getService(\Hubleto\App\Community\Automat\Services\Integrations::class)->addTriggerListener(Automats\Triggers\OnWorksheetAdded::TRIGGER, Automats\Triggers\OnWorksheetAdded::class);
  }

  public function installApp(int $round): void
  {
    if ($round == 1) {
      $this->getModel(Models\ActivityType::class)->upgradeSchema();
      $this->getModel(Models\Activity::class)->upgradeSchema();
    }
  }
}
