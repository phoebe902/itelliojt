<?php

namespace App\Support;

use App\Enums\UserRole;
use Illuminate\Support\Facades\Route;

/**
 * Pages that used to be separate sidebar entries, now shown as one sidebar item with tabs.
 */
class NavHubs
{
    /**
     * @return array<string, array{icon: string, items: array<int, array{label: string, route: string}>}>
     */
    public static function forRole(?UserRole $role): array
    {
        $staff = in_array($role, [UserRole::Administrator, UserRole::Coordinator, UserRole::FacultySupervisor], true);
        if (! $staff) {
            return [];
        }

        $placement = [
            ['label' => 'Placements',   'route' => 'placements.index'],
            ['label' => 'Applications', 'route' => 'applications.index'],
            ['label' => 'Requirements', 'route' => 'requirements.index'],
        ];
        if ($role !== UserRole::FacultySupervisor) {
            $placement[] = ['label' => 'Completion', 'route' => 'completion.index'];
        }

        $insights = [
            ['label' => 'Monitoring',         'route' => 'monitoring.index', 'match' => ['monitoring.index', 'monitoring-reports.index']],
            ['label' => 'Reports',            'route' => 'reports.index'],
            ['label' => 'Analytics',          'route' => 'analytics.index'],
        ];

        $hubs = [
            'Placement' => ['icon' => 'companies', 'items' => $placement],
            'Insights'  => ['icon' => 'analytics', 'items' => $insights],
        ];

        // Administrators do not get the Insights pages in their menu
        if ($role === UserRole::Administrator) {
            unset($hubs['Insights']);
        }

        foreach ($hubs as $name => $hub) {
            $hubs[$name]['items'] = array_values(array_filter($hub['items'], fn ($i) => Route::has($i['route'])));
        }

        return array_filter($hubs, fn ($h) => count($h['items']) > 0);
    }

    /** Name of the hub that owns a route, if any. */
    public static function hubOf(string $route, array $hubs): ?string
    {
        foreach ($hubs as $name => $hub) {
            foreach ($hub['items'] as $item) {
                if (in_array($route, $item['match'] ?? [$item['route']], true)) {
                    return $name;
                }
            }
        }

        return null;
    }

    /** The hub the current request belongs to, if any. */
    public static function current(?UserRole $role): ?array
    {
        foreach (self::forRole($role) as $name => $hub) {
            foreach ($hub['items'] as $item) {
                if (collect($item['match'] ?? [$item['route']])->contains(fn ($r) => request()->routeIs($r . '*'))) {
                    return ['name' => $name] + $hub;
                }
            }
        }

        return null;
    }
}
