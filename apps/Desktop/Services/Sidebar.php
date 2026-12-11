<?php

namespace Hubleto\App\Community\Desktop\Services;

use Hubleto\Erp\Core;
use Hubleto\Framework\Interfaces\AppInterface;
use Hubleto\App\Community\Settings\PermissionsManager;

class Sidebar extends Core
{

  /**
   * [Description for invalidateCache]
   *
   * @return void
   * 
   */
  public function invalidateCache(): void
  {
    // invalidate sidebarBadgeNumbers cache on every display of home screen
    $this->config()->saveForUser('cache/sidebarBadgeNumbers', json_encode([
      'expiry' => 0,
      'data' => [],
    ]));
  }

  /**
   * [Description for getSidebarGroups]
   *
   * @return array
   * 
   */
  public function getSidebarGroups() {
    return $this->config()->getAsArray('sidebarGroups', [
      'crm' => [ 'color' => '#7a23dc', 'title' => $this->translate('CRM'), 'icon' => 'fas fa-id-card-clip' ],
      'marketing' => [ 'color' => '#c6aa39', 'title' => $this->translate('Marketing'), 'icon' => 'fas fa-bullseye' ],
      'sales' => [ 'color' => '#f50ab9', 'title' => $this->translate('Sales'), 'icon' => 'fas fa-users-viewfinder' ],
      'productivity' => [ 'color' => '#20689f', 'title' => $this->translate('Productivity'), 'icon' => 'fas fa-diagram-project' ],
      'human-resources' => [ 'color' => '#759f20', 'title' => $this->translate('Human resources'), 'icon' => 'fas fa-helmet' ],
      'finance' => [ 'color' => '#ce4715ff', 'title' => $this->translate('Finance'), 'icon' => 'fas fa-credit-card' ],
      'custom' => [ 'color' => '#888888', 'title' => $this->translate('Custom'), 'icon' => 'fas fa-puzzle-piece' ],
      'maintenance' => [ 'color' => '#c0c90e', 'title' => $this->translate('Maintenance'), 'icon' => 'fas fa-cog' ],
      'help' => [ 'color' => '#005a16ff', 'title' => $this->translate('Help'), 'icon' => 'fas fa-life-ring' ],
    ]);
  }

  /**
   * [Description for getAppsInSidebar]
   *
   * @return array
   * 
   */
  public function getAppsInSidebar(): array
  {
    $appsInSidebar = $this->appManager()->getEnabledApps();

    foreach ($appsInSidebar as $appNamespace => $app) {
      if (
        !$this->getService(PermissionsManager::class)->isAppPermittedForActiveUser($app)
        || $app->configAsInteger('sidebarOrder') <= 0
      ) {
        unset($appsInSidebar[$appNamespace]);
      }
    }

    uasort($appsInSidebar, function ($a, $b) {
      $aOrder = $a->configAsInteger('sidebarOrder');
      $bOrder = $b->configAsInteger('sidebarOrder');
      return $aOrder <=> $bOrder;
    });

    return $appsInSidebar;
  }

  /**
   * [Description for getBadgeNumbers]
   *
   * @return array
   * 
   */
  public function getBadgeNumbers(): array
  {
    if ($this->authProvider()->getUserId() <= 0) return [];

    $sidebarBadgeNumbers = [];

    $sbnCache = $this->config()->getAsJson('cache/sidebarBadgeNumbers');
    if (is_array($sbnCache) && isset($sbnCache['expiry']) && $sbnCache['expiry'] > time()) {
      $sidebarBadgeNumbers = $sbnCache['data'];
    } else {

      $appsInSidebar = $this->getAppsInSidebar();

      foreach ($appsInSidebar as $appNamespace => $app) {
        try {
          $sidebarBadgeNumbers[$appNamespace] = $this->getBadgeNumber($app);
        } catch (\Throwable $e) {
          //
        }
      }

      $this->config()->saveForUser('cache/sidebarBadgeNumbers', json_encode([
        'expiry' => time() + 60*5,
        'data' => $sidebarBadgeNumbers
      ]));
    }

    return $sidebarBadgeNumbers;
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
    $integrationClass = $app->namespace . '\\Integrations\\Desktop';
    if (class_exists($integrationClass) && method_exists($integrationClass, $method)) {
      return $this->getService($integrationClass);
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