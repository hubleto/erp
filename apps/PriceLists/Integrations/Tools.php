<?php

namespace Hubleto\App\Community\PriceLists\Integrations;

/**
 * Tools of the PriceLists app, shown in the Tools app. Initialized by the Tools app when it needs it.
 */
class Tools extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers tools of the app in the tools manager.
   *
   * @param \Hubleto\Erp\App $app The PriceLists app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Tools\Services\Integrations */
    $toolsIntegrations = $this->getService(\Hubleto\App\Community\Tools\Services\Integrations::class);
    $toolsIntegrations->addTool($this->app, [
      'title' => $this->app->translate('Price matrix'),
      'icon' => 'fas fa-table-cells',
      'url' => 'price-lists/matrix',
    ]);
    $toolsIntegrations->addTool($this->app, [
      'title' => $this->app->translate('Price simulator'),
      'icon' => 'fas fa-flask',
      'url' => 'price-lists/simulator',
    ]);
  }

}
