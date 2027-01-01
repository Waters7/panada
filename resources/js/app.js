import SignaturePad from 'signature_pad';
import Cropper from 'cropperjs';
import 'cropperjs/dist/cropper.css';
import './urut-tabel';
import './panduan';

window.SignaturePad = SignaturePad;
window.Cropper = Cropper;

/**
 * Kotak tanda tangan (Alpine): x-data="padTtd('nama_isian', nilaiAwal)" dengan x-ref kanvas & isian.
 * Hasil PNG base64 ditulis ke input tersembunyi; dipakai di draft lulusan dan tanda terima.
 */
window.padTtd = function (nama, awal) {
        return {
            pad: null,
            init() {
                const c = this.$refs.kanvas;
                const ukur = () => {
                    const r = Math.max(window.devicePixelRatio || 1, 1);
                    const data = this.pad && !this.pad.isEmpty() ? this.pad.toData() : null;
                    c.width = c.offsetWidth * r; c.height = c.offsetHeight * r;
                    c.getContext('2d').scale(r, r);
                    if (this.pad) { this.pad.clear(); if (data) this.pad.fromData(data); }
                };
                this.pad = new window.SignaturePad(c, { penColor: '#0D3F6E', minWidth: 0.8, maxWidth: 2.4 });
                ukur();
                if (awal) this.pad.fromDataURL(awal, { ratio: 1, width: c.offsetWidth, height: c.offsetHeight });
                this.pad.addEventListener('endStroke', () => { this.$refs.isian.value = this.pad.toDataURL('image/png'); });
                window.addEventListener('resize', ukur);
            },
            ulangi() { this.pad.clear(); this.$refs.isian.value = ''; },
        };
    };
