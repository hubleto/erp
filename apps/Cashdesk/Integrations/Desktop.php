<?php

namespace Hubleto\App\Community\Cashdesk\Integrations;

/**
 * Integration of the Cashdesk app with the Desktop app: items of the app menu and the second sidebar. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers items of the app menu in the app menu manager.
   * Items are shown in the menu of the app only when the app is activated.
   *
   * @param \Hubleto\Erp\App $app The Cashdesk app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Desktop\Services\Integrations */
    $desktopIntegrations = $this->getService(\Hubleto\App\Community\Desktop\Services\Integrations::class);
    $desktopIntegrations->addAppMenuItem($this->app, 'cashdesk', $this->app->translate('Cashdesk'), 'fas fa-cash-register');
    $desktopIntegrations->addAppMenuItem($this->app, 'cashdesk/cash-registers', $this->app->translate('Cash registers'), 'fas fa-cash-register');
    $desktopIntegrations->addAppMenuItem($this->app, 'cashdesk/receipts', $this->app->translate('Receipts'), 'fas fa-receipt');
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
