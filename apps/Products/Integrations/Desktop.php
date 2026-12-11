<?php

namespace Hubleto\App\Community\Products\Integrations;

/**
 * Integration of the Products app with the Desktop app: items of the app menu. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers items of the app menu in the app menu manager.
   * Items are shown in the menu of the app only when the app is activated.
   *
   * @param \Hubleto\Erp\App $app The Products app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Desktop\Services\AppMenuManager */
    $appMenu = $this->getService(\Hubleto\App\Community\Desktop\Services\AppMenuManager::class);
    $appMenu->addItem($this->app, 'products', $this->app->translate('Products'), 'fas fa-cart-shopping');
    $appMenu->addItem($this->app, 'products/categories', $this->app->translate('Categories'), 'fas fa-folder-tree');
    $appMenu->addItem($this->app, 'products/groups', $this->app->translate('Groups'), 'fas fa-layer-group');
    $appMenu->addItem($this->app, 'products/units', $this->app->translate('Packaging units'), 'fas fa-ruler');
  }

}
