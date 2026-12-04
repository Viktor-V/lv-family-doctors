/* stimulusFetch: 'lazy' */
import { Controller } from '@hotwired/stimulus';

const STYLE_URL = 'https://tiles.openfreemap.org/styles/liberty';
const CENTER = [24.1052, 56.9496];
const POPUP_MARGIN = 12;

export default class extends Controller {
    static values = {
        url: String,
        workerUrl: String,
        listUrl: String,
        openLabel: String,
        cardsLabel: String,
        chooseLabel: String,
        approximateLabel: String,
        error: String,
    };

    connect() {
        this.popup = null;
        this.disconnected = false;
        this.userInteracted = false;
        this.autoLocating = false;
        this.idleHandle = null;
        this.startTimeout = null;
        this.onPopupKeydown = (event) => {
            if (event.key === 'Escape') {
                this.popup?.remove();
            }
        };
        this.onAttributionClick = (event) => {
            const button = event.target.closest('.maplibregl-ctrl-attrib-button');

            if (!button) {
                return;
            }

            event.preventDefault();
            event.stopPropagation();

            const attribution = button.closest('.maplibregl-ctrl-attrib');

            if (!attribution) {
                return;
            }

            const open = !attribution.classList.contains('is-open');
            attribution.classList.toggle('is-open', open);

            if (open) {
                attribution.setAttribute('open', '');
            } else {
                attribution.removeAttribute('open');
            }
        };
        this.element.addEventListener('click', this.onAttributionClick, true);

        const start = () => {
            this.startTimeout = null;
            this.initializeMap();
        };

        if ('requestIdleCallback' in window) {
            this.idleHandle = window.requestIdleCallback(start, { timeout: 300 });
        } else {
            this.startTimeout = window.setTimeout(start, 50);
        }
    }

    async initializeMap() {
        if (this.disconnected) {
            return;
        }

        const maplibre = await import('maplibre-gl');

        if (this.disconnected) {
            return;
        }

        this.maplibre = maplibre;
        maplibre.setWorkerUrl(this.workerUrlValue);

        this.map = new maplibre.Map({
            container: this.element,
            style: STYLE_URL,
            center: CENTER,
            zoom: 7,
            minZoom: 6,
            maxZoom: 14,
            pixelRatio: Math.min(window.devicePixelRatio || 1, 2),
            attributionControl: false,
            renderWorldCopies: false,
            dragRotate: false,
            touchPitch: false,
            pitchWithRotate: false,
        });

        this.map.addControl(new maplibre.NavigationControl({ showCompass: false }), 'top-right');

        this.map.addControl(new maplibre.AttributionControl({ compact: true }), 'bottom-right');
        const attribution = this.map.getContainer().querySelector('.maplibregl-ctrl-attrib');
        attribution?.removeAttribute('open');
        attribution?.classList.remove('maplibregl-compact-show');

        const geolocate = new maplibre.GeolocateControl({
            positionOptions: {
                enableHighAccuracy: false,
                timeout: 5000,
                maximumAge: 300000,
            },
            trackUserLocation: false,
            showAccuracyCircle: true,
            showUserLocation: true,
            fitBoundsOptions: { maxZoom: 12 },
        });
        this.map.addControl(geolocate, 'top-right');
        this.geolocate = geolocate;

        geolocate.on('geolocate', (event) => {
            const inLatvia = this.isInLatvia(event.coords.latitude, event.coords.longitude);

            if (this.autoLocating && !inLatvia) {
                this.map.easeTo({ center: CENTER, zoom: 7 });
            } else if (inLatvia) {
                window.setTimeout(() => this.zoomOutToPractices(), 600);
            }

            if (this.autoLocating) {
                try {
                    sessionStorage.setItem('map-geolocation-centered', '1');
                } catch {
                    // Ignore unavailable session storage.
                }
            }

            this.autoLocating = false;
        });
        geolocate.on('error', () => {
            this.autoLocating = false;
        });

        this.map.on('dragstart', () => {
            this.userInteracted = true;
        });
        this.map.on('zoomstart', (event) => {
            if (event.originalEvent) {
                this.userInteracted = true;
            }
        });

        this.map.on('load', () => {
            this.hideMapLoading();
            this.loadPractices();
        });
    }

