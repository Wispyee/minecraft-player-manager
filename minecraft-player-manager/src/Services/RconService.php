<?php

namespace KumaGames\GamePlayerManager\Services;

use Illuminate\Support\Facades\Log;

class RconService
{
    private $socket;
    private $host;
    private $port;
    private $password;
    private $timeout;
    private bool $authorized = false;
    private string $lastError = '';

    const PACKET_AUTHORIZE = 3;
    const PACKET_COMMAND = 2;
    const SERVERDATA_RESPONSE_VALUE = 0;
    const SERVERDATA_AUTH_RESPONSE = 2;

    public function __construct(string $host, int $port, string $password, int $timeout = 3)
    {
        $this->host = $host;
        $this->port = $port;
                $this->password = $password;
        $this->timeout = $timeout;

    }

        public function connect(): bool
    {
        try {
            $this->socket = @fsockopen($this->host, $this->port, $errno, $errstr, $this->timeout);

            if (!$this->socket) {
                $this->lastError = "Connection failed: $errno - $errstr";
                Log::error('RCON connection error', [
                    'host' => $this->host,
                    'port' => $this->port,
                    'errno' => $errno,
                    'errstr' => $errstr,
                ]);

                return false;
            }

            stream_set_timeout($this->socket, $this->timeout);

            if (!$this->authorize()) {
                return false;
            }

                        return true;
        } catch (\Exception $e) {
            $this->lastError = 'Connection Exception: ' . $e->getMessage();
            Log::error('RCON exception during connect', [
                'host' => $this->host,
                'port' => $this->port,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }


    
    

    public function disconnect()
    {

        if ($this->socket) {
            fclose($this->socket);
            $this->socket = null;
        }
    }

    private function authorize(): bool
    {
        try {
            $packet = $this->writePacket(self::PACKET_AUTHORIZE, $this->password);

            for ($i = 0; $i < 2; $i++) {
                $response = $this->readPacket();

                if (empty($response)) {
                    $this->lastError = 'Auth response empty';
                    Log::error('RCON auth failed: empty response', [
                        'host' => $this->host,
                        'port' => $this->port,
                    ]);

                    return false;
                }

                if (($response['type'] ?? null) == self::SERVERDATA_AUTH_RESPONSE && ($response['id'] ?? null) == $packet['id']) {
                    $this->authorized = true;
                    return true;
                }

            }

            $this->lastError = 'Auth failed (Wrong password?)';
            Log::error('RCON auth failed', [
                'host' => $this->host,
                'port' => $this->port,
                'error' => $this->lastError,
            ]);

            return false;
        } catch (\Exception $e) {
            $this->lastError = 'Auth Exception: ' . $e->getMessage();
            Log::error('RCON auth exception', [
                'host' => $this->host,
                'port' => $this->port,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }


    
    

    public function sendCommand(string $command): ?string
    {
        if (!$this->authorized) {
            return null;
        }

        $cmdPacket = $this->writePacket(self::PACKET_COMMAND, $command);
        $endPacket = $this->writePacket(self::PACKET_COMMAND, '');

        $cmdId = $cmdPacket['id'];
        $endId = $endPacket['id'];

        $body = '';
        $start = microtime(true);

        while (microtime(true) - $start < $this->timeout) {
            $packet = $this->readPacket();
            if (empty($packet)) {
                break;
            }

            if (($packet['id'] ?? null) === $endId) {
                break;
            }

            if (($packet['id'] ?? null) === $cmdId && ($packet['type'] ?? null) === self::SERVERDATA_RESPONSE_VALUE) {
                $body .= (string) ($packet['body'] ?? '');
            }
        }

        return $body;
    }

    private function writePacket(int $type, string $body): array
    {
        $id = rand(1, 10000);
        $packet = pack('VV', $id, $type) . $body . "\x00\x00";
        $size = strlen($packet);
        
        fwrite($this->socket, pack('V', $size) . $packet);

        return ['id' => $id];
    }

    private function readExact(int $length): string
    {
        $data = '';
        while (strlen($data) < $length && !feof($this->socket)) {
            $chunk = fread($this->socket, $length - strlen($data));
            if ($chunk === false || $chunk === '') {
                $meta = stream_get_meta_data($this->socket);
                if (!empty($meta['timed_out'])) {
                    break;
                }
                usleep(10_000);
                continue;
            }
            $data .= $chunk;
        }

        return $data;
    }

    private function readPacket(): array
    {
        $sizeData = $this->readExact(4);
        if (strlen($sizeData) < 4) {
            return [];
        }

        $size = unpack('V', $sizeData)[1];

        if ($size <= 0 || $size > 10240) {
            return [];
        }

        $packetData = $this->readExact($size);
        if (strlen($packetData) < $size) {
            return [];
        }

        $data = unpack('Vid/Vtype', substr($packetData, 0, 8));
        $body = substr($packetData, 8, -2);

        return [
            'id' => $data['id'],
            'type' => $data['type'],
            'body' => $body,
        ];
    }

    public function getLastError(): string
    {
        return $this->lastError;
    }
}
