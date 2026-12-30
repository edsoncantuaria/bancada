<?php

namespace App\Http\Controllers;

use App\Models\FotoOS;
use App\Models\OrdemServico;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FotoOSController extends Controller
{
    public function store(Request $request, OrdemServico $ordemServico): RedirectResponse
    {
        $this->authorize('update', $ordemServico);

        $request->validate([
            'foto' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.(int) config('bancada.foto_max_kb')],
        ]);

        $max = (int) config('bancada.foto_max_por_os');
        if ($ordemServico->fotos()->count() >= $max) {
            throw ValidationException::withMessages(['foto' => __('This order already has the maximum of :max photos.', ['max' => $max])]);
        }

        $foto = $request->file('foto');
        $mime = $foto->getMimeType();
        $conteudo = (string) file_get_contents($foto->getRealPath());
        $assinatura = substr($conteudo, 0, 12);
        $valida = str_starts_with($assinatura, "\xFF\xD8\xFF")
            || str_starts_with($assinatura, "\x89PNG\r\n\x1a\n")
            || (str_starts_with($assinatura, 'RIFF') && substr($conteudo, 8, 4) === 'WEBP');
        if (! $valida) {
            throw ValidationException::withMessages(['foto' => __('The uploaded file is not a valid image.')]);
        }

        $ext = match ($mime) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };

        $nome = (string) Str::uuid().'.'.$ext;
        $caminho = $foto->storeAs("os/{$ordemServico->loja_id}/{$ordemServico->id}", $nome, 'local');

        $ordemServico->fotos()->create([
            'caminho' => $caminho,
            'nome_original' => $foto->getClientOriginalName(),
            'mime_type' => $mime,
            'tamanho_bytes' => $foto->getSize() ?: strlen($conteudo),
        ]);

        return back()->with('tab', 'files')->with('status', __('Photo added.'));
    }

    public function show(Request $request, FotoOS $foto): BinaryFileResponse
    {
        $foto->loadMissing('ordemServico');
        $this->authorize('view', $foto->ordemServico);

        abort_unless(Storage::disk('local')->exists($foto->caminho), 404);

        return response()->file(Storage::disk('local')->path($foto->caminho), [
            'Content-Type' => $foto->mime_type,
        ]);
    }

    public function destroy(Request $request, FotoOS $foto): RedirectResponse
    {
        $foto->loadMissing('ordemServico');
        $this->authorize('update', $foto->ordemServico);

        Storage::disk('local')->delete($foto->caminho);
        $foto->delete();

        return back()->with('tab', 'files')->with('status', __('Photo removed.'));
    }
}
