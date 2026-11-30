@props(['name' => 'signature', 'required' => true, 'label' => 'Tanda tangan'])
{{-- One compact box: draw with finger or mouse. The image is sent as a PNG (data URL) in a hidden field. --}}
<div x-data="sigPad({{ $required ? 'true' : 'false' }})" class="w-full max-w-xs space-y-2">
    <div class="text-sm font-medium">{{ $label }} @if ($required)<span class="text-red-500">*</span>@endif</div>
    <div class="relative">
        <canvas x-ref="c" class="block h-36 w-full touch-none rounded-lg border-2 border-dashed border-slate-300 bg-white"></canvas>
        <span x-show="empty" class="pointer-events-none absolute inset-0 flex items-center justify-center text-sm text-slate-300">Tanda tangan di sini</span>
    </div>
    <input type="hidden" name="{{ $name }}" x-ref="v">
    <button type="button" @click="clear()" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Reset tanda tangan</button>
    <p x-ref="msg" class="hidden text-sm text-red-600">Tanda tangan wajib diisi.</p>
</div>
@once
<script>
    function sigPad(required) {
        return {
            drawing: false, empty: true, ctx: null,
            init() {
                const c = this.$refs.c, dpr = window.devicePixelRatio || 1, r = c.getBoundingClientRect();
                c.width = Math.max(1, r.width * dpr); c.height = Math.max(1, r.height * dpr);
                const ctx = c.getContext('2d'); ctx.scale(dpr, dpr);
                ctx.lineWidth = 2.2; ctx.lineCap = 'round'; ctx.lineJoin = 'round'; ctx.strokeStyle = '#111827';
                this.ctx = ctx;
                const pos = e => { const b = c.getBoundingClientRect(); return [e.clientX - b.left, e.clientY - b.top]; };
                c.addEventListener('pointerdown', e => { c.setPointerCapture(e.pointerId); this.drawing = true; const [x, y] = pos(e); ctx.beginPath(); ctx.moveTo(x, y); ctx.lineTo(x + 0.1, y + 0.1); ctx.stroke(); this.empty = false; e.preventDefault(); });
                c.addEventListener('pointermove', e => { if (!this.drawing) return; const [x, y] = pos(e); ctx.lineTo(x, y); ctx.stroke(); e.preventDefault(); });
                const end = () => { if (this.drawing) { this.drawing = false; this.save(); } };
                c.addEventListener('pointerup', end); c.addEventListener('pointercancel', end); c.addEventListener('pointerleave', end);
                const form = c.closest('form');
                if (form) form.addEventListener('submit', e => { if (required && this.empty) { e.preventDefault(); this.$refs.msg.classList.remove('hidden'); c.scrollIntoView({ block: 'center' }); } });
            },
            save() { this.$refs.v.value = this.empty ? '' : this.$refs.c.toDataURL('image/png'); this.$refs.msg.classList.add('hidden'); },
            clear() { const c = this.$refs.c; this.ctx.clearRect(0, 0, c.width, c.height); this.empty = true; this.save(); },
        };
    }
</script>
@endonce
