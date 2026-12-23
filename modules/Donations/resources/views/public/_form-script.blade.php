@once
<script>
window.dnForm = function (cfg) {
    const fmt = new Intl.NumberFormat(cfg.locale === 'uk' ? 'uk-UA' : (cfg.locale === 'en' ? 'en-GB' : 'pl-PL'), { style: 'currency', currency: cfg.currency, maximumFractionDigits: 2, minimumFractionDigits: 0 });
    const initialTier = cfg.tiers.find(t => t.amount === cfg.amount && !cfg.custom);
    return {
        ...cfg,
        tierId: initialTier ? initialTier.id : null,
        submitting: false, blikState: 'idle', liveMessage: '', stepAnnouncement: '',
        init() {
            this.$nextTick(() => {
                const summary = document.getElementById('dn-error-summary') || document.getElementById('dn-server-error');
                if (summary) summary.focus();
            });
            this.$watch('frequency', () => {
                if (this.tierId && !this.tierVisible(this.tierId)) {
                    const first = this.tiers.find(t => this.tierVisible(t.id));
                    if (first && !this.custom) this.chooseTier(first.id);
                }
                if (this.frequency === 'monthly' && !this.recurringGateways.includes(this.gateway)) this.gateway = this.recurringGateways[0] || this.gateway;
            });
        },
        tierVisible(id) { const t = this.tiers.find(x => x.id === id); return !!t && (t.frequency === 'any' || t.frequency === this.frequency); },
        chooseTier(id) { const t = this.tiers.find(x => x.id === id); if (!t) return; this.tierId = id; this.amount = t.amount; this.custom = ''; },
        chooseCustom() { if (this.custom !== '') { this.tierId = null; this.$root.querySelectorAll('input[name=amount]').forEach(i => i.checked = false); } },
        get currentAmount() {
            if (this.custom !== '') { const v = parseFloat(String(this.custom).replace(/\s/g, '').replace(',', '.')); return isNaN(v) ? 0 : Math.round(v * 100); }
            return this.amount || 0;
        },
        get impact() { return this.tierId ? this.tiers.find(t => t.id === this.tierId) : null; },
        get impactText() { return this.impact && this.impact.description ? this.impact.description : (this.custom !== '' ? this.texts.impactCustom : ''); },
        get hasImpact() { return !!(this.impactText || (this.impact && (this.impact.icon || this.impact.image))); },
        get chooseGateway() { return (this.frequency === 'monthly' ? this.gatewayCodes.filter(c => this.recurringGateways.includes(c)) : this.gatewayCodes).length > 1; },
        get blikAvailable() { return ['tpay', 'test'].includes(this.gateway) && this.frequency === 'one_time'; },
        get submitLabel() {
            if (this.submitting) return this.texts.submitting;
            const a = this.currentAmount ? fmt.format(this.currentAmount / 100) : '';
            return (this.frequency === 'monthly' ? this.texts.submitMonthly : this.texts.submit).replace('__A__', a).trim();
        },
        stepValid(n) {
            const box = this.$root.querySelector('[data-step="' + n + '"]');
            const fields = [...box.querySelectorAll('input, select, textarea')].filter(el => !el.disabled && el.offsetParent !== null);
            for (const el of fields) { if (!el.checkValidity()) { el.reportValidity(); el.focus(); return false; } }
            if (n === 1 && (this.currentAmount < this.min || this.currentAmount > this.max)) {
                const el = this.$root.querySelector('#dn-custom_amount') || this.$root.querySelector('input[name=amount]');
                el?.focus(); this.liveMessage = ''; this.$nextTick(() => this.liveMessage = el ? el.closest('fieldset').querySelector('.dn-hint')?.textContent || '' : '');
                return false;
            }
            return true;
        },
        go(n) {
            this.step = n; this.liveMessage = '';
            this.stepAnnouncement = this.texts.stepOf.replace('__C__', n);
            this.$nextTick(() => this.$refs['step' + n]?.focus());
        },
        next(n) { if (this.stepValid(n)) this.go(n + 1); },
        back() { this.go(Math.max(1, this.step - 1)); },
        async submit(e) {
            if (this.submitting) { e.preventDefault(); return; }
            if (!(this.useBlik && ['tpay', 'test'].includes(this.gateway) && this.frequency === 'one_time')) { this.submitting = true; return; } // zwykłe przekierowanie
            e.preventDefault();
            this.submitting = true; this.blikState = 'waiting'; this.liveMessage = this.texts.blikWaiting;
            try {
                const res = await fetch(e.target.action, { method: 'POST', body: new FormData(e.target), headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                const data = await res.json().catch(() => ({}));
                if (res.status === 422) {
                    // błędy walidacji — wyślij formularz normalnie, żeby serwer pokazał je przy polach
                    this.submitting = false; this.blikState = 'idle'; this.liveMessage = '';
                    if (data.errors) { e.target.removeEventListener('submit', this.submit); HTMLFormElement.prototype.submit.call(e.target); }
                    else { this.blikState = 'failed'; this.liveMessage = data.message || this.texts.gatewayError; }
                    return;
                }
                if (data.redirect) { window.location.href = data.redirect; return; }
                if (data.status === 'completed') return this.blikDone(data.thanks);
                this.poll(data.poll, data.thanks, Date.now());
            } catch (err) { this.submitting = false; this.blikState = 'failed'; this.liveMessage = this.texts.gatewayError; }
        },
        poll(url, thanks, started) {
            setTimeout(async () => {
                try {
                    const r = await fetch(url, { headers: { Accept: 'application/json' } }); const d = await r.json();
                    if (d.status === 'completed') return this.blikDone(thanks);
                    if (['failed', 'cancelled'].includes(d.status)) { this.submitting = false; this.blikState = 'failed'; this.liveMessage = this.texts.blikFailed; this.$nextTick(() => document.getElementById('dn-blik_code')?.focus()); return; }
                } catch (e) {}
                if (Date.now() - started > 120000) { this.blikState = 'timeout'; this.liveMessage = this.texts.blikTimeout; setTimeout(() => window.location.href = thanks, 4000); return; }
                this.poll(url, thanks, started);
            }, 2500);
        },
        blikDone(thanks) { this.blikState = 'success'; this.liveMessage = this.texts.blikSuccess; setTimeout(() => window.location.href = thanks, 1500); },
    };
};
</script>
@endonce
