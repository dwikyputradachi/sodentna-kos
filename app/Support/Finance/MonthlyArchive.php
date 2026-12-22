<?php

namespace App\Support\Finance;

use App\Models\Property;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;
use ZipArchive;

class MonthlyArchive
{
    public const TEMP_DIR = 'monthly-archive-tmp';

    public function download(Property $property, array $month): BinaryFileResponse
    {
        $disk = Storage::disk('local');
        $disk->makeDirectory(self::TEMP_DIR);
        $id = (string) Str::uuid();
        $zipPath = $disk->path(self::TEMP_DIR.'/'.$id.'.zip');
        $excelPath = $disk->path(self::TEMP_DIR.'/'.$id.'.xlsx');
        $zip = new ZipArchive();
        $opened = false;

        try {
            DB::transaction(function () use ($property, $month, $disk, $zip, $zipPath, $excelPath, &$opened) {
                $payments = MonthlyDocuments::query($property->id, $month)->limit(501)->get();
                abort_if($payments->count() > 500, 422, 'Arsip terlalu besar. Hubungi pengelola teknis.');
                $size = 0;
                foreach ($payments as $payment) {
                    if ($payment->proof && $disk->exists($payment->proof->path)) {
                        $size += $disk->size($payment->proof->path);
                    }
                }
                abort_if($size > 128 * 1024 * 1024, 422, 'Bukti transfer melebihi kapasitas satu arsip. Hubungi pengelola teknis.');
                if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                    throw new RuntimeException('Tidak dapat membuat arsip.');
                }
                $opened = true;
                MonthlyDocuments::workbook($property, $month, $payments)->save($excelPath);
                $this->check($zip->addFile($excelPath, 'Rekap-Pembayaran-'.$month['key'].'.xlsx'));

                $notes = ["Arsip pembayaran {$month['label']}", 'Dibuat: '.now()->timezone('Asia/Jakarta')->format('d/m/Y H:i').' WIB',
                    'Arsip mengikuti data saat diunduh. Jika ada pembatalan atau koreksi, unduh kembali.',
                    'Data di website tidak dihapus. Simpan ZIP di folder keuangan yang tidak dibagikan ke publik.', ''];
                foreach ($payments as $payment) {
                    $rental = $payment->invoice->rental;
                    $folder = 'Kamar-'.PdfDocument::filename($rental->room->code).'-'.PdfDocument::filename($rental->tenant->name).'/'
                        .$payment->paid_on->toDateString().'-Pembayaran-'.$payment->id;
                    if ($payment->voided_at) {
                        $folder .= '-DIBATALKAN';
                    }
                    if ($payment->receipt) {
                        $receipt = $payment->receipt;
                        $this->check($zip->addFromString($folder.'/Kuitansi-'.PdfDocument::filename($receipt->number).'.pdf',
                            PdfDocument::render('site.receipt-pdf', ReceiptDocument::data($receipt, $payment))));
                    } else {
                        $notes[] = $folder.': kuitansi tidak tersedia.';
                    }
                    if ($payment->proof && $disk->exists($payment->proof->path)) {
                        $extension = strtolower(pathinfo($payment->proof->path, PATHINFO_EXTENSION)) === 'png' ? 'png' : 'jpg';
                        $this->check($zip->addFile($disk->path($payment->proof->path), $folder.'/Bukti-Transfer.'.$extension));
                    } elseif ($payment->method === 'transfer') {
                        $notes[] = $folder.': '.MonthlyDocuments::proofStatus($payment).'.';
                    }
                }
                $this->check($zip->addFromString('BACA-SAYA.txt', implode(PHP_EOL, $notes).PHP_EOL));
                $this->check($zip->close());
                $opened = false;
            });

            return response()->download($zipPath, 'Arsip-Pembayaran-'.$month['key'].'.zip', [
                'Content-Type' => 'application/zip', 'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ])->deleteFileAfterSend(true);
        } catch (Throwable $error) {
            if ($opened) {
                try { $zip->close(); } catch (Throwable) {}
            }
            if (is_file($zipPath)) {
                unlink($zipPath);
            }
            throw $error;
        } finally {
            if (is_file($excelPath)) {
                unlink($excelPath);
            }
        }
    }

    private function check(bool $ok): void
    {
        if (! $ok) {
            throw new RuntimeException('Arsip belum berhasil disusun. Silakan coba kembali.');
        }
    }
}
