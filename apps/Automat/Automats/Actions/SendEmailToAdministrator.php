<?php

namespace Hubleto\App\Community\Automat\Automats\Actions;

use Hubleto\App\Community\Auth\Models\User;
use Hubleto\App\Community\Automat\Interfaces\AutomatActionInterface;
use Hubleto\App\Community\Automat\Services\ActionHelper;
use Hubleto\Erp\Core;

/**
 * Sends a notification email to all active users of type Administrator.
 * Optional argument `subject` is used as the subject of the email, optional argument `message`
 * at the beginning of the body. The body also contains the data provided by the trigger (e.g. the saved record).
 */
class SendEmailToAdministrator extends Core implements AutomatActionInterface
{

  public function execute(array $arguments): void
  {
    /** @var ActionHelper */
    $helper = $this->getService(ActionHelper::class);

    /** @var User */
    $mUser = $this->getModel(User::class);

    $recipients = $mUser->record
      ->where('type', User::TYPE_ADMINISTRATOR)
      ->where('is_active', '<>', 0)
      ->where('email', '<>', '')
      ->pluck('email')
      ->toArray()
    ;

    if (count($recipients) == 0) throw new \Exception('no active administrator with an email address found.');

    $subject = $helper->stringArgument($arguments, 'subject', $this->translate('Automat notification'));

    $body = $this->renderBody($arguments);

    // The action succeeds if the email was sent to at least one administrator.
    $errors = [];
    $recipients = array_unique($recipients);
    foreach ($recipients as $email) {
      try {
        $this->emailProvider()->sendEmail($email, $subject, $body);
      } catch (\Throwable $e) {
        $errors[] = $email . ': ' . $e->getMessage();
        $helper->log($this, 'error', 'sending email to ' . $email . ' failed: ' . $e->getMessage());
      }
    }

    if (count($errors) == count($recipients)) {
      throw new \Exception('the email could not be sent to any administrator (' . implode('; ', $errors) . ').');
    }
  }

  public function renderBody(array $arguments): string
  {
    $titles = [
      'details' => $this->translate('Details'),
      'user' => $this->translate('Signed-in user'),
      'signIn' => $this->translate('Sign-in'),
      'updatedRecord' => $this->translate('Saved record'),
      'email' => $this->translate('Email'),
      'newsletter' => $this->translate('Newsletter'),
      'invoiceItem' => $this->translate('Invoice item'),
    ];

    // simple values go to "Details", each array gets its own table
    $sections = ['details' => []];
    foreach ($arguments as $name => $value) {
      if (in_array($name, ['subject', 'message', 'automat'], true)) continue;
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
}
