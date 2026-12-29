@php
    use App\Support\Owner\Fmt;
    $recipientName = $i->rental->tenant->name.($i->rental->co_occupant_name ? ' & '.$i->rental->co_occupant_name : '');
    $compactReceipt = filled($r->note) || $voided || mb_strlen($recipientName) > 85 || mb_strlen($receiptWords) > 65;
@endphp

<table class="receipt-sheet{{ $compactReceipt ? ' receipt-compact' : '' }}" role="presentation">
    <tbody>
        <tr>
            <td class="receipt-band-wide"></td>
            <td class="receipt-band-gap"></td>
            <td class="receipt-band-thin"></td>
            <td class="receipt-main">
                @if ($voided)
                    <div class="receipt-void">KUITANSI INI TELAH DIBATALKAN
                        @if ($p->void_reason)<div>{{ $p->void_reason }}</div>@endif
                    </div>
                @endif
                <div class="receipt-kop">
                    <div class="receipt-logo-line">
                        @if ($receiptLogo)
                            <img class="receipt-logo" src="{{ $receiptLogo }}" alt="{{ $property->name }}">
                        @else
                            <div class="receipt-name">{{ $property->name }}</div>
                        @endif
                    </div>
                    <div>{{ $receiptAddress }}</div>
                    @if ($receiptPhone)<div>Tlp: {{ $receiptPhone }}</div>@endif
                </div>

                <h1 class="receipt-title">KWITANSI PEMBAYARAN</h1>

                <table class="receipt-identity" role="presentation">
                    <tbody>
                        <tr>
                            <td class="number-label">Nomor :</td>
                            <td class="number-value"><span class="receipt-line">{{ $r->number }}</span></td>
                            <td class="room-label">Nomor Kamar :</td>
                            <td class="room-value"><span class="receipt-line">{{ $i->rental->room->code }}</span></td>
                        </tr>
                        <tr>
                            <td>Telah terima dari :</td>
                            <td colspan="3"><span class="receipt-line">{{ $recipientName }}</span></td>
                        </tr>
                    </tbody>
                </table>

                <div class="receipt-section-heading">RINCIAN PEMBAYARAN</div>
                <table class="receipt-amounts" role="presentation">
                    <tbody>
                        <tr class="rent-row">
                            <td class="charge-label">Sewa Kamar</td>
                            <td class="colon">:</td>
                            <td class="charge-amount">{{ Fmt::rp($p->rent_amount) }}</td>
                        </tr>
                        <tr>
                            <td>Deposit</td>
                            <td class="colon">:</td>
                            <td class="charge-amount">{{ $p->deposit_amount > 0 ? Fmt::rp($p->deposit_amount) : '-' }}</td>
                        </tr>
                        <tr class="total-row">
                            <td>TOTAL</td>
                            <td class="colon">:</td>
                            <td class="charge-amount">{{ Fmt::rp($p->amount) }}</td>
                        </tr>
                    </tbody>
                </table>

                @if (($p->remaining_rent_after ?? 0) + ($p->remaining_deposit_after ?? 0) > 0)
                    <div class="receipt-note"><strong>Sisa tagihan saat kuitansi dibuat:</strong>
                        @if ($p->remaining_rent_after > 0) Sewa {{ Fmt::rp($p->remaining_rent_after) }}. @endif
                        @if ($p->remaining_deposit_after > 0) Deposit {{ Fmt::rp($p->remaining_deposit_after) }}@if ($p->deposit_due_snapshot) (dibayar paling lambat {{ Fmt::date($p->deposit_due_snapshot) }})@endif. @endif
                    </div>
                @endif
                @if (filled($r->note))
                    <div class="receipt-note"><strong>Catatan:</strong> {{ $r->note }}</div>
                @endif

                <table class="receipt-footer" role="presentation">
                    <tbody>
                        <tr>
                            <td class="receipt-details">
                                <table class="receipt-meta" role="presentation">
                                    <tbody>
                                        <tr>
                                            <td class="meta-label">Terbilang</td>
                                            <td class="meta-colon">:</td>
                                            <td class="meta-value">{{ $receiptWords }}</td>
                                        </tr>
                                        <tr>
                                            <td class="meta-label">Untuk pembayaran</td>
                                            <td class="meta-colon">:</td>
                                            <td class="meta-value">Untuk Pembayaran {{ $p->rent_amount > 0 ? 'Sewa' : 'Deposit' }} {{ $receiptPropertyName }}</td>
                                        </tr>
                                        <tr>
                                            <td class="meta-label">Periode (TMT)</td>
                                            <td class="meta-colon">:</td>
                                            <td class="meta-value">{{ $receiptPeriod }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </td>
                            <td class="receipt-sign-cell">
                                <div class="receipt-signature">
                                    <div class="receipt-signed-date">Batam, {{ $receiptPaidDate }}</div>
                                    <div class="receipt-sign-image">
                                        @if ($ownerSignature)
                                            <img src="{{ $ownerSignature }}" alt="Tanda tangan pengelola">
                                        @endif
                                    </div>
                                    <div class="receipt-owner-name">{{ $ownerName }}</div>
                                    <div class="receipt-owner-role">Pengelola {{ $receiptPropertyName }}</div>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </td>
        </tr>
    </tbody>
</table>
