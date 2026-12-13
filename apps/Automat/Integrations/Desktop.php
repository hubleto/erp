<?php

namespace Hubleto\App\Community\Automat\Integrations;

/**
 * Integration of the Automat app with the Desktop app: the second sidebar. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers integrations of the app with the Desktop app.
   *
   * @param \Hubleto\Erp\App $app The Automat app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;
  }

  /**
   * Renders the second sidebar of the app. Called by the Desktop app when the app is activated.
   *
   * @return string
   */
  public function renderSecondSidebar(): string
  {
    return '
      ' . $this->app->secondSidebarTitle() . '
      <div class="flex flex-col gap-2">
        ' . $this->app->secondSidebarButton('automats', 'fas fa-robot', 'Automats') . '
        ' . $this->app->secondSidebarButton('automats/logs', 'fas fa-file-lines', 'Log') . '
      </div>
    ';
  }

}
