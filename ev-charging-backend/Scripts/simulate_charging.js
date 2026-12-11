// simulate_charging.js
// This script forces the simulator to Start Charging -> Use Energy -> Stop Charging

const SIMULATOR_API = 'http://localhost:9999';
const CP_ID = 'CP_001'; // Must match your .env file in the simulator

async function runSimulation() {
    console.log("--------------------------------------------------");
    console.log("  🔋 STARTING CHARGING SIMULATION");
    console.log("--------------------------------------------------");

    try {
        // 1. START TRANSACTION
        console.log(`\n[1] Telling ${CP_ID} to START charging...`);
        const startResponse = await fetch(`${SIMULATOR_API}/charge-points/${CP_ID}/transaction/start`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ idToken: 'RFID_TAG_123' })
        });
        console.log("    Response:", await startResponse.json());

        // Wait 3 seconds to simulate time passing...
        console.log("    (Charging in progress...)");
        await new Promise(r => setTimeout(r, 3000));

        // 2. SEND ENERGY (METER VALUES)
        // We send 5000 Wh (5 kWh) to generate Revenue
        console.log(`\n[2] Sending 5 kWh energy usage...`);
        const meterResponse = await fetch(`${SIMULATOR_API}/charge-points/${CP_ID}/meter-values`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ 
                // value: 5000 Wh (5 kWh)
                value: 5000 
            })
        });
        console.log("    Response:", await meterResponse.json());

        // Wait 2 seconds...
        await new Promise(r => setTimeout(r, 2000));

        // 3. STOP TRANSACTION
        console.log(`\n[3] Telling ${CP_ID} to STOP charging...`);
        const stopResponse = await fetch(`${SIMULATOR_API}/charge-points/${CP_ID}/transaction/stop`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ idToken: 'RFID_TAG_123' })
        });
        console.log("    Response:", await stopResponse.json());

        console.log("\n--------------------------------------------------");
        console.log("  ✅ SIMULATION COMPLETE");
        console.log("  Check your Vue Dashboard now!");
        console.log("--------------------------------------------------");

    } catch (error) {
        console.error("\n❌ ERROR: Could not connect to Simulator.");
        console.error("Make sure the Simulator is running on port 9999.");
        console.error("Error details:", error.message);
    }
}

runSimulation();