const WebSocket = require('ws');

// 1. Create Server for Simulator (Port 6001)
const wss = new WebSocket.Server({ port: 6001 });

console.log("--------------------------------------------------");
console.log("  ⚡ AUTO-PILOT PROXY RUNNING");
console.log("--------------------------------------------------");

// Define the IDs used by the Auto-Pilot so we can filter them out later
const AUTO_IDS = ["msg_100", "msg_101", "msg_102"];

wss.on('connection', function connection(ws, req) {
    const protocol = req.headers['sec-websocket-protocol'] || 'ocpp2.0.1';
    console.log(`\n[Simulator Connected] Protocol: ${protocol}`);

    // 2. Connect to Laravel (Port 6002)
    const laravel = new WebSocket('ws://localhost:6002/ocpp/CP001');

    laravel.on('open', function open() {
        console.log("  -> Connected to Laravel Backend");

        // Start the Auto-Pilot after 5 seconds
        console.log("  ⏳ Waiting 5 seconds before starting simulation...");
        setTimeout(() => {
            runSimulation(laravel);
        }, 5000);
    });

    // --- FORWARDING LOGIC (THE FIX IS HERE) ---

    // 1. Simulator -> Laravel (Forward everything)
    ws.on('message', (msg) => { 
        if (laravel.readyState === WebSocket.OPEN) laravel.send(msg); 
    });

    // 2. Laravel -> Simulator (FILTER OUT AUTO-PILOT MESSAGES)
    laravel.on('message', (data) => {
        if (ws.readyState === WebSocket.OPEN) {
            try {
                const msg = JSON.parse(data);
                // Check if this is a response to one of OUR fake messages
                // msg[1] is the UniqueID in OCPP messages
                if (AUTO_IDS.includes(msg[1])) {
                    // console.log(`  [Proxy] Swallowing response for ${msg[1]}`);
                    return; // Do NOT forward this to the simulator
                }
            } catch (e) {
                // Ignore parse errors
            }
            // If it's not a fake message, forward it to the simulator
            ws.send(data);
        }
    });
    
    ws.on('close', () => laravel.close());
    laravel.on('error', (e) => console.log("Laravel Error:", e.message));
});

function runSimulation(laravelSocket) {
    const txId = "TX_" + Math.floor(Math.random() * 10000);
    
    console.log("\n  🚀 [AUTO] Sending 'Transaction Started'...");
    const startMsg = [
        2, "msg_100", "TransactionEvent", 
        { 
            eventType: "Started", 
            timestamp: new Date().toISOString(),
            triggerReason: "Authorized",
            transactionInfo: { transactionId: txId },
            idToken: { idToken: "AUTO_DEMO_TAG", type: "ISO14443" }
        }
    ];
    laravelSocket.send(JSON.stringify(startMsg));

    setTimeout(() => {
        console.log("  ⚡ [AUTO] Sending 15 kWh Energy Update...");
        const meterMsg = [
            2, "msg_101", "TransactionEvent",
            {
                eventType: "Updated",
                timestamp: new Date().toISOString(),
                triggerReason: "MeterValue",
                transactionInfo: { transactionId: txId },
                meterValue: [{
                    timestamp: new Date().toISOString(),
                    sampledValue: [{ value: 15, unit: "kWh" }]
                }]
            }
        ];
        laravelSocket.send(JSON.stringify(meterMsg));
    }, 3000);

    setTimeout(() => {
        console.log("  RX [AUTO] Sending 'Transaction Stopped'...");
        const stopMsg = [
            2, "msg_102", "TransactionEvent",
            {
                eventType: "Ended",
                timestamp: new Date().toISOString(),
                triggerReason: "StopAuthorized",
                transactionInfo: { transactionId: txId }
            }
        ];
        laravelSocket.send(JSON.stringify(stopMsg));
        console.log("  ✅ Simulation Cycle Complete. Check your Dashboard!");
    }, 6000);
}