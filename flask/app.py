from flask import Flask, jsonify
from apscheduler.schedulers.background import BackgroundScheduler
import requests

app = Flask(__name__)

# the most recent result, updated in the background
latest = {"aqi": None, "pm2_5": None, "pm10": None, "updated": None}

def fetch_air_quality():
    response = requests.get(
        "https://air-quality-api.open-meteo.com/v1/air-quality",
        params={
            "latitude": -41.29,
            "longitude": 174.78,
            "current": "european_aqi,pm2_5,pm10",
        },
        timeout=10,
    )
    current = response.json().get("current", {})
    latest.update({
        "aqi":   current.get("european_aqi"),
        "pm2_5": current.get("pm2_5"),
        "pm10":  current.get("pm10"),
        "updated": current.get("time"),
    })
    print("Air quality updated:", latest, flush=True)

# fetch once at startup so there's data immediately
fetch_air_quality()

# then refresh every 30 minutes in the background
scheduler = BackgroundScheduler()
scheduler.add_job(fetch_air_quality, "interval", minutes=30)
scheduler.start()

@app.route("/data")
def data():
    return jsonify(latest)

if __name__ == "__main__":
    app.run(host="0.0.0.0", port=5000, use_reloader=False)
