const fetch = require('node-fetch'); // Ensure: npm install node-fetch

// --- CONFIGURATION ---
const SIMULATOR_URL = 'http://localhost:9999'; 
const CP_ID = 'CP_1'; // Must match your .env file

async function triggerChaos() {
    console.log("--------------------------------------------------");
    console.log("  🔥 SENDING HIGH RISK DATA TO SIMULATOR");
    console.log("--------------------------------------------------");
    console.log(`Target: ${SIMULATOR_URL}/charge-points/${CP_ID}`);

    // Helper Function to send requests safely
    async function sendCommand(endpoint, body) {
        try {
            const url = `${SIMULATOR_URL}${endpoint}`;
            console.log(`\n➡️  POST ${endpoint}`);
            
            const response = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(body)
            });

            // 1. Read Raw Text first (Prevents JSON crash)
            const rawText = await response.text(); 
            
            // 2. Log Status
            if (response.ok) {
                console.log(`   ✅ Success (${response.status}): ${rawText}`);
            } else {
                console.log(`   ⚠️  Failed (${response.status}): ${rawText}`);
            }
        } catch (error) {
            console.log(`   ❌ Network Error: Is Simulator running on port 9999?`);
            console.log(`      (${error.message})`);
        }
    }

    // --- 1. START TRANSACTION ---
    // (We try both common URL patterns for SolidStudio simulators)
    await sendCommand(`/charge-points/${CP_ID}/transaction/start`, { idToken: 'TAG_1' });

    // --- 2. SEND HIGH VOLTAGE (BURST) ---
    console.log("\n[ Injecting 5 Bursts of High Voltage... ]");
    
    for (let i = 1; i <= 5; i++) {
        const voltage = (265 + Math.random() * 10).toFixed(2); // ~270V
        const temp = (65 + Math.random() * 5).toFixed(1);      // ~68°C

        await sendCommand(`/charge-points/${CP_ID}/meter-values`, {
            connectorId: 1,
            transactionId: 1,
            meterValue: [{
                timestamp: new Date().toISOString(),
                sampledValue: [
                    { measurand: "Voltage", value: voltage, unit: "V" },
                    { measurand: "Temperature.Internal", value: temp, unit: "Celsius" }
                ]
            }]
        });

        await new Promise(r => setTimeout(r, 1000)); // Wait 1s
    }

    console.log("\n✅ Done.");
}

triggerChaos();