<?php

namespace Hubleto\App\Community\Logs\Integrations;

/**
 * Integration of the Logs app with the Desktop app: the second sidebar. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers integrations of the app with the Desktop app.
   *
   * @param \Hubleto\Erp\App $app The Logs app.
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
    $automatButton = '';
    if ($this->appManager()->isAppEnabled('Hubleto\App\Community\Automat')) {
      $automatButton = $this->app->secondSidebarButton('automats/logs', 'fas fa-robot', 'Automats');
    }
    $apiUsageButton = '';
    if ($this->appManager()->isAppEnabled('Hubleto\App\Community\Api')) {
      $apiUsageButton = $this->app->secondSidebarButton('api/usages', 'fas fa-arrow-right-arrow-left', 'API usage');
    }

    return '
      ' . $this->app->secondSidebarTitle() . '
      <div class="flex flex-col gap-2">
        ' . $this->app->secondSidebarButton('logs/requests', 'fas fa-globe', 'Requests') . '
        ' . $this->app->secondSidebarButton('logs/records', 'fas fa-clipboard-list', 'Records') . '
        ' . $this->app->secondSidebarButton('logs/file-log', 'fas fa-file', 'File log') . '
        ' . $automatButton . '
        ' . $apiUsageButton . '
      </div>
    ';
  }

}
