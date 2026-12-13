@props([
    'latitude' => null,
    'longitude' => null,
    'latitudeName' => 'latitude',
    'longitudeName' => 'longitude',
])

@php
    $initialLatitude = old($latitudeName, $latitude);
    $initialLongitude = old($longitudeName, $longitude);
    $pickerId = 'location-picker-'.\Illuminate\Support\Str::uuid();
@endphp

<div id="{{ $pickerId }}" class="space-y-3" data-location-picker>
    <div id="{{ $pickerId }}-map" class="w-full h-[320px] rounded-xl border border-gray-300 overflow-hidden" role="region" aria-label="Peta lokasi toko"></div>
    <input type="hidden" name="{{ $latitudeName }}" value="{{ $initialLatitude }}" data-latitude>
    <input type="hidden" name="{{ $longitudeName }}" value="{{ $initialLongitude }}" data-longitude>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-gray-600" aria-live="polite" data-coordinate-text>
            @if ($initialLatitude !== null && $initialLatitude !== '' && $initialLongitude !== null && $initialLongitude !== '')
                Koordinat: {{ number_format((float) $initialLatitude, 7, '.', '') }}, {{ number_format((float) $initialLongitude, 7, '.', '') }}
            @else
                Lokasi belum dipilih. Klik peta atau geser penanda.
            @endif
        </p>
        <button type="button" data-geolocate
                class="rounded-lg border border-[#2d5a27] px-4 py-2 text-sm font-medium text-[#2d5a27] hover:bg-[#eef3ea] focus:outline-none focus:ring-2 focus:ring-[#2d5a27]/20">
            Gunakan lokasi saya
        </button>
    </div>
    <p class="hidden text-sm text-red-600" data-location-error role="status"></p>
</div>

@once
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        (() => {
            const initializeLocationPickers = () => {
                document.querySelectorAll('[data-location-picker]').forEach((picker) => {
                    if (picker.dataset.initialized === 'true' || typeof L === 'undefined') {
                        return;
                    }

                    picker.dataset.initialized = 'true';
                    const mapElement = picker.querySelector('[id$="-map"]');
                    const latitudeInput = picker.querySelector('[data-latitude]');
                    const longitudeInput = picker.querySelector('[data-longitude]');
                    const coordinateText = picker.querySelector('[data-coordinate-text]');
                    const errorText = picker.querySelector('[data-location-error]');
                    const geolocateButton = picker.querySelector('[data-geolocate]');
                    const hasSavedLocation = latitudeInput.value !== '' && longitudeInput.value !== '';
                    const initialPosition = hasSavedLocation
                        ? [Number(latitudeInput.value), Number(longitudeInput.value)]
                        : [-8.1845, 113.6681];

                    const map = L.map(mapElement).setView(initialPosition, hasSavedLocation ? 15 : 12);
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 19,
                        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>',
                    }).addTo(map);

                    const marker = L.marker(initialPosition, { draggable: true }).addTo(map);
                    const setLocation = (position) => {
                        const latitude = position.lat.toFixed(7);
                        const longitude = position.lng.toFixed(7);
                        latitudeInput.value = latitude;
                        longitudeInput.value = longitude;
                        coordinateText.textContent = `Koordinat: ${latitude}, ${longitude}`;
                        errorText.textContent = '';
                        errorText.classList.add('hidden');
                    };

                    map.on('click', (event) => {
                        marker.setLatLng(event.latlng);
                        setLocation(event.latlng);
                    });
                    marker.on('dragend', () => setLocation(marker.getLatLng()));
                    geolocateButton.addEventListener('click', () => {
                        errorText.classList.add('hidden');
                        if (!navigator.geolocation) {
                            errorText.textContent = 'Peramban Anda belum mendukung fitur lokasi. Silakan pilih titik di peta.';
                            errorText.classList.remove('hidden');
                            return;
                        }

                        navigator.geolocation.getCurrentPosition((position) => {
                            const location = L.latLng(position.coords.latitude, position.coords.longitude);
                            marker.setLatLng(location);
                            map.setView(location, 16);
                            setLocation(location);
                        }, (error) => {
                            errorText.textContent = error.code === error.PERMISSION_DENIED
                                ? 'Izin lokasi belum diberikan. Anda tetap bisa memilih titik dengan mengklik peta.'
                                : 'Lokasi belum dapat ditemukan. Silakan pilih titik dengan mengklik peta.';
                            errorText.classList.remove('hidden');
                        }, { enableHighAccuracy: true, timeout: 10000 });
                    });

                    map.whenReady(() => {
                        window.requestAnimationFrame(() => map.invalidateSize());
                        if ('ResizeObserver' in window) {
                            new ResizeObserver(() => map.invalidateSize()).observe(mapElement);
                        }
                    });
                });
            };

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initializeLocationPickers, { once: true });
            } else {
                initializeLocationPickers();
            }
        })();
    </script>
@endonce
