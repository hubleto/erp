<?php

namespace Hubleto\App\Community\Automat;

use Hubleto\App\Community\Deals\Models\Deal;
use Hubleto\App\Community\Orders\Models\Order;
use Hubleto\App\Community\Automat\Automats\Actions\SetWorkflow;
use Hubleto\App\Community\Automat\Automats\Actions\UpdateRecord;
use Hubleto\App\Community\Automat\Automats\Evaluators\RecordCompare;
use Hubleto\App\Community\Automat\Automats\Evaluators\WorkflowCompare;

class Loader extends \Hubleto\Erp\App
{

  /**
   * Inits the app: adds routes, settings, calendars, event listeners, menu items, ...
   *
   * @return void
   *
   */
  public function init(): void
  {
    parent::init();

    $this->router()->crud('automats', Controllers\Automats::class);

    $settingsApp = $this->appManager()->getApp(\Hubleto\App\Community\Settings\Loader::class);
    $settingsApp->addSetting($this, [
      'title' => $this->translate('Automats'),
      'icon' => 'fas fa-robot',
      'url' => 'automats'
    ]);

    $this->eventManager()->addEventListener(
      'onModelAfterUpdate',
      $this->getService(EventListeners\WorkflowAutomat::class)
    );
  }

  /**
   * [Description for installApp]
   *
   * @param int $round
   *
   * @return void
   *
   */
  public function installApp(int $round): void
  {
    if ($round == 1) {
      $mAutomat = $this->getModel(Models\Automat::class);
      $mAutomat->upgradeSchema();

      // $mAutomat->record->recordCreate([
      //   'name' => 'setOrderWorkflowStepToPaid',
      //   'trigger' => 'onModelAfterUpdate',
      //   'triggerConditions' => [ 'updatedModel' => Order::class ],
      //   'conditions' => json_encode([
      //     [ 'evaluator' => RecordCompare::class, 'arguments' => [ 'column' => 'is_closed', 'operator' => '=', 'value' => 1 ], ],
      //   ]),
      //   'actions' => json_encode([
      //     [ 'action' => SetWorkflow::class, 'arguments' => [ 'tag' => 'order-paid' ] ],
      //   ]),
      // ]);

      // $mAutomat->record->recordCreate([
      //   'name' => 'setDealClosedIfWon',
      //   'trigger' => 'onModelAfterUpdate',
      //   'triggerConditions' => [ 'updatedModel' => Deal::class ],
      //   'conditions' => json_encode([
      //     [ 'evaluator' => WorkflowCompare::class, 'arguments' => [ 'tagIs' => 'deal-won' ] ],
      //   ]),
      //   'actions' => json_encode([
      //     [ 'action' => UpdateRecord::class, 'arguments' => [ 'column' => 'is_closed', 'value' => 1 ] ],
      //   ]),
      // ]);

      // $mAutomat->record->recordCreate([
      //   'name' => 'setDealClosedIfLost',
      //   'trigger' => 'onModelAfterUpdate',
      //   'conditions' => json_encode([
      //     [ 'evaluator' => WorkflowCompare::class, 'arguments' => [ 'tagIs' => 'deal-lost' ] ],
      //   ]),
      //   'actions' => json_encode([
      //     [ 'action' => UpdateRecord::class, 'arguments' => [ 'column' => 'is_closed', 'value' => 1 ] ],
      //   ]),
      // ]);

      // $mAutomat->record->recordCreate([
      //   'name' => 'setDealClosed',
      //   'trigger' => 'onModelAfterUpdate',
      //   'triggerConditions' => [ 'updatedModel' => Deal::class ],
      //   'conditions' => json_encode([
      //     [ 'evaluator' => WorkflowCompare::class, 'arguments' => [ 'tagIsNot' => 'deal-won' ] ],
      //     [ 'evaluator' => WorkflowCompare::class, 'arguments' => [ 'tagIsNot' => 'deal-lost' ] ],
      //   ]),
      //   'actions' => json_encode([
      //     [ 'action' => UpdateRecord::class, 'arguments' => [ 'column' => 'is_closed', 'value' => 0 ] ],
      //   ]),
      // ]);
    }
  }

}
