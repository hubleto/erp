<?php

namespace Hubleto\App\Community\CalendarSync\Models\Migrations;

use Hubleto\Framework\Migration;

class Source_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('calendar_sync_sources');
    $this->createTable('calendar_sync_sources', [
      'id' => 'int(8) primary key auto_increment',
      'name' => 'varchar(255)',
      'link' => 'varchar(255)',
      'type' => 'varchar(255)',
      'color' => 'char(10)',
      'active' => 'int(1)',
    ], ['id', 'active']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('calendar_sync_sources');
  }

  public function upgradeForeignKeys(): void
  {
    
  }

  public function downgradeForeignKeys(): void
  {
    
  }
}