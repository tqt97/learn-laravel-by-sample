<?php

namespace App\Services\Labs\Core\Scenarios\Concurrency;

use App\DTOs\Labs\LabActionResult;
use App\DTOs\Labs\LabStateResult;
use App\Enums\Labs\LabMode;
use App\Services\Labs\Core\Scenarios\BaseLabScenario;
use App\Services\Labs\Naive\Concurrency\NaiveLostUpdateCounterService;
use App\Services\Labs\Production\Concurrency\ProductionLostUpdateCounterService;

final class LostUpdateCounterScenario extends BaseLabScenario
{
    public function __construct(
        private readonly NaiveLostUpdateCounterService $naive,
        private readonly ProductionLostUpdateCounterService $production,
    ) {}

    public function key(): string
    {
        return 'lost-update-counter';
    }

    public function group(): string
    {
        return 'Concurrency';
    }

    public function part(): string
    {
        return 'Part 01';
    }

    public function order(): int
    {
        return 5;
    }

    protected function resetMethod(): string
    {
        return 'resetLostUpdateCounter';
    }

    public function action(LabMode $mode, array $payload = []): LabActionResult
    {
        return match ($mode) {
            LabMode::Naive => $this->naive->increment($payload),
            LabMode::Production => $this->production->increment($payload),
        };
    }

    public function state(LabMode $mode): LabStateResult
    {
        return match ($mode) {
            LabMode::Naive => $this->naive->state(),
            LabMode::Production => $this->production->state(),
        };
    }

    public function reset(LabMode $mode): LabActionResult
    {
        return match ($mode) {
            LabMode::Naive => $this->naive->reset(),
            LabMode::Production => $this->production->reset(),
        };
    }
}
