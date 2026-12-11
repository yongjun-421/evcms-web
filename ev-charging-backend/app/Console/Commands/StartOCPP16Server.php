<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Workerman\Worker;
use App\Models\Charger;
use Illuminate\Support\Facades\Log;

class StartOCPP16Server extends Command
{
    protected $signature = 'ocpp:serve16';
    protected $description = 'Start the OCPP 1.6 WebSocket Server (Port 6002)';

    public function handle()
    {
        // Listen on Port 6002 (Where Proxy connects)
        $worker = new Worker("websocket://0.0.0.0:6002");
        $worker->count = 1;

        echo "--------------------------------------------------\n";
        echo "  🔌 LARAVEL OCPP SERVER RUNNING ON PORT 6002\n";
        echo "--------------------------------------------------\n";

        $worker->onMessage = function ($connection, $data) {
            $msg = json_decode($data, true);
            if (!is_array($msg) || count($msg) < 3) return;

            $msgType = $msg[0];
            $uniqueId = $msg[1];
            $action = $msg[2];
            $payload = $msg[3] ?? [];

            // Only handle Requests (Type 2)
            if ($msgType !== 2) return;

            echo "Received: $action\n";

            // --- 1. BOOT NOTIFICATION ---
            if ($action === 'BootNotification') {
                $response = [3, $uniqueId, ["status" => "Accepted", "currentTime" => date('c'), "interval" => 300]];
                $connection->send(json_encode($response));
            }

            // --- 2. HEARTBEAT ---
            elseif ($action === 'Heartbeat') {
                $response = [3, $uniqueId, ["currentTime" => date('c')]];
                $connection->send(json_encode($response));
            }

            // --- 3. METER VALUES (OCPP 1.6) - This triggers your Dashboard! ---
            elseif ($action === 'MeterValues') {
                $this->processMeterValues($payload);
                $connection->send(json_encode([3, $uniqueId, []])); // Send OK
            }
        };

        Worker::runAll();
    }

    private function processMeterValues($payload)
    {
        // Extract Data
        $voltage = 230; // Default
        $temp = 25;     // Default

        if (isset($payload['meterValue'][0]['sampledValue'])) {
            foreach ($payload['meterValue'][0]['sampledValue'] as $val) {
                if ($val['measurand'] === 'Voltage') $voltage = (float)$val['value'];
                if ($val['measurand'] === 'Temperature.Internal') $temp = (float)$val['value'];
            }
        }

        echo "   -> Processing Data: {$voltage}V | {$temp}°C\n";

        // UPDATE DATABASE (Mid Valley - Station 3)
        $charger = Charger::where('station_id', 3)->first();
        if ($charger) {
            // Calculate Variance for AI
            $variance = abs($voltage - 230) / 230;
            
            $charger->update([
                'voltage_instability' => $variance,
                'avg_peak_temp' => $temp,
                'last_maintenance' => now()
            ]);
            echo "   ✅ Database Updated!\n";
        }
    }
}