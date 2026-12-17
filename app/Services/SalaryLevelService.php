<?php

namespace App\Services;

use App\Models\User;

/**
 * Works out where a member stands on the SKOPX 7 Level Growth Structure.
 *
 * Each row of the member's 10-wide team tree is one level: level N is
 * achieved when that row holds the required number of active members and
 * every level below it is also achieved.
 */
class SalaryLevelService
{
    public function __construct(private GenealogyService $genealogyService) {}

    /**
     * @return list<array{level: int, title: string, short: string, members: int, salary: int, color: string}>
     */
    public static function levels(): array
    {
        return config('skopx.salary_levels', []);
    }

    /**
     * Format a rupee amount with Indian digit grouping, e.g. ₹50,00,000.
     */
    public static function formatRupees(int $amount): string
    {
        $digits = (string) $amount;

        if (strlen($digits) > 3) {
            $lastThree = substr($digits, -3);
            $rest = substr($digits, 0, -3);
            $digits = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest).','.$lastThree;
        }

        return '₹'.$digits;
    }

    /**
     * Short label for large amounts, e.g. "50 Lakh"; null below one lakh.
     */
    public static function lakhLabel(int $amount): ?string
    {
        return $amount >= 100000 ? ($amount / 100000).' Lakh' : null;
    }

    /**
     * @return array{
     *     levels: list<array{level: int, title: string, short: string, members: int, salary: int, color: string, active_members: int, achieved: bool, progress: int}>,
     *     current: ?array{level: int, title: string, short: string, members: int, salary: int, color: string, active_members: int, achieved: bool, progress: int},
     *     next: ?array{level: int, title: string, short: string, members: int, salary: int, color: string, active_members: int, achieved: bool, progress: int},
     *     direct_active: int
     * }
     */
    public function standing(User $user): array
    {
        $activeByLevel = $this->activeMembersByLevel($user, count(self::levels()));

        $levels = [];
        $current = null;
        $next = null;
        $chainUnbroken = true;

        foreach (self::levels() as $level) {
            $activeMembers = min($activeByLevel[$level['level']] ?? 0, $level['members']);
            $achieved = $chainUnbroken && $activeMembers >= $level['members'];

            $entry = $level + [
                'active_members' => $activeMembers,
                'achieved' => $achieved,
                'progress' => (int) floor($activeMembers / $level['members'] * 100),
            ];

            if ($achieved) {
                $current = $entry;
            } elseif ($next === null) {
                $next = $entry;
                $chainUnbroken = false;
            }

            $levels[] = $entry;
        }

        return [
            'levels' => $levels,
            'current' => $current,
            'next' => $next,
            'direct_active' => $user->referrals()->where('status', User::STATUS_ACTIVE)->count(),
        ];
    }

    /**
     * Count active members on each row of the member's team tree.
     *
     * @return array<int, int> level number => active members on that row
     */
    private function activeMembersByLevel(User $user, int $maxLevel): array
    {
        $counts = [];

        foreach ($this->genealogyService->buildVisualPlacementTree($user) as $memberId => $node) {
            $level = $node['visual_depth'] - 1;

            if ($memberId === $user->id || $level > $maxLevel || $node['user']->status !== User::STATUS_ACTIVE) {
                continue;
            }

            $counts[$level] = ($counts[$level] ?? 0) + 1;
        }

        return $counts;
    }
}
