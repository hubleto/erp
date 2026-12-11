<?php

namespace Hubleto\App\Community\Settings\Integrations;

/**
 * Tools of the Settings app, shown in the Tools app. Initialized by the Tools app when it needs it.
 */
class Tools extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers tools of the app in the tools manager.
   *
   * @param \Hubleto\Erp\App $app The Settings app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Tools\Services\Integrations */
    $toolsIntegrations = $this->getService(\Hubleto\App\Community\Tools\Services\Integrations::class);
    $toolsIntegrations->addTool($this->app, [
      'title' => $this->app->translate('Log viewer'),
      'icon' => 'fas fa-screwdriver-wrench',
      'url' => 'settings/log-viewer',
    ]);
  }

}
