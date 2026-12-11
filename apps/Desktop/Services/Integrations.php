<?php

namespace Hubleto\App\Community\Desktop\Services;

use Hubleto\Framework\Interfaces\AppInterface;

/**
 * Integrations of apps with the Desktop app: items of the app menu, the second sidebar,
 * the badge number in the sidebar and alerts.
 *
 * Apps provide them in the class Integrations\Desktop of the app (AppName/Integrations/Desktop.php).
 * Its methods getAppMenuItems(), renderSecondSidebar(), getSidebarBadgeNumber() and renderAlerts()
 * (all optional) are called by the Desktop app. The integration is initialized only for apps
 * which implement the requested method.
 */
class Integrations extends \Hubleto\Erp\Core implements \Hubleto\Framework\Interfaces\AppIntegrationInterface
{

  /** @var array<int, array<string, bool|string>> Items of the menu of the activated app added by addAppMenuItem(). */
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
   * Apps usually return their items from Integrations\Desktop::getAppMenuItems() instead.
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
    $appMenuItems = $this->appMenuItems;

    // only the menu of the activated app is shown, so only its integration is needed
    $activatedApp = $this->appManager()->getActivatedApp();
    $integration = $activatedApp ? $this->getDesktopIntegration($activatedApp, 'getAppMenuItems') : null;
    if ($integration) {
      $appMenuItems = array_merge($appMenuItems, $integration->getAppMenuItems());
    }

    return $appMenuItems;
  }

  /**
   * Returns the app's integration with the Desktop app (AppName\Integrations\Desktop)
   * if it implements given method. Integrations without the method are not initialized.
   *
   * @param AppInterface $app
   * @param string $method
   *
   * @return mixed Instance of the integration or null.
   */
  public function getDesktopIntegration(AppInterface $app, string $method): mixed
  {
    if (method_exists($app->namespace . '\\Integrations\\Desktop', $method)) {
      return $this->appManager()->getIntegration($app, 'Desktop');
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
