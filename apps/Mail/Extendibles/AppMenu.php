<?php

namespace Hubleto\App\Community\Mail\Extendibles;

class AppMenu extends \Hubleto\Framework\Extendible
{
  public function getItems(): array
  {
    return [
      [
        'app' => $this->app,
        'url' => 'mail',
        'title' => $this->app->translate('Mail'),
        'icon' => 'fas fa-envelope',
      ],
      [
        'app' => $this->app,
        'url' => 'mail/templates',
        'title' => $this->app->translate('Templates'),
        'icon' => 'fas fa-box-archive',
      ],
      // [
      //   'app' => $this->app,
      //   'url' => 'mail/drafts',
      //   'title' => $this->app->translate('Drafts'),
      //   'icon' => 'fas fa-box-archive',
      // ],
      [
        'app' => $this->app,
        'url' => 'mail/accounts',
        'title' => $this->app->translate('Accounts'),
        'icon' => 'fas fa-box-archive',
      ],
      [
        'app' => $this->app,
        'url' => 'mail/scheduled',
        'title' => $this->app->translate('Scheduled to send'),
        'icon' => 'fas fa-clock',
      ],
      [
        'app' => $this->app,
        'url' => 'mail/failed',
        'title' => $this->app->translate('Failed to send'),
        'icon' => 'fas fa-triangle-exclamation',
      ],
      [
        'app' => $this->app,
        'url' => 'mail/sent',
        'title' => $this->app->translate('Sent from Hubleto'),
        'icon' => 'fas fa-paper-plane',
      ],
    ];
  }

}