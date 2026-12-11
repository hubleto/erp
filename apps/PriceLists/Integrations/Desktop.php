<?php

namespace Hubleto\App\Community\PriceLists\Integrations;

use Hubleto\App\Community\PriceLists\Services\Counter;

/**
 * Integration of the PriceLists app with the Desktop app: items of the app menu, the second sidebar, the badge number in the sidebar and alerts. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers items of the app menu in the app menu manager.
   * Items are shown in the menu of the app only when the app is activated.
   *
   * @param \Hubleto\Erp\App $app The PriceLists app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Desktop\Services\Integrations */
    $desktopIntegrations = $this->getService(\Hubleto\App\Community\Desktop\Services\Integrations::class);
    $desktopIntegrations->addAppMenuItem($this->app, 'price-lists', $this->app->translate('Price lists'), 'fas fa-tags');
    $desktopIntegrations->addAppMenuItem($this->app, 'price-lists/items', $this->app->translate('Prices'), 'fas fa-list');
    $desktopIntegrations->addAppMenuItem($this->app, 'price-lists/vat-rates', $this->app->translate('VAT rates'), 'fas fa-receipt');
    $desktopIntegrations->addAppMenuItem($this->app, 'price-lists/simulator', $this->app->translate('Price simulator'), 'fas fa-flask');
  }

  /**
   * Renders the second sidebar of the app. Called by the Desktop app when the app is activated.
   *
   * @return string
   */
  public function renderSecondSidebar(): string
  {
    /** @var Counter $counter */
    $counter = $this->getService(Counter::class);
    $draftCount = $counter->draftPriceLists();

    return '
      ' . $this->app->secondSidebarTitle() . '
      <div class="app-sidebar-buttons">
        ' . $this->app->secondSidebarButton('price-lists', 'fas fa-tags', 'Price lists', $draftCount) . '
        ' . $this->app->secondSidebarButton('price-lists/items', 'fas fa-list', 'Prices') . '
        ' . $this->app->secondSidebarButton('price-lists/assignments', 'fas fa-link', 'Assignments') . '
        ' . $this->app->secondSidebarButton('price-lists/rules', 'fas fa-percent', 'Rules') . '
        ' . $this->app->secondSidebarButton('price-lists/currency-rates', 'fas fa-coins', 'Currency rates') . '
        ' . $this->app->secondSidebarButton('price-lists/vat-rates', 'fas fa-receipt', 'VAT rates') . '
        ' . $this->app->secondSidebarButton('price-lists/simulator', 'fas fa-flask', 'Simulator') . '
        ' . $this->app->secondSidebarButton('price-lists/matrix', 'fas fa-table-cells', 'Matrix') . '
        ' . $this->app->secondSidebarButton('price-lists/histories', 'fas fa-clock-rotate-left', 'History') . '
        ' . $this->app->secondSidebarButton('price-lists/resolutions', 'fas fa-magnifying-glass-dollar', 'Resolutions') . '
        ' . $this->app->secondSidebarButton('calendar?show=price-lists', 'fas fa-calendar-days', 'Calendar') . '
        ' . $this->app->secondSidebarButton('settings/price-lists', 'fas fa-cog', 'Settings') . '
      </div>
    ';
  }

  /**
   * Returns the number shown in the badge of the app in the sidebar. Called by the Desktop app.
   *
   * @return int
   */
  public function getSidebarBadgeNumber(): int
  {
    /** @var Counter $counter */
    $counter = $this->getService(Counter::class);
    return $counter->draftPriceLists() + count($counter->expiringPriceLists());
  }

  /**
   * Renders alerts of the app. Called by the Desktop app when the app is activated.
   *
   * @return string
   */
  public function renderAlerts(): string
  {
    /** @var Counter $counter */
    $counter = $this->getService(Counter::class);

    $expiring = count($counter->expiringPriceLists());
    $drafts = $counter->draftPriceLists();

    return
      ($expiring > 0 ? '
        <a href="' . $this->env()->projectUrl . '/price-lists?filters%5BfStatus%5D%5B0%5D=2&filters%5BfValidNow%5D%5B0%5D=1">'
          . $expiring . ' ' . $this->app->translate('price lists are about to expire')
        . '</a><br/>
      ' : '')
      . ($drafts > 0 ? '
        <a href="' . $this->env()->projectUrl . '/price-lists?filters%5BfStatus%5D%5B0%5D=1">'
          . $drafts . ' ' . $this->app->translate('price lists are waiting for activation')
        . '</a><br/>
      ' : '')
    ;
  }

}
