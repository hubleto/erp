<?php

namespace Hubleto\App\Community\Notifications\Models\Migrations;

use Hubleto\Framework\Migration;

class Notification_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('notifications');
    $this->createTable('notifications', [
      'id' => 'int(8) primary key auto_increment',
      'priority' => 'int(255)',
      'id_from' => 'int(8) NULL default NULL',
      'id_to' => 'int(8) NULL default NULL',
      'subject' => 'varchar(255)',
      'body' => 'text',
      'url' => 'varchar(255)',
      'category' => 'int(255)',
      'color' => 'char(10)',
      'tags' => 'text',
      'datetime_sent' => 'datetime',
      'datetime_read' => 'datetime',
    ], ['id', 'priority', 'id_from', 'id_to', 'category', 'datetime_sent', 'datetime_read']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('notifications');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('notifications', 'id_from', 'users', name: 'fk__notifications__id_from');
    $this->addForeignKey('notifications', 'id_to', 'users', name: 'fk__notifications__id_to');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('notifications', 'id_from', 'fk__notifications__id_from');
    $this->dropForeignKey('notifications', 'id_to', 'fk__notifications__id_to');
  }
}