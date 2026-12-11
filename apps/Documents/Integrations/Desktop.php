<?php

namespace Hubleto\App\Community\Documents\Integrations;

/**
 * Integration of the Documents app with the Desktop app: items of the app menu and the second sidebar. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers integrations of the app with the Desktop app.
   *
   * @param \Hubleto\Erp\App $app The Documents app.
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
      ['url' => 'documents', 'title' => $this->app->translate('Documents'), 'icon' => 'fas fa-file'],
      ['url' => 'documents/versions', 'title' => $this->app->translate('Versions'), 'icon' => 'fas fa-arrow-down-1-9'],
      ['url' => 'documents/reviews', 'title' => $this->app->translate('Reviews'), 'icon' => 'fas fa-spell-check'],
      ['url' => 'documents/templates', 'title' => $this->app->translate('Templates'), 'icon' => 'fas fa-file'],
      ['url' => 'documents/files/browse', 'title' => $this->app->translate('File manager'), 'icon' => 'fas fa-table'],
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
