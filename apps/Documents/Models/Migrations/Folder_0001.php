<?php

namespace Hubleto\App\Community\Documents\Models\Migrations;

use Hubleto\Framework\Migration;

class Folder_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('folders');
    $this->createTable('folders', [
      'id' => 'int(8) primary key auto_increment',
      'uid' => 'varchar(255)',
      'id_parent_folder' => 'int(8) NULL default NULL',
      'name' => 'varchar(255)',
    ], ['id', 'id_parent_folder'], ['uid']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('folders');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('folders', 'id_parent_folder', 'folders');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('folders', 'id_parent_folder');
  }
}