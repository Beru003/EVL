<?php

namespace App\Http\Controllers;

use App\Models\UploadedDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class UnggahDokumenController extends Controller
{
    private const SESSION_KEY = 'dokumen_unggahan_id';
    private const TOKEN_KEY = 'dokumen_unggahan_token';

    public function simpan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'berkas' => ['required', 'file', 'mimes:pdf,ppt,pptx', 'extensions:pdf,ppt,pptx', 'max:20480'],
        ], [
            'berkas.required' => 'Pilih atau seret satu dokumen untuk diunggah.',
            'berkas.file' => 'Berkas yang dipilih tidak dapat dibaca.',
            'berkas.mimes' => 'Format berkas harus PDF, PPT, atau PPTX.',
            'berkas.extensions' => 'Nama berkas harus memiliki ekstensi PDF, PPT, atau PPTX.',
            'berkas.max' => 'Ukuran berkas maksimum adalah 20 MB.',
        ]);

        $file = $validated['berkas'];
        $extension = strtolower($file->getClientOriginalExtension());
        $path = 'uploads/'.Str::uuid().'.'.$extension;
        $stored = false;

        try {
            $stored = Storage::disk('supabase')->putFileAs('uploads', $file, basename($path));

            if (! $stored) {
                throw new \RuntimeException('Supabase Storage tidak menerima berkas.');
            }

            $token = $request->session()->get(self::TOKEN_KEY);
            if (! $token) {
                $token = (string) Str::uuid();
                $request->session()->put(self::TOKEN_KEY, $token);
            }

            $document = UploadedDocument::create([
                'session_token' => $token,
                'original_name' => $file->getClientOriginalName(),
                'path' => $path,
                'extension' => $extension,
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'size' => $file->getSize(),
            ]);

            $request->session()->put(self::SESSION_KEY, $document->id);
        } catch (Throwable $exception) {
            if ($stored) {
                try {
                    Storage::disk('supabase')->delete($path);
                } catch (Throwable $cleanupException) {
                    report($cleanupException);
                }
            }

            report($exception);

            return back()->withErrors([
                'berkas' => 'Berkas gagal disimpan ke Supabase. Periksa konfigurasi Storage lalu coba lagi.',
            ]);
        }

        return redirect()->route('pratinjau');
    }

    public function pratinjau(Request $request): View|RedirectResponse
    {
        $document = $this->currentDocument($request);

        if (! $document) {
            $request->session()->forget(self::SESSION_KEY);

            return redirect()->route('unggah')->withErrors([
                'berkas' => 'Silakan unggah dokumen terlebih dahulu.',
            ]);
        }

        $upload = [
            'original_name' => $document->original_name,
            'extension' => $document->extension,
            'mime_type' => $document->mime_type,
            'size' => $document->size,
            'uploaded_at' => $document->created_at->toIso8601String(),
        ];

        return view('evaluasi.pratinjau', compact('upload'));
    }

    public function berkas(Request $request)
    {
        $document = $this->currentDocument($request);
        abort_unless($document, 404);

        $contentType = match ($document->extension) {
            'pdf' => 'application/pdf',
            'ppt' => 'application/vnd.ms-powerpoint',
            'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            default => abort(404),
        };
        $disposition = $document->extension === 'pdf' ? 'inline' : 'attachment';

        return Storage::disk('supabase')->response(
            $document->path,
            $document->original_name,
            [
                'Content-Type' => $contentType,
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ],
            $disposition,
        );
    }

    private function currentDocument(Request $request): ?UploadedDocument
    {
        $token = $request->session()->get(self::TOKEN_KEY);
        $id = $request->session()->get(self::SESSION_KEY);

        if (! $token || ! $id) {
            return null;
        }

        return UploadedDocument::query()
            ->whereKey($id)
            ->where('session_token', $token)
            ->first();
    }
}
