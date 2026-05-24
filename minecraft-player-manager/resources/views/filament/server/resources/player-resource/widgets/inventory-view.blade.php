@php
    $inventory = $getState() ?? [];
    $mcVersion = env('MC_PLAYER_MANAGER_MC_VERSION', '1.21.1');
    $assetBase  = "https://raw.githubusercontent.com/InventivetalentDev/minecraft-assets/refs/heads/{$mcVersion}/assets/minecraft/textures/item";
    $blockBase  = "https://raw.githubusercontent.com/InventivetalentDev/minecraft-assets/refs/heads/{$mcVersion}/assets/minecraft/textures/block";
    $neroBase = 'https://mc.nerothe.com/img/1.21.11';
    $latestItemBase  = 'https://raw.githubusercontent.com/InventivetalentDev/minecraft-assets/refs/heads/latest/assets/minecraft/textures/item';
    $latestBlockBase = 'https://raw.githubusercontent.com/InventivetalentDev/minecraft-assets/refs/heads/latest/assets/minecraft/textures/block';

    $getItem = function ($slot) use ($inventory) {
        foreach ($inventory as $item) {
            // Some NBT parsers use `Slot` (capital S). Be tolerant.
            $itemSlot = $item['slot'] ?? $item['Slot'] ?? null;
            if ($itemSlot !== null && (int) $itemSlot === (int) $slot) {
                return $item;
            }
        }

        return null;
    };



    // Try multiple slot ids (NBT vs Bukkit/Spigot vs unsigned-byte representations)
    $getFirstItem = function (array $possibleSlots) use ($getItem) {
        foreach ($possibleSlots as $s) {
            $found = $getItem($s);
            if ($found) {
                return $found;
            }
        }

        return null;
    };
@endphp

{{-- Inline JS variables so the fallback chain has the right URLs --}}
<script>
    window._mcAssetBase  = @json($assetBase);
    window._mcBlockBase  = @json($blockBase);
    window._mcLatestItemBase  = @json($latestItemBase);
    window._mcLatestBlockBase = @json($latestBlockBase);
    window._mcNeroBase        = @json($neroBase);
</script>

