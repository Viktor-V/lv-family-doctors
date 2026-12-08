/* stimulusFetch: 'lazy' */
import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['chip', 'search', 'status', 'loading', 'regions'];
    static values = {
        dataUrl: String,
        mapUrl: String,
        maxResults: Number,
        locale: String,
    };

    connect() {
        this.listData = null;
        this.expandedGroups = new Set();
        this.activeRegion = null;
        this.frameHandle = null;
        this.startTimeout = null;
        this.onHashChange = () => this.revealFromHash();
        window.addEventListener('hashchange', this.onHashChange);

        try {
            this.labels = JSON.parse(document.querySelector('[data-list-labels]').textContent);
        } catch (error) {
            console.error(error);
            this.labels = {};
        }

        const query = new URLSearchParams(window.location.search).get('q');

        if (query && this.hasSearchTarget) {
            this.searchTarget.value = query;
        }

        // Let the initial HTML and skeleton paint before fetching/rendering the list.
        this.frameHandle = window.requestAnimationFrame(() => {
            this.frameHandle = null;
            this.startTimeout = window.setTimeout(() => {
                this.startTimeout = null;
                this.load();
            }, 0);
        });
    }

    disconnect() {
        window.removeEventListener('hashchange', this.onHashChange);

        if (this.frameHandle !== null) {
            window.cancelAnimationFrame(this.frameHandle);
            this.frameHandle = null;
        }

        if (this.startTimeout !== null) {
            window.clearTimeout(this.startTimeout);
            this.startTimeout = null;
        }
    }

    async load() {
        try {
            const response = await fetch(this.dataUrlValue);

            if (!response.ok) {
                throw new Error(`List data request failed: ${response.status}`);
            }

            this.listData = await response.json();
            this.hideLoading();
            this.start();
        } catch (error) {
            console.error(error);
            this.hideLoading();
            this.regionsTarget.textContent = this.labels.loadError;
            this.regionsTarget.className = 'mt-6 rounded-xl border border-border bg-card p-4 text-sm text-muted-foreground';
        }
    }

    start() {
        const term = this.hasSearchTarget ? this.searchTarget.value.trim() : '';

        if (term) {
            this.search();

            return;
        }

        const firstRegion = this.listData.regions[0]?.key;

        if (firstRegion) {
            this.select(firstRegion);
        }

        this.revealFromHash();
    }

    selectRegion(event) {
        const region = event.currentTarget.dataset.region;

        if (!region) {
            return;
        }

        if (this.hasSearchTarget) {
            this.searchTarget.value = '';
        }

        this.select(region);
    }

    select(region, expandedGroups = new Set()) {
        if (!this.listData) {
            return;
        }

        this.activeRegion = region;
        this.expandedGroups = expandedGroups;
        this.renderRegion(region);
        this.updateChips(region);
        this.hideStatus();
    }

    renderRegion(regionKey) {
        const region = this.listData.regions.find((item) => item.key === regionKey);
        this.regionsTarget.replaceChildren();

        if (!region) {
            return;
        }

        this.regionsTarget.append(this.regionElement(region, region.groups, this.expandedGroups, false));
    }

    regionElement(region, groups, expanded, searchMode) {
        const section = this.el('section', 'mt-8 scroll-mt-24');
        section.id = `region-${region.key}`;
        section.dataset.region = region.key;

        const header = this.el('div', 'flex items-baseline justify-between gap-3 border-b border-border pb-2');
        header.append(
            this.el('h2', 'text-xl font-semibold tracking-tight', this.labels.regions[region.key] ?? region.key),
        );

        const count = searchMode
            ? groups.reduce((total, group) => total + group.practices.length, 0)
            : region.count;
        header.append(this.el('span', 'text-xs text-muted-foreground', this.formatPractices(count)));
        section.append(header);

        groups.forEach((group, index) => {
            section.append(this.groupElement(region, group, index, expanded.has(index), !searchMode));
        });

        return section;
    }

    groupElement(region, group, index, expanded, showButton) {
        const section = this.el('section', 'mt-4');
        section.setAttribute('data-list-city', '');
        const header = this.el('div', 'flex items-baseline justify-between gap-3');

        const title = this.el('h3', 'text-sm font-semibold text-muted-foreground');
        title.append(document.createTextNode(group.title));

        if (group.subtitle) {
            const subtitle = this.el('span', 'font-normal', ` · ${group.subtitle}`);
            title.append(subtitle);
        }

        header.append(title);
        header.append(this.el('span', 'shrink-0 text-xs text-muted-foreground', this.formatPractices(group.practices.length)));
        section.append(header);

        const cards = this.el('div', 'mt-2 space-y-3');
        const visible = expanded ? group.practices : group.practices.slice(0, 2);

        visible.forEach((practice) => {
            cards.append(this.cardElement(practice));
        });
        section.append(cards);

        if (showButton && group.practices.length > 2 && !expanded) {
            const button = this.el(
                'button',
                'mt-3 inline-flex h-8 items-center rounded-lg border border-border px-3 text-xs font-medium text-muted-foreground transition-colors hover:bg-muted hover:text-foreground',
                `${this.labels.showAll} (${group.practices.length})`,
            );
            button.type = 'button';
            button.addEventListener('click', () => {
                const expandedGroups = new Set(this.expandedGroups);
                expandedGroups.add(index);
                this.select(region.key, expandedGroups);
            });
            section.append(button);
        }

        return section;
    }

    showAll(event) {
        const region = event.currentTarget.dataset.region;
        const group = Number(event.currentTarget.dataset.group);

        if (!region || Number.isNaN(group)) {
            return;
        }

        const expanded = new Set(this.expandedGroups);
        expanded.add(group);
        this.select(region, expanded);
    }

    search() {
        this.renderSearch(false);
    }

    renderSearch(showAll) {
        if (!this.listData || !this.hasSearchTarget) {
            return;
        }

        const term = this.normalizeText(this.searchTarget.value.trim());

        if (term === '') {
            if (this.activeRegion) {
                this.select(this.activeRegion);
            } else {
                const firstRegion = this.listData.regions[0]?.key;

                if (firstRegion) {
                    this.select(firstRegion);
                } else {
                    this.hideStatus();
                }
            }

            return;
        }

        this.clearChips();

        const matchingRegions = [];
        let total = 0;

        this.listData.regions.forEach((region) => {
            const groups = [];

            region.groups.forEach((group) => {
                const practices = group.practices.filter((practice) => this.matches(practice, term));

                if (practices.length > 0) {
                    groups.push({ ...group, practices });
                    total += practices.length;
                }
            });

            if (groups.length > 0) {
                matchingRegions.push({ ...region, groups });
            }
        });

        const limit = this.maxResultsValue || 100;
        const visibleRegions = showAll ? matchingRegions : this.limitGroups(matchingRegions, limit);
        const fragment = document.createDocumentFragment();

        visibleRegions.forEach((region) => {
            const groups = region.groups;

            fragment.append(this.regionElement(
                region,
                groups,
                new Set(groups.map((_, index) => index)),
                true,
            ));
        });

        this.regionsTarget.replaceChildren(fragment);

        if (!showAll && total > limit) {
            const button = this.el(
                'button',
                'mt-4 inline-flex h-8 items-center rounded-lg border border-border px-3 text-xs font-medium text-muted-foreground transition-colors hover:bg-muted hover:text-foreground',
                `${this.labels.showAllResults} (${total})`,
            );
            button.type = 'button';
            button.addEventListener('click', () => this.renderSearch(true));
            this.regionsTarget.append(button);
        }

        this.updateStatus(total);
    }

    limitGroups(regions, limit) {
        let remaining = limit;
        const limited = [];

        for (const region of regions) {
            const groups = [];

            for (const group of region.groups) {
                if (remaining <= 0) {
                    break;
                }

                const practices = group.practices.slice(0, remaining);
                remaining -= practices.length;

                if (practices.length > 0) {
                    groups.push({ ...group, practices });
                }
            }

            if (groups.length > 0) {
                limited.push({ ...region, groups });
            }

            if (remaining <= 0) {
                break;
            }
        }

        return limited;
    }

    matches(practice, term) {
        return this.normalizeText(this.practiceText(practice)).includes(term);
    }

    practiceText(practice) {
        return [
            practice.name,
            practice.institution,
            practice.address,
            practice.territory,
            practice.specialty,
            practice.phones.join(' '),
            practice.emails.join(' '),
            practice.patientsTotal,
            practice.patientsChildren,
        ].join(' ');
    }

    updateChips(active) {
        this.chipTargets.forEach((chip) => {
            const isActive = chip.dataset.region === active;

            chip.classList.toggle('bg-secondary', isActive);
            chip.classList.toggle('text-secondary-foreground', isActive);
            chip.classList.toggle('text-muted-foreground', !isActive);
            chip.setAttribute('aria-pressed', isActive ? 'true' : 'false');
        });
    }

    clearChips() {
        this.chipTargets.forEach((chip) => {
            chip.classList.remove('bg-secondary', 'text-secondary-foreground');
            chip.classList.add('text-muted-foreground');
            chip.setAttribute('aria-pressed', 'false');
        });
    }

    hideLoading() {
        if (this.hasLoadingTarget) {
            this.loadingTarget.hidden = true;
        }

        if (this.hasRegionsTarget) {
            this.regionsTarget.setAttribute('aria-busy', 'false');
        }
    }

    updateStatus(count) {
        if (!this.hasStatusTarget) {
            return;
        }

        this.statusTarget.hidden = false;
        this.statusTarget.textContent = count === 0
            ? this.statusTarget.dataset.emptyLabel
            : `${this.formatWord(this.labels.found, count)}: ${count}`;
    }

    pluralCategory(count) {
        try {
            return new Intl.PluralRules(this.localeValue || document.documentElement.lang || 'en').select(count);
        } catch {
            return count === 1 ? 'one' : 'other';
        }
    }

    formatWord(forms, count) {
        if (typeof forms === 'string') {
            return forms;
        }

        if (!forms) {
            return '';
        }

        const category = this.pluralCategory(count);

        return forms[category] ?? forms.other ?? '';
    }

    formatPractices(count) {
        return `${count} ${this.formatWord(this.labels.practices, count)}`;
    }

    hideStatus() {
        if (this.hasStatusTarget) {
            this.statusTarget.hidden = true;
            this.statusTarget.textContent = '';
        }
    }

    revealFromHash() {
        if (!this.listData) {
            return;
        }

        const match = window.location.hash.match(/^#practice-(\d+)$/);

        if (!match) {
            return;
        }

        const id = Number(match[1]);

        for (const region of this.listData.regions) {
            for (const [index, group] of region.groups.entries()) {
                if (!group.practices.some((practice) => practice.id === id)) {
                    continue;
                }

                if (this.hasSearchTarget) {
                    this.searchTarget.value = '';
                }

                this.select(region.key, new Set([index]));
                const card = this.regionsTarget.querySelector(`[data-practice-id="${id}"]`);

                if (card) {
                    card.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    card.classList.add('practice-highlight');
                    window.setTimeout(() => card.classList.remove('practice-highlight'), 2200);
                }

                return;
            }
        }
    }

    cardElement(practice) {
        const card = this.el('article', 'rounded-xl border border-border bg-card p-4 text-card-foreground');
        card.id = `practice-${practice.id}`;
        card.dataset.practiceId = String(practice.id);
        card.setAttribute('data-list-card', '');

        const header = this.el('div', 'flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between');
        const info = this.el('div', 'min-w-0');
        info.append(this.el('h4', 'text-base font-semibold break-words', practice.name));

        if (practice.institution) {
            info.append(this.el('p', 'mt-1 text-sm text-muted-foreground break-words', practice.institution));
        }

        header.append(info);

        const specialty = practice.specialtyKey
            ? this.labels.specialties[practice.specialtyKey] ?? practice.specialty
            : practice.specialty;

        if (specialty && practice.specialtyKey !== 'family') {
            header.append(this.el(
                'span',
                'w-fit shrink-0 rounded-full bg-muted px-2 py-0.5 text-xs font-medium text-muted-foreground',
                specialty,
            ));
        }

        card.append(header);

        const body = this.el('div', 'mt-3 space-y-1.5 text-sm');
        const address = this.el('p', 'flex gap-2');
        address.append(this.icon('pin', 'mt-0.5 size-4 shrink-0 text-muted-foreground'));
        address.append(this.el('span', '', practice.address));
        body.append(address);

        if (practice.territory) {
            body.append(this.territoryElement(practice.territory));
        }

        card.append(body);

        if (practice.phones.length > 0 || practice.emails.length > 0) {
            const contacts = this.el('div', 'mt-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-sm');

            practice.phones.forEach((phone) => {
                const link = this.el('a', 'inline-flex items-center gap-1.5 hover:underline');
                link.href = `tel:${phone.replace(/[^\d+]/g, '')}`;
                link.append(this.icon('phone', 'size-4 text-muted-foreground'));
                link.append(document.createTextNode(phone));
                contacts.append(link);
            });

            practice.emails.forEach((email) => {
                const link = this.el('a', 'inline-flex items-center gap-1.5 text-muted-foreground hover:text-foreground hover:underline');
                link.href = `mailto:${email}`;
                link.append(this.icon('mail', 'size-4'));
                link.append(document.createTextNode(email));
                contacts.append(link);
            });

            card.append(contacts);
        }

        if (practice.patientsTotal !== null) {
            const patientsLabel = practice.patientsTotal === 1
                ? this.labels.patientsOne ?? this.labels.patients
                : this.labels.patients;
            const patients = this.el('p', 'mt-2 flex items-center gap-1.5 text-sm text-muted-foreground');
            patients.append(this.icon('users', 'size-4'));
            patients.append(document.createTextNode(`${patientsLabel}: `));
            patients.append(this.el('span', 'font-medium text-foreground', this.formatNumber(practice.patientsTotal)));

            if (practice.patientsChildren > 0) {
                const childrenLabel = practice.patientsChildren === 1
                    ? this.labels.childrenOne ?? this.labels.children
                    : this.labels.children;
                patients.append(document.createTextNode(' · '));
                patients.append(document.createTextNode(`${childrenLabel}: `));
                patients.append(this.el('span', 'font-medium text-foreground', this.formatNumber(practice.patientsChildren)));
            }

            card.append(patients);
        }

        if (this.hasHours(practice.practiceHours) || this.hasHours(practice.receptionHours)) {
            const hours = this.el('div', 'mt-3 grid grid-cols-1 gap-x-6 gap-y-3 border-t border-border pt-3 text-xs sm:grid-cols-2');

            if (this.hasHours(practice.practiceHours)) {
                hours.append(this.scheduleElement(this.labels.practiceHours, practice.practiceHours));
            }

            if (this.hasHours(practice.receptionHours)) {
                hours.append(this.scheduleElement(this.labels.reception, practice.receptionHours));
            }

            card.append(hours);
        }

        const map = this.el('div', 'mt-4');
        const link = this.el(
            'a',
            'inline-flex h-8 items-center rounded-lg border border-border px-3 text-xs font-medium text-muted-foreground transition-colors hover:bg-muted hover:text-foreground',
            this.labels.showOnMap,
        );
        link.href = this.mapUrlValue.replace('__ID__', practice.id);
        map.append(link);
        card.append(map);

        return card;
    }

    territoryElement(territory) {
        const wrapper = this.el('div', 'flex gap-2 text-muted-foreground');
        wrapper.append(this.icon('map', 'mt-0.5 size-4 shrink-0'));

        const box = this.el('div', 'min-w-0');
        box.append(this.el('p', 'text-xs font-medium', this.labels.serviceArea));

        const text = this.el('p', 'mt-0.5 break-words', territory);
        const long = territory.length > 140;

        if (long) {
            text.classList.add('line-clamp-2');
        }

        box.append(text);

        if (long) {
            const button = this.el('button', 'mt-1 text-xs font-medium text-foreground hover:underline', this.labels.showFull);
            button.type = 'button';
            button.dataset.showLabel = this.labels.showFull;
            button.dataset.hideLabel = this.labels.hideFull;
            button.setAttribute('aria-expanded', 'false');
            button.addEventListener('click', (event) => this.toggleTerritory(event));
            box.append(button);
        }

        wrapper.append(box);

        return wrapper;
    }

    scheduleElement(label, values) {
        const wrapper = this.el('div');
        wrapper.append(this.el('p', 'font-medium text-muted-foreground', label));

        const grid = this.el('div', 'mt-1 grid grid-cols-[2fr_1fr] gap-x-4');
        const weekdays = this.el('div', 'space-y-0.5');
        const weekend = this.el('div', 'space-y-0.5');

        ['mon', 'tue', 'wed', 'thu', 'fri'].forEach((day) => weekdays.append(this.dayRow(day, values[day])));
        ['sat', 'sun'].forEach((day) => weekend.append(this.dayRow(day, values[day])));

        grid.append(weekdays, weekend);
        wrapper.append(grid);

        return wrapper;
    }

    dayRow(day, time) {
        const row = this.el('div', 'flex items-baseline justify-between gap-3');
        row.append(this.el('span', 'text-muted-foreground', this.labels.days[day]));
        row.append(this.el('span', 'font-medium', time ?? '-'));

        return row;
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

    hasHours(hours) {
        return Object.values(hours ?? {}).some((value) => value !== null);
    }

    formatNumber(value) {
        return String(value).replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    }

    normalizeText(value) {
        return String(value)
            .toLocaleLowerCase()
            .normalize('NFD')
            .replace(/\p{Diacritic}/gu, '');
    }

    el(tag, className, text) {
        const element = document.createElement(tag);

        if (className) {
            element.className = className;
        }

        if (text !== undefined) {
            element.textContent = text;
        }

        return element;
    }

    icon(name, className) {
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('class', className);
        svg.setAttribute('fill', 'none');
        svg.setAttribute('stroke', 'currentColor');
        svg.setAttribute('stroke-linecap', 'round');
        svg.setAttribute('stroke-linejoin', 'round');
        svg.setAttribute('stroke-width', '2');
        svg.setAttribute('aria-hidden', 'true');

        const use = document.createElementNS('http://www.w3.org/2000/svg', 'use');
        use.setAttribute('href', `#icon-${name}`);
        svg.append(use);

        return svg;
    }
}
