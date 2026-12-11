<?php

namespace Hubleto\App\Community\Help\Services;

use Hubleto\Framework\Interfaces\AppInterface;

/**
 * Registry of context help: URLs of help pages for routes, shown in the desktop (see \Hubleto\Erp\Controller).
 *
 * Apps register their context help in the class Integrations\Help of the app (AppName/Integrations/Help.php),
 * whose init() is called only when the Help app needs it (AppManager::initIntegrations()), e.g.:
 *
 *   $helpIntegrations = $this->getService(\Hubleto\App\Community\Help\Services\Integrations::class);
 *   $helpIntegrations->addContextHelp($this->app, 'deals', [ 'en' => 'apps/deals', 'sk' => 'apps/deals' ]);
 */
class Integrations extends \Hubleto\Erp\Core implements \Hubleto\Framework\Interfaces\AppIntegrationInterface
{

  /** Context help registered by addContextHelp(), [ route => [ language => url ] ]. */
  protected array $contextHelp = [];

  /**
   * Initializes the service.
   *
   * @return void
   */
  public function init(): void
  {
  }

  /**
   * Loads integrations of all enabled apps with the Help app (their Integrations\Help classes).
   * Called by getters before they read registered items.
   *
   * @return void
   */
  public function lazyLoadIntegrations(): void
  {
    $this->appManager()->initIntegrations('Help');
  }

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
    $this->lazyLoadIntegrations();
    return $this->contextHelp;
  }

}
