export function registerServicesSearch(Alpine) {
    Alpine.data('servicesSearch', () => ({
        query: '',
        items: [],
        open: false,
        activeIndex: -1,
        urlTimer: null,

        init() {
            const source = this.$el.querySelector('[data-services-index]');
            let data = {};
            try {
                data = JSON.parse(source?.textContent || '{}');
            } catch (_) {
                data = {};
            }
            this.items = Array.isArray(data.items) ? data.items : [];
            this.query = this.$refs.input?.value || data.query || '';
        },

        get terms() {
            return this.query.toLowerCase().trim().split(/\s+/).filter(Boolean);
        },

        get isSearching() {
            return this.terms.length > 0;
        },

        get results() {
            const terms = this.terms;
            if (!terms.length) return this.items;
            return this.items.filter((item) => terms.every((term) => item.search.includes(term)));
        },

        get resultIds() {
            return new Set(this.results.map((item) => item.id));
        },

        get matchCount() {
            return this.results.length;
        },

        get suggestions() {
            if (!this.isSearching) return [];
            const phrase = this.terms.join(' ');
            const rank = (item) => {
                const title = item.title.toLowerCase();
                if (title.startsWith(phrase)) return 0;
                if (title.includes(phrase)) return 1;
                if (this.terms.some((term) => title.includes(term))) return 2;
                return 3;
            };
            return this.results
                .map((item, order) => ({ item, order, score: rank(item) }))
                .sort((a, b) => a.score - b.score || a.order - b.order)
                .slice(0, 6)
                .map(({ item }) => item);
        },

        get showSuggestions() {
            return this.open && this.isSearching;
        },

        matches(id) {
            return this.resultIds.has(id);
        },

        sectionCount(slug) {
            return this.results.filter((item) => item.section === slug).length;
        },

        sectionVisible(slug) {
            return !this.isSearching || this.sectionCount(slug) > 0;
        },

        countLabel(count) {
            return `${count} ${count === 1 ? 'product' : 'products'}`;
        },

        initials(title) {
            return (title.replace(/[^A-Za-z0-9]/g, '') || 'S').slice(0, 2).toUpperCase();
        },

        onInput() {
            this.query = this.$refs.input?.value ?? this.query;
            this.open = true;
            this.activeIndex = -1;
            clearTimeout(this.urlTimer);
            this.urlTimer = setTimeout(() => this.syncUrl(), 300);
        },

        openSuggestions() {
            this.open = true;
        },

        closeSuggestions() {
            this.open = false;
            this.activeIndex = -1;
        },

        move(delta) {
            if (!this.isSearching) return;
            this.open = true;
            const total = this.suggestions.length;
            if (!total) return;
            this.activeIndex = this.activeIndex < 0
                ? (delta > 0 ? 0 : total - 1)
                : (this.activeIndex + delta + total) % total;
            this.$nextTick(() => {
                document.getElementById(`services-suggestion-${this.activeIndex}`)?.scrollIntoView({ block: 'nearest' });
            });
        },

        onEnter(event) {
            const item = this.showSuggestions ? this.suggestions[this.activeIndex] : null;
            if (!item) return;
            event.preventDefault();
            window.location.href = item.url;
        },

        onEscape() {
            if (this.showSuggestions) {
                this.closeSuggestions();
                return;
            }
            this.clear();
        },

        submit() {
            this.query = this.$refs.input?.value ?? this.query;
            this.closeSuggestions();
            this.syncUrl();
            this.$refs.input?.blur();
            this.$refs.results?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        },

        clear() {
            this.query = '';
            this.closeSuggestions();
            this.syncUrl();
            this.$refs.input?.focus();
        },

        syncUrl() {
            clearTimeout(this.urlTimer);
            const url = new URL(window.location.href);
            const value = this.query.trim();
            if (value) {
                url.searchParams.set('q', value);
            } else {
                url.searchParams.delete('q');
            }
            url.searchParams.delete('page');
            window.history.replaceState(window.history.state, '', url);
        },
    }));
}
