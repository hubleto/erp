<?php

namespace Hubleto\App\Community\Invoices\Integrations;

use Hubleto\App\Community\Invoices\Services\Counter;

/**
 * Integration of the Invoices app with the Desktop app: items of the app menu, the second sidebar, the badge number in the sidebar and alerts. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers items of the app menu in the app menu manager.
   * Items are shown in the menu of the app only when the app is activated.
   *
   * @param \Hubleto\Erp\App $app The Invoices app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Desktop\Services\Integrations */
    $desktopIntegrations = $this->getService(\Hubleto\App\Community\Desktop\Services\Integrations::class);
    $desktopIntegrations->addAppMenuItem($this->app, 'invoices', $this->app->translate('Invoices'), 'fas fa-file-invoice');
    $desktopIntegrations->addAppMenuItem($this->app, 'invoices/items', $this->app->translate('items'), 'fas fa-list');
    $desktopIntegrations->addAppMenuItem($this->app, 'invoices/payments', $this->app->translate('Payments'), 'fas fa-euro-sign');
    $desktopIntegrations->addAppMenuItem($this->app, 'invoices/payment-methods', $this->app->translate('Payment methods'), 'fas fa-wallet');
    $desktopIntegrations->addAppMenuItem($this->app, 'invoices/profiles', $this->app->translate('Profiles'), 'fas fa-address-card');
  }

  /**
   * Renders the second sidebar of the app. Called by the Desktop app when the app is activated.
   *
   * @return string
   */
  public function renderSecondSidebar(): string
  {

  /** @var Counter */
    $counter = $this->getService(Counter::class);

    $preparedItemsCount = $counter->preparedItems();
    $draftInvoicesCount = $counter->draftInvoices();

    return '
      ' . $this->app->secondSidebarTitle() . '
      <div class="app-sidebar-buttons">
        ' . $this->app->secondSidebarButton('invoices?filters%5BfDraft%5D=1', 'fas fa-pen-to-square', 'Drafts', $draftInvoicesCount) . '
        ' . $this->app->secondSidebarButton('invoices/items', 'fas fa-list', 'Items', $preparedItemsCount) . '
        ' . $this->app->secondSidebarButton('invoices/payments', 'fas fa-euro-sign', 'Payments') . '
        ' . $this->app->secondSidebarButton('invoices/payment-methods', 'fas fa-wallet', 'Payment methods') . '
        ' . $this->app->secondSidebarButton('invoices/profiles', 'fas fa-address-card', 'Invoicing profiles') . '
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
    /** @var Counter */
    $counter = $this->getService(Counter::class);

    $preparedItemsCount = $counter->preparedItems();
    // $notPaidInvoicesCount = $counter->notPaidInvoices();
    $dueAndNotPaidInvoicesCount = $counter->dueAndNotPaidInvoices();
    $unsentInvoicesCount = $counter->unsentInvoices();

    return
      $preparedItemsCount
      + $dueAndNotPaidInvoicesCount
      + $unsentInvoicesCount
    ;
  }

  /**
   * Renders alerts of the app. Called by the Desktop app when the app is activated.
   *
   * @return string
   */
  public function renderAlerts(): string
  {
    /** @var Counter */
    $counter = $this->getService(Counter::class);

    // $preparedItemsCount = $counter->preparedItems();
    $draftInvoicesCount = $counter->draftInvoices();
    $notPaidInvoicesCount = $counter->notPaidInvoices();
    $dueAndNotPaidInvoicesCount = $counter->dueAndNotPaidInvoices();
    $unsentInvoicesCount = $counter->unsentInvoices();

    return 
      ($draftInvoicesCount > 0 ? '
        <a href="' . $this->env()->projectUrl . '/invoices?filters%5BfInboundOutbound%5D=2&filters%5BfDraft%5D=1">'
          . $this->app->translate('Drafts') . ': ' . $draftInvoicesCount
        . '</a><br/>
      ' : '')
      . ($notPaidInvoicesCount > 0 ? '
        <a href="' . $this->env()->projectUrl . '/invoices?filters%5BfInboundOutbound%5D=2&filters%5BfIssued%5D=0&filters%5BfPaid%5D=2">'
          . $this->app->translate('Not paid') . ': ' . $notPaidInvoicesCount
        . '</a><br/>
      ' : '')
      . ($dueAndNotPaidInvoicesCount > 0 ? '
        <a href="' . $this->env()->projectUrl . '/invoices?filters%5BfInboundOutbound%5D=2&filters%5BfIssued%5D=0&filters%5BfDue%5D=1&filters%5BfPaid%5D=2">'
          . $this->app->translate('Due and not paid') . ': ' . $dueAndNotPaidInvoicesCount
        . '</a><br/>
      ' : '')
      . ($unsentInvoicesCount > 0 ? '
        <a href="' . $this->env()->projectUrl . '/invoices?filters%5BfInboundOutbound%5D=2&filters%5BfIssued%5D=0&filters%5BfSent%5D=2">'
          . $this->app->translate('Not sent') . ': ' . $unsentInvoicesCount
        . '</a><br/>
      ' : '')
    ;
  }

}
