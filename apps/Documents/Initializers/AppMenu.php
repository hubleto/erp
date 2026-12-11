<?php

namespace Hubleto\App\Community\Documents\Initializers;

/**
 * Items of the app menu (Desktop app) of the Documents app. Registered by Loader::init().
 */
class AppMenu extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers items of the app menu in the app menu manager.
   * Items are shown in the menu of the app only when the app is activated.
   *
   * @param \Hubleto\Erp\App $app The Documents app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Desktop\Services\AppMenuManager */
    $appMenu = $this->getService(\Hubleto\App\Community\Desktop\Services\AppMenuManager::class);
    $appMenu->addItem($this->app, 'documents', $this->app->translate('Documents'), 'fas fa-file');
    $appMenu->addItem($this->app, 'documents/versions', $this->app->translate('Versions'), 'fas fa-arrow-down-1-9');
    $appMenu->addItem($this->app, 'documents/reviews', $this->app->translate('Reviews'), 'fas fa-spell-check');
    $appMenu->addItem($this->app, 'documents/templates', $this->app->translate('Templates'), 'fas fa-file');
    $appMenu->addItem($this->app, 'documents/files/browse', $this->app->translate('File manager'), 'fas fa-table');
  }

}