<div class="inv-wrapper p-4 border border-gray-200 dark:border-white/10 rounded-xl bg-gray-50 dark:bg-white/5 w-fit max-w-full text-gray-900 dark:text-white">
    
    <div class="flex flex-col gap-2 shrink-0">
        @for ($row = 0; $row < 3; $row++)
            <div class="flex gap-2 slot-row">
                @for ($col = 0; $col < 9; $col++)
                    @php 
                        $slotId = 9 + ($row * 9) + $col;
                        $item = $getItem($slotId);
                    @endphp
                    <div class="inv-slot relative flex items-center justify-center bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-md shadow-sm transition hover:ring-2 hover:ring-primary-500 hover:border-primary-500 group shrink-0"
                         title="{{ $item['custom_name'] ?? $item['name'] ?? $item['id'] ?? 'Empty' }}">
                        @if ($item)
                            @php $itemId = str_replace('minecraft:', '', $item['id']); @endphp
                            <img src="{{ $assetBase }}/{{ $itemId }}.png"
                                 data-itemid="{{ $itemId }}"
                                 class="inv-img rendering-pixelated"
                                 onerror="mcImgFallback(this)" />
                            @if (($item['count'] ?? 1) > 1)
                                <span class="inv-count absolute bottom-0 right-0 font-bold px-1 pt-0.5 rounded-tl-sm shadow-sm leading-none">
                                    {{ $item['count'] }}
                                </span>
                            @endif
                            <div class="absolute bottom-full mb-1 hidden group-hover:block z-20 whitespace-normal max-w-xs bg-gray-900 text-white text-xs px-2 py-1 rounded shadow-lg ring-1 ring-white/10 leading-tight">
                                <div class="font-semibold {{ isset($item['custom_name']) ? 'text-yellow-200' : 'text-white' }}">{{ $item['custom_name'] ?? $item['name'] ?? $item['id'] }}</div>
                                <div class="text-gray-300">minecraft:{{ str_replace('minecraft:', '', $item['id'] ?? '') }}</div>

                                @if (!empty($item['lore'] ?? []))
                                    @foreach ($item['lore'] as $line)
                                        <div class="text-fuchsia-300 italic">{{ $line }}</div>
                                    @endforeach
                                @endif

                                @if (!empty($item['enchants'] ?? []))
                                    @foreach ($item['enchants'] as $line)
                                        <div class="text-blue-300">{{ $line }}</div>
                                    @endforeach
                                @endif
                            </div>
                        @endif
                    </div>
                @endfor
            </div>
        @endfor

        <div class="flex gap-2 mt-2 slot-row">
            @for ($col = 0; $col < 9; $col++)
                @php 
                    $item = $getItem($col);
                @endphp
                <div class="inv-slot relative flex items-center justify-center bg-white dark:bg-gray-800 border-2 border-gray-300 dark:border-gray-600 rounded-md shadow-sm transition hover:ring-2 hover:ring-primary-500 hover:border-primary-500 group shrink-0"
                     title="{{ $item['custom_name'] ?? $item['name'] ?? $item['id'] ?? 'Empty' }}">
                    @if ($item)
                        @php $itemId = str_replace('minecraft:', '', $item['id']); @endphp
                        <img src="{{ $assetBase }}/{{ $itemId }}.png"
                             data-itemid="{{ $itemId }}"
                             class="inv-img rendering-pixelated"
                             onerror="mcImgFallback(this)" />
                        @if (($item['count'] ?? 1) > 1)
                            <span class="inv-count absolute bottom-0 right-0 font-bold px-1 pt-0.5 rounded-tl-sm shadow-sm leading-none">
                                {{ $item['count'] }}
                            </span>
                        @endif
                        <div class="absolute bottom-full mb-1 hidden group-hover:block z-20 whitespace-normal max-w-xs bg-gray-900 text-white text-xs px-2 py-1 rounded shadow-lg ring-1 ring-white/10 leading-tight">
                                <div class="font-semibold {{ isset($item['custom_name']) ? 'text-yellow-200' : 'text-white' }}">{{ $item['custom_name'] ?? $item['name'] ?? $item['id'] }}</div>
                                <div class="text-gray-300">minecraft:{{ str_replace('minecraft:', '', $item['id'] ?? '') }}</div>

                                @if (!empty($item['lore'] ?? []))
                                    @foreach ($item['lore'] as $line)
                                        <div class="text-fuchsia-300 italic">{{ $line }}</div>
                                    @endforeach
                                @endif

                                @if (!empty($item['enchants'] ?? []))
                                    @foreach ($item['enchants'] as $line)
                                        <div class="text-blue-300">{{ $line }}</div>
                                    @endforeach
                                @endif

                            </div>
                    @endif
                </div>
            @endfor
        </div>
    </div>

    <div class="inv-armor flex gap-2 border-gray-200 dark:border-white/10 shrink-0">
        @php
            $armorSlots = [
                'helmet' => [103, 39],
                'chestplate' => [102, 38],
                'leggings' => [101, 37],
                'boots' => [100, 36],
            ];
        @endphp

        @foreach ($armorSlots as $placeholder => $possibleSlots)
            @php
                $item = $getFirstItem($possibleSlots);
            @endphp
            <div class="inv-slot relative flex items-center justify-center bg-gray-100 dark:bg-gray-900 border border-gray-300 dark:border-gray-700 rounded-md shadow-inner group shrink-0"
                 title="{{ $item['custom_name'] ?? $item['name'] ?? $item['id'] ?? ucfirst($placeholder) }}">
                @if ($item)
                    @php $itemId = str_replace('minecraft:', '', $item['id']); @endphp
                    <img src="{{ $assetBase }}/{{ $itemId }}.png"
                         data-itemid="{{ $itemId }}"
                         class="inv-img rendering-pixelated"
                         onerror="mcImgFallback(this)" />
                    <div class="absolute bottom-full mb-1 hidden group-hover:block z-20 whitespace-normal max-w-xs bg-gray-900 text-white text-xs px-2 py-1 rounded shadow-lg ring-1 ring-white/10 leading-tight">
                        <div class="font-semibold {{ isset($item['custom_name']) ? 'text-yellow-200' : 'text-white' }}">{{ $item['custom_name'] ?? $item['name'] ?? $item['id'] }}</div>
                        <div class="text-gray-300">minecraft:{{ str_replace('minecraft:', '', $item['id'] ?? '') }}</div>

                        @if (!empty($item['lore'] ?? []))
                            @foreach ($item['lore'] as $line)
                                <div class="text-fuchsia-300 italic">{{ $line }}</div>
                            @endforeach
                        @endif

                        @if (!empty($item['enchants'] ?? []))
                            @foreach ($item['enchants'] as $line)
                                <div class="text-blue-300">{{ $line }}</div>
                            @endforeach
                        @endif
                    </div>
                @else
                   <span class="text-gray-300 dark:text-gray-600 text-xs text-center leading-none opacity-50">{{ substr($placeholder, 0, 1) }}</span>
                @endif
            </div>
        @endforeach

        <div class="inv-slot relative flex items-center justify-center ml-2 offhand-slot bg-gray-100 dark:bg-gray-900 border border-gray-300 dark:border-gray-700 rounded-md shadow-inner group shrink-0"
             title="Offhand">
            @php $item = $getFirstItem([-106, 150, 40]); @endphp
             @if ($item)
                 @php $itemId = str_replace('minecraft:', '', $item['id']); @endphp
                 <img src="{{ $assetBase }}/{{ $itemId }}.png"
                      data-itemid="{{ $itemId }}"
                      class="inv-img rendering-pixelated"
                      onerror="mcImgFallback(this)" />
                 @if (($item['count'] ?? 1) > 1)
                     <span class="inv-count absolute bottom-0 right-0 font-bold px-1 pt-0.5 rounded-tl-sm shadow-sm leading-none">
                         {{ $item['count'] }}
                     </span>
                 @endif
                 <div class="absolute bottom-full mb-1 hidden group-hover:block z-20 whitespace-normal max-w-xs bg-gray-900 text-white text-xs px-2 py-1 rounded shadow-lg ring-1 ring-white/10 leading-tight">
                     <div class="font-semibold {{ isset($item['custom_name']) ? 'text-yellow-200' : 'text-white' }}">{{ $item['custom_name'] ?? $item['name'] ?? $item['id'] }}</div>
                     <div class="text-gray-300">minecraft:{{ str_replace('minecraft:', '', $item['id'] ?? '') }}</div>

                     @if (!empty($item['lore'] ?? []))
                         @foreach ($item['lore'] as $line)
                             <div class="text-fuchsia-300 italic">{{ $line }}</div>
                         @endforeach
                     @endif

                     @if (!empty($item['enchants'] ?? []))
                         @foreach ($item['enchants'] as $line)
                             <div class="text-blue-300">{{ $line }}</div>
                         @endforeach
                     @endif
                 </div>
            @else
                <span class="inv-off-text text-gray-400 font-medium">OFF</span>
            @endif
        </div>
    </div>
