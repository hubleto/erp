<?php

namespace Hubleto\App\Community\Desktop\Controllers;


use Hubleto\App\Community\Desktop\Services\Integrations;
use Hubleto\App\Community\Desktop\Services\Sidebar;
use Hubleto\Erp\Services\CompanyContext;

// use Hubleto\App\Community\Notifications\Services\Counter;

class Desktop extends \Hubleto\Erp\Controller
{
  public bool $disableLogUsage = true;

  public function prepareViewParams() {

    $viewParams = [];

    /** @var Sidebar */
    $sidebarService = $this->getService(Sidebar::class);

    $appsInSidebar = $sidebarService->getAppsInSidebar();
    $sidebarGroups = $sidebarService->getSidebarGroups();
    $activatedApp = $this->appManager()->getActivatedApp();

    $activatedSidebarGroup = [];
    $activatedSidebarGroupUrlSlug = '';
    if ($activatedApp && !empty($activatedApp->manifest['sidebarGroup'])) {
      foreach ($sidebarGroups as $gUrlSlug => $gData) {
        if (in_array($gUrlSlug, explode(",", $activatedApp->manifest['sidebarGroup']))) {
          $activatedSidebarGroup = $gData;
          $activatedSidebarGroupUrlSlug = $gUrlSlug;
          break;
        }
      }
    }

    $sidebarGroupsCollapsed = $this->config()->getAsJson('sidebarGroupsCollapsed') ?? [];
    foreach ($sidebarGroups as $gUrlSlug => $gData) {
      $sidebarGroups[$gUrlSlug]['isCollapsed'] = $sidebarGroupsCollapsed[$gUrlSlug] ?? false;
    } 

    // only companies the user has access to (administrators: all companies)
    /** @var CompanyContext */
    $companyContext = $this->getService(CompanyContext::class);
    $companies = $companyContext->getAccessibleCompanies($this->authProvider()->getUser());

    $viewParams['companies'] = $companies;
    $viewParams['appsInSidebar'] = $appsInSidebar;
    $viewParams['activatedApp'] = $activatedApp;
    $viewParams['activatedSidebarGroup'] = $activatedSidebarGroup;
    $viewParams['activatedSidebarGroupUrlSlug'] = $activatedSidebarGroupUrlSlug;
    $viewParams['sidebarGroups'] = $sidebarGroups;
    $viewParams['release'] = \Composer\InstalledVersions::getPrettyVersion('hubleto/erp');

    // $notificationsCounter = $this->getService(Counter::class);
    // $viewParams['unreadNotifications'] = $notificationsCounter->myUnread();

    $viewParams['availableLanguages'] = $this->locale()->getAvailableLanguages();

    // items of the menu of the activated app, registered by apps in Integrations/Desktop.php
    /** @var Integrations */
    $desktopIntegrations = $this->getService(Integrations::class);
    $viewParams['appMenu'] = $desktopIntegrations->getAppMenuItems();

    $authProvider = $this->authProvider();
    $viewParams['user'] = $authProvider->getUserFromSession();

    $dictionary = $this->translator()->loadFullDictionary($this, $this->authProvider()->getUserLanguage());

    $viewParams['dictionaryString'] = base64_encode(json_encode($dictionary));

    $viewParams['secondSidebar'] = $activatedApp ? $desktopIntegrations->renderSecondSidebar($activatedApp) : '';
    $viewParams['appAlerts'] = $activatedApp ? $desktopIntegrations->renderAlerts($activatedApp) : '';

    /** @var \Hubleto\App\Enterprise\Cloud\AccountManager */
    try {
      $accountManager = $this->getService(\Hubleto\App\Enterprise\Cloud\AccountManager::class);

      if ($accountManager) {
        $viewParams['subscriptionPlan'] = $accountManager->getSubscriptionPlan();
      }
    } catch (\Throwable $e) {
      $viewParams['subscriptionPlan'] = '';
    }

    $viewParams['hasEnterpriseAppsEnabled'] = $this->appManager()->hasEnterpriseAppsEnabled();
    $viewParams['hasExternalAppsEnabled'] = $this->appManager()->hasExternalAppsEnabled();
    $viewParams['hasCustomAppsEnabled'] = $this->appManager()->hasCustomAppsEnabled();


    $installedApps = $this->appManager()->getInstalledApps();
    $assetsUrls = [];
    foreach ($installedApps as $app) {
      $assetsUrls = array_merge($assetsUrls, $app->getJavascriptAssetsUrls());
    }
    $viewParams['installedApps'] = $installedApps;
    $viewParams['assetsUrls'] = $assetsUrls;

    $viewParams['sidebarBadgeNumbers'] = $sidebarService->getBadgeNumbers();

    return $viewParams;
  }

  public function prepareView(): void
  {

    parent::prepareView();

    $idUser = $this->authProvider()->getUserId();
    $route = $this->router()->getRoute();

    if ($idUser > 0) {
      $cachePath = 'desktopViewParamsCache/' . $idUser . '/' . $route;
      $cache = $this->sessionManager()->get($cachePath);

      $tsExpiry = $cache['expiry'] ?? 0;
      $rebuildCache = $route == '' || $tsExpiry < time();

      if ($rebuildCache) {
        $viewParams = [];
      } else {
        $viewParams = $cache['viewParams'] ?? [];
        $viewParams['cacheExpiresOn'] = date("Y-m-d H:i:s", $tsExpiry);
      }
      
      if ($viewParams === []) {
        $viewParams = $this->prepareViewParams();
        $cache = ['expiry' => time() + 5*60, 'viewParams' => $viewParams];
        $this->sessionManager()->set($cachePath, $cache);
      }
    } else {
      $viewParams = $this->prepareViewParams();
    }

    $this->viewParams = $viewParams;

    $this->viewParams['sidebarBadgeNumbers'] = $this->getService(Sidebar::class)->getBadgeNumbers();

    $this->setView('@Hubleto:App:Community:Desktop/Desktop.twig');
  }

}
