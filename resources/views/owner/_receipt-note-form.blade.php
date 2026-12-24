<details class="w-full">
    <summary class="cursor-pointer py-1 text-xs font-semibold text-brand-700">{{ filled($payment->receipt->note) ? 'Ubah catatan kuitansi' : '+ Catatan kuitansi' }}</summary>
    @if (filled($payment->receipt->note))
        <p class="mb-2 whitespace-pre-line break-words text-xs text-slate-600">{{ $payment->receipt->note }}</p>
    @endif
    <form method="POST" action="{{ route('owner.documents.note', $payment) }}" class="space-y-2 rounded-lg border border-slate-200 bg-white p-2">
        @csrf
        @method('PUT')
        <label class="block text-xs font-semibold text-navy">Catatan yang tercetak di kuitansi
            <textarea name="receipt_note" maxlength="200" rows="3" placeholder="Contoh: Panjar Rp1 juta untuk periode 3 Januari sd 3 Februari 2027" class="mt-1 w-full rounded-lg border border-slate-300 p-2 text-xs font-normal">{{ $payment->receipt->note }}</textarea>
        </label>
        <button class="rounded-lg bg-navy px-3 py-2 text-xs font-semibold text-white">Simpan catatan</button>
    </form>
</details>