</div>

<script>
    function mcImgFallback(el) {
        var id      = el.dataset.itemid;
        var tried   = el.dataset.tried || '';
        var barrier = window._mcAssetBase + '/barrier.png';

        if (!tried.includes('block')) {
            el.dataset.tried = tried + ' block';
            el.onerror = function() { mcImgFallback(el); };
            el.src = window._mcBlockBase + '/' + id + '.png';
        } else if (!tried.includes('latestitem')) {
            el.dataset.tried = tried + ' latestitem';
            el.onerror = function() { mcImgFallback(el); };
            el.src = window._mcLatestItemBase + '/' + id + '.png';
        } else if (!tried.includes('latestblock')) {
            el.dataset.tried = tried + ' latestblock';
            el.onerror = function() { mcImgFallback(el); };
            el.src = window._mcLatestBlockBase + '/' + id + '.png';
        } else if (!tried.includes('nero')) {
            el.dataset.tried = tried + ' nero';
            el.onerror = function() { mcImgFallback(el); };
            el.src = window._mcNeroBase + '/minecraft_' + id + '.png';
        } else {
            el.onerror = null;
            el.src = barrier;
        }
    }
</script>

<style>
    .inv-wrapper {
        display: flex;
        flex-direction: row;
        align-items: flex-start;
        gap: 1rem; /* gap-4 */
        overflow: visible;
    }
    .inv-slot {
        width: 2.5rem; /* w-10 */
        height: 2.5rem; /* h-10 */
    }
    .inv-img {
        width: 1.75rem; /* w-7 */
        height: 1.75rem; /* h-7 */
    }
    .inv-count {
        font-size: 9px;
        color: #1f2937; /* gray-800 */
        background-color: #e5e7eb; /* gray-200 */
    }
    .dark .inv-count {
        color: #ffffff;
        background-color: rgba(0, 0, 0, 0.6);
    }
    .inv-off-text {
        font-size: 10px;
    }
    .inv-armor {
        flex-direction: column;
        padding-left: 1rem; /* pl-4 */
        border-left-width: 1px; /* border-l */
    }
    .offhand-slot {
        margin-top: 0.5rem; /* mt-2 */
        margin-left: 0;
    }
    .slot-row {
        gap: 0.5rem; /* gap-2 */
    }

    @media (max-width: 640px) {
        .inv-wrapper {
            flex-direction: column;
            align-items: center;
            gap: 0.5rem; /* gap-2 */
            overflow-x: auto;
            padding: 0.75rem; /* p-3 */
        }
        .inv-slot {
            width: 2rem; /* w-8 */
            height: 2rem; /* h-8 */
        }
        .inv-img {
            width: 1.5rem; /* w-6 */
            height: 1.5rem; /* h-6 */
        }
        .inv-count {
            font-size: 8px;
        }
        .inv-off-text {
            font-size: 8px;
        }
        .inv-armor {
            flex-direction: row;
            padding-left: 0;
            border-left-width: 0;
            padding-top: 0.5rem; /* pt-2 */
            border-top-width: 1px; /* border-t */
            margin-top: 0.5rem; /* mt-2 */
            justify-content: center;
            width: 100%;
        }
        .offhand-slot {
            margin-top: 0;
            margin-left: 0.5rem;
        }
        .slot-row {
            gap: 0.25rem; /* gap-1 */
        }
    }

    .rendering-pixelated {
        image-rendering: pixelated;
        image-rendering: -moz-crisp-edges;
        image-rendering: crisp-edges;
    }
</style>
