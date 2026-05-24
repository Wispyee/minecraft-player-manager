<?php


namespace KumaGames\GamePlayerManager\Services;

use App\Models\Server;
use Illuminate\Support\Facades\Log;
use KumaGames\GamePlayerManager\Services\Nbt\NbtService;

class MinecraftPlayerProvider implements GamePlayerService
{
    private NbtService $nbtService;

    public function __construct(?NbtService $nbtService = null)
    {
        $this->nbtService = $nbtService ?? new NbtService();
    }


    private function debugEnabled(): bool
    {
        return filter_var(env('MC_PLAYER_MANAGER_DEBUG', false), FILTER_VALIDATE_BOOLEAN);
    }

        private function logDebug(string $message, array $context = []): void
    {
        if ($this->debugEnabled()) {
            Log::debug($message, $context);
        }
    }


    public function sendRconCommand(string $serverId, string $command): ?string
    {
        $server = Server::where('uuid', $serverId)->first();
                if (!$server) {
            Log::error('Server not found for UUID.', ['server_uuid' => $serverId]);
            return null;
        }


        try {
                        $server->send($command);
            Log::info('Sent command to server.', ['server_uuid' => $serverId, 'command' => $command]);
            return 'Command sent';
 
                } catch (\Exception $e) {
            Log::error('Failed to send command to server.', [
                'server_uuid' => $serverId,
                'command' => $command,
                'error' => $e->getMessage(),
            ]);
            return null;
        }

    }

