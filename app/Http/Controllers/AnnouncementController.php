<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AnnouncementController extends Controller
{
    private const KATEGORI = [
        'umum' => 'Umum',
        'update_game' => 'Update game',
        'jadwal' => 'Jadwal',
        'aturan' => 'Aturan',
    ];

    // Dibaca Farmer dan Supervisor: hanya yang sudah terbit
    public function index()
    {
        $items = Announcement::whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->get();

        return view('announcements.index', [
            'items' => $items,
            'penulis' => User::pluck('name', 'id'),
            'kategori' => self::KATEGORI,
        ]);
    }

    // Dikelola Owner dan Supervisor: semua, termasuk draf
    public function manage()
    {
        $items = Announcement::orderByDesc('is_pinned')->orderByDesc('id')->get();

        return view('announcements.manage', [
            'items' => $items,
            'penulis' => User::pluck('name', 'id'),
            'kategori' => self::KATEGORI,
        ]);
    }

    public function create()
    {
        return view('announcements.create', [
            'kategori' => self::KATEGORI,
            'announcement' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);

        $item = new Announcement();
        $item->created_by = auth()->id();
        $this->isi($item, $data);
        $item->published_at = $request->boolean('publish') ? now() : null;
        $item->save();

        return redirect()->route('announcements.manage')
            ->with('success', $request->boolean('publish')
                ? 'Pengumuman berhasil diterbitkan.'
                : 'Pengumuman disimpan sebagai draf.');
    }

    public function edit(Announcement $announcement)
    {
        return view('announcements.edit', [
            'kategori' => self::KATEGORI,
            'announcement' => $announcement,
        ]);
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $data = $this->validasi($request);
        $this->isi($announcement, $data);

        if ($request->boolean('publish')) {
            $announcement->published_at = $announcement->published_at ?? now();
        } else {
            $announcement->published_at = null;
        }

        $announcement->save();

        return redirect()->route('announcements.manage')
            ->with('success', 'Pengumuman berhasil diperbarui.');
    }

    public function toggle(Announcement $announcement): RedirectResponse
    {
        $announcement->published_at = $announcement->published_at ? null : now();
        $announcement->save();

        return back()->with('success', $announcement->published_at
            ? 'Pengumuman diterbitkan.'
            : 'Pengumuman disembunyikan (menjadi draf).');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        return back()->with('success', 'Pengumuman dihapus.');
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'category' => ['required', Rule::in(array_keys(self::KATEGORI))],
            'body' => ['required', 'string', 'max:5000'],
        ], [
            'required' => ':attribute wajib diisi.',
            'max' => ':attribute maksimal :max karakter.',
            'in' => ':attribute tidak valid.',
        ], [
            'title' => 'Judul',
            'category' => 'Kategori',
            'body' => 'Isi pengumuman',
        ]);
    }

    private function isi(Announcement $item, array $data): void
    {
        $item->title = $data['title'];
        $item->category = $data['category'];
        $item->body = $data['body'];
        $item->is_pinned = request()->boolean('is_pinned');
    }
}