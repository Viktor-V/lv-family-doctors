import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['chip', 'region', 'search', 'status'];

    connect() {
        this.onHashChange = () => this.revealFromHash();
        window.addEventListener('hashchange', this.onHashChange);

        const firstRegion = this.chipTargets[0]?.dataset.region;

        if (firstRegion) {
            this.select(firstRegion);
        }

        const query = new URLSearchParams(window.location.search).get('q');

        if (query && this.hasSearchTarget) {
            this.searchTarget.value = query;
            this.search();

            return;
        }

        this.revealFromHash();
    }

    disconnect() {
        window.removeEventListener('hashchange', this.onHashChange);
    }

    revealFromHash() {
        const match = window.location.hash.match(/^#practice-(\d+)$/);

        if (!match) {
            return;
        }

        const card = this.element.querySelector(`[data-practice-id="${match[1]}"]`);

        if (!card) {
            return;
        }

        if (this.hasSearchTarget) {
            this.searchTarget.value = '';
        }

        const section = card.closest('[data-region]');

        if (section?.dataset.region) {
            this.select(section.dataset.region);
        }

        card.hidden = false;

        const group = card.closest('[data-list-city]');

        if (group) {
            group.hidden = false;
        }

        card.scrollIntoView({ behavior: 'smooth', block: 'center' });
        card.classList.add('practice-highlight');

        window.setTimeout(() => card.classList.remove('practice-highlight'), 2200);
    }

    selectRegion(event) {
        const region = event.currentTarget.dataset.region;

        if (region) {
            if (this.hasSearchTarget) {
                this.searchTarget.value = '';
            }

            this.select(region);
        }
    }

    select(region) {
        this.activeRegion = region;
        this.hideStatus();

        this.regionTargets.forEach((section) => {
            section.hidden = section.dataset.region !== region;

            section.querySelectorAll('[data-list-city]').forEach((city) => {
                city.hidden = false;

                const cards = city.querySelectorAll('[data-list-card]');
                cards.forEach((card, index) => {
                    card.hidden = index >= 2;
                });

                const button = city.querySelector('[data-action="list#showMore"]');
                if (button) {
                    button.hidden = cards.length <= 2;
                }
            });
        });

        this.chipTargets.forEach((chip) => {
            const active = chip.dataset.region === region;

            chip.classList.toggle('bg-secondary', active);
            chip.classList.toggle('text-secondary-foreground', active);
            chip.classList.toggle('text-muted-foreground', !active);
            chip.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
    }

    search() {
        const term = this.normalizeText(this.searchTarget.value.trim());

        if (term === '') {
            if (this.activeRegion) {
                this.select(this.activeRegion);
            }

            return;
        }

        this.chipTargets.forEach((chip) => {
            chip.classList.remove('bg-secondary', 'text-secondary-foreground');
            chip.classList.add('text-muted-foreground');
            chip.setAttribute('aria-pressed', 'false');
        });

        let visible = 0;

        this.regionTargets.forEach((section) => {
            let regionVisible = false;

            section.querySelectorAll('[data-list-city]').forEach((city) => {
                let cityVisible = false;

                city.querySelectorAll('[data-list-card]').forEach((card) => {
                    const matches = this.normalizeText(this.searchText(card)).includes(term);

                    card.hidden = !matches;
                    cityVisible ||= matches;

                    if (matches) {
                        ++visible;
                    }
                });

                city.hidden = !cityVisible;

                const button = city.querySelector('[data-action="list#showMore"]');
                if (button) {
                    button.hidden = true;
                }

                regionVisible ||= cityVisible;
            });

            section.hidden = !regionVisible;
        });

        this.updateStatus(visible);
    }

    updateStatus(count) {
        if (!this.hasStatusTarget) {
            return;
        }

        this.statusTarget.hidden = false;
        this.statusTarget.textContent = count === 0
            ? this.statusTarget.dataset.emptyLabel
            : `${this.statusTarget.dataset.foundLabel}: ${count}`;
    }

    hideStatus() {
        if (this.hasStatusTarget) {
            this.statusTarget.hidden = true;
            this.statusTarget.textContent = '';
        }
    }

    searchText(card) {
        return [...card.querySelectorAll('[data-search]')]
            .map((element) => element.textContent)
            .join(' ');
    }

    normalizeText(value) {
        return value
            .toLocaleLowerCase()
            .normalize('NFD')
            .replace(/\p{Diacritic}/gu, '');
    }

    toggleTerritory(event) {
        const button = event.currentTarget;
        const text = button.previousElementSibling;

        if (!text) {
            return;
        }

        const clamped = text.classList.toggle('line-clamp-2');

        button.setAttribute('aria-expanded', clamped ? 'false' : 'true');
        button.textContent = clamped
            ? button.dataset.showLabel
            : button.dataset.hideLabel;
    }

    showMore(event) {
        const city = event.currentTarget.closest('[data-list-city]');
        if (!city) {
            return;
        }

        city.querySelectorAll('[data-list-card][hidden]').forEach((card) => {
            card.hidden = false;
        });

        event.currentTarget.hidden = true;
    }
}
