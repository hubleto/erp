<?php

namespace Hubleto\App\Community\Desktop\Controllers;


use Hubleto\App\Community\Desktop\Loader;
use Hubleto\App\Community\Desktop\Services\Sidebar;
use Hubleto\App\Community\Settings\Models\Company;

// use Hubleto\App\Community\Notifications\Counter;

class Desktop extends \Hubleto\Erp\Controller
{
  public bool $disableLogUsage = true;

  public function prepareView(): void
  {
    parent::prepareView();

    /** @var Sidebar */
    $sidebarService = $this->getService(Sidebar::class);

    /** @var Loader */
    $desktopApp = $this->getService(Loader::class);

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

    $mCompany = $this->getModel(Company::class);
    $companies = $mCompany->record->get();

    $this->viewParams['companies'] = $companies;
    $this->viewParams['appsInSidebar'] = $appsInSidebar;
    $this->viewParams['activatedApp'] = $activatedApp;
    $this->viewParams['activatedSidebarGroup'] = $activatedSidebarGroup;
    $this->viewParams['activatedSidebarGroupUrlSlug'] = $activatedSidebarGroupUrlSlug;
    $this->viewParams['sidebarGroups'] = $sidebarGroups;
    $this->viewParams['release'] = \Composer\InstalledVersions::getPrettyVersion('hubleto/erp');

    // $notificationsCounter = $this->getService(Counter::class);
    // $this->viewParams['unreadNotifications'] = $notificationsCounter->myUnread();

    $this->viewParams['availableLanguages'] = $this->locale()->getAvailableLanguages();

    $this->viewParams['appMenu'] = [];
    $appMenu = $desktopApp->collectExtendibles('AppMenu');
    foreach ($appMenu as $item) {
      if ($item['app'] === $activatedApp) {
        $this->viewParams['appMenu'][] = $item;
      }
    }

    $authProvider = $this->authProvider();
    $this->viewParams['user'] = $authProvider->getUserFromSession();

    $dictionary = $this->translator()->loadFullDictionary($this, $this->authProvider()->getUserLanguage());

    $this->viewParams['dictionaryString'] = base64_encode(json_encode($dictionary));

    $this->viewParams['secondSidebar'] = $activatedApp ? $activatedApp->renderSecondSidebar() : '';
    $this->viewParams['appAlerts'] = $activatedApp ? $activatedApp->renderAlerts() : '';

    /** @var \Hubleto\App\Enterprise\Cloud\AccountManager */
    try {
      $accountManager = $this->getService(\Hubleto\App\Enterprise\Cloud\AccountManager::class);

      if ($accountManager) {
        $this->viewParams['subscriptionPlan'] = $accountManager->getSubscriptionPlan();
      }
    } catch (\Throwable $e) {
      $this->viewParams['subscriptionPlan'] = '';
    }

    $this->viewParams['hasEnterpriseAppsEnabled'] = $this->appManager()->hasEnterpriseAppsEnabled();
    $this->viewParams['hasExternalAppsEnabled'] = $this->appManager()->hasExternalAppsEnabled();
    $this->viewParams['hasCustomAppsEnabled'] = $this->appManager()->hasCustomAppsEnabled();


    $installedApps = $this->appManager()->getInstalledApps();
    $assetsUrls = [];
    foreach ($installedApps as $app) {
      $assetsUrls = array_merge($assetsUrls, $app->getJavascriptAssetsUrls());
    }
    $this->viewParams['installedApps'] = $installedApps;
    $this->viewParams['assetsUrls'] = $assetsUrls;

    $this->viewParams['sidebarBadgeNumbers'] = $sidebarService->getBadgeNumbers();

    $this->setView('@Hubleto:App:Community:Desktop/Desktop.twig');
  }

}
