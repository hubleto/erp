<?php

namespace Hubleto\App\Community\EmailMarketing\Models\Migrations;

use Hubleto\Framework\Migration;

class RecipientStatus_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('email_marketing_recipient_statuses');
    $this->createTable('email_marketing_recipient_statuses', [
      'id' => 'int(8) primary key auto_increment',
      'email' => 'varchar(255)',
      'is_unsubscribed' => 'int(1)',
      'is_invalid' => 'int(1)',
    ], ['id', 'email', 'is_unsubscribed', 'is_invalid'], ['email_unique' => 'email']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('email_marketing_recipient_statuses');
  }

  public function upgradeForeignKeys(): void
  {
    
  }

  public function downgradeForeignKeys(): void
  {
    
  }
}