<?php

namespace Hubleto\App\Community\Settings\Models\Migrations;

use Hubleto\Framework\Migration;

class TeamMember_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('teams_members');
    $this->createTable('teams_members', [
      'id' => 'int(8) primary key auto_increment',
      'id_team' => 'int(8) NULL default NULL',
      'id_member' => 'int(8) NULL default NULL',
    ], ['id', 'id_team', 'id_member']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('teams_members');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('teams_members', 'id_team', 'teams');
    $this->addForeignKey('teams_members', 'id_member', 'users');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('teams_members', 'id_team');
    $this->dropForeignKey('teams_members', 'id_member');
  }
}