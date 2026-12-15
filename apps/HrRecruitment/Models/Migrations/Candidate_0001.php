<?php

namespace Hubleto\App\Community\HrRecruitment\Models\Migrations;

use Hubleto\Framework\Migration;

class Candidate_0001 extends Migration
{
  public function upgradeSchema(): void
  {
    $this->createTable('hr_candidates', [
      'id' => 'int(8) primary key auto_increment',
      'first_name' => 'varchar(255)',
      'last_name' => 'varchar(255)',
      'email' => 'varchar(255)',
      'phone' => 'varchar(255)',
      'source' => 'varchar(255)',
      'portfolio_url' => 'varchar(255)',
      'consent_to_store_data' => 'int(1)',
      'notes' => 'text',
    ], ['email', 'last_name'], ifNotExists: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('hr_candidates');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}