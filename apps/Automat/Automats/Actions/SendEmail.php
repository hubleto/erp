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
 * The body contains the message and the data provided by the trigger (e.g. the saved record).
 *
 * Arguments:
 *   - senderAccount: ID of the email account (Mail\Models\Account) the email is sent from.
 *   - to: ID of the user who receives the email.
 *   - cc, bcc: optional IDs of users who receive a copy of the email.
 *   - subject: optional subject of the email.
 *   - message: optional message at the beginning of the body.
 */
class SendEmail extends Core implements AutomatActionInterface
{

  /** Arguments configuring the email. Other arguments (added by the trigger) are listed in the body of the email. */
  const EMAIL_ARGUMENTS = ['senderAccount', 'to', 'cc', 'bcc', 'subject', 'message'];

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

    $body = $this->renderBody($arguments);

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
   * Renders the HTML body of the email. The same logic as in SendEmailToAdministrator: the message first,
   * then simple arguments go to "Details", each array gets its own table, the saved record is rendered by its model
   * (Model::renderRecordHtmlPreview()), with ActionHelper::formatSavedRecordToHtml() as a fallback.
   * Arguments configuring the email are left out.
   */
  public function renderBody(array $arguments): string
  {
    $titles = [
      // 'details' => $this->translate('Details'),
      'user' => $this->translate('Signed-in user'),
      'signIn' => $this->translate('Sign-in'),
      // 'updatedRecord' => $this->translate('Saved record'),
      'email' => $this->translate('Email'),
      'newsletter' => $this->translate('Newsletter'),
      'invoiceItem' => $this->translate('Invoice item'),
    ];

    // simple values go to "Details", each array gets its own table
    $sections = ['details' => []];
    foreach ($arguments as $name => $value) {
      if (in_array($name, array_merge(self::EMAIL_ARGUMENTS, ['automat']), true)) continue;
      if ($name == 'updatedRecord' && isset($arguments['user'])) continue; // same as `user` for sign-in
      if (is_array($value)) $sections[$name] = $value;
      else $sections['details'][$name] = $value;
    }

    /** @var ActionHelper */
    $helper = $this->getService(ActionHelper::class);
    $automatName = $helper->automatName($arguments);

    $html = '<div style="font-family:Arial,sans-serif;font-size:14px;color:#222;">';

    $message = $helper->stringArgument($arguments, 'message');
    if ($message != '') $html .= '<p>' . nl2br(htmlspecialchars($message)) . '</p>';

    $html .= '<p>' . $this->translate('Automat') . ' <b>' . htmlspecialchars($automatName) . '</b> '
      . $this->translate('was executed on') . ' ' . date('Y-m-d H:i:s') . '.</p>';

    foreach ($sections as $name => $rows) {
      if (empty($rows)) continue;

      $html .= '<h3 style="margin:20px 0 6px 0;">' . htmlspecialchars($titles[$name] ?? $name) . '</h3>';

      // the saved record: titles of columns, values of lookups, related records and a link to the record
      // rendered by the model of the record, or from data of the trigger if the record cannot be loaded (e.g. it was deleted)
      if ($name == 'updatedRecord') {
        $model = $helper->updatedModel($arguments);
        $recordHtml = $model ? $model->renderRecordHtmlPreview($helper->updatedRecordId($arguments)) : '';
        $html .= $recordHtml != '' ? $recordHtml : $helper->formatSavedRecordToHtml($arguments);
        continue;
      }

      $html .= '<table cellpadding="6" style="border-collapse:collapse;font-size:13px;">';
      foreach ($rows as $key => $value) {
        if (is_array($value)) $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (is_bool($value)) $value = $value ? 'yes' : 'no';
        $html .= '<tr style="border-bottom:1px solid #ddd;">'
          . '<td style="color:#666;vertical-align:top;">' . htmlspecialchars((string) $key) . '</td>'
          . '<td>' . htmlspecialchars((string) $value) . '</td>'
          . '</tr>';
      }
      $html .= '</table>';
    }

    $html .= '<p style="margin-top:20px;font-size:12px;color:#888;">'
      . $this->translate('Sent automatically by Hubleto. Do not reply.') . '</p>';
    $html .= '</div>';

    return $html;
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
