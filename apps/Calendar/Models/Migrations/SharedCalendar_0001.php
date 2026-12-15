<?php

namespace Hubleto\App\Community\Calendar\Models\Migrations;

use Hubleto\Framework\Migration;

class SharedCalendar_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('shared_calendars');
    $this->createTable('shared_calendars', [
      'id' => 'int(8) primary key auto_increment',
      'id_owner' => 'int(8) NULL default NULL',
      'calendar' => 'varchar(255)',
      'share_key' => 'varchar(255)',
      'view_details' => 'int(1)',
      'enabled' => 'int(1)',
      'date_from' => 'date',
      'date_to' => 'date',
    ], ['id', 'id_owner', 'view_details', 'enabled', 'date_from', 'date_to']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('shared_calendars');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('shared_calendars', 'id_owner', 'users');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('shared_calendars', 'id_owner');
  }
}