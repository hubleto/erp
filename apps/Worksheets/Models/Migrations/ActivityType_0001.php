<?php

namespace Hubleto\App\Community\Worksheets\Models\Migrations;

use Hubleto\Framework\Migration;

class ActivityType_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('worksheet_activities_types');
    $this->createTable('worksheet_activities_types', [
      'id' => 'int(8) primary key auto_increment',
      'name' => 'varchar(255)',
      'color' => 'char(10)',
    ], ['id']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('worksheet_activities_types');
  }

  public function upgradeForeignKeys(): void
  {
    
  }

  public function downgradeForeignKeys(): void
  {
    
  }
}