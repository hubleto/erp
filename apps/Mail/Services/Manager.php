<?php

namespace Hubleto\App\Community\Mail\Services;

use Hubleto\Framework\Interfaces\AppInterface;

/**
 * Registry of variables which can be used in mail templates.
 *
 * Apps register their variables in the class Integrations\Mail of the app (AppName/Integrations/Mail.php),
 * whose init() is called only when the Mail app needs it (AppManager::initIntegrations()), e.g.:
 *
 *   $mailManager = $this->getService(\Hubleto\App\Community\Mail\Services\Manager::class);
 *   $mailManager->addTemplateVariable($this->app, 'deal.identifier');
 */
class Manager extends \Hubleto\Erp\Core
{

  /** Template variables registered by addTemplateVariable(). */
  protected array $templateVariables = [];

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
    $this->appManager()->initIntegrations('Mail');
    return $this->templateVariables;
  }

}
