const WebSocket = require('ws');
const axios = require('axios');

// CONFIGURATION
const PROXY_PORT = 6001;
const LARAVEL_API_URL = 'http://127.0.0.1:8000/api/admin/record-charger-metrics';
const LARAVEL_WS_URL = 'ws://127.0.0.1:6002';

// Target ALL Stations (IDs 1, 2, 3, 4)
const TARGET_STATIONS = [1, 2, 3, 4];

// 1. LISTEN for Simulator (Port 6001)
const wss = new WebSocket.Server({ port: PROXY_PORT });

console.log("--------------------------------------------------");
console.log(`  AUTO-PILOT PROXY RUNNING ON PORT ${PROXY_PORT}`);
console.log(`  (Looping MIXED updates for Stations: ${TARGET_STATIONS.join(', ')})`);
console.log("--------------------------------------------------");

wss.on('connection', function connection(ws, req) {
    const chargerId = req.url.substring(1); 
    console.log(`\n[CONNECTED] Simulator connected: ${chargerId}`);

    // 2. CONNECT to Laravel (Port 6002)
    const laravel = new WebSocket(LARAVEL_WS_URL);

    laravel.on('open', () => console.log("  -> Connected to Laravel Backend!"));
    laravel.on('error', () => console.log("  Laravel Connection Error"));

    // 3. START LOOP IMMEDIATELY
    console.log("   Starting 5-second data injection loop...");
    
    injectFaults(); // Run once immediately

    // Run loop every 5 seconds
    const loopInterval = setInterval(() => {
        if (ws.readyState === WebSocket.OPEN) {
            injectFaults();
        } else {
            clearInterval(loopInterval);
        }
    }, 5000); 

    // 4. Message Handling
    ws.on('message', async function incoming(message) {
        if (laravel.readyState === WebSocket.OPEN) laravel.send(message);
    });

    laravel.on('message', (msg) => {
        if (ws.readyState === WebSocket.OPEN) ws.send(msg);
    });

    ws.on('close', () => {
        console.log("   Simulator Disconnected. Stopping loop.");
        clearInterval(loopInterval);
    });
});

// Helper: Send MIXED Data (Healthy vs Risk)
async function injectFaults() {
    for (const stationId of TARGET_STATIONS) {
        let voltage, temp, errorRate;

        // --- DEFINE SCENARIOS ---
        if (stationId === 1 || stationId === 4) {
            //  HEALTHY (Suria KLCC & TAR UMT)
            //  Stable 230V with tiny fluctuations
            voltage = 230 + (Math.random() * 1 - 0.5); 
            temp = 30 + (Math.random() * 2);
            errorRate = 0.0;
        } 
        else if (stationId === 2) {
            //  CRITICAL (Pavilion) - EXTREME RISK
            //  Massive Volatility: Swing between 200V and 280V to spike 'instability' metric
            voltage = (Math.random() > 0.5) ? 280 : 200; 
            temp = 105 + (Math.random() * 5); // >100°C is definite fire hazard
            errorRate = 0.95; // 95% Error Rate (Almost impossible for model to ignore)
        } 
        else if (stationId === 3) {
            //  HIGH RISK (Mid Valley)
            //  High Volatility: 250V - 270V swings
            voltage = 260 + (Math.random() * 20); 
            temp = 110 + (Math.random() * 5);
            errorRate = 0.85; // Increased from 0.15 to 0.50 to trigger model
        }

        try {
            const res = await axios.post(LARAVEL_API_URL, {
                station_id: stationId, 
                voltage: voltage,
                temperature: temp,
                error_rate: errorRate
            });

            // Log based on status
            const statusIcon = (stationId === 1 || stationId === 4) ? "✅" : "🔥";
            
            if (res.data) {
                 // Note: Adjust logging based on what your API actually returns
                console.log(`      ${statusIcon} [Station ${stationId}] Sent: ${voltage.toFixed(1)}V | ${temp.toFixed(1)}°C | Err: ${errorRate}`);
            }
        } catch (error) {
            console.error(`      [Station ${stationId}] Error: ${error.message}`);
        }
    }
    console.log("      -----------------------------------");
}