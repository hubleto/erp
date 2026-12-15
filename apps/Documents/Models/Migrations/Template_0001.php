<?php

namespace Hubleto\App\Community\Documents\Models\Migrations;

use Hubleto\Framework\Migration;

class Template_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('documents_templates');
    $this->createTable('documents_templates', [
      'id' => 'int(8) primary key auto_increment',
      'name' => 'varchar(255)',
      'used_for' => 'varchar(255)',
      'content' => 'text',
      'notes' => 'text',
    ], ['id']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('documents_templates');
  }

  public function upgradeForeignKeys(): void
  {
    
  }

  public function downgradeForeignKeys(): void
  {
    
  }
}