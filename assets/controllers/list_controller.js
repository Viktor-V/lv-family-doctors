import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['chip', 'region'];

    connect() {
        const firstRegion = this.chipTargets[0]?.dataset.region;

        if (firstRegion) {
            this.select(firstRegion);
        }
    }

    selectRegion(event) {
        const region = event.currentTarget.dataset.region;

        if (region) {
            this.select(region);
        }
    }

    select(region) {
        this.regionTargets.forEach((section) => {
            section.hidden = section.dataset.region !== region;
        });

        this.chipTargets.forEach((chip) => {
            const active = chip.dataset.region === region;

            chip.classList.toggle('bg-secondary', active);
            chip.classList.toggle('text-secondary-foreground', active);
            chip.classList.toggle('text-muted-foreground', !active);
            chip.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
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
