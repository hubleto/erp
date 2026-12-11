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
    $this->getService(Initializers\Routes::class)->init($this);

    // settings (Settings app)
    $this->getService(Initializers\Settings::class)->init($this);

    // triggers, actions and examples of automats (Automat app)
    $this->getService(Initializers\Automats::class)->init($this);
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
    }
  }

}
