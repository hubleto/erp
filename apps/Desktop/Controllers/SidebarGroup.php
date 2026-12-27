<?php declare(strict_types=1);

namespace Hubleto\App\Community\Desktop\Controllers;

use Hubleto\App\Community\Desktop\Services\Sidebar;

class SidebarGroup extends \Hubleto\Erp\Controller
{
  public bool $requiresAuthenticatedUser = true;
  public bool $permittedForAllUsers = true;
  public bool $hideDefaultDesktop = false;
  public string $translationContext = 'Hubleto\\Erp\\Loader::Controllers\\SidebarGroup';

  public function prepareView(): void
  {
    parent::prepareView();

    /** @var Sidebar */
    $sidebarService = $this->getService(Sidebar::class);

    $sidebarGroups = $sidebarService->getSidebarGroups();
    $sidebarGroup = $sidebarGroups[$this->viewParams['group']] ?? [];
    $this->viewParams['sidebarGroup'] = $sidebarGroup;

    $apps = [];

    $enabledApps = $this->appManager()->getEnabledApps();
    foreach ($enabledApps as $app) {
      if (($app->manifest['sidebarGroup'] ?? "") === $this->viewParams['group']) {
        $apps[] = [
          'name' => $app->manifest['name'] ?? $app->namespace,
          'icon' => $app->manifest['icon'] ?? 'fa fa-puzzle-piece',
          'rootUrlSlug' => $app->manifest['rootUrlSlug'] ?? '',
          'namespace' => $app->namespace,
        ];
      }
    }
  
    $this->viewParams['apps'] = $apps;
  
    $this->setView('@Hubleto:App:Community:Desktop/SidebarGroup.twig');
  }

}
