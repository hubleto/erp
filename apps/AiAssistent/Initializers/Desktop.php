<?php

namespace Hubleto\App\Community\AiAssistent\Initializers;

/**
 * Items of the app menu (Desktop app) of the AiAssistent app. Registered by Loader::init().
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers items of the app menu in the app menu manager.
   * Items are shown in the menu of the app only when the app is activated.
   *
   * @param \Hubleto\Erp\App $app The AiAssistent app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $appMenu = $this->getService(\Hubleto\App\Community\Desktop\Services\AppMenuManager::class);
    $appMenu->addItem($this->app, 'ai-assistant', $this->app->translate('AIAssistant'), 'fas fa-robot');
  }

}
