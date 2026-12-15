<?php

namespace Hubleto\App\Community\Mail\Models\Migrations;

use Hubleto\Framework\Migration;

class Template_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('mails_templates');
    $this->createTable('mails_templates', [
      'id' => 'int(8) primary key auto_increment',
      'subject' => 'varchar(255)',
      'body_text' => 'text',
      'body_html' => 'text',
    ], ['id']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('mails_templates');
  }

  public function upgradeForeignKeys(): void
  {
    
  }

  public function downgradeForeignKeys(): void
  {
    
  }
}