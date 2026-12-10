<?php

namespace Hubleto\App\Community\Automat\Interfaces;

interface AutomatActionInterface
{
  public function execute(array $arguments): void;
}
