<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Support\Documents\DocumentStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DocumentUploadUrlController extends Controller
{
    /**
     * Terbitkan presigned PUT URL agar browser mengunggah dokumen langsung
     * ke R2 (melewati batas upload PHP untuk file besar).
     */
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        $canUpload = $user?->can('create', Document::class)
            || $user?->can('Update:Document');

        abort_unless(
            $canUpload,
            403,
            'Anda tidak berhak mengunggah dokumen.',
        );

        $data = $request->validate([
            'filename' => ['required', 'string', 'max:255'],
            'size' => ['required', 'integer', 'min:1', 'max:'.DocumentStorage::maxBytes()],
        ]);

        $extension = DocumentStorage::extension($data['filename']);

        if (! in_array($extension, DocumentStorage::extensions(), true)) {
            return response()->json([
                'message' => 'Tipe file tidak diizinkan.',
            ], 422);
        }

        $key = DocumentStorage::keyFor($data['filename']);
        $presigned = DocumentStorage::presignPut($key);

        return response()->json([
            'url' => $presigned['url'],
            'headers' => $presigned['headers'],
            'key' => $key,
            'expires_at' => now()->addMinutes(
                max(1, (int) config('documents.presign_ttl_minutes', 30)),
            )->toIso8601String(),
        ]);
    }
}
