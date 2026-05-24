@php
    $record = $getRecord();
    $backups = $record->inventory_backups ?? [];

    $typeLabels = [
        'death'        => ['label' => 'Death',        'color' => 'bg-red-500'],
        'join'         => ['label' => 'Join',         'color' => 'bg-green-500'],
        'quit'         => ['label' => 'Quit',         'color' => 'bg-gray-400'],
        'world_change' => ['label' => 'World Change', 'color' => 'bg-blue-500'],
        'force_backup' => ['label' => 'Force Backup', 'color' => 'bg-yellow-500'],
    ];
@endphp

@if (empty($backups))
    <div class="text-sm text-gray-400 italic py-2">
        {{ __('minecraft-player-manager::messages.backups.none') }}
    </div>
@else
    <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-white/10">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 dark:bg-white/5 text-gray-500 dark:text-gray-400 text-xs uppercase tracking-wider">
                <tr>
                    <th class="px-4 py-3">{{ __('minecraft-player-manager::messages.backups.columns.type') }}</th>
                    <th class="px-4 py-3">{{ __('minecraft-player-manager::messages.backups.columns.timestamp') }}</th>
                    <th class="px-4 py-3">{{ __('minecraft-player-manager::messages.backups.columns.location') }}</th>
                    <th class="px-4 py-3">{{ __('minecraft-player-manager::messages.backups.columns.health') }}</th>
                    <th class="px-4 py-3">{{ __('minecraft-player-manager::messages.backups.columns.hunger') }}</th>
                    <th class="px-4 py-3">{{ __('minecraft-player-manager::messages.backups.columns.xp') }}</th>
                    <th class="px-4 py-3">{{ __('minecraft-player-manager::messages.backups.columns.reason') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                @foreach ($backups as $backup)
                    @php
                        $type = $backup['type'] ?? 'unknown';
                        $meta = $typeLabels[$type] ?? ['label' => ucfirst($type), 'color' => 'bg-gray-400'];
                        $ts = isset($backup['timestamp']) ? \Carbon\Carbon::createFromTimestamp((int) $backup['timestamp']) : null;
                        $x = isset($backup['location_x']) ? round($backup['location_x'], 1) : '?';
                        $y = isset($backup['location_y']) ? round($backup['location_y'], 1) : '?';
                        $z = isset($backup['location_z']) ? round($backup['location_z'], 1) : '?';
                        $world = $backup['location_world'] ?? '?';
                        $health = isset($backup['health']) ? round($backup['health'], 1) . '/20' : '?';
                        $hunger = isset($backup['hunger']) ? $backup['hunger'] . '/20' : '?';
                        $xp = isset($backup['xp']) ? round($backup['xp'], 1) : '?';
                        $reason = $backup['death_reason'] ?? null;
                    @endphp
                    <tr class="bg-white dark:bg-transparent hover:bg-gray-50 dark:hover:bg-white/5 transition">
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold text-white {{ $meta['color'] }}">
                                {{ $meta['label'] }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-gray-700 dark:text-gray-300 whitespace-nowrap">
                            @if ($ts)
                                <span title="{{ $ts->toDateTimeString() }}">{{ $ts->diffForHumans() }}</span>
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400 font-mono text-xs whitespace-nowrap">
                            {{ $world }}<br>{{ $x }}, {{ $y }}, {{ $z }}
                        </td>
                        <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ $health }}</td>
                        <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ $hunger }}</td>
                        <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ $xp }}</td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400 italic text-xs">
                            {{ $reason ?? '—' }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
