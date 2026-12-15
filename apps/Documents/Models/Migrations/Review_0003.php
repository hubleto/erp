<?php

namespace Hubleto\App\Community\Documents\Models\Migrations;

use Hubleto\Framework\Migration;

class Review_0003 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('documents_reviews', 'id_version', 'int(8)', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('documents_reviews', 'id_version');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('documents_reviews', 'id_version', 'documents_versions', name: 'fk__documents_reviews__id_version');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('documents_reviews', 'id_version', 'fk__documents_reviews__id_version');
  }
}