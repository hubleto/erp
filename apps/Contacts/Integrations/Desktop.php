<?php

namespace Hubleto\App\Community\Contacts\Integrations;

/**
 * Integration of the Contacts app with the Desktop app: items of the app menu. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers integrations of the app with the Desktop app.
   *
   * @param \Hubleto\Erp\App $app The Contacts app.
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
      ['url' => 'contacts', 'title' => $this->app->translate('Contacts'), 'icon' => 'fas fa-user'],
      ['url' => 'contacts/import', 'title' => $this->app->translate('Import contacts'), 'icon' => 'fas fa-file-import'],
    ];
  }

}
