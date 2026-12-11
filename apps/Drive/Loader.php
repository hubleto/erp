<?php

namespace Hubleto\App\Community\Drive;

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

  }

  public function installApp(int $round): void
  {
    if ($round == 1) {
      $this->getModel(Models\Folder::class)->upgradeSchema();
      $this->getModel(Models\File::class)->upgradeSchema();
    }
  }

  public function generateDemoData(): void
  {
  }

}
