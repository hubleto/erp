<?php

namespace Hubleto\App\Community\Api\Integrations;

/**
 * Integration of the Api app with the Desktop app: items of the app menu and the second sidebar. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers items of the app menu in the app menu manager.
   * Items are shown in the menu of the app only when the app is activated.
   *
   * @param \Hubleto\Erp\App $app The Api app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Desktop\Services\Integrations */
    $desktopIntegrations = $this->getService(\Hubleto\App\Community\Desktop\Services\Integrations::class);
    $desktopIntegrations->addAppMenuItem($this->app, 'api', $this->app->translate('API'), 'fas fa-arrow-right-arrow-left');
    $desktopIntegrations->addAppMenuItem($this->app, 'api/keys', $this->app->translate('Keys'), 'fas fa-key');
    $desktopIntegrations->addAppMenuItem($this->app, 'api/usage', $this->app->translate('Usage log'), 'fas fa-check-double');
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
        ' . $this->app->secondSidebarButton('api/oauth', 'fas fa-shield-halved', 'OAuth') . '
        ' . $this->app->secondSidebarButton('api/keys', 'fas fa-key', 'Keys') . '
        ' . $this->app->secondSidebarButton('api/usage', 'fas fa-check-double', 'Usage log') . '
      </div>
    ';
  }

}
