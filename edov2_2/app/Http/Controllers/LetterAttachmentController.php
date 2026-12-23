<?php

namespace App\Http\Controllers;

use App\Models\Letter;
use App\Models\LetterAttachment;
use App\Models\StoredFile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LetterAttachmentController extends Controller
{
    /**
     * Unggah PDF final atau lampiran untuk draf surat.
     */
    public function store(Request $request, Letter $letter): RedirectResponse
    {
        abort_unless($letter->isDraft(), 403);
        Gate::authorize('update', $letter);

        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'role' => ['nullable', Rule::in(LetterAttachment::ROLES)],
        ]);

        $role = $data['role'] ?? 'FINAL_PDF';
        $upload = $data['file'];
        $disk = (string) config('filesystems.attachments_disk', 'local');
        $path = Storage::disk($disk)->putFile('letters/'.$letter->getKey(), $upload);

        $stored = StoredFile::query()->create([
            'uploader_user_id' => $request->user()->getKey(),
            'disk' => $disk,
            'storage_key' => $path,
            'original_name' => $upload->getClientOriginalName(),
            'mime' => $upload->getClientMimeType() ?? 'application/pdf',
            'size_bytes' => $upload->getSize() ?? 0,
            'checksum' => hash_file('sha256', $upload->getRealPath()),
            'visibility' => 'private',
        ]);

        // Satu berkas per peran: unggahan baru menggantikan baris sebelumnya.
        // Berkas lama ikut dihapus bila tidak dipakai lampiran lain.
        $letter->attachments()->where('role', $role)->with('file')->get()->each(function (LetterAttachment $old): void {
            $oldFile = $old->file;
            $old->delete();

            if ($oldFile !== null && ! $oldFile->attachments()->exists()) {
                Storage::disk($oldFile->disk)->delete($oldFile->storage_key);
                $oldFile->delete();
            }
        });

        $letter->attachments()->create([
            'file_id' => $stored->getKey(),
            'role' => $role,
        ]);

        return back()->with('status', 'Berkas surat diunggah.');
    }

    /**
     * Unduh berkas surat.
     */
    public function download(Letter $letter, LetterAttachment $attachment): StreamedResponse
    {
        Gate::authorize('view', $letter);

        abort_unless($attachment->letter_id === $letter->getKey(), 404);

        $file = $attachment->file;

        abort_if($file === null, 404);

        abort_unless(Storage::disk($file->disk)->exists($file->storage_key), 404);

        return Storage::disk($file->disk)->download($file->storage_key, $file->original_name);
    }
}
