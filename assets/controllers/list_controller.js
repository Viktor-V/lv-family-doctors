import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['chip', 'region', 'search'];

    connect() {
        const firstRegion = this.chipTargets[0]?.dataset.region;

        if (firstRegion) {
            this.select(firstRegion);
        }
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

        this.regionTargets.forEach((section) => {
            let regionVisible = false;

            section.querySelectorAll('[data-list-city]').forEach((city) => {
                let cityVisible = false;

                city.querySelectorAll('[data-list-card]').forEach((card) => {
                    const matches = this.normalizeText(card.textContent).includes(term);

                    card.hidden = !matches;
                    cityVisible ||= matches;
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

        const hiddenCards = city.querySelectorAll('[data-list-card][hidden]');
        hiddenCards.forEach((card, index) => {
            if (index < 3) {
                card.hidden = false;
            }
        });

        if (!city.querySelector('[data-list-card][hidden]')) {
            event.currentTarget.hidden = true;
        }
    }
}
