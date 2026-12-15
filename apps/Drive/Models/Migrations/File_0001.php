<?php

namespace Hubleto\App\Community\Drive\Models\Migrations;

use Hubleto\Framework\Migration;

class File_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('drive_files');
    $this->createTable('drive_files', [
      'id' => 'int(8) primary key auto_increment',
      'uid' => 'varchar(255)',
      'id_folder' => 'int(8) NULL default NULL',
      'name' => 'varchar(255)',
      'mimetype' => 'varchar(255)',
      'path' => 'text',
      'info' => 'text',
      'is_public' => 'int(1)',
    ], ['id', 'id_folder', 'is_public']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('drive_files');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('drive_files', 'id_folder', 'folders', name: 'fk__drive_files__id_folder');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('drive_files', 'id_folder', 'fk__drive_files__id_folder');
  }
}