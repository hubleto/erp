<?php

namespace Hubleto\App\Community\Automat\Automats\Actions;

use Hubleto\App\Community\Auth\Models\User;
use Hubleto\App\Community\Automat\Interfaces\AutomatActionInterface;
use Hubleto\App\Community\Automat\Services\ActionHelper;
use Hubleto\App\Community\Mail\Models\Account;
use Hubleto\App\Community\Mail\Models\Mail;
use Hubleto\Erp\Core;

/**
 * Sends an email to a selected user from a selected email account of the Mail app, using the SMTP of the account.
 * The email is stored in the Mail app (see Mail::createAndSend()).
 * Accepts arbitrary arguments, all of them are listed in the email (like SendEmailToAdministrator).
 *
 * Arguments:
 *   - senderAccount: ID of the email account (Mail\Models\Account) the email is sent from.
 *   - to: ID of the user who receives the email.
 *   - cc, bcc: optional IDs of users who receive a copy of the email.
 *   - subject: optional subject of the email.
 */
class SendEmail extends Core implements AutomatActionInterface
{

  /** Arguments configuring the email. Other arguments are listed in the body of the email. */
  const EMAIL_ARGUMENTS = ['senderAccount', 'to', 'cc', 'bcc', 'subject'];

  public function execute(array $arguments): void
  {
    /** @var ActionHelper */
    $helper = $this->getService(ActionHelper::class);

    if (!$this->appManager()->isAppEnabled('Hubleto\App\Community\Mail')) {
      throw new \Exception('the Mail app is not enabled.');
    }

    $idAccount = $helper->intArgument($arguments, 'senderAccount');
    if ($idAccount <= 0) throw new \Exception('no sender account is selected.');

    /** @var Account */
    $mAccount = $this->getModel(Account::class);
    $account = $mAccount->record->where('id', $idAccount)->first()?->toArray();
    if (!is_array($account)) throw new \Exception('the sender account #' . $idAccount . ' does not exist.');

    $idUserTo = $helper->intArgument($arguments, 'to');
    if ($idUserTo <= 0) throw new \Exception('no recipient (To) is selected.');
    $to = $this->getUserEmail($idUserTo);
    if ($to == '') throw new \Exception('the recipient (user #' . $idUserTo . ') is not active or has no email address.');

    $cc = $this->getCopyRecipientEmail($helper, $arguments, 'cc');
    $bcc = $this->getCopyRecipientEmail($helper, $arguments, 'bcc');

    $subject = $helper->stringArgument($arguments, 'subject', $this->translate('Automat notification'));

    // the same body as the notification to administrators, without arguments configuring the email
    $body = $this->getService(SendEmailToAdministrator::class)->renderBody(
      array_diff_key($arguments, array_flip(self::EMAIL_ARGUMENTS))
    );

    /** @var Mail */
    $mMail = $this->getModel(Mail::class);

    // throws an exception if the account's SMTP is not configured or sending fails
    $idMail = $mMail->createAndSend([
      'subject' => $subject,
      'body_html' => $body,
      'id_account' => $idAccount,
      'from' => (string) ($account['sender_email'] ?? ''),
      'to' => $to,
      'cc' => $cc,
      'bcc' => $bcc,
    ]);

    if ($idMail <= 0) throw new \Exception('the email to ' . $to . ' was not sent.');
  }

  /**
   * Returns the email address of an active user, or an empty string.
   */
  public function getUserEmail(int $idUser): string
  {
    if ($idUser <= 0) return '';

    /** @var User */
    $mUser = $this->getModel(User::class);
    $user = $mUser->record->where('id', $idUser)->where('is_active', '<>', 0)->first()?->toArray();
    $email = trim((string) ($user['email'] ?? ''));

    return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '';
  }

  /**
   * Returns the email address of the user selected in the optional argument (cc or bcc), or an empty string.
   * A selected user without a usable email address is skipped with a warning, the email is still sent.
   */
  public function getCopyRecipientEmail(ActionHelper $helper, array $arguments, string $argumentName): string
  {
    $idUser = $helper->intArgument($arguments, $argumentName);
    if ($idUser <= 0) return '';

    $email = $this->getUserEmail($idUser);
    if ($email == '') {
      $helper->log($this, 'warning', strtoupper($argumentName) . ' skipped: user #' . $idUser . ' is not active or has no email address.');
    }

    return $email;
  }

}
