<?php

namespace Hubleto\App\Community\Usage;

use Hubleto\Framework\EventListener;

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

    // routes
    $this->getService(Initializers\Routes::class)->init($this);

    $this->eventManager()->addEventListener(
      'onControllerBeforeInit',
      $this->getService(EventListeners\LogUsage::class)
    );

    // tools (Tools app)
    $this->getService(Initializers\Tools::class)->init($this);
  }

  public function installApp(int $round): void
  {
    if ($round == 1) {
      $this->getModel(Models\Log::class)->upgradeSchema();
    }
  }

}
