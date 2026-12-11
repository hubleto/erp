<?php

namespace Hubleto\App\Community\Help\Services;

use Hubleto\Framework\Interfaces\AppInterface;

/**
 * Registry of context help: URLs of help pages for routes, shown in the desktop (see \Hubleto\Erp\Controller).
 *
 * Apps register their context help in the class Integrations\Help of the app (AppName/Integrations/Help.php),
 * whose init() is called only when the Help app needs it (AppManager::initIntegrations()), e.g.:
 *
 *   $helpManager = $this->getService(\Hubleto\App\Community\Help\Services\Manager::class);
 *   $helpManager->addContextHelp($this->app, 'deals', [ 'en' => 'apps/deals', 'sk' => 'apps/deals' ]);
 */
class Manager extends \Hubleto\Erp\Core
{

  /** Context help registered by addContextHelp(), [ route => [ language => url ] ]. */
  protected array $contextHelp = [];

  /**
   * Registers URLs of the help page for a route.
   *
   * @param AppInterface $app App providing the context help.
   * @param string $route Route, as returned by the router's getRoute().
   * @param array<string, string> $urls URLs of the help page by language, e.g. [ 'en' => '...' ].
   *   URL is relative to the help website. 'en' is used if there is no URL for the user's language.
   *
   * @return void
   */
  public function addContextHelp(AppInterface $app, string $route, array $urls): void
  {
    $this->contextHelp[$route] = $urls;
  }

  /**
   * Returns context help registered by addContextHelp().
   *
   * @return array<string, array<string, string>> [ route => [ language => url ] ]
   */
  public function getContextHelp(): array
  {
    $this->appManager()->initIntegrations('Help');
    return $this->contextHelp;
  }

}
