<?php

namespace Hubleto\App\Community\Documents\Models\Migrations;

use Hubleto\Framework\Migration;

class Review_0002 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->changeColumn('documents_reviews', 'comments', 'comment', 'text');
    $this->addColumn('documents_reviews', 'id_review_result', 'int(8)', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('documents_reviews', 'id_review_result');
    $this->changeColumn('documents_reviews', 'comment', 'comments', 'text`');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('documents_reviews', 'id_review_result', 'documents_review_results', name: 'fk__documents_reviews__id_review_result');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('documents_reviews', 'id_review_result', 'fk__documents_reviews__id_review_result');
  }
}