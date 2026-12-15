<?php

namespace Hubleto\App\Community\Settings\Models\Migrations;

use Hubleto\Framework\Migration;

class ActivityType_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('activity_types');
    $this->createTable('activity_types', [
      'id' => 'int(8) primary key auto_increment',
      'name' => 'varchar(255)',
      'color' => 'char(10)',
      'calendar_visibility' => 'int(1)',
      'icon' => 'varchar(255)',
    ], ['id', 'calendar_visibility']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('activity_types');
  }

  public function upgradeForeignKeys(): void
  {
    
  }

  public function downgradeForeignKeys(): void
  {
    
  }
}