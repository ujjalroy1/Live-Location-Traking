<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Live Location Tracker & Router</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet-routing-machine@latest/dist/leaflet-routing-machine.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.css" />

    <style>
        body,
        html {
            height: 100%;
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        #map {
            height: calc(100% - 60px);
            width: 100%;
        }

        header {
            height: 60px;
            padding: 0 15px;
            background: #2d3748;
            color: white;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
            z-index: 1000;
            position: relative;
        }

        .info {
            position: absolute;
            top: 80px;
            left: 10px;
            padding: 15px;
            background: #fff;
            border-radius: 8px;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            width: 220px;
        }

        .close-info {
            position: absolute;
            top: 5px;
            right: 10px;
            cursor: pointer;
            font-size: 20px;
            font-weight: bold;
            color: #cbd5e0;
            line-height: 1;
        }

        .close-info:hover {
            color: #4a5568;
        }

        .distance-panel {
            position: absolute;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            background: #4a5568;
            color: white;
            padding: 10px 25px;
            border-radius: 30px;
            z-index: 1000;
            font-weight: bold;
            font-size: 1.1em;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
            display: none;
        }

        #error {
            position: fixed;
            top: 80px;
            left: 50%;
            transform: translateX(-50%);
            background: #ff4d4d;
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            display: none;
            z-index: 2000;
        }

        #error.show {
            display: block;
        }

        .leaflet-control-geocoder {
            margin-top: 15px !important;
        }
    </style>
</head>

<body>

    <header>
        <strong>Real-Time Tracker & Navigator By AU Ltd</strong>
        <span>Visit: <a href="https://aultdbd.com/" style="color: #63b3ed; text-decoration: none;"><b>aultdbd.com</b></a></span>
        <div>Status: <span id="status">Initializing...</span></div>
    </header>

    <div id="error"></div>
    <div id="map"></div>

    <div class="info" id="user-info-panel">
        <span class="close-info" onclick="document.getElementById('user-info-panel').style.display='none'">&times;</span>
        <div><strong>Active Users:</strong> <span id="active-users">0</span></div>
        <hr>
        <small>Your Position:</small>
        <div id="your-location">Waiting...</div>
    </div>

    <div id="distance-info" class="distance-panel">
        Distance: <span id="km-text">0</span> km
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet-routing-machine@latest/dist/leaflet-routing-machine.js"></script>
    <script src="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.js"></script>

    <script>
        window.REVERB_KEY = "{{ env('VITE_REVERB_APP_KEY', env('REVERB_APP_KEY')) }}";
        window.REVERB_HOST = "{{ env('VITE_REVERB_HOST', env('REVERB_HOST')) }}";
        window.REVERB_PORT = {
            {
                env('VITE_REVERB_PORT', env('REVERB_PORT', 443))
            }
        };
        window.REVERB_SCHEME = "{{ env('VITE_REVERB_SCHEME', env('REVERB_SCHEME', 'https')) }}";
        window.sessionId = "{{ session()->getId() }}";
    </script>

    @vite(['resources/js/app.js'])

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            let userCoords = null;
            let destinationCoords = null;
            let routingControl = null;
            const markers = {};

            const map = L.map('map').setView([0, 0], 2);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);

            const showError = (msg) => {
                const e = document.getElementById('error');
                e.textContent = msg;
                e.classList.add('show');
                setTimeout(() => e.classList.remove('show'), 5000);
            };

            const geocoder = L.Control.geocoder({
                defaultMarkGeocode: false,
                placeholder: "Search destination..."
            }).on('markgeocode', function(e) {
                destinationCoords = e.geocode.center;
                calculateRoute();
                if (userCoords) {
                    map.fitBounds(L.latLngBounds([userCoords, destinationCoords]), {
                        padding: [50, 50]
                    });
                }
            }).addTo(map);

            const calculateRoute = () => {
                if (!userCoords || !destinationCoords) return;
                if (routingControl) {
                    routingControl.setWaypoints([L.latLng(userCoords.lat, userCoords.lng), L.latLng(destinationCoords.lat, destinationCoords.lng)]);
                } else {
                    routingControl = L.Routing.control({
                        waypoints: [L.latLng(userCoords.lat, userCoords.lng), L.latLng(destinationCoords.lat, destinationCoords.lng)],
                        routeWhileDragging: false,
                        addWaypoints: false,
                        show: false
                    }).on('routesfound', function(e) {
                        document.getElementById('distance-info').style.display = 'block';
                        document.getElementById('km-text').textContent = (e.routes[0].summary.totalDistance / 1000).toFixed(2);
                    }).addTo(map);
                }
            };

            const updateMarker = (id, lat, lng) => {
                const isMe = id === window.sessionId;
                if (!markers[id]) {
                    const icon = L.divIcon({
                        html: `<div style="background:${isMe ? '#667eea' : '#10b981'}; width:18px;height:18px;border-radius:50%;border:2px solid #fff;box-shadow:0 1px 4px #000;"></div>`,
                        iconSize: [18, 18],
                        iconAnchor: [9, 9]
                    });
                    markers[id] = L.marker([lat, lng], {
                        icon
                    }).addTo(map).bindPopup(isMe ? 'You' : 'User');
                } else {
                    markers[id].setLatLng([lat, lng]);
                }

                if (isMe) {
                    userCoords = {
                        lat,
                        lng
                    };
                    document.getElementById('your-location').textContent = `${lat.toFixed(4)}, ${lng.toFixed(4)}`;
                    if (destinationCoords) calculateRoute();
                }
                document.getElementById('active-users').textContent = Object.keys(markers).length;
            };

            const sendLocation = (lat, lng) => {
                fetch("{{ route('location.update') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        latitude: lat,
                        longitude: lng
                    })
                }).catch(() => showError('Sync failed'));
            };

            if (navigator.geolocation) {
                navigator.geolocation.watchPosition(p => {
                    const {
                        latitude,
                        longitude
                    } = p.coords;
                    sendLocation(latitude, longitude);
                    updateMarker(window.sessionId, latitude, longitude);
                    if (!map.hasSetView) {
                        map.setView([latitude, longitude], 15);
                        map.hasSetView = true;
                    }
                    document.getElementById('status').textContent = 'Live';
                }, () => {
                    showError('Location access denied');
                }, {
                    enableHighAccuracy: true
                });
            }

            const initEcho = setInterval(() => {
                if (window.Echo) {
                    clearInterval(initEcho);
                    window.Echo.channel('location-tracking').listen('.location-update', (e) => {
                        if (e.userId !== window.sessionId) updateMarker(e.userId, e.latitude, e.longitude);
                    });
                }
            }, 500);
        });
    </script>
</body>

</html>