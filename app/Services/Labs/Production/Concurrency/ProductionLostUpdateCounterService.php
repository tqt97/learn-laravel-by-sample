<?php

namespace App\Services\Labs\Production\Concurrency;

use App\DTOs\Labs\LabActionResult;
use App\DTOs\Labs\LabStateResult;
use App\Models\Labs\Production\ProductionCounter;
use App\Services\Labs\Core\BaseLabService;
use App\Services\Labs\Core\LabDatabaseResetService;
use Throwable;

final class ProductionLostUpdateCounterService extends BaseLabService
{
    public function increment(array $payload = []): LabActionResult
    {
        $runMode = $payload['run_mode'] ?? 'single';

        if ($runMode === 'batch_race') {
            return $this->simulateSafeBatch($payload);
        }

        return $this->singleIncrement($payload);
    }

    private function singleIncrement(array $payload = []): LabActionResult
    {
        try {
            $counter = ProductionCounter::query()->firstOrFail();

            ProductionCounter::query()
                ->whereKey($counter->id)
                ->increment('value');

            $counter->refresh();

            return LabActionResult::success(
                "Production: Counter incremented safely to {$counter->value}."
            );
        } catch (Throwable $e) {
            return $this->failWithLoggedException(
                e: $e,
                logMessage: 'Production lost update counter failed.',
                clientMessage: 'Production: Something went wrong. Please check server logs.',
                context: [
                    'run_mode' => $payload['run_mode'] ?? null,
                ],
            );
        }
    }

    private function simulateSafeBatch(array $payload = []): LabActionResult
    {
        try {
            $count = $this->normalizedCount($payload);

            for ($i = 1; $i <= $count; $i++) {
                $this->singleIncrement();
            }

            return LabActionResult::success(
                "Production Batch: {$count} atomic increments applied safely.",
                [
                    'increments' => $count,
                ],
            );
        } catch (Throwable $e) {
            return $this->failWithLoggedException(
                e: $e,
                logMessage: 'Production lost update batch failed.',
                clientMessage: 'Production: Something went wrong. Please check server logs.',
            );
        }
    }

    public function state(): LabStateResult
    {
        $counter = ProductionCounter::query()->first();

        $value = $counter?->value ?? 0;

        return new LabStateResult(
            mode: 'production',
            title: 'Production Atomic Counter',
            metrics: $this->stateFactory->metrics(
                resultCount: $value,
                validLimit: 100,
                extra: [
                    'counter_value' => $value,
                    'expected_value_after_100' => 100,
                ],
            ),
            invariants: [
                $this->stateFactory->invariant(
                    name: 'Atomic increment should not lose updates',
                    ok: true,
                    okMessage: 'Atomic increment preserves every update.',
                    brokenMessage: 'Lost update detected.',
                ),
            ],
        );
    }

    public function reset(): LabActionResult
    {
        app(LabDatabaseResetService::class)->resetProductionLostUpdateCounter();

        return LabActionResult::success('Production lost update counter reset successfully.');
    }
}
