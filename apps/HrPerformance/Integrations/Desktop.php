<?php

namespace Hubleto\App\Community\HrPerformance\Integrations;

/**
 * Items of the app menu (Desktop app) of the HrPerformance app. Registered by Loader::init().
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers items of the app menu in the app menu manager.
   * Items are shown in the menu of the app only when the app is activated.
   *
   * @param \Hubleto\Erp\App $app The HrPerformance app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $menu = $this->getService(\Hubleto\App\Community\Desktop\Services\AppMenuManager::class);
    if ($menu) {
      $menu->addItem($this->app, 'hr-performance', $this->app->translate('Performance & development'), 'fas fa-chart-line');
    }
  }

}
