<?php

namespace Hubleto\App\Community\Settings\Controllers;

/**
 * View for setting the access of all active users to apps in one company (component SettingsAccessToApps).
 */
class AccessToApps extends \Hubleto\Erp\Controller
{

  /**
   * Returns the breadcrumbs of the view.
   *
   * @return array
   */
  public function getBreadcrumbs(): array
  {
    return array_merge(parent::getBreadcrumbs(), [
      [ 'url' => 'settings', 'content' => $this->translate('Settings') ],
      [ 'url' => 'access-to-apps', 'content' => $this->translate('Access to apps') ],
    ]);
  }

  /**
   * Prepares the view.
   *
   * @return void
   */
  public function prepareView(): void
  {
    parent::prepareView();
    $this->setView('@Hubleto:App:Community:Settings/AccessToApps.twig');
  }

}
