<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Support\Owner\Billing;
use App\Support\Owner\DemoData;
use App\Support\Owner\DemoMore as M;
use App\Support\Site\DemoSite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class ExtraController extends Controller
{
    public const MEDIA_SLOTS = [
        'tour_video' => ['label' => 'Video Tur Kamar (MP4/WebM)', 'is_video' => true],
        'photo_main' => ['label' => 'Foto Utama Kamar (Tampil di Beranda & Tentang Kos)', 'is_video' => false],
        'photo_bath' => ['label' => 'Foto Kamar Mandi Dalam', 'is_video' => false],
        'photo_hall' => ['label' => 'Foto Bangunan & Area Parkir', 'is_video' => false],
    ];

    public const MAX_MORE_PHOTOS = 5;

    public static function currentMedia(): array
    {
        $out = [];
        foreach (self::MEDIA_SLOTS as $key =>$meta) {
            $matches = glob(public_path("media/kos/{$key}.*")) ?: [];
            if ($matches !== []) {
                $file = basename($matches[0]);
                $out[$key] = asset("media/kos/{$file}") . '?v=' . filemtime($matches[0]);
            } else {
                $out[$key] = null;
            }
        }

        // Ambil daftar foto tambahan (maksimal 5)
        $more = [];$moreFiles = glob(public_path('media/kos/more_*.*')) ?: [];
        sort($moreFiles);
        foreach (array_slice($moreFiles, 0, self::MAX_MORE_PHOTOS) as $path) {$file = basename($path);$more[] = [
                'name' => $file,
                'url' => asset("media/kos/{$file}") . '?v=' . filemtime($path),
            ];
        }
        $out['more'] =$more;

        return $out;
    }

    public function applications()
    {
        return view('owner.applications', [
            'apps' => M::applications(),
            'caps' => collect(DemoSite::types())->map(fn ($t) => ['cap' =>$t['cap'], 'daily' => (bool) $t['daily'], 'name' =>$t['name']])->all(),
        ]);
    }

    public function inventory()
    {
        $items = array_map(fn ($i) => $i + ['st' =>$i['stock'] === 0 ? 'Habis' : ($i['stock'] <$i['min'] ? 'Menipis' : 'Aman')], M::inventory());
        return view('owner.inventory', [
            'items' => $items,
            'low' => count(array_filter($items, fn ($i) =>$i['st'] !== 'Aman')),
            'value' => array_sum(array_map(fn ($i) =>$i['stock'] * $i['cost'],$items)),
            'moves' => M::movements(),
        ]);
    }

    public function settings()
    {
        $inv = DemoData::invoices()[0];
        return view('owner.settings', [
            'types' => DemoSite::types(),
            'sample' => [
                'reminder' => Billing::message('reminder', $inv, DemoData::PROPERTY),
                'due' => Billing::message('due', $inv, DemoData::PROPERTY),
                'overdue' => Billing::message('overdue', $inv, DemoData::PROPERTY),
            ],
            'decisions' => M::decisions(),
            'media' => self::currentMedia(),
            'mediaSlots' => self::MEDIA_SLOTS,
            'maxMore' => self::MAX_MORE_PHOTOS,
        ]);
    }

    public function uploadMedia(Request $r)
    {
        $slot = (string)$r->input('slot');

        // Upload foto tambahan (more, maks 5 foto)
        if ($slot === 'more') {$r->validate([
                'files' => ['required', 'array', 'min:1'],
                'files.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:15360'],
            ], [
                'files.required' => 'Pilih minimal 1 foto untuk diunggah.',
                'files.*.mimes' => 'Format foto tambahan harus JPG, PNG, atau WebP.',
                'files.*.max' => 'Ukuran setiap foto maksimal 15 MB.',
            ]);

            $dir = public_path('media/kos');
            File::ensureDirectoryExists($dir);

            $existing = glob("{$dir}/more_*.*") ?: [];
            $remaining = self::MAX_MORE_PHOTOS - count($existing);

            if ($remaining <= 0) {
                return back()->withErrors(['files' => 'Slot foto tambahan sudah penuh (maksimal 5 foto). Hapus salah satu terlebih dahulu.']);
            }

            $uploaded = 0;
            foreach (array_slice($r->file('files'), 0, $remaining) as$file) {
                $ext = strtolower($file->getClientOriginalExtension());
                $unique = 'more_' . now()->format('YmdHis') . '_' . bin2hex(random_bytes(2)) . '.' . $ext;
                $file->move($dir, $unique);$uploaded++;
            }

            return back()->with('ok', "{$uploaded} foto tambahan berhasil diunggah.");
        }

        // Upload 4 slot utama (video / foto utama / km / bangunan)
        $r->validate([
            'slot' => ['required', 'in:' . implode(',', array_keys(self::MEDIA_SLOTS))],
            'file' => ['required', 'file', 'max:51200'],
        ], [
            'file.required' => 'Pilih file foto atau video terlebih dahulu.',
            'file.max' => 'Ukuran file maksimal 50 MB.',
        ]);

        $isVideo = self::MEDIA_SLOTS[$slot]['is_video'];$r->validate([
            'file' => $isVideo ? ['mimes:mp4,webm,mov'] : ['mimes:jpg,jpeg,png,webp'],
        ], [
            'file.mimes' => $isVideo ? 'Format video harus MP4, WebM, atau MOV.' : 'Format foto harus JPG, PNG, atau WebP.',
        ]);

        $dir = public_path('media/kos');
        File::ensureDirectoryExists($dir);

        foreach (glob("{$dir}/{$slot}.*") ?: [] as $old) {
            @unlink($old);
        }

        $ext = strtolower($r->file('file')->getClientOriginalExtension());
        $r->file('file')->move($dir, "{$slot}.{$ext}");

        return back()->with('ok', self::MEDIA_SLOTS[$slot]['label'] . ' berhasil diperbarui.');
    }

    public function deleteMedia(Request $r, string$slot)
    {
        if ($slot === 'more') {
            $name = basename((string)$r->query('file'));
            abort_unless(str_starts_with($name, 'more_'), 404);
            $path = public_path("media/kos/{$name}");
            if (is_file($path)) {
                @unlink($path);
            }
            return back()->with('ok', 'Foto tambahan dihapus.');
        }

        abort_unless(isset(self::MEDIA_SLOTS[$slot]), 404);

        foreach (glob(public_path("media/kos/{$slot}.*")) ?: [] as $old) {
            @unlink($old);
        }

        return back()->with('ok', self::MEDIA_SLOTS[$slot]['label'] . ' dihapus.');
    }
}