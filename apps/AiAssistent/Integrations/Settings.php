<?php

namespace Hubleto\App\Community\AiAssistent\Integrations;

/**
 * Settings of the AiAssistent app, shown in the Settings app. Initialized by the Settings app when it needs it.
 */
class Settings extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers settings of the app in the Settings app.
   *
   * @param \Hubleto\Erp\App $app The AiAssistent app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    // Add placeholder for custom settings.
    // This will be displayed in the Settings app, under the "All settings" card.
    $settingsIntegrations = $this->getService(\Hubleto\App\Community\Settings\Services\Integrations::class);
    $settingsIntegrations->addSetting($this->app, [
      'title' => $this->app->translate('AI Assistant'),
      'icon' => 'fas fa-robot',
      'url' => 'settings/ai-assistant',
    ]);
  }

}
