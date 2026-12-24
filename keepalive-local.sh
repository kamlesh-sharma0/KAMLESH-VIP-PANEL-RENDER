#!/bin/sh
# Keep Render free-tier service warm while this device/app is running.
while true; do
  curl -s --max-time 45 -o /dev/null https://kamlesh-vip-panel.onrender.com/login || true
  sleep 180
done
