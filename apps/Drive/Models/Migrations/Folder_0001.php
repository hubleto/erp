<?php

namespace Hubleto\App\Community\Drive\Models\Migrations;

use Hubleto\Framework\Migration;

class Folder_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('drive_folders');
    $this->createTable('drive_folders', [
      'id' => 'int(8) primary key auto_increment',
      'uid' => 'varchar(255)',
      'id_parent_folder' => 'int(8) NULL default NULL',
      'name' => 'varchar(255)',
    ], ['id', 'id_parent_folder'], ['uid']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('drive_folders');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('drive_folders', 'id_parent_folder', 'drive_folders', name: 'fk__drive_folders__id_parent_folder');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('drive_folders', 'id_parent_folder', 'fk__drive_folders__id_parent_folder');
  }
}