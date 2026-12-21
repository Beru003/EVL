<?php

namespace App\Http\Controllers;

use App\Models\UploadedDocument;
use Aws\S3\S3Client;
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
        $s3Client = null;

        try {
            $disk = config('filesystems.disks.supabase');
            $s3Client = $this->supabaseS3Client($disk);
            $stream = fopen($file->getRealPath(), 'rb');

            if ($stream === false) {
                throw new \RuntimeException('Berkas unggahan tidak dapat dibaca.');
            }

            try {
                $s3Client->putObject([
                    'Bucket' => $disk['bucket'],
                    'Key' => $path,
                    'Body' => $stream,
                    'ContentType' => $file->getMimeType() ?: 'application/octet-stream',
                ]);
                $stored = true;
            } finally {
                fclose($stream);
            }

            $token = $request->session()->get(self::TOKEN_KEY);
            if (! $token) {
                $token = (string) Str::uuid();
                $request->session()->put(self::TOKEN_KEY, $token);
            }

            $document = UploadedDocument::create([
                'user_id' => $request->user()?->id,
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
                    $s3Client?->deleteObject([
                        'Bucket' => config('filesystems.disks.supabase.bucket'),
                        'Key' => $path,
                    ]);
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

        $document = UploadedDocument::query()
            ->whereKey($id)
            ->where('session_token', $token)
            ->first();

        return $document && ($document->user_id === null || (int) $document->user_id === (int) $request->user()?->id)
            ? $document
            : null;
    }

    private function supabaseS3Client(array $disk): S3Client
    {
        return new S3Client([
            'version' => 'latest',
            'region' => $disk['region'],
            'endpoint' => $disk['endpoint'],
            'use_path_style_endpoint' => true,
            'credentials' => [
                'key' => $disk['key'],
                'secret' => $disk['secret'],
            ],
            'request_checksum_calculation' => 'when_required',
            'response_checksum_validation' => 'when_required',
        ]);
    }
}
