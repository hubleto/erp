<?php

namespace Hubleto\App\Community\EmailMarketing\Models\Migrations;

use Hubleto\Framework\Migration;

class EmailClick_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('email_marketing_email_clicks');
    $this->createTable('email_marketing_email_clicks', [
      'id' => 'int(8) primary key auto_increment',
      'id_email' => 'int(8) NULL default NULL',
      'id_recipient' => 'int(8) NULL default NULL',
      'url' => 'varchar(255)',
      'datetime_clicked' => 'datetime',
      'log' => 'json',
      'bot_score' => 'int(8)',
    ], ['id', 'id_email', 'id_recipient', 'datetime_clicked', 'bot_score']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('email_marketing_email_clicks');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('email_marketing_email_clicks', 'id_email', 'email_marketing_emails', name: 'fk__email_marketing_email_clicks__id_email');
    $this->addForeignKey('email_marketing_email_clicks', 'id_recipient', 'email_marketing_recipients', name: 'fk__email_marketing_email_clicks__id_recipient');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('email_marketing_email_clicks', 'id_email', 'fk__email_marketing_email_clicks__id_email');
    $this->dropForeignKey('email_marketing_email_clicks', 'id_recipient', 'fk__email_marketing_email_clicks__id_recipient');
  }
}