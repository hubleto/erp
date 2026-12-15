<?php

namespace Hubleto\App\Community\Deals\Models\Migrations;

use Hubleto\Framework\Migration;

class DealActivity_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('deal_activities');
    $this->createTable('deal_activities', [
      'id' => 'int(8) primary key auto_increment',
      'subject' => 'varchar(255)',
      'location' => 'varchar(255)',
      'online_meeting_link' => 'varchar(255)',
      'description' => 'text',
      'id_activity_type' => 'int(8) NULL default NULL',
      'date_start' => 'date',
      'time_start' => 'time',
      'date_end' => 'date',
      'time_end' => 'time',
      'recurrence' => 'text',
      'all_day' => 'int(1)',
      'completed' => 'int(1)',
      'meeting_minutes_link' => 'varchar(255)',
      'meeting_minutes' => 'text',
      'id_owner' => 'int(8) NULL default NULL',
      'id_deal' => 'int(8) NULL default NULL',
      'id_contact' => 'int(8) NULL default NULL',
    ], ['id', 'id_activity_type', 'date_start', 'time_start', 'date_end', 'time_end', 'all_day', 'completed', 'id_owner', 'id_deal', 'id_contact']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('deal_activities');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('deal_activities', 'id_activity_type', 'activity_types', onDelete: 'SET NULL', onUpdate: 'SET NULL');
    $this->addForeignKey('deal_activities', 'id_owner', 'users');
    $this->addForeignKey('deal_activities', 'id_deal', 'deals');
    $this->addForeignKey('deal_activities', 'id_contact', 'contacts');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('deal_activities', 'id_activity_type');
    $this->dropForeignKey('deal_activities', 'id_owner');
    $this->dropForeignKey('deal_activities', 'id_deal');
    $this->dropForeignKey('deal_activities', 'id_contact');
  }
}