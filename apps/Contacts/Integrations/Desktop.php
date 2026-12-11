<?php

namespace Hubleto\App\Community\Contacts\Integrations;

/**
 * Integration of the Contacts app with the Desktop app: items of the app menu. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers items of the app menu in the app menu manager.
   * Items are shown in the menu of the app only when the app is activated.
   *
   * @param \Hubleto\Erp\App $app The Contacts app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Desktop\Services\Integrations */
    $desktopIntegrations = $this->getService(\Hubleto\App\Community\Desktop\Services\Integrations::class);
    $desktopIntegrations->addAppMenuItem($this->app, 'contacts', $this->app->translate('Contacts'), 'fas fa-user');
    $desktopIntegrations->addAppMenuItem($this->app, 'contacts/import', $this->app->translate('Import contacts'), 'fas fa-file-import');
  }

}
