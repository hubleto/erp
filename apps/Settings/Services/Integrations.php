<?php

namespace Hubleto\App\Community\Settings\Services;

use Hubleto\Framework\Interfaces\AppInterface;

/**
 * Settings of apps, shown in the Settings app ("All settings").
 *
 * Apps register their settings in the class Integrations\Settings of the app (AppName/Integrations/Settings.php),
 * whose init() is called only when the Settings app needs it (AppManager::initIntegrations()), e.g.:
 *
 *   $settingsIntegrations = $this->getService(\Hubleto\App\Community\Settings\Services\Integrations::class);
 *   $settingsIntegrations->addSetting($this->app, [ 'title' => $this->app->translate('Deal Tags'), 'icon' => 'fas fa-tags', 'url' => 'deals/tags' ]);
 *
 * Settings\Loader::addSetting() and Settings\Loader::getSettings() delegate to this service.
 */
class Integrations extends \Hubleto\Erp\Core implements \Hubleto\Framework\Interfaces\AppIntegrationInterface
{

  /** @var array<int, array{0: AppInterface, 1: array}> Settings registered by addSetting(). */
  protected array $settings = [];

  /**
   * Initializes the service.
   *
   * @return void
   */
  public function init(): void
  {
  }

  /**
   * Loads integrations of all enabled apps with the Settings app (their Integrations\Settings classes).
   * Called by getters before they read registered items.
   *
   * @return void
   */
  public function lazyLoadIntegrations(): void
  {
    $this->appManager()->initIntegrations('Settings');
  }

  /**
   * Registers a setting of the app.
   *
   * @param AppInterface $app App providing the setting.
   * @param array $setting [ 'title' => ..., 'icon' => ..., 'url' => ... ]
   *
   * @return void
   */
  public function addSetting(AppInterface $app, array $setting): void
  {
    $this->settings[] = [$app, $setting];
  }

  /**
   * Returns registered settings sorted by their title.
   *
   * @return array
   */
  public function getSettings(): array
  {
    $this->lazyLoadIntegrations();

    $settings = [];
    foreach ($this->settings as $setting) {
      $settings[] = $setting[1];
    }

    $titles = array_column($settings, 'title');
    array_multisort($titles, SORT_ASC, $settings);
    return $settings;
  }

}
