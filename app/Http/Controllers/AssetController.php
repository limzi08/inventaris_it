<?php

namespace App\Http\Controllers;

use App\Models\{Asset, DamageReport, User};
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, Gate};
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class AssetController extends Controller
{
    public function show(Asset $asset)
    {
        Gate::authorize('view', $asset);

        return view('assets.show', compact('asset'));
    }

    public function report(Request $request, Asset $asset)
    {
        Gate::authorize('view', $asset);

        $data = $request->validate([
            'description' => 'required|string|max:1000',
        ]);

        DamageReport::create($data + [
            'asset_id' => $asset->id,
            'reporter_id' => Auth::id(),
        ]);

        return back()->with('ok', 'Laporan terkirim.');
    }

    public function label(Asset $asset)
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->isStaff(), 403);

        $url = rtrim(config('app.url'), '/') . '/a/' . $asset->uuid;
        $qr = base64_encode(QrCode::format('svg')->size(200)->margin(1)->generate($url));

        return Pdf::loadView('assets.label', compact('asset', 'qr'))
            ->setPaper([0, 0, 170, 113]) // sekitar 60 x 40 mm
            ->stream($asset->asset_code . '.pdf');
    }
}