    async maybeLocate() {
        if (this.userInteracted || !navigator.geolocation) {
            return;
        }

        if (new URLSearchParams(window.location.search).has('doctor')) {
            return;
        }

        let permission = 'prompt';

        try {
            permission = (await navigator.permissions.query({ name: 'geolocation' })).state;
        } catch {
            // Permissions API is not available in some browsers.
        }

        if (permission === 'denied') {
            return;
        }

        if (permission === 'granted') {
            try {
                if (sessionStorage.getItem('map-geolocation-centered')) {
                    return;
                }
            } catch {
                // Ignore unavailable session storage.
            }
        }

        if (permission === 'prompt') {
            try {
                if (sessionStorage.getItem('map-geolocation-prompted')) {
                    return;
                }

                sessionStorage.setItem('map-geolocation-prompted', '1');
            } catch {
                // Ignore unavailable session storage.
            }
        }

        if (this.userInteracted) {
            return;
        }

        this.autoLocating = true;

        if (this.geolocate?.trigger() === false) {
            this.autoLocating = false;
        }
    }

    isInLatvia(latitude, longitude) {
        return latitude >= 55.4
            && latitude <= 58.3
            && longitude >= 20.5
            && longitude <= 28.5;
    }

    zoomOutToPractices() {
        if (this.userInteracted) {
            return;
        }

        if (!this.map.getLayer('practice-points') || !this.map.getLayer('clusters')) {
            return;
        }

        if (this.map.queryRenderedFeatures({ layers: ['practice-points', 'clusters'] }).length > 0) {
            return;
        }

        if (this.map.getZoom() <= 7) {
            return;
        }

        this.map.easeTo({
            center: this.map.getCenter(),
            zoom: 7,
            duration: 600,
        });
    }

    disconnect() {
        this.disconnected = true;

        if (this.idleHandle !== null) {
            window.cancelIdleCallback?.(this.idleHandle);
            this.idleHandle = null;
        }

        if (this.startTimeout !== null) {
            window.clearTimeout(this.startTimeout);
            this.startTimeout = null;
        }

        document.removeEventListener('keydown', this.onPopupKeydown);
        this.element.removeEventListener('click', this.onAttributionClick, true);
        this.popup?.remove();
        this.map?.remove();
        this.map = null;
        this.popup = null;
        this.maplibre = null;
    }

    hideMapLoading() {
        document.getElementById('map-loading')?.setAttribute('hidden', '');
        this.element.setAttribute('aria-busy', 'false');
    }

    async loadPractices() {
        try {
            const response = await fetch(this.urlValue);

            if (!response.ok) {
                throw new Error(`Map data request failed: ${response.status}`);
            }

            const data = await response.json();
            this.addPractices(data);
            this.focusFromQuery(data);
            this.maybeLocate();
        } catch (error) {
            console.error(error);
            this.showError();
        }
    }

