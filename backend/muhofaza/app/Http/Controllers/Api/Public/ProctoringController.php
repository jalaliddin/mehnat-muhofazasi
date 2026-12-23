<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Models\ExamSession;
use App\Support\Proctoring;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProctoringController extends Controller
{
    public function snapshot(Request $request, string $token)
    {
        $session = ExamSession::where('token', $token)->firstOrFail();

        $data = $request->validate([
            'kind'    => 'required|in:selfie,camera,screen',
            'trigger' => 'required|in:selfie,periodic,event,blur',
            'image'   => 'required|file|mimes:jpg,jpeg|max:400',
        ], ['image.required' => 'Rasm yo\'q']);

        $level = $session->effectiveProctoring();

        if ($level === 'none') {
            abort(422, 'Bu testda nazorat yoqilmagan');
        }

        if ($data['kind'] !== 'screen' && Proctoring::rank($level) < Proctoring::rank('screen_camera')) {
            abort(422, 'Bu testda kamera nazorati yoqilmagan');
        }

        if ($data['kind'] === 'selfie') {
            if ($session->status !== 'pending') {
                abort(422, 'Selfi faqat test boshlanishidan oldin olinadi');
            }
        } elseif (! $session->isRunning()) {
            abort(422, 'Test boshlanmagan yoki yakunlangan');
        }

        $file = $request->file('image');
        $path = Storage::disk('local')->putFileAs("proctoring/{$session->id}", $file, "{$data['kind']}-".Str::ulid().'.jpg');

        if ($data['kind'] === 'selfie') {
            foreach ($session->snapshots()->where('kind', 'selfie')->get() as $old) {
                Storage::disk('local')->delete($old->path);
                $old->delete();
            }
        }

        $snapshot = $session->snapshots()->create([
            'kind'       => $data['kind'],
            'trigger'    => $data['trigger'],
            'path'       => $path,
            'size_bytes' => $file->getSize(),
            'taken_at'   => now(),
        ]);

        return response()->json(['id' => $snapshot->id], 201);
    }
}
