// IoT JS
async function triggerIoT(action, tv_ip) {
    if (!tv_ip) {
        console.warn("TV IP not set, skipping IoT trigger");
        return;
    }

    console.log(`Triggering IoT TV: ${action} at ${tv_ip}`);
    
    try {
        const res = await fetch('../api/iot_trigger.php', {
            method: 'POST',
            body: JSON.stringify({ action, tv_ip }),
            headers: {'Content-Type': 'application/json'}
        });
        const result = await res.json();
        console.log("IoT Response:", result);
    } catch (e) {
        console.error("IoT Trigger Failed:", e);
    }
}
