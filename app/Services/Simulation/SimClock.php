<?php

namespace App\Services\Simulation;

use App\Models\SimState;
use Carbon\CarbonImmutable;

/**
 * Maps real time onto the replayed year 2006.
 *
 * The clock is anchored at the first tick: [real_start .. real_end] compresses
 * linearly onto [sim_start .. sim_end], so generated activity is always stamped
 * inside calendar-2006 (JST) and the campaign ends exactly at sim year-end.
 */
class SimClock
{
    public const JST = 'Asia/Tokyo';

    /** @var array{realStart: CarbonImmutable, realEnd: CarbonImmutable, simStart: CarbonImmutable, simEnd: CarbonImmutable}|null */
    private ?array $bounds = null;

    public function __construct(
        private string $stateKey = 'clock',
    ) {}

    /**
     * Load and cache the clock bounds on first use so resolving SimClock via DI
     * does not query the database when the simulation is disabled.
     *
     * @return array{realStart: CarbonImmutable, realEnd: CarbonImmutable, simStart: CarbonImmutable, simEnd: CarbonImmutable}
     */
    private function bounds(): array
    {
        if ($this->bounds !== null) {
            return $this->bounds;
        }

        $epoch = $this->ensureEpoch();

        return $this->bounds = [
            'realStart' => CarbonImmutable::parse($epoch['real_start']),
            'realEnd' => CarbonImmutable::parse($epoch['real_end']),
            'simStart' => CarbonImmutable::parse($epoch['sim_start']),
            'simEnd' => CarbonImmutable::parse($epoch['sim_end']),
        ];
    }

    /**
     * Lazily persist the clock epoch so every process shares one timeline.
     *
     * @return array<string, string>
     */
    private function ensureEpoch(): array
    {
        $epoch = SimState::get($this->stateKey);
        if ($epoch !== null) {
            return $epoch;
        }

        $epoch = [
            'real_start' => CarbonImmutable::now()->toIso8601String(),
            'real_end' => CarbonImmutable::parse(config('engawa.simulation.real_end'), self::JST)->toIso8601String(),
            'sim_start' => CarbonImmutable::parse(config('engawa.simulation.sim_start'), self::JST)->toIso8601String(),
            'sim_end' => CarbonImmutable::parse(config('engawa.simulation.sim_end'), self::JST)->toIso8601String(),
        ];
        SimState::put($this->stateKey, $epoch);

        return $epoch;
    }

    public function realEnd(): CarbonImmutable
    {
        return $this->bounds()['realEnd'];
    }

    /** True once the real-time campaign window has passed. */
    public function ended(?CarbonImmutable $realNow = null): bool
    {
        return ($realNow ?? CarbonImmutable::now())->gte($this->bounds()['realEnd']);
    }

    /** The current simulated instant (JST), clamped into the 2006 window. */
    public function now(?CarbonImmutable $realNow = null): CarbonImmutable
    {
        return $this->at($realNow ?? CarbonImmutable::now());
    }

    /** Convert a real instant into the simulated 2006 timeline (JST). */
    public function at(CarbonImmutable $real): CarbonImmutable
    {
        $bounds = $this->bounds();
        $realSeconds = max(1, $bounds['realStart']->diffInSeconds($bounds['realEnd'], false));
        $simSeconds = $bounds['simStart']->diffInSeconds($bounds['simEnd'], false);

        $elapsed = $bounds['realStart']->diffInSeconds($real, false);
        $elapsed = max(0, min($elapsed, $realSeconds));

        return $bounds['simStart']->addSeconds((int) round($simSeconds * $elapsed / $realSeconds));
    }

    /**
     * A timestamp slightly behind sim-now for organic-looking posting times.
     * Clamped to sim_start so generated content never leaves the 2006 window.
     */
    public function recentAt(int $maxBackMinutes = 40): CarbonImmutable
    {
        $at = $this->now()->subMinutes(random_int(0, $maxBackMinutes));
        $simStart = $this->bounds()['simStart'];

        return $at->lt($simStart) ? $simStart : $at;
    }
}
