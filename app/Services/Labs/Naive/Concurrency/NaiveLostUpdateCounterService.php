<?php

namespace App\Services\Labs\Naive\Concurrency;

use App\DTOs\Labs\LabActionResult;
use App\DTOs\Labs\LabStateResult;
use App\Models\Labs\Naive\NaiveCounter;
use App\Services\Labs\Core\BaseLabService;
use App\Services\Labs\Core\LabDatabaseResetService;
use Throwable;

final class NaiveLostUpdateCounterService extends BaseLabService
{
    public function increment(array $payload = []): LabActionResult
    {
        $runMode = $payload['run_mode'] ?? 'single';

        if ($runMode === 'batch_race') {
            return $this->simulateLostUpdateBatch($payload);
        }

        return $this->singleIncrement($payload);
    }

    private function singleIncrement(array $payload = []): LabActionResult
    {
        try {
            $counter = NaiveCounter::query()->firstOrFail();

            $currentValue = $counter->value;

            usleep((int) ($payload['delay_microseconds'] ?? 300_000));

            $counter->update([
                'value' => $currentValue + 1,
            ]);

            return LabActionResult::success(
                "Naive: Counter updated from {$currentValue} to ".($currentValue + 1).'.'
            );
        } catch (Throwable $e) {
            return $this->failWithLoggedException(
                e: $e,
                logMessage: 'Naive lost update counter failed.',
                clientMessage: 'Naive: Something went wrong. Please check server logs.',
                context: [
                    'run_mode' => $payload['run_mode'] ?? null,
                ],
            );
        }
    }

    private function simulateLostUpdateBatch(array $payload = []): LabActionResult
    {
        try {
            $count = $this->normalizedCount($payload);

            $counter = NaiveCounter::query()->firstOrFail();

            $snapshotValue = $counter->value;

            /**
             * Deterministic lost-update simulation:
             * all simulated requests read the same old value,
             * then all try to write snapshot + 1.
             */
            for ($i = 1; $i <= $count; $i++) {
                $counter->update([
                    'value' => $snapshotValue + 1,
                ]);
            }

            return LabActionResult::success(
                "Naive Batch: {$count} requests read value={$snapshotValue}, but final value became ".($snapshotValue + 1).'.',
                [
                    'simulated_requests' => $count,
                    'expected_increment' => $count,
                    'actual_increment' => 1,
                    'lost_updates' => $count - 1,
                ],
            );
        } catch (Throwable $e) {
            return $this->failWithLoggedException(
                e: $e,
                logMessage: 'Naive lost update batch failed.',
                clientMessage: 'Naive: Something went wrong. Please check server logs.',
            );
        }
    }

    public function state(): LabStateResult
    {
        $counter = NaiveCounter::query()->first();

        $value = $counter?->value ?? 0;

        return new LabStateResult(
            mode: 'naive',
            title: 'Naive Lost Update',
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
                    name: 'Counter should equal number of successful increments',
                    ok: true,
                    okMessage: 'Run simulation to observe lost updates.',
                    brokenMessage: 'Lost update detected.',
                ),
            ],
        );
    }

    public function reset(): LabActionResult
    {
        app(LabDatabaseResetService::class)
            ->resetNaiveLostUpdateCounter();

        return LabActionResult::success('Naive lost update counter reset successfully.');
    }
}
