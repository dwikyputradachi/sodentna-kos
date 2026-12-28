<?php

namespace App\Support\Kos;

/**
 * The current 19 rules for all registration plans; signed applications retain their original snapshot.
 */
class Rules
{
    public const PLEDGE = 'Saya menyatakan bahwa seluruh data yang saya isi adalah benar dan dapat dipertanggungjawabkan. Saya telah membaca, memahami, dan menyetujui seluruh peraturan kos, termasuk ketentuan deposit, serta bersedia menerima sanksi apabila melanggar ketentuan yang berlaku.';

    public static function forOccupants(int $occupants, string $depositText): array
    {
        $rules = [
            'Penghuni wajib menyerahkan fotokopi KTP yang masih berlaku.',
            'Untuk Pasangan Suami Istri wajib menunjukan Surat Nikah Asli',
            'Teman tidak diperkenankan menginap di kos.',
            'Tamu yang menginap wajib dilaporkan kepada pengelola kos.',
            'Keluarga inti boleh menginap maksimal 2 hari, lebih dari itu dikenakan biaya Rp125.000 per hari.',
            'Tidak diperkenankan membawa hewan peliharaan.',
            'Dilarang membuat keributan atau kegaduhan.',
            'Tidak mengganggu kenyamanan penghuni lain, termasuk suara musik, TV, atau berbicara keras.',
            'Pengelola kos tidak bertanggung jawab atas kehilangan atau kerusakan barang pribadi penghuni.',
            'Dilarang membawa, menyimpan, atau menggunakan narkoba, obat terlarang, minuman keras dan berjudi dalam bentuk apa pun.',
            'Dilarang membawa atau menyimpan barang berbahaya yang mudah terbakar atau meledak.',
            'Matikan lampu, alat listrik, dan kran air saat tidak digunakan atau meninggalkan kamar.',
            'Dilarang merusak atau mengubah fasilitas kos, termasuk mengecat atau melubangi dinding, lantai, atau plafon serta dilarang melakukan modifikasi instalasi listrik (menambah kabel, bor, dll) tanpa izin pengelola. Jika terjadi kerusakan akibat kelalaian penghuni, wajib dikembalikan ke kondisi semula.',
            'Setiap penghuni wajib membayar deposit sebesar ' . $depositText . ' per kamar. Deposit akan dikembalikan secara utuh saat penghuni keluar kos apabila tidak terdapat kerusakan fasilitas akibat kelalaian penghuni, sebagaimana dimaksud pada poin 13. Apabila terdapat kerusakan, deposit akan dipotong sesuai biaya perbaikan.',
            'Menjaga kebersihan dan fasilitas kos bersama.',
            'Membuang sampah pada tempat yang telah disediakan.',
            'Dilarang membuang tisu atau pembalut ke dalam closet.',
            'Berperilaku sopan dan menjaga ketertiban di lingkungan kos dan warga sekitar (RT/RW).',
            'Penghuni yang membawa kendaraan wajib menjaga ketertiban dan kerapian parkir pada saat parkir, kendaraan wajib dikunci, keamanan kendaraan menjadi tanggung jawab penuh pemilik kendaraan.',
        ];

        return array_values($rules);
    }
}
