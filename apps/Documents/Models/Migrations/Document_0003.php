<?php

namespace Hubleto\App\Community\Documents\Models\Migrations;

use Hubleto\Framework\Migration;

class Document_0003 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->setForeignKeyChecks(false);
    $this->dropColumn('documents', 'is_public');
    $this->dropColumn('documents', 'file');
    $this->dropColumn('documents', 'hyperlink');
    $this->dropColumn('documents', 'origin_link');
    $this->setForeignKeyChecks(true);
  }

  public function downgradeSchema(): void
  {
    $this->addColumn('documents', 'is_public', 'int(1)', index: true);

    $this->addColumn('documents', 'file', 'varchar(255)');
    $this->addColumn('documents', 'hyperlink', 'varchar(255)');
    $this->addColumn('documents', 'origin_link', 'varchar(255)');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}