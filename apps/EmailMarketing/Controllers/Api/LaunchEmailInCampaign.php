<?php

namespace Hubleto\App\Community\EmailMarketing\Controllers\Api;

use Hubleto\App\Community\EmailMarketing\Lib;
use Hubleto\App\Community\EmailMarketing\Models\Campaign;
use Hubleto\App\Community\EmailMarketing\Models\Email;

class LaunchEmailInCampaign extends \Hubleto\Erp\Controllers\ApiController
{
  public array $parameters = [
    'idCampaign' => ['type' => 'integer', 'required' => true, 'description' => 'ID of the campaign.'],
    'idEmail' => ['type' => 'integer', 'required' => true, 'description' => 'ID of the e-mail of the campaign.'],
  ];

  public function renderJson(): array
  {
    $idCampaign = $this->router()->urlParamAsInteger('idCampaign');
    $idEmail = $this->router()->urlParamAsInteger('idEmail');

    /** @var Campaign */
    $mCampaign = $this->getModel(Campaign::class);
    $campaign = $mCampaign->record->where('id', $idCampaign)->first();
    if (!$campaign) throw new \Exception("Campaign not found");

    /** @var Email */
    $mEmail = $this->getModel(Email::class);
    $email = $mEmail->record->where('id', $idEmail)->first();
    if (!$email) throw new \Exception("Email not found");

    $scheduledEmails = Lib::scheduleMissingEmailsInCampaign($idCampaign, $idEmail);

    // `onEmailMarketingNewsletterSent`, a trigger of automats (see Automats/Triggers/OnEmailMarketingNewsletterSent.php).
    // Fired only for newsletters and only if some emails were sent. A failing listener must never break sending.
    if ((int) $campaign->type == Campaign::TYPE_NEWSLETTER && $scheduledEmails > 0) {
      try {
        $this->eventManager()->fire('onEmailMarketingNewsletterSent', [ $campaign->toArray(), $email->toArray(), $scheduledEmails ]);
      } catch (\Throwable $e) {
        $this->logger()->error('onEmailMarketingNewsletterSent listener failed: ' . $e->getMessage());
      }
    }

    return ['status' => 'success', 'scheduledEmails' => $scheduledEmails];
  }
}