    addPractices(data) {
        this.map.addSource('practices', {
            type: 'geojson',
            data,
            cluster: true,
            clusterMaxZoom: 12,
            clusterRadius: 55,
        });

        this.map.addLayer({
            id: 'clusters',
            type: 'circle',
            source: 'practices',
            filter: ['has', 'point_count'],
            paint: {
                'circle-color': '#126fc6',
                'circle-radius': ['step', ['get', 'point_count'], 17, 10, 22, 100, 28],
                'circle-stroke-color': '#ffffff',
                'circle-stroke-width': 2,
            },
        });

        this.map.addLayer({
            id: 'cluster-count',
            type: 'symbol',
            source: 'practices',
            filter: ['has', 'point_count'],
            layout: {
                'text-field': ['get', 'point_count_abbreviated'],
                'text-font': ['Noto Sans Bold'],
                'text-size': 12,
            },
            paint: {
                'text-color': '#ffffff',
            },
        });

        this.map.addLayer({
            id: 'practice-points',
            type: 'circle',
            source: 'practices',
            filter: ['!', ['has', 'point_count']],
            paint: {
                'circle-color': ['case', ['get', 'approximate'], '#d97706', '#126fc6'],
                'circle-radius': 6,
                'circle-stroke-color': '#ffffff',
                'circle-stroke-width': 2,
            },
        });

        // Invisible larger hit area; nearby addresses are resolved by a chooser popup.
        this.map.addLayer({
            id: 'practice-hit',
            type: 'circle',
            source: 'practices',
            filter: ['!', ['has', 'point_count']],
            paint: {
                'circle-radius': 18,
                'circle-color': '#000000',
                'circle-opacity': 0.01,
            },
        });

        this.map.on('click', 'clusters', (event) => this.expandCluster(event));
        this.map.on('click', 'practice-hit', (event) => this.showNearbyPractices(event));
        this.map.on('mouseenter', 'clusters', () => this.setCursor('pointer'));
        this.map.on('mouseleave', 'clusters', () => this.setCursor(''));
        this.map.on('mouseenter', 'practice-hit', () => this.setCursor('pointer'));
        this.map.on('mouseleave', 'practice-hit', () => this.setCursor(''));
    }

    focusFromQuery(data) {
        const doctor = new URLSearchParams(window.location.search).get('doctor');

        if (!doctor) {
            return;
        }

        const feature = data.features.find((item) =>
            item.properties.practices.some((practice) => String(practice.id) === doctor),
        );

        if (!feature) {
            return;
        }

        this.map.easeTo({
            center: feature.geometry.coordinates,
            zoom: 14,
        });
        this.showPractices(feature, false);
    }

    async expandCluster(event) {
        const feature = event.features[0];
        const source = this.map.getSource('practices');

        if (!source) {
            return;
        }

        try {
            const expansionZoom = await source.getClusterExpansionZoom(feature.properties.cluster_id);
            const targetZoom = Math.min(
                this.map.getMaxZoom(),
                Math.max(this.map.getZoom() + 2, expansionZoom),
            );

            this.map.easeTo({
                center: feature.geometry.coordinates,
                zoom: targetZoom,
                duration: 500,
            });
        } catch (error) {
            console.error(error);
        }
    }

    showPractices(feature, center = true) {
        const properties = feature.properties;
        const maxHeight = Math.max(20, Math.floor(this.map.getContainer().clientHeight / 2) - 78);
        const content = document.createElement('div');
        content.className = 'map-popup';
        content.style.maxHeight = `${maxHeight}px`;
        content.style.display = 'flex';
        content.style.flexDirection = 'column';
        content.style.overflow = 'hidden';

        const practices = document.createElement('div');
        practices.className = 'map-popup__practices';
        practices.style.flex = '1 1 auto';
        practices.style.minHeight = '0';
        practices.style.overflowY = 'auto';

        const address = document.createElement('p');
        address.className = 'map-popup__address';
        address.textContent = properties.address;
        address.style.flexShrink = '0';
        content.append(address);

        if (properties.approximate) {
            const approximate = this.el('p', 'map-popup__approximate', this.approximateLabelValue);
            approximate.style.flexShrink = '0';
            content.append(approximate);
        }

        const count = properties.practices.length;
        const multiple = count > 1;
        const listUrl = `${this.listUrlValue}?q=${encodeURIComponent(properties.address)}`;

        properties.practices.slice(0, 3).forEach((practice) => {
            practices.append(this.practiceElement(practice));
        });

        content.append(practices);

        const open = document.createElement('a');
        open.className = 'map-popup__card';
        open.href = listUrl;
        open.textContent = multiple
            ? `${this.cardsLabelValue} (${count}) →`
            : `${this.openLabelValue} →`;
        open.style.flexShrink = '0';
        open.style.paddingTop = '0.5rem';
        open.style.borderTop = '1px solid var(--border)';
        content.append(open);

        this.openPopup(content, feature.geometry.coordinates, '.map-popup__card');

        if (center) {
            this.map.easeTo({
                center: feature.geometry.coordinates,
                duration: 300,
            });
        }
    }

