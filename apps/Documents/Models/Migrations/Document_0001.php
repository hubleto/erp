<?php

namespace Hubleto\App\Community\Documents\Models\Migrations;

use Hubleto\Framework\Migration;

class Document_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('documents');
    $this->createTable('documents', [
      'id' => 'int(8) primary key auto_increment',
      'uid' => 'varchar(255)',
      'name' => 'varchar(255)',
      'file' => 'varchar(255)',
      'hyperlink' => 'varchar(255)',
      'origin_link' => 'varchar(255)',
    ], ['id']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('documents');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}