<?php

namespace Hubleto\App\Community\Deals\Integrations;

/**
 * Integration of the Deals app with the Mail app: variables for mail templates. Initialized by the Mail app when it needs it.
 */
class Mail extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers integrations of the app with the Mail app.
   *
   * @param \Hubleto\Erp\App $app The Deals app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Mail\Services\Manager */
    $mailManager = $this->getService(\Hubleto\App\Community\Mail\Services\Manager::class);
    $mailManager->addTemplateVariable($this->app, 'deal.identifier');
    $mailManager->addTemplateVariable($this->app, 'deal.price_excl_vat');
  }

}