    showNearbyPractices(event) {
        const features = this.uniquePracticeFeatures(event.features);

        if (features.length === 0) {
            return;
        }

        if (features.length === 1) {
            this.showPractices(features[0]);

            return;
        }

        this.showChooser(features, event.lngLat);
    }

    showChooser(features, lngLat) {
        const maxHeight = Math.max(80, Math.floor(this.map.getContainer().clientHeight / 2) - 78);
        const content = document.createElement('div');
        content.className = 'map-popup';
        content.style.maxHeight = `${maxHeight}px`;
        content.style.display = 'flex';
        content.style.flexDirection = 'column';
        content.style.overflow = 'hidden';
        content.append(this.el('p', 'map-popup__address', this.chooseLabelValue));

        const choices = document.createElement('div');
        choices.className = 'map-popup__choices';
        choices.style.minHeight = '0';
        choices.style.overflowY = 'auto';

        features.forEach((feature) => {
            const count = feature.properties.practices.length;
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'map-popup__choice';
            button.textContent = count > 1
                ? `${feature.properties.address} (${count})`
                : feature.properties.address;
            button.addEventListener('click', () => this.showPractices(feature));
            choices.append(button);
        });

        content.append(choices);
        this.openPopup(content, lngLat, '.map-popup__choice');
    }

    uniquePracticeFeatures(features) {
        const seen = new Set();
        const unique = [];

        features.forEach((feature) => {
            const key = `${feature.properties?.address}|${feature.geometry.coordinates.join(',')}`;

            if (seen.has(key)) {
                return;
            }

            seen.add(key);
            unique.push(feature);
        });

        return unique;
    }

    openPopup(content, lngLat, focusSelector) {
        this.popup?.remove();

        const popup = new this.maplibre.Popup({
            maxWidth: `${this.maxPopupWidth()}px`,
            className: 'practice-popup',
            focusAfterOpen: false,
        })
            .setLngLat(lngLat)
            .setDOMContent(content)
            .addTo(this.map);

        this.popup = popup;
        document.addEventListener('keydown', this.onPopupKeydown);
        popup.on('close', () => {
            document.removeEventListener('keydown', this.onPopupKeydown);

            if (this.popup === popup) {
                this.popup = null;
            }
        });

        window.setTimeout(() => {
            const element = popup.getElement();
            const target = element?.querySelector(focusSelector);
            const close = element?.querySelector('.maplibregl-popup-close-button');

            (target ?? close)?.focus({ preventScroll: true });
            content.scrollTop = 0;
        }, 0);
    }

    maxPopupWidth() {
        const mapElement = this.map.getContainer();

        return Math.max(160, Math.min(340, mapElement.clientWidth - POPUP_MARGIN * 2));
    }

    el(tag, className, text) {
        const element = document.createElement(tag);
        element.className = className;
        element.textContent = text;

        return element;
    }

    practiceElement(practice) {
        const item = document.createElement('div');
        item.className = 'map-popup__practice';

        const name = document.createElement('p');
        name.className = 'map-popup__name';
        name.textContent = practice.name;
        item.append(name);

        if (practice.phone) {
            item.append(this.contactLink(`tel:${practice.phone.replace(/[^\d+]/g, '')}`, practice.phone));
        }

        if (practice.email) {
            item.append(this.contactLink(`mailto:${practice.email}`, practice.email));
        }

        return item;
    }

    contactLink(href, label) {
        const link = document.createElement('a');
        link.className = 'map-popup__contact';
        link.href = href;
        link.textContent = label;

        return link;
    }

    setCursor(cursor) {
        this.map.getCanvas().style.cursor = cursor;
    }

    showError() {
        const message = document.createElement('p');
        message.className = 'map-error';
        message.textContent = this.errorValue;
        this.element.append(message);
    }
}
