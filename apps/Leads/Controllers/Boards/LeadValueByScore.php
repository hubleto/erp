<?php

namespace Hubleto\App\Community\Leads\Controllers\Boards;


use Hubleto\App\Community\Leads\Models\Lead;

class LeadValueByScore extends \Hubleto\Erp\Controller
{
  public bool $hideDefaultDesktop = true;

  public function prepareView(): void
  {
    parent::prepareView();

    /** @var Lead */
    $mLead = $this->getModel(Lead::class);

    $leads = $mLead->record
      ->selectRaw("score, SUM(price) as price")
      ->where("id_owner", $this->getService(\Hubleto\Framework\AuthProvider::class)->getUserId())
      ->with('CURRENCY')
      ->groupBy('score')
      ->get()
      ->toArray()
    ;

    $chartData = [
      'labels' => [],
      'values' => [],
      // 'colors' => [],
    ];

    $minScore = null;
    $maxScore = null;
    foreach ($leads as $lead) {
      $maxScore = $maxScore === null ? $lead['score'] : max($maxScore, $lead['score']);
      $minScore = $minScore === null ? $lead['score'] : min($minScore, $lead['score']);
    }

    foreach ($leads as $lead) {
      $chartData['labels'][] = $this->translate('Score') . ' ' . $lead['score'];
      $chartData['values'][] = $lead['price'];

      if ($maxScore > 0) {
        $scoreNormalized = $lead['score'] / $maxScore;
      } else {
        $scoreNormalized = $lead['score'];
      }

      $chartData['colors'][] = 'rgb('
        . (40 + $scoreNormalized * 160)
        . ', ' . (120 + $scoreNormalized * 60)
        . ', ' . (70 + $scoreNormalized * 160)
        . ')'
      ;
    }

    $this->viewParams['chartData'] = $chartData;

    $this->setView('@Hubleto:App:Community:Leads/Boards/LeadValueByScore.twig');
  }

}
