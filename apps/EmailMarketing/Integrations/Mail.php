<?php

namespace Hubleto\App\Community\EmailMarketing\Integrations;

/**
 * Integration of the EmailMarketing app with the Mail app: variables for mail templates. Initialized by the Mail app when it needs it.
 */
class Mail extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers integrations of the app with the Mail app.
   *
   * @param \Hubleto\Erp\App $app The EmailMarketing app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Mail\Services\Manager */
    $mailManager = $this->getService(\Hubleto\App\Community\Mail\Services\Manager::class);
    $mailManager->addTemplateVariable($this->app, 'email-marketing.utmSource');
    $mailManager->addTemplateVariable($this->app, 'email-marketing.utmCampaign');
    $mailManager->addTemplateVariable($this->app, 'email-marketing.utmTerm');
    $mailManager->addTemplateVariable($this->app, 'email-marketing.utmContent');
  }

}
