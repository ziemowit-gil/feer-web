{{-- Stan listy wydarzeń z kalendarzem (Alpine): miesiąc, wybrany dzień, cykl. Dane: [{from, to, past, cycle?}]. --}}
@once
<script>
    window.r4Agenda = function (events) {
        const pad = n => String(n).padStart(2, '0');
        const key = d => d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
        const now = new Date();
        const start = (events.find(e => !e.past) || { from: key(now) }).from;
        return {
            events, today: key(now), year: +start.slice(0, 4), month: +start.slice(5, 7) - 1, mode: 'upcoming', day: null, cycle: null,
            get monthKey() { return this.year + '-' + pad(this.month + 1); },
            get monthLabel() {
                return ['styczeń', 'luty', 'marzec', 'kwiecień', 'maj', 'czerwiec', 'lipiec', 'sierpień', 'wrzesień', 'październik', 'listopad', 'grudzień'][this.month] + ' ' + this.year;
            },
            get heading() {
                if (this.mode === 'day') return new Date(this.day + 'T12:00').toLocaleDateString('pl-PL', { day: 'numeric', month: 'long', year: 'numeric' });
                return this.mode === 'month' ? this.monthLabel : 'Nadchodzące';
            },
            get weeks() {
                const first = new Date(this.year, this.month, 1), lead = (first.getDay() + 6) % 7, count = new Date(this.year, this.month + 1, 0).getDate();
                const cells = [...Array(lead).fill(null), ...Array.from({ length: count }, (_, i) => i + 1)];
                while (cells.length % 7) cells.push(null);
                return Array.from({ length: cells.length / 7 }, (_, w) => cells.slice(w * 7, w * 7 + 7)
                    .map(n => { const k = n && this.monthKey + '-' + pad(n); return { n, k, count: k ? this.on(k) : 0 }; }));
            },
            inCycle(e) { return this.cycle === null || e.cycle === this.cycle; },
            on(k) { return this.events.filter(e => this.inCycle(e) && e.from <= k && k <= e.to).length; },
            shows(i) {
                const e = this.events[i];
                if (!this.inCycle(e)) return false;
                if (this.mode === 'day') return e.from <= this.day && this.day <= e.to;
                return this.mode === 'month' ? e.from.slice(0, 7) <= this.monthKey && this.monthKey <= e.to.slice(0, 7) : !e.past;
            },
            get empty() { return !this.events.some((e, i) => this.shows(i)); },
            move(step) { const d = new Date(this.year, this.month + step, 1); this.year = d.getFullYear(); this.month = d.getMonth(); this.mode = 'month'; this.day = null; },
            pick(k) { this.day = k; this.mode = 'day'; },
            reset() { this.mode = 'upcoming'; this.day = null; },
        };
    };
</script>
@endonce
