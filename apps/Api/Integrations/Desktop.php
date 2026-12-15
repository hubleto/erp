<?php

namespace Hubleto\App\Community\Api\Integrations;

/**
 * Integration of the Api app with the Desktop app: items of the app menu and the second sidebar. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers integrations of the app with the Desktop app.
   *
   * @param \Hubleto\Erp\App $app The Api app.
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
      ['url' => 'api', 'title' => $this->app->translate('API'), 'icon' => 'fas fa-arrow-right-arrow-left'],
      ['url' => 'api/keys', 'title' => $this->app->translate('Keys'), 'icon' => 'fas fa-key'],
      ['url' => 'api/usages', 'title' => $this->app->translate('Usage log'), 'icon' => 'fas fa-check-double'],
    ];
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
        ' . $this->app->secondSidebarButton('api/keys', 'fas fa-key', 'Keys') . '
        ' . $this->app->secondSidebarButton('api/usages','fas fa-check-double', 'Usage log') . '
        ' . $this->app->secondSidebarButton('api/settings', 'fas fa-shield-halved', 'Settings') . '
        ' . $this->app->secondSidebarButton('api/how-to-use', 'fas fa-book', 'How to use API') . '
      </div>
    ';
  }

}
