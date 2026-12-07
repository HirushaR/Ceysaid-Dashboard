<?php

namespace App\Http\Controllers;

use App\Models\Tour;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TourPackController extends Controller
{
    public function cover(Tour $tour)
    {
        Gate::authorize('view', $tour);
        $path = $tour->featuredImagePath();
        $disk = Storage::disk($tour->featuredImageDisk());

        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path, headers: ['Cache-Control' => 'private, no-store']);
    }

    public function __invoke(Tour $tour)
    {
        Gate::authorize('downloadPack', $tour);

        abort_if(! request()->boolean('preview') && $tour->costing && empty($tour->costing['confirmed']), 409, 'Reconfirm supplier rates before downloading this tour pack.');

        $pdf = Pdf::loadView('pdf.tour-pack', ['tour' => $tour]);
        $filename = (Str::slug($tour->tour_code) ?: 'tour-'.$tour->id).'.pdf';

        return request()->boolean('preview') ? $pdf->stream($filename) : $pdf->download($filename);
    }
}
