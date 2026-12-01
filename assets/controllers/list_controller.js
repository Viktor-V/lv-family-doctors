import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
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
