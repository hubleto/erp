<?php

namespace Hubleto\App\Community\OAuth;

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

    // routes
    $this->getService(Initializers\Routes::class)->init($this);

    // settings (Settings app)
    $this->getService(Initializers\Settings::class)->init($this);
  }

  public function installApp(int $round): void
  {
    if ($round == 1) {
      $this->getModel(Models\AccessToken::class)->upgradeSchema();
      $this->getModel(Models\AuthCode::class)->upgradeSchema();
      $this->getModel(Models\Client::class)->upgradeSchema();
      $this->getModel(Models\RefreshToken::class)->upgradeSchema();
      $this->getModel(Models\Scope::class)->upgradeSchema();
    }
    if ($round == 2) {
      $mClient = $this->getModel(Models\Client::class);
      $mClient->record->recordCreate([
        'client_id' => 'test_client_id',
        'client_secret' => 'test_client_secret',
        'name' => 'test client',
        'redirect_uri' => 'test_redirect_uri',
      ]);
    }
  }

}
