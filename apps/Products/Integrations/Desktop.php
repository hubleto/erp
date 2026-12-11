<?php

namespace Hubleto\App\Community\Products\Integrations;

/**
 * Integration of the Products app with the Desktop app: items of the app menu. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers integrations of the app with the Desktop app.
   *
   * @param \Hubleto\Erp\App $app The Products app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;
  }

  /**
   * Returns items of the app menu. Called by the Desktop app only when the app is activated.
   *
   * @return array<int, array{url: string, title: string, icon: string}>
   */
  public function getAppMenuItems(): array
  {
    return [
      ['url' => 'products', 'title' => $this->app->translate('Products'), 'icon' => 'fas fa-cart-shopping'],
      ['url' => 'products/categories', 'title' => $this->app->translate('Categories'), 'icon' => 'fas fa-folder-tree'],
      ['url' => 'products/groups', 'title' => $this->app->translate('Groups'), 'icon' => 'fas fa-layer-group'],
      ['url' => 'products/units', 'title' => $this->app->translate('Packaging units'), 'icon' => 'fas fa-ruler'],
    ];
  }

}
