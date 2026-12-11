<?php

namespace Hubleto\App\Community\Mail\Services;

use Hubleto\Framework\Interfaces\AppInterface;

/**
 * Registry of variables which can be used in mail templates.
 *
 * Apps register their variables in the class Integrations\Mail of the app (AppName/Integrations/Mail.php),
 * whose init() is called only when the Mail app needs it (AppManager::initIntegrations()), e.g.:
 *
 *   $mailIntegrations = $this->getService(\Hubleto\App\Community\Mail\Services\Integrations::class);
 *   $mailIntegrations->addTemplateVariable($this->app, 'deal.identifier');
 */
class Integrations extends \Hubleto\Erp\Core implements \Hubleto\Framework\Interfaces\AppIntegrationInterface
{

  /** Template variables registered by addTemplateVariable(). */
  protected array $templateVariables = [];

  /**
   * Initializes the service.
   *
   * @return void
   */
  public function init(): void
  {
  }

  /**
   * Loads integrations of all enabled apps with the Mail app (their Integrations\Mail classes).
   * Called by getters before they read registered items.
   *
   * @return void
   */
  public function lazyLoadIntegrations(): void
  {
    $this->appManager()->initIntegrations('Mail');
  }

  /**
   * Registers a variable which can be used in mail templates, e.g. 'deal.identifier'.
   *
   * @param AppInterface $app App providing the variable.
   * @param string $variable Name of the variable.
   *
   * @return void
   */
  public function addTemplateVariable(AppInterface $app, string $variable): void
  {
    $this->templateVariables[] = $variable;
  }

  /**
   * Returns variables registered by addTemplateVariable().
   *
   * @return array<int, string>
   */
  public function getTemplateVariables(): array
  {
    $this->lazyLoadIntegrations();
    return $this->templateVariables;
  }

}
