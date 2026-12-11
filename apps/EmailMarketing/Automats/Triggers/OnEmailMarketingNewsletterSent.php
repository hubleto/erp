<?php declare(strict_types=1);

namespace Hubleto\App\Community\EmailMarketing\Automats\Triggers;

use Hubleto\App\Community\Automat\Services\Runner;
use Hubleto\App\Community\EmailMarketing\Models\Campaign;

/**
 * Trigger `onEmailMarketingNewsletterSent`: an email of a newsletter campaign was sent manually
 * ("Send to" button in the campaign). The event is fired by Controllers/Api/LaunchEmailInCampaign.php,
 * only if at least one email was scheduled to be sent.
 *
 * Conditions and actions get:
 *   - `updatedRecord`: the campaign (with `updatedModel` = Campaign), so that "Field of the saved record"
 *     conditions check fields of the campaign.
 *   - `email`: the sent email (id, title, subject, sender account, ...). The body is not included.
 *   - `newsletter`: number of scheduled emails, the user who sent them and the date and time.
 *
 * Registered in Integrations/Automat.php of the app (Automat Services\Integrations::addTrigger()). Used only when the Automat app is enabled.
 */
class OnEmailMarketingNewsletterSent extends \Hubleto\Framework\EventListener implements \Hubleto\Framework\Interfaces\EventListenerInterface
{
  const TRIGGER = 'onEmailMarketingNewsletterSent';

  /**
   * @param array $campaign Campaign record.
   * @param array $email Email record.
   * @param int $scheduledEmails Number of emails scheduled to be sent.
   */
  public function onEmailMarketingNewsletterSent(array $campaign, array $email, int $scheduledEmails): void
  {
    $idCampaign = (int) ($campaign['id'] ?? 0);
    if ($idCampaign <= 0) return;

    /** @var Runner */
    $runner = $this->getService(Runner::class);

    $runner->run(self::TRIGGER, Campaign::class, [
      'updatedModel' => Campaign::class,
      'updatedRecord' => $runner->loadRecord(Campaign::class, $idCampaign, $campaign),
      'email' => [
        'id' => (int) ($email['id'] ?? 0),
        'title' => (string) ($email['title'] ?? ''),
        'mail_subject' => (string) ($email['mail_subject'] ?? ''),
        'id_sender_account' => (int) ($email['id_sender_account'] ?? 0),
        'utm_source' => (string) ($email['utm_source'] ?? ''),
        'utm_campaign' => (string) ($email['utm_campaign'] ?? ''),
      ],
      'newsletter' => [
        'scheduledEmails' => $scheduledEmails,
        'sentBy' => $this->authProvider()->getUserId(),
        'datetime' => date('Y-m-d H:i:s'),
      ],
    ]);
  }

}
