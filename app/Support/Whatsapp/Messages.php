<?php

namespace App\Support\Whatsapp;

use App\Models\Invoice;
use App\Models\Receipt;
use App\Support\Owner\Fmt;

/** Indonesian message templates. Never include identity numbers. */
class Messages
{
    public static function invoice(string $kind, Invoice $i, string $property): string
    {
        $v = [
            '{nama}' => $i->rental->tenant->name, '{nama_properti}' => $property, '{nomor_kamar}' => $i->rental->room->code,
            '{nominal}' => Fmt::rp($i->remaining()), '{tanggal_jatuh_tempo}' => Fmt::date($i->effectiveDue()),
        ];

        $message = strtr(match ($kind) {
            'reminder' => 'Halo {nama}, mengingatkan bahwa pembayaran sewa {nama_properti}, kamar {nomor_kamar}, sebesar {nominal} akan jatuh tempo pada {tanggal_jatuh_tempo}. Terima kasih.',
            'due' => 'Halo {nama}, tagihan sewa {nama_properti}, kamar {nomor_kamar}, sebesar {nominal} jatuh tempo hari ini ({tanggal_jatuh_tempo}). Mohon segera melakukan pembayaran dan kirimkan bukti pembayaran jika sudah membayar. Terima kasih.',
            default => 'Halo {nama}, pembayaran sewa kamar {nomor_kamar} sebesar {nominal} telah melewati tanggal jatuh tempo {tanggal_jatuh_tempo}. Unggah bukti transfer di menu Tagihan atau hubungi pengelola untuk pembayaran tunai. Terima kasih.',
        }, $v);
        return $i->remainingRent() === 0 && $i->remainingDeposit() > 0 ? str_replace(['tagihan sewa', 'pembayaran sewa'], ['sisa deposit', 'pelunasan deposit'], $message) : $message;
    }

    public static function receipt(Receipt $r, Invoice $i, string $property): string
    {
        return 'Halo ' . $i->rental->tenant->name . ', pembayaran ' . ($r->payment->rent_amount > 0 ? 'sewa ' : 'deposit ') . $property . ', kamar ' . $i->rental->room->code . ', ' . strtolower($i->periodLabel())
            . ' sebesar ' . Fmt::rp($r->payment->amount) . ' telah kami terima. Kuitansi ' . $r->number . ': ' . $r->url() . ' Terima kasih.';
    }
}