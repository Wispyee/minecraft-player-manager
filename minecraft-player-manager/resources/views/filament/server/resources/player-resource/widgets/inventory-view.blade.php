@php
    $inventory = $getState() ?? [];
    $mcVersion = env('MC_PLAYER_MANAGER_MC_VERSION', '1.21.1');
    $assetBase  = "https://raw.githubusercontent.com/InventivetalentDev/minecraft-assets/refs/heads/{$mcVersion}/assets/minecraft/textures/item";
    $blockBase  = "https://raw.githubusercontent.com/InventivetalentDev/minecraft-assets/refs/heads/{$mcVersion}/assets/minecraft/textures/block";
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


    // Alias map: item ID -> texture filename (for known mismatches)
    $textureAliases = [
        // Dirt path renamed from grass_path in 1.17
        'dirt_path'              => 'grass_path_top',

        // TNT
        'tnt'                    => 'tnt_side',

        // Anvil
        'anvil'                  => 'anvil_top',
        'chipped_anvil'          => 'chipped_anvil_top',
        'damaged_anvil'          => 'damaged_anvil_top',

        // Grass/dirt variants
        'grass_block'            => 'grass_block_top',
        'mycelium'               => 'mycelium_top',
        'podzol'                 => 'podzol_top',
        'farmland'               => 'farmland_moist',
        'snow'                   => 'snow',

        // Logs (use side texture)
        'oak_log'                => 'oak_log',
        'spruce_log'             => 'spruce_log',
        'birch_log'              => 'birch_log',
        'jungle_log'             => 'jungle_log',
        'acacia_log'             => 'acacia_log',
        'dark_oak_log'           => 'dark_oak_log',
        'mangrove_log'           => 'mangrove_log',
        'cherry_log'             => 'cherry_log',
        'bamboo_block'           => 'bamboo_block_side',
        'crimson_stem'           => 'crimson_stem',
        'warped_stem'            => 'warped_stem',

        // Stripped logs
        'stripped_oak_log'       => 'stripped_oak_log',
        'stripped_spruce_log'    => 'stripped_spruce_log',
        'stripped_birch_log'     => 'stripped_birch_log',
        'stripped_jungle_log'    => 'stripped_jungle_log',
        'stripped_acacia_log'    => 'stripped_acacia_log',
        'stripped_dark_oak_log'  => 'stripped_dark_oak_log',
        'stripped_mangrove_log'  => 'stripped_mangrove_log',
        'stripped_cherry_log'    => 'stripped_cherry_log',

        // Quartz
        'quartz_block'           => 'quartz_block_side',
        'chiseled_quartz_block'  => 'chiseled_quartz_block',
        'quartz_pillar'          => 'quartz_pillar',
        'smooth_quartz'          => 'quartz_block_bottom',

        // Sandstone
        'sandstone'              => 'sandstone',
        'chiseled_sandstone'     => 'chiseled_sandstone',
        'cut_sandstone'          => 'cut_sandstone',
        'smooth_sandstone'       => 'smooth_sandstone',
        'red_sandstone'          => 'red_sandstone',
        'chiseled_red_sandstone' => 'chiseled_red_sandstone',
        'cut_red_sandstone'      => 'cut_red_sandstone',
        'smooth_red_sandstone'   => 'smooth_red_sandstone',

        // Stone variants
        'stone_bricks'           => 'stone_bricks',
        'mossy_stone_bricks'     => 'mossy_stone_bricks',
        'cracked_stone_bricks'   => 'cracked_stone_bricks',
        'chiseled_stone_bricks'  => 'chiseled_stone_bricks',
        'smooth_stone'           => 'smooth_stone',

        // Nether
        'nether_bricks'          => 'nether_bricks',
        'red_nether_bricks'      => 'red_nether_bricks',
        'chiseled_nether_bricks' => 'chiseled_nether_bricks',
        'cracked_nether_bricks'  => 'cracked_nether_bricks',
        'netherrack'             => 'netherrack',
        'nether_wart_block'      => 'nether_wart_block',
        'shroomlight'            => 'shroomlight',
        'soul_sand'              => 'soul_sand',
        'soul_soil'              => 'soul_soil',
        'basalt'                 => 'basalt_side',
        'polished_basalt'        => 'polished_basalt_side',
        'blackstone'             => 'blackstone',
        'gilded_blackstone'      => 'gilded_blackstone',
        'polished_blackstone'    => 'polished_blackstone',
        'polished_blackstone_bricks' => 'polished_blackstone_bricks',
        'cracked_polished_blackstone_bricks' => 'cracked_polished_blackstone_bricks',
        'chiseled_polished_blackstone' => 'chiseled_polished_blackstone',

        // End
        'end_stone'              => 'end_stone',
        'end_stone_bricks'       => 'end_stone_bricks',
        'purpur_block'           => 'purpur_block',
        'purpur_pillar'          => 'purpur_pillar_side',

        // Deepslate
        'deepslate'              => 'deepslate_top',
        'cobbled_deepslate'      => 'cobbled_deepslate',
        'polished_deepslate'     => 'polished_deepslate',
        'chiseled_deepslate'     => 'chiseled_deepslate',
        'deepslate_bricks'       => 'deepslate_bricks',
        'cracked_deepslate_bricks' => 'cracked_deepslate_bricks',
        'deepslate_tiles'        => 'deepslate_tiles',
        'cracked_deepslate_tiles' => 'cracked_deepslate_tiles',
        'reinforced_deepslate'   => 'reinforced_deepslate_top',

        // Copper
        'copper_block'           => 'copper_block',
        'exposed_copper'         => 'exposed_copper',
        'weathered_copper'       => 'weathered_copper',
        'oxidized_copper'        => 'oxidized_copper',
        'cut_copper'             => 'cut_copper',
        'exposed_cut_copper'     => 'exposed_cut_copper',
        'weathered_cut_copper'   => 'weathered_cut_copper',
        'oxidized_cut_copper'    => 'oxidized_cut_copper',

        // Prismarine
        'prismarine'             => 'prismarine',
        'prismarine_bricks'      => 'prismarine_bricks',
        'dark_prismarine'        => 'dark_prismarine',
        'sea_lantern'            => 'sea_lantern',

        // Functional blocks
        'crafting_table'         => 'crafting_table_front',
        'furnace'                => 'furnace_front_off',
        'blast_furnace'          => 'blast_furnace_front_off',
        'smoker'                 => 'smoker_front_off',
        'bookshelf'              => 'bookshelf',
        'chiseled_bookshelf'     => 'chiseled_bookshelf',
        'lectern'                => 'lectern_front',
        'enchanting_table'       => 'enchanting_table_side',
        'brewing_stand'          => 'brewing_stand',
        'cauldron'               => 'cauldron_side',
        'beacon'                 => 'beacon',
        'conduit'                => 'conduit',
        'bell'                   => 'bell_body',
        'loom'                   => 'loom_front',
        'cartography_table'      => 'cartography_table_front',
        'fletching_table'        => 'fletching_table_front',
        'smithing_table'         => 'smithing_table_front',
        'stonecutter'            => 'stonecutter_side',
        'grindstone'             => 'grindstone_side',
        'barrel'                 => 'barrel_side',
        'composter'              => 'composter_side',
        'chest'                  => 'oak_planks',
        'trapped_chest'          => 'oak_planks',
        'ender_chest'            => 'obsidian',
        'shulker_box'            => 'shulker_box',
        'dispenser'              => 'dispenser_front_horizontal',
        'dropper'                => 'dropper_front_horizontal',
        'hopper'                 => 'hopper_outside',
        'observer'               => 'observer_front',
        'piston'                 => 'piston_front',
        'sticky_piston'          => 'piston_front_sticky',
        'note_block'             => 'note_block',
        'jukebox'                => 'jukebox_side',
        'tnt'                    => 'tnt_side',
        'respawn_anchor'         => 'respawn_anchor_side0',
        'lodestone'              => 'lodestone_side',

        // Mud / tuff
        'mud_bricks'             => 'mud_bricks',
        'packed_mud'             => 'packed_mud',
        'tuff'                   => 'tuff',
        'tuff_bricks'            => 'tuff_bricks',
        'polished_tuff'          => 'polished_tuff',
        'chiseled_tuff'          => 'chiseled_tuff',
        'chiseled_tuff_bricks'   => 'chiseled_tuff_bricks',

        // Resin
        'resin_bricks'           => 'resin_bricks',
        'chiseled_resin_bricks'  => 'chiseled_resin_bricks',

        // Leaves (use generic)
        'oak_leaves'             => 'oak_leaves',
        'spruce_leaves'          => 'spruce_leaves',
        'birch_leaves'           => 'birch_leaves',
        'jungle_leaves'          => 'jungle_leaves',
        'acacia_leaves'          => 'acacia_leaves',
        'dark_oak_leaves'        => 'dark_oak_leaves',
        'mangrove_leaves'        => 'mangrove_leaves',
        'cherry_leaves'          => 'cherry_leaves',
        'azalea_leaves'          => 'azalea_leaves',
        'flowering_azalea_leaves' => 'flowering_azalea_leaves',

        // Glazed terracotta (top texture)
        'white_glazed_terracotta'      => 'white_glazed_terracotta',
        'orange_glazed_terracotta'     => 'orange_glazed_terracotta',
        'magenta_glazed_terracotta'    => 'magenta_glazed_terracotta',
        'light_blue_glazed_terracotta' => 'light_blue_glazed_terracotta',
        'yellow_glazed_terracotta'     => 'yellow_glazed_terracotta',
        'lime_glazed_terracotta'       => 'lime_glazed_terracotta',
        'pink_glazed_terracotta'       => 'pink_glazed_terracotta',
        'gray_glazed_terracotta'       => 'gray_glazed_terracotta',
        'light_gray_glazed_terracotta' => 'light_gray_glazed_terracotta',
        'cyan_glazed_terracotta'       => 'cyan_glazed_terracotta',
        'purple_glazed_terracotta'     => 'purple_glazed_terracotta',
        'blue_glazed_terracotta'       => 'blue_glazed_terracotta',
        'brown_glazed_terracotta'      => 'brown_glazed_terracotta',
        'green_glazed_terracotta'      => 'green_glazed_terracotta',
        'red_glazed_terracotta'        => 'red_glazed_terracotta',
        'black_glazed_terracotta'      => 'black_glazed_terracotta',

        // Stairs -> base material
        'oak_stairs'             => 'oak_planks',
        'spruce_stairs'          => 'spruce_planks',
        'birch_stairs'           => 'birch_planks',
        'jungle_stairs'          => 'jungle_planks',
        'acacia_stairs'          => 'acacia_planks',
        'dark_oak_stairs'        => 'dark_oak_planks',
        'mangrove_stairs'        => 'mangrove_planks',
        'cherry_stairs'          => 'cherry_planks',
        'bamboo_stairs'          => 'bamboo_planks',
        'bamboo_mosaic_stairs'   => 'bamboo_mosaic',
        'crimson_stairs'         => 'crimson_planks',
        'warped_stairs'          => 'warped_planks',
        'stone_stairs'           => 'stone',
        'smooth_stone_stairs'    => 'smooth_stone',
        'cobblestone_stairs'     => 'cobblestone',
        'mossy_cobblestone_stairs' => 'mossy_cobblestone',
        'stone_brick_stairs'     => 'stone_bricks',
        'mossy_stone_brick_stairs' => 'mossy_stone_bricks',
        'andesite_stairs'        => 'andesite',
        'polished_andesite_stairs' => 'polished_andesite',
        'diorite_stairs'         => 'diorite',
        'polished_diorite_stairs' => 'polished_diorite',
        'granite_stairs'         => 'granite',
        'polished_granite_stairs' => 'polished_granite',
        'brick_stairs'           => 'bricks',
        'prismarine_stairs'      => 'prismarine',
        'prismarine_brick_stairs' => 'prismarine_bricks',
        'dark_prismarine_stairs' => 'dark_prismarine',
        'nether_brick_stairs'    => 'nether_bricks',
        'red_nether_brick_stairs' => 'red_nether_bricks',
        'quartz_stairs'          => 'quartz_block_side',
        'smooth_quartz_stairs'   => 'quartz_block_bottom',
        'sandstone_stairs'       => 'sandstone',
        'smooth_sandstone_stairs' => 'smooth_sandstone',
        'red_sandstone_stairs'   => 'red_sandstone',
        'smooth_red_sandstone_stairs' => 'smooth_red_sandstone',
        'purpur_stairs'          => 'purpur_block',
        'end_stone_brick_stairs' => 'end_stone_bricks',
        'blackstone_stairs'      => 'blackstone',
        'polished_blackstone_stairs' => 'polished_blackstone',
        'polished_blackstone_brick_stairs' => 'polished_blackstone_bricks',
        'cut_copper_stairs'      => 'cut_copper',
        'exposed_cut_copper_stairs' => 'exposed_cut_copper',
        'weathered_cut_copper_stairs' => 'weathered_cut_copper',
        'oxidized_cut_copper_stairs' => 'oxidized_cut_copper',
        'waxed_cut_copper_stairs' => 'cut_copper',
        'waxed_exposed_cut_copper_stairs' => 'exposed_cut_copper',
        'waxed_weathered_cut_copper_stairs' => 'weathered_cut_copper',
        'waxed_oxidized_cut_copper_stairs' => 'oxidized_cut_copper',
        'mud_brick_stairs'       => 'mud_bricks',
        'tuff_stairs'            => 'tuff',
        'tuff_brick_stairs'      => 'tuff_bricks',
        'polished_tuff_stairs'   => 'polished_tuff',
        'cobbled_deepslate_stairs' => 'cobbled_deepslate',
        'polished_deepslate_stairs' => 'polished_deepslate',
        'deepslate_brick_stairs' => 'deepslate_bricks',
        'deepslate_tile_stairs'  => 'deepslate_tiles',
        'resin_brick_stairs'     => 'resin_bricks',

        // Slabs -> base material
        'oak_slab'               => 'oak_planks',
        'spruce_slab'            => 'spruce_planks',
        'birch_slab'             => 'birch_planks',
        'jungle_slab'            => 'jungle_planks',
        'acacia_slab'            => 'acacia_planks',
        'dark_oak_slab'          => 'dark_oak_planks',
        'mangrove_slab'          => 'mangrove_planks',
        'cherry_slab'            => 'cherry_planks',
        'bamboo_slab'            => 'bamboo_planks',
        'bamboo_mosaic_slab'     => 'bamboo_mosaic',
        'crimson_slab'           => 'crimson_planks',
        'warped_slab'            => 'warped_planks',
        'stone_slab'             => 'stone',
        'smooth_stone_slab'      => 'smooth_stone_slab',
        'cobblestone_slab'       => 'cobblestone',
        'mossy_cobblestone_slab' => 'mossy_cobblestone',
        'stone_brick_slab'       => 'stone_bricks',
        'mossy_stone_brick_slab' => 'mossy_stone_bricks',
        'andesite_slab'          => 'andesite',
        'polished_andesite_slab' => 'polished_andesite',
        'diorite_slab'           => 'diorite',
        'polished_diorite_slab'  => 'polished_diorite',
        'granite_slab'           => 'granite',
        'polished_granite_slab'  => 'polished_granite',
        'brick_slab'             => 'bricks',
        'sandstone_slab'         => 'sandstone',
        'smooth_sandstone_slab'  => 'smooth_sandstone',
        'red_sandstone_slab'     => 'red_sandstone',
        'smooth_red_sandstone_slab' => 'smooth_red_sandstone',
        'nether_brick_slab'      => 'nether_bricks',
        'red_nether_brick_slab'  => 'red_nether_bricks',
        'quartz_slab'            => 'quartz_block_side',
        'smooth_quartz_slab'     => 'quartz_block_bottom',
        'prismarine_slab'        => 'prismarine',
        'prismarine_brick_slab'  => 'prismarine_bricks',
        'dark_prismarine_slab'   => 'dark_prismarine',
        'purpur_slab'            => 'purpur_block',
        'end_stone_brick_slab'   => 'end_stone_bricks',
        'blackstone_slab'        => 'blackstone',
        'polished_blackstone_slab' => 'polished_blackstone',
        'polished_blackstone_brick_slab' => 'polished_blackstone_bricks',
        'cut_copper_slab'        => 'cut_copper',
        'mud_brick_slab'         => 'mud_bricks',
        'tuff_slab'              => 'tuff',
        'tuff_brick_slab'        => 'tuff_bricks',
        'polished_tuff_slab'     => 'polished_tuff',
        'cobbled_deepslate_slab' => 'cobbled_deepslate',
        'polished_deepslate_slab' => 'polished_deepslate',
        'deepslate_brick_slab'   => 'deepslate_bricks',
        'deepslate_tile_slab'    => 'deepslate_tiles',
        'resin_brick_slab'       => 'resin_bricks',

        // Walls -> base material
        'cobblestone_wall'       => 'cobblestone',
        'mossy_cobblestone_wall' => 'mossy_cobblestone',
        'stone_brick_wall'       => 'stone_bricks',
        'mossy_stone_brick_wall' => 'mossy_stone_bricks',
        'andesite_wall'          => 'andesite',
        'diorite_wall'           => 'diorite',
        'granite_wall'           => 'granite',
        'sandstone_wall'         => 'sandstone',
        'red_sandstone_wall'     => 'red_sandstone',
        'brick_wall'             => 'bricks',
        'prismarine_wall'        => 'prismarine',
        'nether_brick_wall'      => 'nether_bricks',
        'red_nether_brick_wall'  => 'red_nether_bricks',
        'end_stone_brick_wall'   => 'end_stone_bricks',
        'blackstone_wall'        => 'blackstone',
        'polished_blackstone_wall' => 'polished_blackstone',
        'polished_blackstone_brick_wall' => 'polished_blackstone_bricks',
        'mud_brick_wall'         => 'mud_bricks',
        'tuff_wall'              => 'tuff',
        'tuff_brick_wall'        => 'tuff_bricks',
        'polished_tuff_wall'     => 'polished_tuff',
        'cobbled_deepslate_wall' => 'cobbled_deepslate',
        'polished_deepslate_wall' => 'polished_deepslate',
        'deepslate_brick_wall'   => 'deepslate_bricks',
        'deepslate_tile_wall'    => 'deepslate_tiles',
        'resin_brick_wall'       => 'resin_bricks',
    ];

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
                            @php $rawId = str_replace('minecraft:', '', $item['id']);
                    $itemId = $textureAliases[$rawId] ?? $rawId; @endphp
                            <img src="{{ $assetBase }}/{{ $itemId }}.png"
                                 data-itemid="{{ $rawId }}" data-textureid="{{ $itemId }}"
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
                        @php $rawId = str_replace('minecraft:', '', $item['id']);
                    $itemId = $textureAliases[$rawId] ?? $rawId; @endphp
                        <img src="{{ $assetBase }}/{{ $itemId }}.png"
                             data-itemid="{{ $rawId }}" data-textureid="{{ $itemId }}"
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
                    @php $rawId = str_replace('minecraft:', '', $item['id']);
                    $itemId = $textureAliases[$rawId] ?? $rawId; @endphp
                    <img src="{{ $assetBase }}/{{ $itemId }}.png"
                         data-itemid="{{ $rawId }}" data-textureid="{{ $itemId }}"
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
                 @php $rawId = str_replace('minecraft:', '', $item['id']);
                    $itemId = $textureAliases[$rawId] ?? $rawId; @endphp
                 <img src="{{ $assetBase }}/{{ $itemId }}.png"
                      data-itemid="{{ $rawId }}" data-textureid="{{ $itemId }}"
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
        var id      = el.dataset.textureid; // aliased texture name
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
