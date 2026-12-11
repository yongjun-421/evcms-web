// debug_simulation.js
const SIMULATOR_API = 'http://127.0.0.1:9999'; // Using 127.0.0.1 is safer than localhost
const CP_ID = 'CP_001'; 

async function runDebug() {
    console.log("🔍 DEBUGGING SIMULATOR API...");
    console.log(`Target: ${SIMULATOR_API}/charge-points/${CP_ID}/transaction/start`);

    try {
        const response = await fetch(`${SIMULATOR_API}/charge-points/${CP_ID}/transaction/start`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ idToken: 'DEBUG_TAG' })
        });

        console.log(`\n--- STATUS: ${response.status} ${response.statusText} ---`);
        
        // Get raw text first
        const rawText = await response.text();
        console.log("RAW RESPONSE BODY:");
        console.log("--------------------------------------------------");
        console.log(rawText);
        console.log("--------------------------------------------------");

    } catch (error) {
        console.error("❌ NETWORK ERROR:", error.message);
    }
}

runDebug();