<?php

namespace Hubleto\App\Community\Cashdesk\Integrations;

/**
 * Integration of the Cashdesk app with the Desktop app: items of the app menu and the second sidebar. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers integrations of the app with the Desktop app.
   *
   * @param \Hubleto\Erp\App $app The Cashdesk app.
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
      ['url' => 'cashdesk', 'title' => $this->app->translate('Cashdesk'), 'icon' => 'fas fa-cash-register'],
      ['url' => 'cashdesk/cash-registers', 'title' => $this->app->translate('Cash registers'), 'icon' => 'fas fa-cash-register'],
      ['url' => 'cashdesk/receipts', 'title' => $this->app->translate('Receipts'), 'icon' => 'fas fa-receipt'],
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
      <div class="flex flex-col gap-2">
        <a class="btn btn-transparent" href="' . $this->env()->projectUrl . '/cashdesk/cash-registers">
          <span class="icon"><i class="fas fa-cash-register"></i></span>
          <span class="text">' . $this->app->translate('Cash registers') . '</span>
        </a>
        <a class="btn btn-transparent" href="' . $this->env()->projectUrl . '/cashdesk/receipts">
          <span class="icon"><i class="fas fa-receipt"></i></span>
          <span class="text">' . $this->app->translate('Receipts') . '</span>
        </a>
      </div>
    ';
  }

}
