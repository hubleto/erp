<?php

namespace Hubleto\App\Community\Automat;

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
    $this->getService(\Hubleto\App\Community\Automat\Services\Integrations::class)->addTriggerListener(Automats\Triggers\OnModelAfterUpdate::TRIGGER, Automats\Triggers\OnModelAfterUpdate::class);
  }

  /**
   * [Description for installApp]
   *
   * @param int $round
   *
   * @return void
   *
   */
  public function installApp(int $round): void
  {
    if ($round == 1) {
      $mAutomat = $this->getModel(Models\Automat::class);
      $mAutomat->upgradeSchema();
      $this->getModel(Models\Log::class)->upgradeSchema();
    }
  }

}
