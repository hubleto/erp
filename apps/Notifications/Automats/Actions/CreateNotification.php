<?php

namespace Hubleto\App\Community\Notifications\Automats\Actions;

use Hubleto\App\Community\Automat\Interfaces\AutomatActionInterface;
use Hubleto\App\Community\Automat\Services\ActionHelper;
use Hubleto\App\Community\Notifications\Sender;
use Hubleto\Erp\Core;

/**
 * Writes a notification (Notifications app) for a user. The notification links to the saved record.
 *
 * Arguments (fill one or both recipients):
 *   - recipientField: field of the saved record with the ID of the user to notify, e.g. id_owner.
 *   - idRecipient: ID of the user to notify.
 *   - subject: optional. Default is 'Automat notification'.
 *   - body: optional. Default is the name of the automat.
 *
 * The Notifications app sends notifications from the signed-in user, so nothing is sent
 * when no user is signed in or when the recipient is the signed-in user.
 */
class CreateNotification extends Core implements AutomatActionInterface
{

  public function execute(array $arguments): void
  {
    /** @var ActionHelper */
    $helper = $this->getService(ActionHelper::class);

    if (!$helper->requireApp($this, 'Notifications')) return;

    $automatName = $helper->automatName($arguments);
    $updatedRecord = $helper->updatedRecord($arguments);

    $recipients = [];
    $recipientField = $helper->stringArgument($arguments, 'recipientField');
    if ($recipientField != '') $recipients[] = (int) ($updatedRecord[$recipientField] ?? 0);
    $recipients[] = $helper->intArgument($arguments, 'idRecipient');
    $recipients = array_unique(array_filter($recipients, fn($id) => $id > 0));

    if (count($recipients) == 0) {
      $helper->log($this, 'warning', 'no user to notify (automat "' . $automatName . '").');
      return;
    }

    $subject = $helper->stringArgument($arguments, 'subject', $this->translate('Automat notification'));
    $body = $helper->stringArgument($arguments, 'body', $this->translate('Created by automat') . ' "' . $automatName . '".');

    /** @var Sender */
    $sender = $this->getService(Sender::class);

    foreach ($recipients as $idRecipient) {
      $result = $sender->send(
        0, // category
        ['Automat', $automatName],
        $helper->updatedModelClass($arguments),
        $helper->updatedRecordId($arguments),
        $idRecipient,
        $subject,
        $body,
        $helper->updatedRecordUrl($arguments)
      );

      if ($result === false) {
        $helper->log($this, 'info', 'notification for user ' . $idRecipient . ' was not created (no user is signed in, or the recipient is the signed-in user).');
      }
    }
  }

}
