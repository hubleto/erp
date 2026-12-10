<?php

namespace Hubleto\App\Community\Automat;

class Loader extends \Hubleto\Erp\App
{

  /**
   * Inits the app: adds routes, settings, calendars, event listeners, menu items, ...
   *
   * @return void
   *
   */
  public function init(): void
  {
    parent::init();

    $this->router()->crud('automats', Controllers\Automats::class);

    $this->router()->get([
      '/^automats\/api\/get-model-fields\/?$/' => Controllers\Api\GetModelFields::class,
      '/^automats\/api\/get-examples\/?$/' => Controllers\Api\GetExamples::class,
      '/^automats\/api\/get-actions\/?$/' => Controllers\Api\GetActions::class,
      '/^automats\/api\/get-lookup-options\/?$/' => Controllers\Api\GetLookupOptions::class,
    ]);

    $settingsApp = $this->appManager()->getApp(\Hubleto\App\Community\Settings\Loader::class);
    $settingsApp->addSetting($this, [
      'title' => $this->translate('Automats'),
      'icon' => 'fas fa-robot',
      'url' => 'automats'
    ]);

    $automatListener = $this->getService(EventListeners\WorkflowAutomat::class);
    $this->eventManager()->addEventListener(Models\Automat::TRIGGER_ON_MODEL_AFTER_UPDATE, $automatListener);
    $this->eventManager()->addEventListener(Models\Automat::TRIGGER_ON_AFTER_USER_SIGN_IN, $automatListener);
  }

  /**
   * [Description for installApp]
   *
   * @param int $round
   *
   * @return void
   *
   */
  public function installApp(int $round): void
  {
    if ($round == 1) {
      $mAutomat = $this->getModel(Models\Automat::class);
      $mAutomat->upgradeSchema();
    }
  }

}
