<?php

namespace Hubleto\App\Community\Automat\Interfaces;

interface AutomatEvaluatorInterface
{
  public function matches(array $arguments): bool;
}