    public function getPlayers(string $serverId): array
    {
        // Use 'where' for UUID lookup and eager load allocation
        $server = Server::where('uuid', $serverId)->with('allocation')->first();
        if (!$server) {
            return [];
        }

        $allPlayers = [];

        /** @var \App\Repositories\Daemon\DaemonFileRepository $fileRepository */
        $fileRepository = app(\App\Repositories\Daemon\DaemonFileRepository::class);
        $fileRepository->setServer($server);

        // 1. Get List of OPs from ops.json
        $opNames = [];
        try {
            $opsContent = $fileRepository->getContent('ops.json');
            $ops = json_decode($opsContent, true);
            if (is_array($ops)) {
                foreach ($ops as $op) {
                    $name = $op['name'] ?? null;
                    if ($name) {
                        $lowerName = strtolower($name);
                        $opNames[$lowerName] = true;
                        // Add to all players list
                        if (!isset($allPlayers[$lowerName])) {
                            $allPlayers[$lowerName] = [
                                'id' => $name,
                                'name' => $name,
                                'online' => false,
                                'is_op' => true,
                                'is_banned' => false,
                            ];
                        } else {
                            $allPlayers[$lowerName]['is_op'] = true;
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            // Ignore file read errors
        }

        // 2. Get List of Banned Players from banned-players.json
        try {
            $bannedContent = $fileRepository->getContent('banned-players.json');
            $banned = json_decode($bannedContent, true);
            if (is_array($banned)) {
                foreach ($banned as $ban) {
                    $name = $ban['name'] ?? null;
                    if ($name) {
                        $lowerName = strtolower($name);
                        // Add to all players list
                        if (!isset($allPlayers[$lowerName])) {
                            $allPlayers[$lowerName] = [
                                'id' => $name,
                                'name' => $name,
                                'online' => false,
                                'is_op' => isset($opNames[$lowerName]),
                                'is_banned' => true,
                            ];
                        } else {
                            $allPlayers[$lowerName]['is_banned'] = true;
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            // Ignore file read errors
        }

        // 3. Get List of Known Players from usercache.json (Historical/Offline)
        try {
            $cacheContent = $fileRepository->getContent('usercache.json');
            // DEBUG: Check server.properties for RCON
            // try {
            //     $props = $fileRepository->getContent('server.properties');
            //     Log::info("DEBUG_SERVER_PROPS: " . substr($props, 0, 500));
            // } catch (\Exception $e) {
            //     Log::error("DEBUG_SERVER_PROPS_ERROR: " . $e->getMessage());
            // }

            $cachedPlayers = json_decode($cacheContent, true);
            if (is_array($cachedPlayers)) {
                foreach ($cachedPlayers as $player) {
                    $name = $player['name'] ?? null;
                    if ($name) {
                        $lowerName = strtolower($name);
                        // Add to all players list if not exists
                        // If exists, it means they are OP or Banned already, so we just skip updating status
                        if (!isset($allPlayers[$lowerName])) {
                            $allPlayers[$lowerName] = [
                                'id' => $name,
                                'name' => $name,
                                'online' => false,
                                'is_op' => isset($opNames[$lowerName]),
                                'is_banned' => false,
                            ];
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            // usercache.json might not exist on new servers
        }

        // 4. Online Players via Query
        $onlinePlayers = $this->getOnlinePlayersViaQuery($server);
        foreach ($onlinePlayers as $playerName) {
            $lowerName = strtolower($playerName);
            if (isset($allPlayers[$lowerName])) {
                $allPlayers[$lowerName]['online'] = true;
            } else {
                $allPlayers[$lowerName] = [
                    'id' => $playerName,
                    'name' => $playerName,
                    'online' => true,
                    'is_op' => isset($opNames[$lowerName]),
                    'is_banned' => false,
                ];
            }
        }

        return array_values($allPlayers);
    }

    private function getOnlinePlayersViaQuery(Server $server): array
    {
        $players = [];
        try {
            $ip = $server->allocation->alias ?? $server->allocation->ip;
            $port = $server->allocation->port;

             $socket = fsockopen("udp://$ip", $port, $errno, $errstr, 2);
             if ($socket) {
                 stream_set_timeout($socket, 2);
                 
                 // Request Challenge
                 $sessionId = rand(1, 99999999) & 0x0F0F0F0F;
                 $payload = pack('c', 0xFE) . pack('c', 0xFD) . pack('c', 0x09) . pack('N', $sessionId);
                 fwrite($socket, $payload);
                 
                 $response = fread($socket, 4096);
                 if ($response) {
                     $challengeStr = substr($response, 5);
                     $challengeStr = trim($challengeStr); 
                     $challenge = (int) $challengeStr;

                     // Full Stat Request
                     $payload2 = pack('c', 0xFE) . pack('c', 0xFD) . pack('c', 0x00) . 
                                 pack('N', $sessionId) . 
                                 pack('N', $challenge) . 
                                 pack('N', 0x00); 
                     
                     fwrite($socket, $payload2);
                     $fullResponse = fread($socket, 4096);
                     
                     if ($fullResponse) {
                         $body = substr($fullResponse, 16);
                         $split = explode("\x00\x01player_\x00\x00", $body);
                         
                         if (count($split) > 1) {
                            $playerSection = $split[1];
                            $rawPlayers = explode("\x00", $playerSection);

                            foreach ($rawPlayers as $playerName) {
                                if (!empty($playerName)) {
                                    $players[] = $playerName;
                                }
                            }
                        }
                     }
                 }
                 fclose($socket);
             }
        } catch (\Exception $e) {
            // Query failed
        }
        return $players;
    }

    public function getPlayerDetails(string $serverId, string $playerId): array
    {
        $server = Server::where('uuid', $serverId)->orWhere('uuid_short', $serverId)->first();
        if (!$server) return [];
        
        // Resolve UUID from Username early (Need UUID for stats file and UI)
        $uuid = null;
        /** @var \App\Repositories\Daemon\DaemonFileRepository $fileRepository */
        $fileRepository = app(\App\Repositories\Daemon\DaemonFileRepository::class);
        $fileRepository->setServer($server);
        
        try {
            $cacheContent = $fileRepository->getContent('usercache.json');
            $cache = json_decode($cacheContent, true);
            if (is_array($cache)) {
                foreach ($cache as $entry) {
                    if (strtolower($entry['name']) === strtolower($playerId)) {
                        $uuid = $entry['uuid'];
                        break;
                    }
                }
            }
        } catch (\Exception $e) { /* Ignore */ }

        $details = [
            'name' => $playerId,
            'uuid' => $uuid ?? 'Unknown',
            'status' => 'Offline', // Default
            'is_op' => false,
            'is_banned' => false,
            'raw_stats' => 'RCON disabled or unavailable.',
            'health' => null,
            'food' => null,
            'level' => null,
            'gamemode' => null,
            'inventory_summary' => null,
            'play_time' => null,
            'walk_distance' => null,
            'mobs_killed' => null,
            'deaths' => null,
            'inventory_backups' => $uuid ? $this->getInventoryBackups($uuid) : [],
        ];

        // Check OP status
        try {
            $opsContent = $fileRepository->getContent('ops.json');
            $ops = json_decode($opsContent, true);
            if (is_array($ops)) {
                foreach ($ops as $op) {
                    if (strtolower($op['name'] ?? '') === strtolower($playerId)) {
                        $details['is_op'] = true;
                        break;
                    }
                }
            }
        } catch (\Exception $e) { /* Ignore */ }

        // Check Banned status
        try {
            $bannedContent = $fileRepository->getContent('banned-players.json');
            $banned = json_decode($bannedContent, true);
            if (is_array($banned)) {
                foreach ($banned as $ban) {
                    if (strtolower($ban['name'] ?? '') === strtolower($playerId)) {
                        $details['is_banned'] = true;
                        break;
                    }
                }
            }
        } catch (\Exception $e) { /* Ignore */ }
        
        
        // 1. Get RCON Credentials
        $rconPort = null;
        $rconPassword = null;
        $enableRcon = false;

        try {
            $propsContent = $fileRepository->getContent('server.properties');
            
            // Regex Parsing for robustness
            if (preg_match('/^\s*enable-rcon\s*=\s*(true|false)/m', $propsContent, $m)) {
                $enableRcon = $m[1] === 'true';
            }
            if (preg_match('/^\s*rcon\.port\s*=\s*(\d+)/m', $propsContent, $m)) {
                $rconPort = (int)$m[1];
            }
            if (preg_match('/^\s*rcon\.password\s*=\s*(.*)$/m', $propsContent, $m)) {
                $rconPassword = trim($m[1]);
            } else {
                 // Debug why regex failed
                 $lines = explode("\n", $propsContent);
                 $passLine = array_values(array_filter($lines, fn($l) => str_contains($l, 'rcon.password')));
                                  $this->logDebug('DEBUG RCON PASSWORD LINE', ['lines' => $passLine]);

            }
            
        } catch (\Exception $e) {
            // Failed to read properties
        }

        $primaryHost = $server->allocation->alias ?? $server->allocation->ip;
        $hasPass = !empty($rconPassword);


        
        // Check setting
                $rconEnabled = filter_var(env('MC_PLAYER_MANAGER_RCON_ENABLED', false), FILTER_VALIDATE_BOOLEAN);

        $this->logDebug('RCON settings', [
            'server_uuid' => $server->uuid ?? $serverId,
            'enable_rcon_in_properties' => $enableRcon,
            'rcon_port' => $rconPort,
            'has_rcon_password' => $hasPass,
            'primary_host' => $primaryHost,
            'plugin_rcon_enabled_env' => $rconEnabled,
        ]);


        if (!$rconEnabled) {
             // Try to get status via Query even if RCON is disabled
             $onlinePlayers = $this->getOnlinePlayersViaQuery($server);
             $isOnline = false;
             foreach ($onlinePlayers as $p) {
                 if (strtolower($p) === strtolower($playerId)) {
                     $isOnline = true;
                     break;
                 }
             }
             
             $details['status'] = $isOnline ? 'Online' : 'Offline';
             $details['raw_stats'] = $isOnline 
                ? 'Online (RCON disabled)' 
                : 'Offline';

             // Always try NBT if RCON is disabled (User request)
             $nbtDetails = $this->getOfflineDetailsFromNbt($server, $uuid ?? $playerId);
             if ($nbtDetails) {
                 $details = array_merge($details, $nbtDetails);
                 $details['raw_stats'] = 'RconDisabled';
             }
        } elseif (!$enableRcon || !$rconPort || !$hasPass) {
            $details['raw_stats'] = 'RCON is not enabled in server.properties.';
            $details['status'] = 'Config Error';
        } else {
                         // 2. Connect RCON
            $hostsToTry = array_values(array_filter(array_unique([$primaryHost, '127.0.0.1', 'localhost'])));

            $connected = false;
            $connectedHost = null;
            $lastError = '';
            $rcon = null;

            foreach ($hostsToTry as $host) {
                if (empty($host)) {
                    continue;
                }

                                Log::info('RCON connect attempt', [
                    'server_uuid' => $server->uuid ?? $serverId,
                    'host' => $host,
                    'port' => $rconPort,
                ]);

                $rcon = new RconService($host, $rconPort, $rconPassword, 3);

                if ($rcon->connect()) {
                    $connected = true;
                    $connectedHost = $host;
                    break;
                }

                $lastError = $rcon->getLastError();
                                Log::warning('RCON connect failed', [
                    'server_uuid' => $server->uuid ?? $serverId,
                    'host' => $host,
                    'port' => $rconPort,
                    'error' => $lastError,
                ]);

            }

            if (!$connected || !$rcon) {
                $details['status'] = 'RCON Error';
                $details['raw_stats'] = $lastError ? "RCON connect failed: {$lastError}" : 'RCON connect failed.';
            } else {
                                Log::info('RCON connected', [
                    'server_uuid' => $server->uuid ?? $serverId,
                    'host' => $connectedHost,
                    'port' => $rconPort,
                ]);


                try {
                    // 3. Fetch Data Individually for robustness
                    $details['status'] = 'Online'; // Assume online if connected and commands work, will verify below

                    
                    // Helper to fetch and parse simpler numbers
                    $fetchInt = function($path) use ($rcon, $playerId) {
                        $res = $rcon->sendCommand("data get entity $playerId $path");
                        // Response: "<uuid> has the following entity data: 123" or just "123" depending on server
                        // Regex to grab the last number in the string
                        if (preg_match('/(-?\d+)[bfsdL]?$/', trim($res), $m)) return (int)$m[1];
                        return null;
                    };
                    $fetchFloat = function($path) use ($rcon, $playerId) {
                        $res = $rcon->sendCommand("data get entity $playerId $path");
                        if (preg_match('/([\d\.]+)[bfsdL]?$/', trim($res), $m)) return (float)$m[1];
                        return null;
                    };

                    // Health
                    // Try "Health" first, then "HealF"
                    $h = $fetchFloat('Health');
                    if ($h === null) $h = $fetchFloat('HealF'); // fallback
                    if ($h !== null) $details['health'] = $h;
                    
                    // Food
                    // Try "foodLevel" (camel), then "FoodLevel" (Pascal)
                    $f = $fetchInt('foodLevel');
                    if ($f === null) $f = $fetchInt('FoodLevel');
                    if ($f !== null) $details['food'] = $f;

                    // XP Level
                    $xl = $fetchInt('XpLevel'); 
                    if ($xl === null) $xl = $fetchInt('xpLevel');
                    if ($xl === null) {
                         // Fallback to XpTotal if level missing? No, that's different.
                         // Maybe "lev" (unlikely)
                    }
                    if ($xl !== null) $details['level'] = $xl;

                    // Gamemode
                    $gmVal = $fetchInt('playerGameType');
                    if ($gmVal !== null) {
                        $gmById = [0 => 'Survival', 1 => 'Creative', 2 => 'Adventure', 3 => 'Spectator'];
                        $details['gamemode'] = $gmById[$gmVal] ?? 'Unknown';
                    } else {
                        // Try "gamemode" just in case? Usually playerGameType
                    }

                    $inventory = [];
                    // RCON responses are limited (~4096 bytes). Query each slot by Slot selector to avoid truncation.
                    $maxItems = 36; // Hotbar (0-8) + main inventory (9-35)

                    $fallbackNameFromId = function (string $id): string {
                        $id = str_replace('minecraft:', '', $id);
                        return ucwords(str_replace('_', ' ', $id));
                    };

                    $decodeTextComponent = null;
                    $decodeTextComponent = function ($value) use (&$decodeTextComponent): ?string {
                        if ($value === null) {
                            return null;
                        }

                        // value may be a JSON object, a JSON-encoded string, or plain text.
                        if (is_array($value)) {
                            if (isset($value['text']) && is_string($value['text']) && $value['text'] !== '') {
                                return $value['text'];
                            }
                            // We can't localize translation keys here; fall back to a prettified id instead.
                            if (isset($value['translate']) && is_string($value['translate']) && $value['translate'] !== '') {
                                return null;
                            }
                            return null;
                        }

                        if (!is_string($value)) {
                            return null;
                        }

                        $value = trim($value);
                        if ($value === '') {
                            return null;
                        }

                        $decoded = json_decode($value, true);
                        if ($decoded !== null) {
                            $decodedName = $decodeTextComponent($decoded);
                            if ($decodedName !== null) {
                                return $decodedName;
                            }

                            // If it's a JSON string, json_decode returns a PHP string.
                            if (is_string($decoded) && $decoded !== '') {
                                // Might itself be JSON (double-encoded)
                                $decoded2 = json_decode($decoded, true);
                                if ($decoded2 !== null) {
                                    $decodedName2 = $decodeTextComponent($decoded2);
                                    if ($decodedName2 !== null) {
                                        return $decodedName2;
                                    }
                                }
                                return $decoded;
                            }
                        }

                        return $value;
                    };

                    $extractComponentTextFromSnbt = function (string $snbt, string $componentKey) use ($decodeTextComponent): ?string {
                        if (preg_match('/"minecraft:' . preg_quote($componentKey, '/') . '"\s*:\s*("(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\')/i', $snbt, $m)) {
                            $raw = trim($m[1]);
                            $raw = trim($raw, "\"'");
                            $decoded = $decodeTextComponent($raw);
                            return $decoded !== null && $decoded !== '' ? $decoded : null;
                        }

                        return null;
                    };

                    $extractCustomNameFromSnbt = function (string $snbt) use ($extractComponentTextFromSnbt): ?string {
                        return $extractComponentTextFromSnbt($snbt, 'custom_name');
                    };

                    $extractItemNameFromSnbt = function (string $snbt) use ($extractComponentTextFromSnbt): ?string {
                        return $extractComponentTextFromSnbt($snbt, 'item_name');
                    };

                    $toRoman = function (int $n): string {
                        $map = [
                            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V',
                            6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X',
                        ];
                        return $map[$n] ?? (string) $n;
                    };

                    $formatEnchantId = function (string $id): string {
                        $id = str_replace('minecraft:', '', $id);
                        return ucwords(str_replace('_', ' ', $id));
                    };

                    $extractLoreFromSnbt = function (string $snbt) use ($decodeTextComponent): array {
                        $lines = [];

                        // Data components format
                        if (preg_match('/minecraft:lore"?\s*:\s*\[(.*?)\]/is', $snbt, $m)) {
                            if (preg_match_all('/"(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\'/s', $m[1], $mm)) {
                                foreach ($mm[0] as $raw) {
                                    $raw = trim($raw, " \t\n\r\0\x0B\"'");
                                    $decoded = $decodeTextComponent($raw);
                                    if ($decoded !== null && $decoded !== '') {
                                        $lines[] = $decoded;
                                    }
                                }
                            }
                        }

                        // Legacy NBT format: tag.display.Lore
                        if (empty($lines) && preg_match('/Lore:\s*\[(.*?)\]/is', $snbt, $m)) {
                            if (preg_match_all('/"(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\'/s', $m[1], $mm)) {
                                foreach ($mm[0] as $raw) {
                                    $raw = trim($raw, " \t\n\r\0\x0B\"'");
                                    $decoded = $decodeTextComponent($raw);
                                    if ($decoded !== null && $decoded !== '') {
                                        $lines[] = $decoded;
                                    }
                                }
                            }
                        }

                        return $lines;
                    };

                    $extractEnchantsFromSnbt = function (string $snbt) use ($formatEnchantId, $toRoman): array {
                        $lines = [];

                        // Newer versions often store enchantments as a flat map:
                        // "minecraft:enchantments": {"minecraft:mending": 1, "minecraft:sharpness": 5}
                        // Also handle stored enchantments for books.
                        if (preg_match('/"minecraft:(?:enchantments|stored_enchantments)"\s*:\s*\{([^}]*)\}/is', $snbt, $m)) {
                            if (preg_match_all('/"(minecraft:[a-z0-9_]+)"\s*:\s*(\d+)/i', $m[1], $mm, PREG_SET_ORDER)) {
                                foreach ($mm as $pair) {
                                    $lines[] = $formatEnchantId($pair[1]) . ' ' . $toRoman((int) $pair[2]);
                                }
                            }
                        }

                        // Looser fallback (in case the server prints without quotes)
                        if (empty($lines) && preg_match('/minecraft:(?:enchantments|stored_enchantments)"?\s*:\s*\{([^}]*)\}/is', $snbt, $m)) {
                            if (preg_match_all('/["\']?(minecraft:[a-z0-9_]+)["\']?\s*:\s*(\d+)/i', $m[1], $mm, PREG_SET_ORDER)) {
                                foreach ($mm as $pair) {
                                    $lines[] = $formatEnchantId($pair[1]) . ' ' . $toRoman((int) $pair[2]);
                                }
                            }
                        }

                        // Legacy: Enchantments:[{id:"minecraft:sharpness",lvl:5s},...]
                        if (empty($lines) && preg_match('/Enchantments\s*:\s*\[(.*?)\]/is', $snbt, $m)) {
                            if (preg_match_all('/id\s*:\s*["\']([^"\']+)["\']\s*,\s*(?:lvl|level)\s*:\s*(\d+)[a-zA-Z]?/i', $m[1], $mm, PREG_SET_ORDER)) {
                                foreach ($mm as $pair) {
                                    $lines[] = $formatEnchantId($pair[1]) . ' ' . $toRoman((int) $pair[2]);
                                }
                            }
                        }

                        return $lines;
                    };

                    // RCON /data output can be truncated with "..." when the SNBT gets large.
                    // Fetch small sub-paths (custom_name, lore, enchantments) directly to reduce truncation.
                    $fetchSnbt = function (string $path, bool $allowTruncated = false) use ($rcon, $playerId): ?string {
                        $res = $rcon->sendCommand("data get entity $playerId $path");
                        if (!$res || str_contains($res, 'No such element') || str_contains($res, 'Found no elements') || str_contains($res, 'No entity was found')) {
                            return null;
                        }

                        $dataPos = strpos($res, 'data: ');
                        $snbt = trim($dataPos !== false ? substr($res, $dataPos + 6) : $res);
                        if ($snbt === '' || $snbt === '{}' || $snbt === '[]') {
                            return null;
                        }

                        if (str_contains($snbt, '...')) {
                            if (!$allowTruncated) {
                                return null;
                            }

                            // Keep the part before the ellipsis, so we can still parse partial lore/enchants.
                            $snbt = trim(str_replace('...', '', $snbt));
                        }

                        return $snbt;
                    };

                    $parseEnchantMapSnbt = function (string $mapSnbt) use ($formatEnchantId, $toRoman): array {
                        $lines = [];
                        if (preg_match_all('/["\']?(minecraft:[a-z0-9_]+)["\']?\s*:\s*(\d+)/i', $mapSnbt, $mm, PREG_SET_ORDER)) {
                            foreach ($mm as $pair) {
                                $lines[] = $formatEnchantId($pair[1]) . ' ' . $toRoman((int) $pair[2]);
                            }
                        }
                        return $lines;
                    };

                    $knownEnchantments = [
                        // Armor
                        'protection', 'fire_protection', 'blast_protection', 'projectile_protection', 'feather_falling',
                        'respiration', 'aqua_affinity', 'thorns', 'depth_strider', 'frost_walker', 'soul_speed',
                        'swift_sneak',

                        // Swords / melee
                        'sharpness', 'smite', 'bane_of_arthropods', 'knockback', 'fire_aspect', 'looting', 'sweeping_edge',

                        // Tools
                        'efficiency', 'silk_touch', 'unbreaking', 'fortune',

                        // Bows
                        'power', 'punch', 'flame', 'infinity',

                        // Crossbows
                        'multishot', 'piercing', 'quick_charge',

                        // Tridents
                        'loyalty', 'impaling', 'riptide', 'channeling',

                        // Fishing
                        'luck_of_the_sea', 'lure',

                        // Curses
                        'binding_curse', 'vanishing_curse',

                        // 1.21+ mace enchants
                        'density', 'breach', 'wind_burst',

                        // Misc (keep mending last; common)
                        'mending',
                    ];

                    $fetchEnchantsByKnownList = function (string $basePath) use ($fetchInt, $knownEnchantments, $formatEnchantId, $toRoman): array {
                        $lines = [];

                        foreach ($knownEnchantments as $k) {
                            $lvl = $fetchInt($basePath . '."minecraft:' . $k . '"');
                            if ($lvl !== null && $lvl > 0) {
                                $lines[] = $formatEnchantId('minecraft:' . $k) . ' ' . $toRoman((int) $lvl);
                            }
                        }

                        return $lines;
                    };

                    $parseLoreListSnbt = function (string $listSnbt) use ($decodeTextComponent): array {
                        $lines = [];

                        // Extract quoted strings from a list-like SNBT. This works even if truncated.
                        if (preg_match_all('/"(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\'/s', $listSnbt, $mm)) {
                            foreach ($mm[0] as $raw) {
                                $raw = trim($raw, " \t\n\r\0\x0B\"'");
                                $decoded = $decodeTextComponent($raw);
                                if ($decoded !== null && $decoded !== '') {
                                    $lines[] = $decoded;
                                }
                            }
                        }

                        return $lines;
                    };

                    $fetchString = function (string $path) use ($fetchSnbt): ?string {
                        $snbt = $fetchSnbt($path, false);
                        if ($snbt === null) {
                            return null;
                        }

                        if (preg_match('/^"(.*)"$/s', $snbt, $m) || preg_match("/^'(.*)'$/s", $snbt, $m)) {
                            return stripslashes($m[1]);
                        }

                        return trim($snbt, "\"'");
                    };

                    for ($i = 0; $i < $maxItems; $i++) {
                        $itemRes = $rcon->sendCommand("data get entity $playerId Inventory[{Slot:{$i}b}]");
                        
                        // Empty slot yields "Found no elements". Continue scanning other slots.
                        if (!$itemRes || str_contains($itemRes, 'No such element') || str_contains($itemRes, 'Found no elements') || str_contains($itemRes, 'No entity was found')) {
                            continue;
                        }

                        // Response format: "<player> has the following entity data: {id:..., Count:...}"
                        // extract the part after "data: "
                        $dataPos = strpos($itemRes, 'data: ');
                        $itemStr = ($dataPos !== false) ? substr($itemRes, $dataPos + 6) : $itemRes;
                        
                        $item = [];
                        
                        // ID (tolerate single or double quotes)
                        if (preg_match('/id:\s*["\']?(?:minecraft:)?([^,"\'\}\s]+)["\']?/i', $itemStr, $kv)) {
                            $item['id'] = trim($kv[1]);
                        }

                        if (isset($item['id'])) {
                            $slotSelector = "{$i}b";

                            // Prefer direct path lookups to avoid truncated SNBT.
                            $customName = $fetchString("Inventory[{Slot:$slotSelector}].components.\"minecraft:custom_name\"")
                                ?? $extractCustomNameFromSnbt($itemStr);
                            $itemName = $fetchString("Inventory[{Slot:$slotSelector}].components.\"minecraft:item_name\"")
                                ?? $extractItemNameFromSnbt($itemStr);

                            $item['custom_name'] = $customName;
                            $item['name'] = $customName ?? $itemName ?? $fallbackNameFromId($item['id']);

                            $loreSnbt = $fetchSnbt("Inventory[{Slot:$slotSelector}].components.\"minecraft:lore\"", true);
                            $enchPath = "Inventory[{Slot:$slotSelector}].components.\"minecraft:enchantments\"";
                            $enchSnbt = $fetchSnbt($enchPath, true);

                            $item['lore'] = $loreSnbt !== null
                                ? $parseLoreListSnbt($loreSnbt)
                                : $extractLoreFromSnbt($itemStr);

                            // If enchantments got truncated, parse whatever we can, then fill in the rest by querying each key.
                            $enchFromSnbt = $enchSnbt !== null ? $parseEnchantMapSnbt($enchSnbt) : [];
                            $enchWasTruncated = $fetchSnbt($enchPath, false) === null && $enchSnbt !== null;

                            if ($enchWasTruncated) {
                                $enchFromKeys = $fetchEnchantsByKnownList($enchPath);
                                $item['enchants'] = array_values(array_unique(array_merge($enchFromSnbt, $enchFromKeys)));
                            } else {
                                $item['enchants'] = !empty($enchFromSnbt)
                                    ? $enchFromSnbt
                                    : ($extractEnchantsFromSnbt($itemStr) ?: []);
                            }

                            $item['durability'] = null;
                        }
                        
                        // Count (newer versions may use lowercase `count`)
                        if (preg_match('/(?:Count|count):\s*(\d+)b?/i', $itemStr, $kv)) {
                            $item['count'] = (int) $kv[1];
                        } else {
                            $item['count'] = 1;
                        }
                        
                        // Slot (offhand can be negative, e.g. -106b)
                        if (preg_match('/Slot:\s*(-?\d+)b?/i', $itemStr, $kv)) {
                            $item['slot'] = (int) $kv[1];
                        }

                        if (isset($item['id']) && isset($item['slot'])) {
                            $inventory[] = $item;
                            // Debug log for checking correct parsing
                                                          if ($i < 3) {
                                 $this->logDebug('DEBUG INV Correctly Parsed', [
                                     'index' => $i,
                                     'id' => $item['id'],
                                     'slot' => $item['slot'],
                                     'custom_name' => $item['custom_name'] ?? null,
                                     'name' => $item['name'] ?? null,
                                     'enchants_count' => is_array($item['enchants'] ?? null) ? count($item['enchants']) : null,
                                     'lore_count' => is_array($item['lore'] ?? null) ? count($item['lore']) : null,
                                 ]);
                             }

                        }
                    }

                    $addToInventoryIfMissing = function (int $slot, string $id, int $count = 1, ?string $name = null, ?string $customName = null, ?array $lore = null, ?array $enchants = null, ?string $durability = null) use (&$inventory, $fallbackNameFromId) {
                        foreach ($inventory as &$existing) {
                            if ((int) ($existing['slot'] ?? 999999) === $slot) {
                                if ($name && empty($existing['name'])) {
                                    $existing['name'] = $name;
                                }
                                if ($customName && empty($existing['custom_name'])) {
                                    $existing['custom_name'] = $customName;
                                }
                                if ($lore !== null && empty($existing['lore'])) {
                                    $existing['lore'] = $lore;
                                }
                                if ($enchants !== null && empty($existing['enchants'])) {
                                    $existing['enchants'] = $enchants;
                                }
                                if ($durability !== null && empty($existing['durability'])) {
                                    $existing['durability'] = $durability;
                                }
                                return;
                            }
                        }
                        unset($existing);

                        // ignore empty/air
                        if ($id === '' || strtolower($id) === 'air' || strtolower($id) === 'minecraft:air') {
                            return;
                        }

                        $inventory[] = [
                            'slot' => $slot,
                            'id' => $id,
                            'count' => max(1, $count),
                            'name' => $name ?: $fallbackNameFromId($id),
                            'custom_name' => $customName,
                            'lore' => $lore ?? [],
                            'enchants' => $enchants ?? [],
                            'durability' => $durability,
                        ];
                    };

                    $parseItemCompound = function (?string $res) use ($extractCustomNameFromSnbt, $extractItemNameFromSnbt, $fallbackNameFromId, $extractLoreFromSnbt, $extractEnchantsFromSnbt) {
                        if (!$res) {
                            return null;
                        }

                        if (str_contains($res, 'No such element') || str_contains($res, 'Found no elements') || str_contains($res, 'No entity was found')) {
                            return null;
                        }

                        $dataPos = strpos($res, 'data: ');
                        $itemStr = ($dataPos !== false) ? substr($res, $dataPos + 6) : $res;
                        $itemStr = trim($itemStr);

                        // empty compounds/lists
                        if ($itemStr === '{}' || $itemStr === '[]') {
                            return null;
                        }

                        $item = [];

                        // ID (stored without the minecraft: prefix to match existing behavior)
                        // Tolerate single or double quotes
                        if (preg_match('/id:\s*["\']?(?:minecraft:)?([^,"\'\}\s]+)["\']?/i', $itemStr, $kv)) {
                            $item['id'] = trim($kv[1]);
                        }

                        // Count (newer versions may use lowercase `count`)
                        if (preg_match('/(?:Count|count):\s*(\d+)b?/i', $itemStr, $kv)) {
                            $item['count'] = (int) $kv[1];
                        } else {
                            $item['count'] = 1;
                        }

                        if (!isset($item['id'])) {
                            return null;
                        }

                        $customName = $extractCustomNameFromSnbt($itemStr);
                        $itemName = $extractItemNameFromSnbt($itemStr);

                        $item['custom_name'] = $customName;
                        $item['name'] = $customName ?? $itemName ?? $fallbackNameFromId($item['id']);
                        $item['lore'] = $extractLoreFromSnbt($itemStr);
                        $item['enchants'] = $extractEnchantsFromSnbt($itemStr) ?: [];

                        $item['durability'] = null;


                        return $item;
                    };

                    $equipmentMap = [
                        103 => 'head',
                        102 => 'chest',
                        101 => 'legs',
                        100 => 'feet',
                        -106 => 'offhand',
                    ];

                    foreach ($equipmentMap as $slotInt => $path) {
                        $eqRes = $rcon->sendCommand("data get entity $playerId equipment.$path");
                        $eqItem = $parseItemCompound($eqRes);

                        if ($eqItem && ($eqItem['count'] ?? 0) > 0) {
                            // Try to fetch full enchants for equipment too (same truncation issue can happen here)
                            $eqEnchPath = "equipment.$path.components.\"minecraft:enchantments\"";
                            $eqEnchSnbt = $fetchSnbt($eqEnchPath, true);
                            if ($eqEnchSnbt !== null) {
                                $enchFromSnbt = $parseEnchantMapSnbt($eqEnchSnbt);
                                $enchWasTruncated = $fetchSnbt($eqEnchPath, false) === null;
                                if ($enchWasTruncated) {
                                    $eqItem['enchants'] = array_values(array_unique(array_merge($enchFromSnbt, $fetchEnchantsByKnownList($eqEnchPath))));
                                } else {
                                    $eqItem['enchants'] = $enchFromSnbt;
                                }
                            }

                            $eqItem['durability'] = null;

                            $addToInventoryIfMissing((int) $slotInt, $eqItem['id'], (int) ($eqItem['count'] ?? 1), $eqItem['name'] ?? null, $eqItem['custom_name'] ?? null, $eqItem['lore'] ?? null, $eqItem['enchants'] ?? null, $eqItem['durability'] ?? null);
                        }
                    }

                    // 1b) Attempt ArmorItems/HandItems (older formats / some entities)
                    $armorSlots = [100, 101, 102, 103];
                    for ($ai = 0; $ai < 4; $ai++) {
                        $armorRes = $rcon->sendCommand("data get entity $playerId ArmorItems[$ai]");
                        $armorItem = $parseItemCompound($armorRes);
                        if ($armorItem && ($armorItem['count'] ?? 0) > 0) {
                            $addToInventoryIfMissing($armorSlots[$ai], $armorItem['id'], (int) ($armorItem['count'] ?? 1), $armorItem['name'] ?? null, $armorItem['custom_name'] ?? null, $armorItem['lore'] ?? null, $armorItem['enchants'] ?? null, $armorItem['durability'] ?? null);
                        }
                    }

                    $offhandRes = $rcon->sendCommand("data get entity $playerId HandItems[1]");
                    $offhandItem = $parseItemCompound($offhandRes);
                    if ($offhandItem && ($offhandItem['count'] ?? 0) > 0) {
                        $addToInventoryIfMissing(-106, $offhandItem['id'], (int) ($offhandItem['count'] ?? 1), $offhandItem['name'] ?? null, $offhandItem['custom_name'] ?? null, $offhandItem['lore'] ?? null, $offhandItem['enchants'] ?? null, $offhandItem['durability'] ?? null);
                    }

                    $equipmentSlotSelectors = [
                        // NBT-style
                        100 => ['100b'],
                        101 => ['101b'],
                        102 => ['102b'],
                        103 => ['103b'],
                        -106 => ['-106b', '150b'],
                        // Bukkit/Spigot-style fallbacks
                        36 => ['36b'],
                        37 => ['37b'],
                        38 => ['38b'],
                        39 => ['39b'],
                        40 => ['40b'],
                    ];

                    foreach ($equipmentSlotSelectors as $slotInt => $selectors) {
                        foreach ($selectors as $selector) {
                            $res = $rcon->sendCommand("data get entity $playerId Inventory[{Slot:$selector}]");
                            $parsed = $parseItemCompound($res);
                            if ($parsed && ($parsed['count'] ?? 0) > 0) {
                                $addToInventoryIfMissing((int) $slotInt, $parsed['id'], (int) ($parsed['count'] ?? 1), $parsed['name'] ?? null, $parsed['custom_name'] ?? null, $parsed['lore'] ?? null, $parsed['enchants'] ?? null, $parsed['durability'] ?? null);
                                break;
                            }
                        }
                    }

                    $expectedEquipSlots = [100, 101, 102, 103, -106, 150, 36, 37, 38, 39, 40];
                    $hasAnyEquipSlot = false;
                    foreach ($inventory as $existing) {
                        if (in_array((int) ($existing['slot'] ?? 999999), $expectedEquipSlots, true)) {
                            $hasAnyEquipSlot = true;
                            break;
                        }
                    }

                    if (!$hasAnyEquipSlot) {
                        $fullInvRes = $rcon->sendCommand("data get entity $playerId Inventory");
                        if ($fullInvRes) {
                            $dataPos = strpos($fullInvRes, 'data: ');
                            $invStr = ($dataPos !== false) ? substr($fullInvRes, $dataPos + 6) : $fullInvRes;

                            // Match the leading part of each item compound.
                            // Example (1.20.5+): {Slot: 0b, id: "minecraft:netherite_sword", count: 1, components: {...}}
                            if (preg_match_all('/\{\s*Slot:\s*(-?\d+)b\s*,\s*id:\s*"([^\"]+)"\s*,\s*(?:Count|count):\s*(\d+)(?:b)?/i', $invStr, $matches, PREG_SET_ORDER)) {
                                foreach ($matches as $m) {
                                    $slot = (int) $m[1];
                                    $id = (string) $m[2];
                                    $count = (int) $m[3];

                                    // Keep existing behavior: store ID without the minecraft: prefix when present.
                                    if (str_starts_with($id, 'minecraft:')) {
                                        $id = substr($id, strlen('minecraft:'));
                                    }

                                    $addToInventoryIfMissing($slot, $id, $count);
                                }
                            }
                        }
                    }

                    $details['inventory_data'] = $inventory;
                    $this->logDebug('PARSED INVENTORY ITEMS (Iterative)', ['count' => count($inventory)]);

                    
                    // Verify if we actually got data, otherwise might be offline (entity not found)
                    // If all values are null/empty, likely offline or bad UUID
                    if ($h === null && $f === null && $gmVal === null) {
                         // Check raw response of one command to see if "No entity"
                         $check = $rcon->sendCommand("data get entity $playerId Health");
                         if (str_contains($check, 'No entity') || str_contains($check, 'No player')) {
                             $details['status'] = 'Offline'; 
                             $details['raw_stats'] = "Player is Offline";
                             
                             // Fallback to NBT
                             $nbtDetails = $this->getOfflineDetailsFromNbt($server, $uuid ?? $playerId);
                             if ($nbtDetails) {
                                 $details = array_merge($details, $nbtDetails);
                                 $details['raw_stats'] = 'Offline (Data from Save File)';
                             }
                         }
                    }

                                    } finally {
                    $rcon->disconnect();
                }
            }
        }


        // 4. Fetch JSON Stats
        if ($uuid) {
            try {
                $levelName = 'world';
                if (isset($propsContent) && preg_match('/level-name=(.*)/', $propsContent, $lm)) {
                    $levelName = trim($lm[1]);
                }
                
                $statsPath = "$levelName/stats/$uuid.json";
                $statsContent = $fileRepository->getContent($statsPath);
                $statsJson = json_decode($statsContent, true);
                
                if ($statsJson && isset($statsJson['stats'])) {
                    $s = $statsJson['stats'];
                    $ticks = $s['minecraft:custom']['minecraft:play_time'] ?? 0;
                    $details['play_time'] = floor($ticks / 20 / 60) . ' ' . __('minecraft-player-manager::messages.units.mins');
                    $details['mobs_killed'] = $s['minecraft:custom']['minecraft:mob_kills'] ?? 0;
                    $details['deaths'] = $s['minecraft:custom']['minecraft:deaths'] ?? 0;
                    $cm = $s['minecraft:custom']['minecraft:walk_one_cm'] ?? 0;
                    $details['walk_distance'] = floor($cm / 100) . ' m';
                }
            } catch (\Exception $e) { /* Stat file parse error */ }
        }

        return $details;
    }

    public function kick(string $serverId, string $playerId, string $reason = ''): bool
    {
        $cmd = trim("kick $playerId $reason");
        return $this->sendRconCommand($serverId, $cmd) !== null;
    }

    public function ban(string $serverId, string $playerId, string $reason = ''): bool
    {
        $cmd = "ban $playerId";
        if (!empty($reason)) {
            $cmd .= " $reason";
        }
        return $this->sendRconCommand($serverId, $cmd) !== null;
    }

    public function pardon(string $serverId, string $playerId): bool
    {
        return $this->sendRconCommand($serverId, "pardon $playerId") !== null;
    }

    public function op(string $serverId, string $playerId): bool
    {
        return $this->sendRconCommand($serverId, "op $playerId") !== null;
    }

    public function deop(string $serverId, string $playerId): bool
    {
        return $this->sendRconCommand($serverId, "deop $playerId") !== null;
    }

    public function clearInventory(string $serverId, string $playerId): bool
    {
        return $this->sendRconCommand($serverId, "clear $playerId") !== null;
    }

    public function getServerProperties(string $serverId): array
    {
        $server = Server::where('uuid', $serverId)->orWhere('uuid_short', $serverId)->first();
        if (!$server) return [];

        /** @var \App\Repositories\Daemon\DaemonFileRepository $fileRepository */
        $fileRepository = app(\App\Repositories\Daemon\DaemonFileRepository::class);
        $fileRepository->setServer($server);

        $props = [
            'max_players' => 20,
            'motd' => 'A Minecraft Server',
            'level_name' => 'world',
        ];

        try {
            $content = $fileRepository->getContent('server.properties');
            
            if (preg_match('/^\s*max-players\s*=\s*(\d+)/m', $content, $m)) {
                $props['max_players'] = (int)$m[1];
            }
            if (preg_match('/^\s*motd\s*=\s*(.*)$/m', $content, $m)) {
                $rawMotd = trim($m[1]);
                // Handle basic unicode escape if present
                $props['motd'] = json_decode('"'.$rawMotd.'"') ?? $rawMotd;
            }
            if (preg_match('/^\s*level-name\s*=\s*(.*)$/m', $content, $m)) {
                $props['level_name'] = trim($m[1]);
            }

        } catch (\Exception $e) { /* Ignore */ }

        return $props;
    }

    private function getOfflineDetailsFromNbt(Server $server, string $uuid): ?array
    {
        if (empty($uuid) || $uuid === 'Unknown') return null;

        // Locate File
        // Usually world/playerdata/<uuid>.dat
        // We need to know the level-name
        
        /** @var \App\Repositories\Daemon\DaemonFileRepository $fileRepository */
        $fileRepository = app(\App\Repositories\Daemon\DaemonFileRepository::class);
        $fileRepository->setServer($server);

        $levelName = 'world';
        try {
            $props = $fileRepository->getContent('server.properties');
            if (preg_match('/^\s*level-name\s*=\s*(.*)$/m', $props, $matches)) {
                $levelName = trim($matches[1]);
            }
        } catch (\Exception $e) {}

        // Construct path relative to server root
        // Note: DaemonFileRepository usually works with relative paths for content, but we need absolute path for NbtService?
        // Actually, NbtService needs a local file system path or raw content.
        // DaemonFileRepository::getContent returns string content. 
        // Our NbtService::parseFile expects a PATH. 
        // However, we are in a plugin on the panel. The file might be on a remote node (Wings).
        // Standard Pelican Panel plugins run on the Panel side. Files are fetched from Wings via API/Repository.
        // We CANNOT directly access disk unless node is local.
        // So we should fetch CONTENT using DaemonFileRepository (which handles Wings API) and pass CONTENT to NbtParser.
        
        $path = "$levelName/playerdata/$uuid.dat";
        
        try {
            // This pulls the raw binary content strings (API response)
            // Warning: large files might be an issue, but player.dat is small (few KB).
            $content = $fileRepository->getContent($path);
            
            // adapt NbtService to accept content string
            $data = $this->nbtService->parseString($content);
            
            if (empty($data)) return null;

            $result = [];

            $fallbackNameFromId = function (string $id): string {
                $id = str_replace('minecraft:', '', $id);
                return ucwords(str_replace('_', ' ', $id));
            };

                        $decodeTextComponent = null;
            $decodeTextComponent = function ($value) use (&$decodeTextComponent): ?string {
                if ($value === null) {
                    return null;
                }

                // Minecraft "text components" can be:
                // - JSON strings ("{\"text\":\"Hello\",\"color\":\"red\"}")
                // - compounds/arrays with keys like text/extra
                // - lists/arrays of components
                if (is_array($value)) {
                    // List of components
                    if (array_is_list($value)) {
                        $out = '';
                        foreach ($value as $entry) {
                            $part = $decodeTextComponent($entry);
                            if ($part !== null) {
                                $out .= $part;
                            }
                        }
                        $out = trim($out);
                        return $out !== '' ? $out : null;
                    }

                    $out = '';

                    // Include text even if it's empty; important when the content lives in `extra`.
                    if (array_key_exists('text', $value) && is_string($value['text'])) {
                        $out .= $value['text'];
                    }

                    if (isset($value['extra']) && is_array($value['extra'])) {
                        foreach ($value['extra'] as $entry) {
                            $part = $decodeTextComponent($entry);
                            if ($part !== null) {
                                $out .= $part;
                            }
                        }
                    }

                    $out = trim($out);
                    if ($out !== '') {
                        return $out;
                    }

                    // We can't localize translation keys here.
                    if (isset($value['translate']) && is_string($value['translate']) && $value['translate'] !== '') {
                        return null;
                    }

                    return null;
                }

                if (!is_string($value)) {
                    return null;
                }

                $value = trim($value);
                if ($value === '') {
                    return null;
                }

                $decoded = json_decode($value, true);
                if ($decoded !== null) {
                    $decodedText = $decodeTextComponent($decoded);
                    if ($decodedText !== null) {
                        return $decodedText;
                    }

                    // If it's a JSON string, json_decode returns a PHP string.
                    if (is_string($decoded) && $decoded !== '') {
                        // Might be double-encoded JSON
                        $decoded2 = json_decode($decoded, true);
                        if ($decoded2 !== null) {
                            $decodedText2 = $decodeTextComponent($decoded2);
                            if ($decodedText2 !== null) {
                                return $decodedText2;
                            }
                        }

                        return $decoded;
                    }
                }

                // Plain string
                return $value;
            };

                        $extractNamesFromNbtItem = function (array $nbtItem) use ($decodeTextComponent): array {
                $customName = null;
                $itemName = null;

                // Newer (1.20.5+) item format: data components
                $components = $nbtItem['components'] ?? $nbtItem['Components'] ?? null;
                if (is_array($components)) {
                    if (array_key_exists('minecraft:custom_name', $components)) {
                        $customName = $decodeTextComponent($components['minecraft:custom_name']);
                    }
                    if (array_key_exists('minecraft:item_name', $components)) {
                        $itemName = $decodeTextComponent($components['minecraft:item_name']);
                    }
                }

                // Legacy format: tag.display.Name is a custom name
                $tag = $nbtItem['tag'] ?? $nbtItem['Tag'] ?? null;
                if ($customName === null && is_array($tag)) {
                    $display = $tag['display'] ?? $tag['Display'] ?? null;
                    if (is_array($display) && array_key_exists('Name', $display)) {
                        $customName = $decodeTextComponent($display['Name']);
                    }
                }

                return [
                    'custom_name' => ($customName !== null && trim((string) $customName) !== '') ? $customName : null,
                    'item_name' => ($itemName !== null && trim((string) $itemName) !== '') ? $itemName : null,
                ];
            };

            $toRoman = function (int $n): string {
                $map = [
                    1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V',
                    6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X',
                ];
                return $map[$n] ?? (string) $n;
            };

            $formatEnchantId = function (string $id): string {
                $id = str_replace('minecraft:', '', $id);
                return ucwords(str_replace('_', ' ', $id));
            };

            $extractLoreFromNbtItem = function (array $nbtItem) use ($decodeTextComponent): array {
                $lines = [];

                $components = $nbtItem['components'] ?? $nbtItem['Components'] ?? null;
                if (is_array($components) && array_key_exists('minecraft:lore', $components)) {
                    $lore = $components['minecraft:lore'];

                    // Could be a list of text components or a compound containing lines.
                    if (is_array($lore) && array_key_exists('lines', $lore) && is_array($lore['lines'])) {
                        $lore = $lore['lines'];
                    }

                    if (is_array($lore)) {
                        foreach ($lore as $entry) {
                            $decoded = $decodeTextComponent($entry);
                            if ($decoded) {
                                $lines[] = $decoded;
                            }
                        }
                    }
                }

                // Legacy: tag.display.Lore
                $tag = $nbtItem['tag'] ?? $nbtItem['Tag'] ?? null;
                if (empty($lines) && is_array($tag)) {
                    $display = $tag['display'] ?? $tag['Display'] ?? null;
                    if (is_array($display) && isset($display['Lore']) && is_array($display['Lore'])) {
                        foreach ($display['Lore'] as $entry) {
                            $decoded = $decodeTextComponent($entry);
                            if ($decoded) {
                                $lines[] = $decoded;
                            }
                        }
                    }
                }

                return $lines;
            };

                        $extractEnchantsFromNbtItem = function (array $nbtItem) use ($formatEnchantId, $toRoman): array {
                $lines = [];

                $components = $nbtItem['components'] ?? $nbtItem['Components'] ?? null;
                if (is_array($components)) {
                    foreach (['minecraft:enchantments', 'minecraft:stored_enchantments'] as $k) {
                        if (!isset($components[$k]) || !is_array($components[$k])) {
                            continue;
                        }

                        $ench = $components[$k];

                        // Common shapes:
                        // - {levels: {"minecraft:sharpness": 5, ...}}
                        // - {"minecraft:sharpness": 5, ...}
                        $levels = (is_array($ench) && isset($ench['levels']) && is_array($ench['levels'])) ? $ench['levels'] : $ench;

                        // Map form
                        if (is_array($levels) && !array_is_list($levels)) {
                            foreach ($levels as $id => $lvl) {
                                if ($lvl === null) {
                                    continue;
                                }
                                $lines[] = $formatEnchantId((string) $id) . ' ' . $toRoman((int) $lvl);
                            }
                            continue;
                        }

                        // List form (legacy-ish)
                        if (is_array($levels) && array_is_list($levels)) {
                            foreach ($levels as $e) {
                                if (!is_array($e)) {
                                    continue;
                                }
                                $id = $e['id'] ?? $e['Id'] ?? null;
                                $lvl = $e['lvl'] ?? $e['Lvl'] ?? $e['level'] ?? $e['Level'] ?? null;
                                if ($id && $lvl !== null) {
                                    $lines[] = $formatEnchantId((string) $id) . ' ' . $toRoman((int) $lvl);
                                }
                            }
                        }
                    }
                }

                // Legacy: tag.Enchantments
                $tag = $nbtItem['tag'] ?? $nbtItem['Tag'] ?? null;
                if (empty($lines) && is_array($tag) && isset($tag['Enchantments']) && is_array($tag['Enchantments'])) {
                    foreach ($tag['Enchantments'] as $e) {
                        if (!is_array($e)) {
                            continue;
                        }
                        $id = $e['id'] ?? $e['Id'] ?? null;
                        $lvl = $e['lvl'] ?? $e['Lvl'] ?? $e['level'] ?? $e['Level'] ?? null;
                        if ($id && $lvl !== null) {
                            $lines[] = $formatEnchantId((string) $id) . ' ' . $toRoman((int) $lvl);
                        }
                    }
                }

                return array_values(array_unique($lines));
            };

            $extractDurabilityFromNbtItem = function (array $nbtItem): ?string {
                $damage = null;
                $max = null;

                $components = $nbtItem['components'] ?? $nbtItem['Components'] ?? null;
                if (is_array($components)) {
                    if (isset($components['minecraft:damage'])) {
                        $damage = (int) $components['minecraft:damage'];
                    }
                    if (isset($components['minecraft:max_damage'])) {
                        $max = (int) $components['minecraft:max_damage'];
                    }
                }

                $tag = $nbtItem['tag'] ?? $nbtItem['Tag'] ?? null;
                if ($damage === null && is_array($tag) && isset($tag['Damage'])) {
                    $damage = (int) $tag['Damage'];
                }

                if ($damage === null) {
                    return null;
                }

                if ($max !== null && $max > 0) {
                    $remaining = max(0, $max - $damage);
                    return "Durability: {$remaining}/{$max}";
                }

                return "Damage: {$damage}";
            };

            // Extract Health
            if (isset($data['Health'])) $result['health'] = $data['Health']; // Float on NBT
            
            // Extract Food
            if (isset($data['foodLevel'])) $result['food'] = $data['foodLevel']; // Int

            // Extract XP
            if (isset($data['XpLevel'])) $result['level'] = $data['XpLevel'];

            // Extract Gamemode
            if (isset($data['playerGameType'])) {
                 $gmById = [0 => 'Survival', 1 => 'Creative', 2 => 'Adventure', 3 => 'Spectator'];
                 $result['gamemode'] = $gmById[$data['playerGameType']] ?? 'Unknown';
            }

            // Extract Inventory
            // NBT Inventory structure: List of Compounds {Slot:byte, id:string, Count:byte, tag:{...}}
            if (isset($data['Inventory']) && is_array($data['Inventory'])) {
                $inv = [];
                foreach ($data['Inventory'] as $item) {
                    // Normalize keys to match RCON format
                    $slot = $item['Slot'] ?? $item['slot'] ?? null;
                    $id = $item['id'] ?? $item['Id'] ?? null;
                    $count = $item['Count'] ?? $item['count'] ?? 1;

                    // Filter out invalid items
                    if ($id && $slot !== null) {
                                                $names = $extractNamesFromNbtItem($item);
                        $customName = $names['custom_name'] ?? null;
                        $itemName = $names['item_name'] ?? null;

                        $inv[] = [
                            'slot' => (int) $slot,
                            'id' => (string) $id,
                            'count' => (int) $count,
                            'custom_name' => $customName,
                            'name' => $customName ?? $itemName ?? $fallbackNameFromId((string) $id),
                            'lore' => $extractLoreFromNbtItem($item),
                            'enchants' => $extractEnchantsFromNbtItem($item),
                            'durability' => $extractDurabilityFromNbtItem($item),
                        ];
                    }
                }
                $result['inventory_data'] = $inv;
            }

            // Fallback: some formats may store armor/offhand separately
            $inv = $result['inventory_data'] ?? [];

                        $pushIfMissing = function (int $slot, ?string $id, int $count = 1, ?string $name = null, ?string $customName = null, ?array $lore = null, ?array $enchants = null, ?string $durability = null) use (&$inv, $fallbackNameFromId) {
                if (!$id || strtolower($id) === 'minecraft:air' || strtolower($id) === 'air') {
                    return;
                }

                foreach ($inv as &$existing) {
                    if ((int) ($existing['slot'] ?? 999999) === $slot) {
                        if ($name && empty($existing['name'])) {
                            $existing['name'] = $name;
                        }
                        if ($customName && empty($existing['custom_name'])) {
                            $existing['custom_name'] = $customName;
                        }
                        if ($lore !== null && empty($existing['lore'])) {
                            $existing['lore'] = $lore;
                        }
                        if ($enchants !== null && empty($existing['enchants'])) {
                            $existing['enchants'] = $enchants;
                        }
                        if ($durability !== null && empty($existing['durability'])) {
                            $existing['durability'] = $durability;
                        }
                        return;
                    }
                }
                unset($existing);

                $inv[] = [
                    'slot' => $slot,
                    'id' => $id,
                    'count' => max(1, $count),
                    'custom_name' => $customName,
                    'name' => $name ?: ($customName ?: $fallbackNameFromId((string) $id)),
                    'lore' => $lore ?? [],
                    'enchants' => $enchants ?? [],
                    'durability' => $durability,
                ];
            };

            // Newer versions may store player equipment in `equipment`.
            $equipment = $data['equipment'] ?? $data['Equipment'] ?? null;
            if (is_array($equipment)) {
                $equipmentMap = [
                    103 => 'head',
                    102 => 'chest',
                    101 => 'legs',
                    100 => 'feet',
                    -106 => 'offhand',
                ];

                foreach ($equipmentMap as $slotInt => $key) {
                    $stack = $equipment[$key] ?? null;
                    if (!is_array($stack)) {
                        continue;
                    }

                                        $id = $stack['id'] ?? $stack['Id'] ?? null;
                    $count = $stack['Count'] ?? $stack['count'] ?? 1;

                    $names = $extractNamesFromNbtItem($stack);
                    $customName = $names['custom_name'] ?? null;
                    $itemName = $names['item_name'] ?? null;

                    $pushIfMissing(
                        (int) $slotInt,
                        $id,
                        (int) $count,
                        $customName ?? $itemName,
                        $customName,
                        $extractLoreFromNbtItem($stack),
                        $extractEnchantsFromNbtItem($stack),
                        $extractDurabilityFromNbtItem($stack),
                    );
                }
            }

            // ArmorItems is typically [boots, leggings, chestplate, helmet]
            if (isset($data['ArmorItems']) && is_array($data['ArmorItems'])) {
                $armorSlots = [100, 101, 102, 103];
                for ($i = 0; $i < 4; $i++) {
                    $armor = $data['ArmorItems'][$i] ?? null;
                    if (!is_array($armor)) {
                        continue;
                    }

                                        $id = $armor['id'] ?? $armor['Id'] ?? null;
                    $count = $armor['Count'] ?? $armor['count'] ?? 1;

                    $names = $extractNamesFromNbtItem($armor);
                    $customName = $names['custom_name'] ?? null;
                    $itemName = $names['item_name'] ?? null;

                    $pushIfMissing(
                        $armorSlots[$i],
                        $id,
                        (int) $count,
                        $customName ?? $itemName,
                        $customName,
                        $extractLoreFromNbtItem($armor),
                        $extractEnchantsFromNbtItem($armor),
                        $extractDurabilityFromNbtItem($armor),
                    );
                }
            }

            // HandItems is typically [mainhand, offhand]
            if (isset($data['HandItems']) && is_array($data['HandItems'])) {
                $offhand = $data['HandItems'][1] ?? null;
                if (is_array($offhand)) {
                                        $id = $offhand['id'] ?? $offhand['Id'] ?? null;
                    $count = $offhand['Count'] ?? $offhand['count'] ?? 1;

                    $names = $extractNamesFromNbtItem($offhand);
                    $customName = $names['custom_name'] ?? null;
                    $itemName = $names['item_name'] ?? null;

                    $pushIfMissing(
                        -106,
                        $id,
                        (int) $count,
                        $customName ?? $itemName,
                        $customName,
                        $extractLoreFromNbtItem($offhand),
                        $extractEnchantsFromNbtItem($offhand),
                        $extractDurabilityFromNbtItem($offhand),
                    );
                }
            }

            $result['inventory_data'] = $inv;

            return $result;
            
        } catch (\Exception $e) {
            // File not found or read error
            return null;
        }
    }

    public function getInventoryBackups(string $uuid): array
    {
        $tables = [
            'backup_deaths'        => 'death',
            'backup_joins'         => 'join',
            'backup_quits'         => 'quit',
            'backup_world_changes' => 'world_change',
            'backup_force_backups' => 'force_backup',
        ];

        $connection = env('IRP_DB_CONNECTION', 'irp');
        $backups = [];

        foreach ($tables as $table => $type) {
            try {
                $rows = \Illuminate\Support\Facades\DB::connection($connection)
                    ->table($table)
                    ->where('uuid', $uuid)
                    ->orderByDesc('timestamp')
                    ->limit(50)
                    ->get()
                    ->toArray();

                foreach ($rows as $row) {
                    $entry = (array) $row;
                    $entry['type'] = $type;
                    $backups[] = $entry;
                }
            } catch (\Exception $e) {
                Log::warning("IRP: Failed to query {$table}", ['error' => $e->getMessage()]);
            }
        }

        // Sort all combined results by timestamp descending
        usort($backups, fn($a, $b) => $b['timestamp'] <=> $a['timestamp']);

        return $backups;
    }
}
