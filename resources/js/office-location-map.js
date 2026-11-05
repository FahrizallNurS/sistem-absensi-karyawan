import L from 'leaflet';

const DEFAULT_ZOOM = 15;
const DEFAULT_RADIUS = 100;
const PRECISION = 1e7;

function toNumber(value) {
    if (value === null || value === undefined) {
        return null;
    }

    const normalized = typeof value === 'string' ? value.trim() : value;

    if (normalized === '') {
        return null;
    }

    const number = Number(normalized);

    return Number.isFinite(number) ? number : null;
}

document.addEventListener('alpine:init', () => {
    window.Alpine.data('officeLocationMap', () => ({
        map: null,
        marker: null,
        circle: null,
        observer: null,
        latitude: null,
        longitude: null,
        radius: DEFAULT_RADIUS,
        defaultLatitude: -7.7956,
        defaultLongitude: 110.3695,
        zoom: DEFAULT_ZOOM,
        autoLocate: false,
        locating: false,
        locationNotice: null,

        get hasCoordinates() {
            return this.latitude !== null && this.longitude !== null;
        },

        get coordinateLabel() {
            if (this.hasCoordinates) {
                return `${this.latitude.toFixed(7)}, ${this.longitude.toFixed(7)}`;
            }

            return this.locating
                ? 'Mendeteksi lokasi Anda...'
                : 'Klik peta untuk memilih titik';
        },

        init() {
            const options = this.$el.dataset;

            this.latitude = toNumber(options.latitude);
            this.longitude = toNumber(options.longitude);
            this.radius = Math.max(1, toNumber(options.radius) ?? DEFAULT_RADIUS);
            this.defaultLatitude =
                toNumber(options.defaultLatitude) ?? this.defaultLatitude;
            this.defaultLongitude =
                toNumber(options.defaultLongitude) ?? this.defaultLongitude;
            this.zoom = toNumber(options.zoom) ?? this.zoom;
            this.autoLocate = options.autoLocate === 'true';

            this.$nextTick(() => {
                this.createMap();

                if (this.autoLocate && !this.hasCoordinates) {
                    this.locateCurrentPosition(false);
                }
            });
        },

        createMap() {
            if (!this.$refs.map || this.map) {
                return;
            }

            const center = this.hasCoordinates
                ? [this.latitude, this.longitude]
                : [this.defaultLatitude, this.defaultLongitude];

            this.map = L.map(this.$refs.map, {
                center,
                zoom: this.zoom,
                scrollWheelZoom: true,
            });

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution:
                    '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
            }).addTo(this.map);

            this.map.on('click', (event) => {
                this.placeMarker(event.latlng.lat, event.latlng.lng);
                this.persistCoordinates();
            });

            if (this.hasCoordinates) {
                this.placeMarker(this.latitude, this.longitude);
            }

            this.observer = new ResizeObserver(() => this.map?.invalidateSize());
            this.observer.observe(this.$refs.map);
        },

        placeMarker(latitude, longitude) {
            this.latitude = Number(latitude);
            this.longitude = Number(longitude);

            if (!this.marker) {
                this.marker = L.marker([this.latitude, this.longitude], {
                    draggable: true,
                    icon: this.pinIcon(),
                    title: 'Titik lokasi kantor',
                }).addTo(this.map);

                this.marker.on('drag', () => {
                    const position = this.marker.getLatLng();

                    this.latitude = position.lat;
                    this.longitude = position.lng;
                    this.syncCircle();
                });

                this.marker.on('dragend', () => this.persistCoordinates());
            } else {
                this.marker.setLatLng([this.latitude, this.longitude]);
            }

            this.syncCircle();
        },

        syncCircle() {
            if (!this.map) {
                return;
            }

            if (!this.hasCoordinates) {
                this.circle?.remove();
                this.circle = null;

                return;
            }

            if (!this.circle) {
                this.circle = L.circle([this.latitude, this.longitude], {
                    radius: this.radius,
                    color: '#2563eb',
                    weight: 2,
                    fillColor: '#3b82f6',
                    fillOpacity: 0.12,
                }).addTo(this.map);

                return;
            }

            this.circle.setLatLng([this.latitude, this.longitude]);
            this.circle.setRadius(this.radius);
        },

        updateRadius(value) {
            this.radius = Math.max(1, toNumber(value) ?? DEFAULT_RADIUS);
            this.syncCircle();
        },

        locateCurrentPosition(override = true) {
            if (this.locating) {
                return;
            }

            if (!window.isSecureContext || !navigator.geolocation) {
                this.locationNotice =
                    'Deteksi lokasi tidak tersedia. Pilih titik kantor secara manual pada peta.';
                this.fallbackToDefaultCenter();

                return;
            }

            this.locating = true;
            this.locationNotice = null;

            navigator.geolocation.getCurrentPosition(
                (position) => {
                    this.locating = false;

                    if (!override && this.hasCoordinates) {
                        return;
                    }

                    this.usePosition(
                        position.coords.latitude,
                        position.coords.longitude,
                    );
                },
                (error) => {
                    this.locating = false;
                    this.locationNotice = this.geolocationErrorMessage(error);
                    this.fallbackToDefaultCenter();
                },
                {
                    enableHighAccuracy: true,
                    maximumAge: 0,
                    timeout: 10000,
                },
            );
        },

        usePosition(latitude, longitude) {
            if (!this.map) {
                return;
            }

            this.map.setView(
                [latitude, longitude],
                Math.max(this.map.getZoom(), 17),
            );
            this.placeMarker(latitude, longitude);
            this.persistCoordinates();
        },

        fallbackToDefaultCenter() {
            if (this.hasCoordinates || !this.map) {
                return;
            }

            this.map.setView(
                [this.defaultLatitude, this.defaultLongitude],
                this.zoom,
            );
        },

        geolocationErrorMessage(error) {
            if (error.code === error.PERMISSION_DENIED) {
                return 'Akses lokasi ditolak. Pilih titik kantor secara manual pada peta.';
            }

            if (error.code === error.POSITION_UNAVAILABLE) {
                return 'Lokasi saat ini tidak tersedia. Pilih titik kantor secara manual pada peta.';
            }

            if (error.code === error.TIMEOUT) {
                return 'Deteksi lokasi melebihi batas waktu. Pilih titik kantor secara manual pada peta.';
            }

            return 'Gagal mendeteksi lokasi. Pilih titik kantor secara manual pada peta.';
        },

        persistCoordinates() {
            if (!this.hasCoordinates || !this.$wire) {
                return;
            }

            this.$wire
                .updateCoordinates(
                    Math.round(this.latitude * PRECISION) / PRECISION,
                    Math.round(this.longitude * PRECISION) / PRECISION,
                )
                .catch(() => {});
        },

        pinIcon() {
            return L.divIcon({
                className: 'office-location-marker',
                html: `<svg width="32" height="42" viewBox="0 0 32 42" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path d="M16 1C7.7 1 1 7.7 1 16c0 11 15 25 15 25s15-14 15-25C31 7.7 24.3 1 16 1Z" fill="#2563eb" stroke="#ffffff" stroke-width="2"/>
                    <circle cx="16" cy="16" r="6" fill="#ffffff"/>
                </svg>`,
                iconSize: [32, 42],
                iconAnchor: [16, 42],
            });
        },

        destroy() {
            this.observer?.disconnect();
            this.map?.remove();
            this.map = null;
            this.marker = null;
            this.circle = null;
        },
    }));
});
