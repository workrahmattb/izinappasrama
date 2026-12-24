document.addEventListener('alpine:init', () => {
    window.Alpine.data('cardScanner', (initialUid = '') => {
        const uid = String(initialUid || '').trim().toUpperCase();

        return {
            uid,
            scanned: uid !== '',
            invalid: false,

            init() {
                this.$nextTick(() => {
                    if (this.scanned) {
                        this.$refs.student?.focus();
                    } else {
                        this.focusReader();
                    }
                });
            },

            focusReader() {
                if (!this.scanned) {
                    this.$refs.uid?.focus({ preventScroll: true });
                }
            },

            capture() {
                const value = this.uid.trim().toUpperCase();
                this.invalid = !/^[0-9A-F]{1,64}$/.test(value);
                if (this.invalid) {
                    this.uid = '';
                    this.focusReader();
                    return;
                }

                this.uid = value;
                this.scanned = true;
                this.$nextTick(() => this.$refs.student?.focus());
            },

            rescan() {
                this.uid = '';
                this.invalid = false;
                this.scanned = false;
                this.$nextTick(() => this.focusReader());
            },
        };
    });

    window.Alpine.data('permitScanner', (desk) => ({
        uid: '',
        busy: false,
        rejecting: false,
        sound: false,
        audio: null,
        ignoreScanEnter: false,

        init() {
            this.$nextTick(() => this.focusScanner());
        },

        focusScanner() {
            if (this.$wire.stationId && this.$wire.result !== 'pending' && !this.busy) {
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
            oscillator.frequency.value = ['issued', 'accepted', 'teacher_out', 'teacher_in'].includes(result) ? 760 : result === 'duplicate' ? 440 : 240;
            volume.gain.setValueAtTime(0.14, start);
            volume.gain.exponentialRampToValueAtTime(0.001, start + 0.23);
            oscillator.connect(volume).connect(this.audio.destination);
            oscillator.start(start);
            oscillator.stop(start + 0.24);
        },
    }));
});
