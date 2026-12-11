<?php

namespace Hubleto\App\Community\Documents\Integrations;

/**
 * Settings of the Documents app, shown in the Settings app. Initialized by the Settings app when it needs it.
 */
class Settings extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers settings of the app in the Settings app.
   *
   * @param \Hubleto\Erp\App $app The Documents app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Settings\Loader $settingsApp */
    $settingsApp = $this->appManager()->getApp(\Hubleto\App\Community\Settings\Loader::class);
    $settingsApp->addSetting($this->app, [
      'title' => $this->app->translate('Document review results'),
      'icon' => 'fas fa-spell-check',
      'url' => 'documents/review-results',
    ]);
  }

}
