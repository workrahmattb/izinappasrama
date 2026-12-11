document.addEventListener('alpine:init', () => {
    window.Alpine.data('permitScanner', (desk) => ({
        uid: '',
        busy: false,
        rejecting: false,
        sound: false,
        audio: null,
        ignoreScanEnter: false,

        init() {
            const station = Number(localStorage.getItem('izin.station.' + desk));
            if (station > 0) this.$wire.$set('stationId', station, false);
            this.$nextTick(() => this.focusScanner());
        },

        setStation(value) {
            localStorage.setItem('izin.station.' + desk, value);
            this.$nextTick(() => this.focusScanner());
        },

        focusScanner() {
            if (this.$wire.stationId && this.$wire.result !== 'pending' && !this.busy && matchMedia('(pointer: fine)').matches) {
                this.$refs.uid?.focus({ preventScroll: true });
            }
        },

        async submitScan() {
            if (this.busy || !this.uid.trim() || this.$wire.result === 'pending') return;

            this.busy = true;
            const uid = this.uid;
            this.uid = '';
            try {
                await this.$wire.scan(uid);
                if (this.$wire.result === 'pending' && desk === 'gate') {
                    this.$nextTick(() => this.$refs.accept?.focus());
                }
            } finally {
                this.busy = false;
                this.$nextTick(() => this.focusScanner());
            }
        },

        gateShortcut(event) {
            if (desk !== 'gate' || this.$wire.result !== 'pending' || this.rejecting) return;
            if (event.ctrlKey || event.metaKey || event.altKey) return;

            if (/^[a-f0-9]$/i.test(event.key)) {
                this.ignoreScanEnter = true;
                return;
            }

            if (event.key !== 'Enter') return;
            if (this.ignoreScanEnter) {
                this.ignoreScanEnter = false;
                event.preventDefault();
                event.stopImmediatePropagation();
                return;
            }

            if ([document.body, this.$refs.uid].includes(event.target)) {
                event.preventDefault();
                this.$wire.decide(true);
            }
        },

        async enableSound() {
            this.audio ??= new AudioContext();
            await this.audio.resume();
            this.sound = true;
            this.play('accepted');
            this.focusScanner();
        },

        play(result) {
            if (!this.sound) return;

            const oscillator = this.audio.createOscillator();
            const volume = this.audio.createGain();
            const start = this.audio.currentTime;
            oscillator.frequency.value = ['issued', 'accepted'].includes(result) ? 760 : result === 'duplicate' ? 440 : 240;
            volume.gain.setValueAtTime(0.14, start);
            volume.gain.exponentialRampToValueAtTime(0.001, start + 0.23);
            oscillator.connect(volume).connect(this.audio.destination);
            oscillator.start(start);
            oscillator.stop(start + 0.24);
        },
    }));
});
