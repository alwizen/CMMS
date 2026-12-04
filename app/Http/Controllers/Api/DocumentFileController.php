<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Support\Documents\DocumentStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class DocumentFileController extends Controller
{
    /**
     * Sajikan file dokumen hanya bila URL bertanda tangan masih berlaku.
     *
     * Dokumen di R2 disajikan lewat redirect ke presigned GET URL agar file
     * besar tidak dibebankan ke server. Dokumen lama di disk lokal diputar
     * sebagai stream.
     */
    public function show(Request $request, Document $document): Response
    {
        abort_unless($request->hasValidSignature(), 403, 'Tautan dokumen sudah kedaluwarsa.');

        abort_unless($document->file_path, 404);

        $disk = DocumentStorage::resolveDisk($document->file_path);

        abort_unless($disk !== null, 404);

        if ($disk === DocumentStorage::disk()) {
            $url = DocumentStorage::temporaryUrl($document->file_path);

            abort_if($url === null, 404, 'File dokumen tidak dapat diakses.');

            return redirect()->away($url);
        }

        return Storage::disk($disk)->response(
            $document->file_path,
            null,
            ['Content-Disposition' => 'inline'],
        );
    }
}
