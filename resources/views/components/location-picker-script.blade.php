<script>
(() => {
    const orientalMindoroCenter = [13.1, 121.2];
    let leafletPromise;
    let lastGeocoderRequestAt = 0;
    let geocoderQueue = Promise.resolve();

    const loadLeaflet = () => {
        if (window.L) {
            return Promise.resolve(window.L);
        }

        if (!leafletPromise) {
            leafletPromise = new Promise((resolve, reject) => {
                const script = document.createElement('script');
                script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
                script.integrity = 'sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=';
                script.crossOrigin = '';
                script.onload = () => resolve(window.L);
                script.onerror = () => reject(new Error('Leaflet could not be loaded.'));
                document.head.append(script);
            });
        }

        return leafletPromise;
    };

    const geocode = (url) => {
        const request = geocoderQueue.then(async () => {
            const wait = Math.max(0, 1000 - (Date.now() - lastGeocoderRequestAt));
            if (wait > 0) {
                await new Promise((resolve) => window.setTimeout(resolve, wait));
            }

            lastGeocoderRequestAt = Date.now();
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
            });

            if (!response.ok) {
                throw new Error('Address lookup failed.');
            }

            return response.json();
        });

        geocoderQueue = request.catch(() => {});

        return request;
    };

    document.querySelectorAll('[data-location-picker]').forEach((picker) => {
        const latitude = document.getElementById(picker.dataset.latitudeTarget);
        const longitude = document.getElementById(picker.dataset.longitudeTarget);
        const address = picker.dataset.addressTarget
            ? document.getElementById(picker.dataset.addressTarget)
            : null;
        const status = picker.querySelector('[data-location-status]');
        const addressSearch = picker.querySelector('[data-address-search]');
        const addressSearchButton = picker.querySelector('[data-address-search-button]');
        const button = picker.querySelector('[data-use-current-location]')
            || picker.querySelector('button:not([data-address-search-button])')
            || picker.querySelector('button');
        const mapElement = picker.querySelector('[data-location-map]');
        let map = null;
        let marker = null;
        let selectionVersion = 0;
        let searchVersion = 0;
        let reverseLookupTimer = null;

        const readCoordinates = () => {
            const lat = Number.parseFloat(latitude.value);
            const lng = Number.parseFloat(longitude.value);

            return Number.isFinite(lat) && Number.isFinite(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180
                ? [lat, lng]
                : null;
        };

        const updateMarker = (coordinates, center = false) => {
            if (!map || !coordinates) {
                return;
            }

            if (!marker) {
                marker = window.L.marker(coordinates, { draggable: true }).addTo(map);
                marker.on('dragend', () => setCoordinates(marker.getLatLng().lat, marker.getLatLng().lng));
            } else {
                marker.setLatLng(coordinates);
            }

            if (center) {
                map.setView(coordinates, Math.max(map.getZoom(), 16));
            }
        };

        const reverseGeocode = (lat, lng, version) => {
            const query = new URLSearchParams({
                format: 'jsonv2',
                lat: String(lat),
                lon: String(lng),
                zoom: '18',
            });

            geocode(`https://nominatim.openstreetmap.org/reverse?${query}`)
                .then((result) => {
                    if (version !== selectionVersion) {
                        return;
                    }

                    if (typeof result.display_name !== 'string' || result.display_name === '') {
                        status.textContent = 'Location selected, but no address was found. Enter the branch address manually.';
                        return;
                    }

                    address.value = result.display_name;
                    status.textContent = 'Address and map pin selected. Review the branch address before onboarding.';
                })
                .catch(() => {
                    if (version === selectionVersion) {
                        status.textContent = 'Map pin selected, but the address lookup failed. Enter the branch address manually.';
                    }
                });
        };

        const setCoordinates = (lat, lng, options = {}) => {
            const latitudeValue = Number(lat);
            const longitudeValue = Number(lng);

            if (!Number.isFinite(latitudeValue) || !Number.isFinite(longitudeValue)
                || latitudeValue < -90 || latitudeValue > 90
                || longitudeValue < -180 || longitudeValue > 180) {
                status.textContent = 'Choose a valid point on the map.';
                return;
            }

            const version = ++selectionVersion;
            if (!options.fromSearch) {
                searchVersion++;
            }

            latitude.value = latitudeValue.toFixed(7);
            longitude.value = longitudeValue.toFixed(7);
            updateMarker([latitudeValue, longitudeValue], options.center === true);

            if (typeof options.address === 'string' && options.address !== '' && address) {
                address.value = options.address;
                status.textContent = 'Address and map pin selected. Review the branch address before onboarding.';
                return;
            }

            if (address) {
                status.textContent = 'Map pin selected. Looking up the branch address...';
                window.clearTimeout(reverseLookupTimer);
                reverseLookupTimer = window.setTimeout(() => {
                    reverseGeocode(latitudeValue, longitudeValue, version);
                }, 700);
                return;
            }

            status.textContent = 'Delivery pin updated. Check that it matches the address and landmark.';
        };

        if (address && addressSearch && addressSearchButton) {
            const searchAddress = async () => {
                const queryText = addressSearch.value.trim();
                if (queryText === '') {
                    status.textContent = 'Enter an address or place to search.';
                    addressSearch.focus();
                    return;
                }

                const version = ++searchVersion;
                selectionVersion++;
                window.clearTimeout(reverseLookupTimer);
                status.textContent = 'Searching for the address...';

                const query = new URLSearchParams({
                    format: 'jsonv2',
                    q: queryText,
                    limit: '1',
                });

                try {
                    const results = await geocode(`https://nominatim.openstreetmap.org/search?${query}`);
                    if (version !== searchVersion) {
                        return;
                    }

                    const result = Array.isArray(results) ? results[0] : null;
                    if (!result) {
                        status.textContent = 'No matching address found. Try a nearby street or landmark.';
                        return;
                    }

                    setCoordinates(result.lat, result.lon, {
                        address: result.display_name,
                        center: true,
                        fromSearch: true,
                    });
                } catch {
                    if (version === searchVersion) {
                        status.textContent = 'Address search failed. Check your connection and try again.';
                    }
                }
            };

            addressSearchButton.addEventListener('click', searchAddress);
            addressSearch.addEventListener('keydown', (event) => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    searchAddress();
                }
            });
            address.addEventListener('input', () => {
                selectionVersion++;
                searchVersion++;
                window.clearTimeout(reverseLookupTimer);
            });
        }

        if (mapElement && picker.hasAttribute('data-map-picker')) {
            loadLeaflet().then(() => {
                const initialCoordinates = readCoordinates();
                const center = initialCoordinates || orientalMindoroCenter;
                map = window.L.map(mapElement, { scrollWheelZoom: false }).setView(center, initialCoordinates ? 16 : 10);

                window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>',
                }).addTo(map);

                if (initialCoordinates) {
                    updateMarker(initialCoordinates);
                }

                map.on('click', ({ latlng }) => setCoordinates(latlng.lat, latlng.lng));
                window.setTimeout(() => map.invalidateSize(), 0);
            }).catch(() => {
                status.textContent = address
                    ? 'The map could not load. Search for the branch address or try again later.'
                    : 'The map could not load. You can still enter coordinates or use your current location.';
            });

            [latitude, longitude].forEach((input) => input.addEventListener('change', () => {
                const coordinates = readCoordinates();
                if (coordinates) {
                    updateMarker(coordinates, true);
                }
            }));
        }

        button.addEventListener('click', () => {
            if (!navigator.geolocation) {
                status.textContent = address
                    ? 'Location access is unavailable. Search for the address or choose a point on the map.'
                    : 'Location access is unavailable. Enter coordinates or choose a point on the map.';
                return;
            }

            status.textContent = 'Finding your location...';
            navigator.geolocation.getCurrentPosition(({ coords }) => {
                setCoordinates(coords.latitude, coords.longitude, { center: true });
                if (!address) {
                    status.textContent = 'Current location added. Check that the pin matches the delivery address.';
                }
            }, () => {
                status.textContent = address
                    ? 'Could not access your location. Allow location access, search for the address, or choose a point on the map.'
                    : 'Could not access your location. Allow location access, choose a point on the map, or enter coordinates.';
            }, { enableHighAccuracy: true, timeout: 10000 });
        });
    });
})();
</script>
