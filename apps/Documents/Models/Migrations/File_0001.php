<?php

namespace Hubleto\App\Community\Documents\Models\Migrations;

use Hubleto\Framework\Migration;

class File_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('files');
    $this->createTable('files', [
      'id' => 'int(8) primary key auto_increment',
      'uid' => 'varchar(255)',
      'id_folder' => 'int(8) NULL default NULL',
      'name' => 'varchar(255)',
      'file' => 'varchar(255)',
      'hyperlink' => 'varchar(255)',
      'origin_link' => 'varchar(255)',
      'is_public' => 'int(1)',
    ], ['id', 'id_folder', 'is_public']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('files');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('files', 'id_folder', 'folders', name: 'fk__files__id_folder');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('files', 'id_folder', 'fk__files__id_folder');
  }
}