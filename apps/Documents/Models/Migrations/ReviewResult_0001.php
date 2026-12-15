<?php

namespace Hubleto\App\Community\Documents\Models\Migrations;

use Hubleto\Framework\Migration;

class ReviewResult_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('documents_review_results');
    $this->createTable('documents_review_results', [
      'id' => 'int(8) primary key auto_increment',
      'title' => 'varchar(255)',
      'description' => 'varchar(255)',
    ], ['id']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('documents_review_results');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}