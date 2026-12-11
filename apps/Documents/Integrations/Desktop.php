<?php

namespace Hubleto\App\Community\Documents\Integrations;

/**
 * Integration of the Documents app with the Desktop app: items of the app menu and the second sidebar. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers items of the app menu in the app menu manager.
   * Items are shown in the menu of the app only when the app is activated.
   *
   * @param \Hubleto\Erp\App $app The Documents app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Desktop\Services\Integrations */
    $desktopIntegrations = $this->getService(\Hubleto\App\Community\Desktop\Services\Integrations::class);
    $desktopIntegrations->addAppMenuItem($this->app, 'documents', $this->app->translate('Documents'), 'fas fa-file');
    $desktopIntegrations->addAppMenuItem($this->app, 'documents/versions', $this->app->translate('Versions'), 'fas fa-arrow-down-1-9');
    $desktopIntegrations->addAppMenuItem($this->app, 'documents/reviews', $this->app->translate('Reviews'), 'fas fa-spell-check');
    $desktopIntegrations->addAppMenuItem($this->app, 'documents/templates', $this->app->translate('Templates'), 'fas fa-file');
    $desktopIntegrations->addAppMenuItem($this->app, 'documents/files/browse', $this->app->translate('File manager'), 'fas fa-table');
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
      <div class="app-sidebar-buttons">
        ' . $this->app->secondSidebarButton('documents', 'fas fa-file', 'Documents') . '
        ' . $this->app->secondSidebarButton('documents/versions', 'fas fa-arrow-down-1-9', 'Versions') . '
        ' . $this->app->secondSidebarButton('documents/reviews', 'fas fa-spell-check', 'Reviews') . '
        ' . $this->app->secondSidebarButton('documents/review-results', 'fas fa-cog', 'Review results') . '
        ' . $this->app->secondSidebarButton('documents/templates', 'fas fa-file', 'Templates') . '
        <br/>
        ' . $this->app->secondSidebarButton('documents/files', 'fas fa-list', 'File manager') . '
      </div>
    ';
  }

}
