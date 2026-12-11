<?php

namespace Hubleto\App\Community\Desktop\Services;

use Hubleto\Framework\Interfaces\AppInterface;

/**
 * Integrations of apps with the Desktop app: items of the app menu, the second sidebar,
 * the badge number in the sidebar and alerts.
 *
 * Apps provide them in the class Integrations\Desktop of the app (AppName/Integrations/Desktop.php).
 * Its init() registers items of the app menu with addAppMenuItem(). Its methods renderSecondSidebar(),
 * getSidebarBadgeNumber() and renderAlerts() (all optional) are called by the Desktop app.
 */
class Integrations extends \Hubleto\Erp\Core implements \Hubleto\Framework\Interfaces\AppIntegrationInterface
{

  /** @var array<int, array<string, bool|string>> Items of the menu of the activated app. */
  public array $appMenuItems = [];

  /**
   * Initializes the service.
   *
   * @return void
   */
  public function init(): void
  {
  }

  /**
   * Loads integrations of all enabled apps with the Desktop app (their Integrations\Desktop classes).
   *
   * @return void
   */
  public function lazyLoadIntegrations(): void
  {
    $this->appManager()->initIntegrations('Desktop');
  }

  /**
   * Adds an item to the menu of the app. Items are kept only for the activated app.
   *
   * @param AppInterface $app App providing the item.
   * @param string $url
   * @param string $title
   * @param string $icon
   *
   * @return void
   */
  public function addAppMenuItem(AppInterface $app, string $url, string $title, string $icon): void
  {
    if ($app->isActivated) {
      $this->appMenuItems[] = [
        'url' => $url,
        'title' => $title,
        'icon' => $icon,
      ];
    }
  }

  /**
   * Returns items of the menu of the activated app.
   *
   * @return array
   */
  public function getAppMenuItems(): array
  {
    // only the menu of the activated app is shown, so only its integration is needed
    $activatedApp = $this->appManager()->getActivatedApp();
    if ($activatedApp) $this->appManager()->getIntegration($activatedApp, 'Desktop');

    return $this->appMenuItems;
  }

  /**
   * Returns the app's integration with the Desktop app (AppName\Integrations\Desktop)
   * if it implements given method.
   *
   * @param AppInterface $app
   * @param string $method
   *
   * @return mixed Instance of the integration or null.
   */
  public function getDesktopIntegration(AppInterface $app, string $method): mixed
  {
    $integration = $this->appManager()->getIntegration($app, 'Desktop');
    if ($integration && method_exists($integration, $method)) {
      return $integration;
    } else {
      return null;
    }
  }

  /**
   * Returns the number shown in the badge of the app in the sidebar.
   * Provided by Integrations\Desktop::getSidebarBadgeNumber() of the app.
   *
   * @param AppInterface $app
   *
   * @return int
   */
  public function getBadgeNumber(AppInterface $app): int
  {
    $integration = $this->getDesktopIntegration($app, 'getSidebarBadgeNumber');
    if ($integration) {
      return $integration->getSidebarBadgeNumber();
    } else {
      // fallback for apps without the integration (e.g. external apps)
      return method_exists($app, 'getSidebarBadgeNumber') ? $app->getSidebarBadgeNumber() : 0;
    }
  }

  /**
   * Renders the second sidebar of the app.
   * Provided by Integrations\Desktop::renderSecondSidebar() of the app.
   *
   * @param AppInterface $app
   *
   * @return string
   */
  public function renderSecondSidebar(AppInterface $app): string
  {
    $integration = $this->getDesktopIntegration($app, 'renderSecondSidebar');
    // fallback for apps without the integration (e.g. external apps)
    return $integration ? $integration->renderSecondSidebar() : $app->renderSecondSidebar();
  }

  /**
   * Renders alerts of the app.
   * Provided by Integrations\Desktop::renderAlerts() of the app.
   *
   * @param AppInterface $app
   *
   * @return string
   */
  public function renderAlerts(AppInterface $app): string
  {
    $integration = $this->getDesktopIntegration($app, 'renderAlerts');
    // fallback for apps without the integration (e.g. external apps)
    return $integration ? $integration->renderAlerts() : $app->renderAlerts();
  }

}
