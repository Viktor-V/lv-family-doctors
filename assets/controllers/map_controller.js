import { Controller } from '@hotwired/stimulus';
import { Map as MapLibreMap, NavigationControl, Popup, setWorkerUrl } from 'maplibre-gl';
import 'maplibre-gl/dist/maplibre-gl.min.css';

const STYLE_URL = 'https://tiles.openfreemap.org/styles/liberty';
const CENTER = [24.1052, 56.9496];
const POPUP_MARGIN = 12;

export default class extends Controller {
    static values = {
        url: String,
        workerUrl: String,
        listUrl: String,
        cardUrl: String,
        openLabel: String,
        cardsLabel: String,
        approximateLabel: String,
        error: String,
    };

    connect() {
        this.popup = null;
        this.onPopupKeydown = (event) => {
            if (event.key === 'Escape') {
                this.popup?.remove();
            }
        };

        setWorkerUrl(this.workerUrlValue);

        this.map = new MapLibreMap({
            container: this.element,
            style: STYLE_URL,
            center: CENTER,
            zoom: 7,
            minZoom: 6,
            maxZoom: 14,
        });

        this.map.addControl(new NavigationControl({ showCompass: false }), 'top-right');
        this.map.on('load', () => this.loadPractices());
    }

    disconnect() {
        document.removeEventListener('keydown', this.onPopupKeydown);
        this.popup?.remove();
        this.map?.remove();
        this.map = null;
        this.popup = null;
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

        this.map.on('click', 'clusters', (event) => this.expandCluster(event));
        this.map.on('click', 'practice-points', (event) => this.showPractices(event.features[0]));
        this.map.on('mouseenter', 'clusters', () => this.setCursor('pointer'));
        this.map.on('mouseleave', 'clusters', () => this.setCursor(''));
        this.map.on('mouseenter', 'practice-points', () => this.setCursor('pointer'));
        this.map.on('mouseleave', 'practice-points', () => this.setCursor(''));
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

    expandCluster(event) {
        const feature = event.features[0];
        const source = this.map.getSource('practices');

        source.getClusterExpansionZoom(feature.properties.cluster_id, (error, zoom) => {
            if (error) {
                return;
            }

            this.map.easeTo({
                center: feature.geometry.coordinates,
                zoom,
            });
        });
    }

    showPractices(feature, center = true) {
        const properties = feature.properties;
        const mapElement = this.map.getContainer();
        const maxWidth = Math.max(160, Math.min(340, mapElement.clientWidth - POPUP_MARGIN * 2));
        const maxHeight = Math.max(20, Math.floor(mapElement.clientHeight / 2) - 78);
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

        properties.practices.slice(0, 3).forEach((practice) => {
            practices.append(this.practiceElement(practice, count === 1));
        });

        content.append(practices);

        if (multiple) {
            const all = document.createElement('a');
            all.className = 'map-popup__card';
            all.href = `${this.listUrlValue}?q=${encodeURIComponent(properties.address)}`;
            all.textContent = `${this.cardsLabelValue} (${count}) →`;
            all.style.flexShrink = '0';
            content.append(all);
        }

        this.popup?.remove();

        const popup = new Popup({
            maxWidth: `${maxWidth}px`,
            className: 'practice-popup',
            focusAfterOpen: false,
        })
            .setLngLat(feature.geometry.coordinates)
            .setDOMContent(content)
            .addTo(this.map);

        if (center) {
            this.map.easeTo({
                center: feature.geometry.coordinates,
                duration: 300,
            });
        }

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
            const card = element?.querySelector('.map-popup__card');
            const close = element?.querySelector('.maplibregl-popup-close-button');

            (card ?? close)?.focus({ preventScroll: true });
            content.scrollTop = 0;
            practices.scrollTop = 0;
        }, 0);
    }

    el(tag, className, text) {
        const element = document.createElement(tag);
        element.className = className;
        element.textContent = text;

        return element;
    }

    practiceElement(practice, withCard) {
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

        if (withCard) {
            const card = document.createElement('a');
            card.className = 'map-popup__card';
            card.href = this.cardUrlValue.replace('__ID__', practice.id);
            card.textContent = `${this.openLabelValue} →`;
            item.append(card);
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
