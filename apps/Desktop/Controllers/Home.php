<?php

namespace Hubleto\App\Community\Desktop\Controllers;

class Home extends \Hubleto\Erp\Controller
{

  public bool $permittedForAllUsers = true;

  /**
   * Inits the app: adds routes, settings, calendars, event listeners, menu items, ...
   *
   * @return void
   * 
   */
  public function init(): void
  {
  }

  public function prepareView(): void
  {
    parent::prepareView();

    $enabledApps = $this->appManager()->getEnabledApps();

    $dashboardsApp = $this->appManager()->getApp(\Hubleto\App\Community\Dashboards\Loader::class);
    if ($dashboardsApp) {
      $mDashboard = $this->getModel(\Hubleto\App\Community\Dashboards\Models\Dashboard::class);

      $defaultDashboard = $mDashboard->record->prepareReadQuery()
        ->where('is_default', true)
        ->with('PANELS')
        ->first()
        ?->toArray();
      ;

      // show only panels which the user is permitted to see
      if (is_array($defaultDashboard) && isset($defaultDashboard['PANELS']) && is_array($defaultDashboard['PANELS'])) {
        $defaultDashboard['PANELS'] = array_values(array_filter(
          $defaultDashboard['PANELS'],
          fn($panel) => $this->isPanelPermittedForActiveUser((string) ($panel['board_url_slug'] ?? ''))
        ));
      }

      $this->viewParams['defaultDashboard'] = $defaultDashboard;

    }

    $welcomeScreenMessages = [];
    foreach ($enabledApps as $appNamespace => $app) {
      try {
        $welcomeScreenMessages = array_merge(
          $welcomeScreenMessages,
          $app->getWelcomeScreenMessages()
        );
      } catch (\Throwable $e) {
        //
      }
    }

    $this->viewParams['welcomeScreenMessages'] = $welcomeScreenMessages;

    $this->setView('@Hubleto:App:Community:Desktop/Home.twig');
  }

  /**
   * Checks whether the active user can open the board of a dashboard panel.
   * Uses the same checks as the renderer, so that panels which would show only
   * "not enough permissions" are not displayed at all.
   */
  public function isPanelPermittedForActiveUser(string $boardUrlSlug): bool
  {
    if (empty($boardUrlSlug)) return false;

    try {
      $routeData = $this->router()->parseRoute(\Hubleto\Framework\Router::HTTP_GET, $boardUrlSlug);
      $controllerClass = $routeData['controller'] ?? '';
      if (empty($controllerClass) || !is_string($controllerClass) || !class_exists($controllerClass)) return true;

      $controller = $this->getController($controllerClass);
      if (!$controller->requiresAuthenticatedUser || $controller->permittedForAllUsers) return true;

      if ($controller instanceof \Hubleto\Erp\Controller && !$controller->activeUserHasPermission()) return false;

      $permissionsManager = $this->getService(\Hubleto\Framework\PermissionsManager::class);
      $permission = (string) $controller->permission;
      return $permissionsManager->granted($permission) || $permissionsManager->granted(str_replace('\\', '/', $permission));
    } catch (\Throwable $e) {
      return true;
    }
  }

}
