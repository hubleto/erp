<?php

namespace Hubleto\App\Community\EmailMarketing\Models;

use Hubleto\Framework\Db\Column\Lookup;
use Hubleto\Framework\Db\Column\Boolean;
use Hubleto\Framework\Db\Column\Varchar;
use Hubleto\Framework\Db\Column\Json;
use Hubleto\App\Community\Contacts\Models\Contact;
use Hubleto\App\Community\Mail\Models\Mail;

class RecipientStatus extends \Hubleto\Erp\Model
{
  public string $table = 'email_marketing_recipient_statuses';
  public string $recordManagerClass = RecordManagers\RecipientStatus::class;
  public ?string $lookupSqlValue = '{%TABLE%}.email';

  public function describeColumns(): array
  {
    return array_merge(parent::describeColumns(), [
      'id_campaign' => (new Lookup($this, $this->translate('Campaign'), Campaign::class))->setReadonly()->setRequired(),
      'email' => (new Varchar($this, $this->translate('Email')))->setDefaultVisible()->addIndex('INDEX `email` (`email`)'),
      'is_unsubscribed' => (new Boolean($this, $this->translate('Is unsubscribed')))->setDefaultVisible(),
      'is_invalid' => (new Boolean($this, $this->translate('Is invalid')))->setDefaultVisible(),
    ]);
  }

  public function describeTable(): \Hubleto\Framework\Description\Table
  {
    $description = parent::describeTable();
    $description->ui['addButtonText'] = $this->translate('Add recipient status');
    $description->show(['header', 'fulltextSearch', 'columnSearch', 'moreActionsButton']);
    $description->hide(['footer']);
    $configuration = $this->router()->urlParamAsString('configuration');
    if ($configuration == 'briefOverview') {
      $description->showOnlyColumns(['email', 'is_unsubscribed', 'is_invalid']);
    }

    return $description;
  }

}
