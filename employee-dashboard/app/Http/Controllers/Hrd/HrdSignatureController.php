<?php

namespace App\Http\Controllers\Hrd;

use App\Http\Controllers\Controller;
use App\Models\User2;
use App\Services\SignatureService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HrdSignatureController extends Controller
{
    public function __construct(private SignatureService $signatures) {}

    public function upload(Request $request)
    {
        $employee = $this->hrdEmployee();

        $request->validate([
            'tanda_tangan' => [
                'required',
                'file',
                'mimes:png,jpg,jpeg,webp',
                'max:5120',
            ],
        ]);

        try {
            $this->signatures->store($request->file('tanda_tangan'), $employee);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors([
                'tanda_tangan' => $e->getMessage(),
            ]);
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors([
                'tanda_tangan' => 'Tanda tangan tidak valid. Gunakan PNG/JPG yang jelas.',
            ]);
        }

        return back()->with('success', 'Tanda tangan HR berhasil diunggah.');
    }

    public function show(): StreamedResponse
    {
        $employee = $this->hrdEmployee();
        $path = $this->signatures->pathFor($employee);

        abort_unless($path !== null, 404);

        return Storage::disk('private')->response($path, 'tanda-tangan-hr.png', [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    private function hrdEmployee()
    {
        $user = auth()->user();

        abort_unless(
            $user instanceof User2 && $user->hasRole('hrd') && $user->karyawan,
            403
        );

        return $user->karyawan;
    }
}
