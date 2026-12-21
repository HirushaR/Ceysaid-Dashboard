<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $tour->name }}</title>
    <style>
        @page { size: A4; margin: 25pt 36pt 30pt; }
        body { font: 10pt DejaVu Sans, sans-serif; line-height: 1.30; color: #202529; }
        h1 { font-size: 19pt; line-height: 1.25; margin: 0 0 6pt; }
        h2 { background: #ffdc72; color: #171717; font-size: 10pt; text-transform: uppercase; padding: 4pt 6pt; margin: 9pt 0 0; page-break-after: avoid; }
        p { margin: 0 0 4pt; }
        .photo-cover { position: relative; width: 595.28pt; height: 297pt; margin: -25pt -36pt 0; overflow: hidden; }
        .uploaded-cover-photo { position: absolute; display: block; }
        .cover-photo { display: block; width: 100%; height: 100%; }
        .destination-cover { background-color: #163e58; background-repeat: no-repeat; background-size: cover; background-position: center 47%; }
        .cover-headline { position: absolute; top: 17pt; left: 24pt; color: #fff; font-family: Helvetica, sans-serif; font-size: 67pt; font-weight: bold; line-height: 0.98; }
        .cover-logo { position: absolute; right: 9pt; top: 3pt; width: 102pt; }
        .cover-logo-corner { position: absolute; top: 0; right: 0; display: block; width: 182pt; height: 76pt; }
        .photo-summary { margin-top: 8pt; }
        .photo-summary h1 { font-size: 16pt; font-weight: bold; text-decoration: underline; text-transform: uppercase; }
        .brand-banner { background: #10374e; color: #fff; padding: 17pt 20pt; }
        .brand-banner img { width: 118pt; padding: 4pt 7pt; background: #fff; }
        .brand-banner p { margin: 13pt 0 0; font-size: 24pt; font-weight: bold; line-height: 1.2; }
        .summary { text-align: center; margin: 13pt 0 11pt; }
        .summary p { margin-bottom: 3pt; }
        .status { font-size: 9pt; font-weight: bold; color: #6b4d15; }
        .detail { padding: 6pt 6pt 2pt; }
        .travel-table { border-collapse: collapse; width: 100%; }
        .travel-table th, .travel-table td { border: 1px solid #b2a58f; text-align: left; vertical-align: top; padding: 4pt 6pt; overflow-wrap: break-word; }
        .travel-table th { background: #f8e9ce; }
        .price { border-collapse: collapse; width: 100%; page-break-inside: avoid; }
        .price th, .price td { border: 1px solid #b2a58f; padding: 5pt 6pt; text-align: left; }
        .price th { background: #f8e9ce; }
        .option-card { border: 1px solid #b2a58f; margin: 8pt 0 12pt; }
        .option-card .travel-table, .option-card .price { margin: 0; }
        .option-heading { background: #163e58; color: white; padding: 7pt 8pt; page-break-after: avoid; }
        .option-heading strong { display: block; font-size: 11pt; }
        .option-heading span { display: block; font-size: 8pt; margin-top: 2pt; }
        .option-price-heading { background: #ffdc72; color: #171717; font-weight: bold; text-transform: uppercase; padding: 5pt 6pt; page-break-after: avoid; }
        .itinerary-day { border: 1px solid #c4a78f; margin: 0 0 9pt; }
        .itinerary-day-compact { page-break-inside: avoid; }
        .itinerary-day-body { padding: 6pt 8pt; }
        .itinerary-notes { border: 1px solid #e3d3ad; background: #fff6e2; margin-top: 5pt; padding: 5pt 7pt; page-break-inside: avoid; }
        .itinerary-notes ul { margin: 3pt 0 0; padding-left: 16pt; }
        .itinerary-summary { background: #f7f2eb; border-top: 1px solid #e3d5c7; padding: 5pt 7pt; margin-top: 5pt; page-break-inside: avoid; }
        .itinerary-summary span { display: inline-block; margin-right: 13pt; }
        .itinerary-day h3 { background: #f4c9ae; font-size: 10pt; margin: 0; padding: 4pt 8pt; page-break-after: avoid; }
        .itinerary-day-label { display: inline-block; min-width: 49pt; padding-right: 8pt; }
        .itinerary-rich-text { orphans: 2; widows: 2; }
        .itinerary-rich-text div { margin-bottom: 4pt; }
        .itinerary-rich-text ul, .itinerary-rich-text ol { margin: 3pt 0 5pt; }
        .quotation-policy { border: 1px solid #b2a58f; margin-top: 8pt; }
        .quotation-policy h2 { margin: 0; }
        .quotation-policy ul { padding: 4pt 16pt 5pt 23pt; margin: 0; }
        .quotation-policy li { margin-bottom: 2pt; page-break-inside: avoid; }
        .policy-acknowledgement { margin: 8pt 0; font-weight: bold; }
        .quotation-contact { border: 1px solid #b2a58f; margin-top: 10pt; page-break-inside: avoid; }
        .customer-language-notice { display: block; width: 97%; margin: 6pt auto; }
        .quotation-contact-details { border-top: 1px solid #b2a58f; background: #f2f2f2; padding: 9pt; }
        .quotation-contact-details > strong { text-transform: uppercase; font-size: 11pt; }
        .quotation-contact-details p { margin: 4pt 0 0; }
        .quotation-contact-logo { float: right; width: 112pt; }
    </style>
</head>
<body>
    @php
        $details = $tour->planning_details ?? [];
        $company = config('ceysaid.company');
        $logoPath = public_path($company['logo_path']);
        $destination = $details['destination'] ?? '';
        $china = strcasecmp($destination, 'China') === 0
            || (blank($destination) && preg_match('/\b(?:china|beijing|shanghai)\b/i', $tour->name));
        $bangkok = ! $china && (preg_match('/\bbangkok\b/i', $tour->name.' '.$destination)
            || preg_match('/^\d*BKK(?=\d|[-\s]|$)/i', $tour->tour_code));
        $featuredPath = $tour->featuredImagePath();
        $featuredBytes = $featuredPath
            ? \Illuminate\Support\Facades\Storage::disk($tour->featuredImageDisk())->get($featuredPath)
            : null;
        $featuredDimensions = $featuredBytes ? @getimagesizefromstring($featuredBytes) : false;
        $featuredCover = null;
        if ($featuredDimensions) {
            [$width, $height] = $featuredDimensions;
            $scale = max(595.28 / $width, 297 / $height);
            $featuredCover = [
                'src' => 'data:'.$featuredDimensions['mime'].';base64,'.base64_encode($featuredBytes),
                'width' => $width * $scale,
                'height' => $height * $scale,
                'left' => (595.28 - $width * $scale) / 2,
                'top' => (297 - $height * $scale) * 0.47,
            ];
        }
        $coverFile = $china && !$featuredCover ? public_path('images/tour-covers/china.jpg') : null;
        $coverTitle = $china ? 'China' : ($destination ?: ($bangkok ? 'Bangkok' : ''));
        $coverFontSize = mb_strlen($coverTitle) > 16 ? 32 : (mb_strlen($coverTitle) > 10 ? 46 : 67);
        $nights = $tour->departure_date && $tour->return_date
            ? (int) $tour->departure_date->diffInDays($tour->return_date)
            : null;
    @endphp


    @if($featuredCover || $coverFile)
        <div class="photo-cover destination-cover" @if($coverFile) style="background-image: url('{{ $coverFile }}')" @endif>
            @if($featuredCover)
                <img class="uploaded-cover-photo" alt="" src="{{ $featuredCover['src'] }}"
                     style="width: {{ $featuredCover['width'] }}pt; height: {{ $featuredCover['height'] }}pt; left: {{ $featuredCover['left'] }}pt; top: {{ $featuredCover['top'] }}pt;">
            @endif
            @if(filled($coverTitle))
                <div class="cover-headline" style="font-size: {{ $coverFontSize }}pt"><strong>Explore<br>{{ $coverTitle }}</strong></div>
            @endif
            <img class="cover-logo-corner" alt="" src="{{ public_path('images/tour-covers/logo-corner.svg') }}">
            <img class="cover-logo" alt="{{ $company['name'] }}" src="{{ $logoPath }}">
        </div>
    @elseif($bangkok)
        <div class="photo-cover"><img class="cover-photo" alt="Explore Bangkok" src="{{ public_path('images/tour-covers/bangkok.jpg') }}"></div>
    @else
        <div class="brand-banner">
            <img alt="{{ $company['name'] }}" src="{{ $logoPath }}">
            <p>{{ $details['destination'] ?? 'Tour quotation' }}</p>
        </div>
    @endif

    <div @class(['summary', 'photo-summary' => $featuredCover || $coverFile || $bangkok])>
        <h1>{{ $tour->name }}</h1>
        <p>
            @if($nights !== null && $nights >= 0)
                {{ $nights }} {{ Str::plural('night', $nights) }} / {{ $nights + 1 }} {{ Str::plural('day', $nights + 1) }} &nbsp; · &nbsp;
            @endif
            @if(count($tour->pricing_options ?? []) > 1)
                Travel dates vary by option
            @else
                {{ $tour->departure_date?->format('d M Y') }}@if($tour->return_date) to {{ $tour->return_date->format('d M Y') }}@endif
            @endif
        </p>
        <p>{{ $tour->tour_code }}</p>
        @if(filled($details['valid_until'] ?? null))
            <p>Quotation valid until {{ \Illuminate\Support\Carbon::parse($details['valid_until'])->format('d M Y') }}</p>
        @endif
        @if($tour->status === \App\Enums\TourStatus::Draft || $tour->supplierRatesNeedConfirmation())
            <p class="status">Draft quotation · Subject to availability</p>
        @endif
    </div>

    @if($tour->pricing_options)
        @include('pdf.tour-pricing-options')
    @endif

    @foreach(['flights' => ['Flight details', 'flight_rows'], 'hotels' => ['Hotel details', 'hotel_rows']] as $key => [$heading, $rowsKey])
        @continue($key === 'flights' && $tour->pricing_options)
        @php($legacyNotes = $key === 'flights' ? ($details['flights'] ?? null) : null)
        @if(!empty($details[$rowsKey]) || filled($legacyNotes))
            <h2>{{ $heading }}</h2>
            @if(!empty($details[$rowsKey]))
                @include('tours.travel-table', ['section' => $key, 'rows' => $details[$rowsKey], 'pdf' => true])
            @endif
            @if(filled($legacyNotes))
                <div class="detail">{!! nl2br(e($legacyNotes)) !!}</div>
            @endif
        @endif
    @endforeach

    @if(filled($details['itinerary'] ?? null))
        <h2>Tour itinerary</h2>
        @if(is_array($details['itinerary_days'][0] ?? null))
            @include('tours.itinerary-days')
        @else
            <div class="detail">{!! nl2br(e($details['itinerary'])) !!}</div>
        @endif
    @endif

    @if(!$tour->pricing_options && ($tour->package_price > 0 || !empty($tour->price_tiers)))
        <h2>Package cost</h2>
        <table class="price">
            <thead><tr><th scope="col">Price basis</th><th scope="col">Cash price</th><th scope="col">Normal price</th></tr></thead>
            <tbody>
                @if($tour->currency === 'LKR' && $tour->price_tiers)
                    @foreach(\App\Models\Tour::PRICE_TIERS as $category => $label)
                        @if(($cash = $tour->cashPriceFor($category)) !== null)
                            <tr><td>{{ $label }}</td><td>LKR {{ number_format($cash, 2) }}</td><td>LKR {{ number_format(\App\Models\Tour::normalPriceFromCash($cash), 2) }}</td></tr>
                        @endif
                    @endforeach
                @else
                    <tr><td>Per traveller</td><td>{{ $tour->currency }} {{ number_format($tour->cashPrice(), 2) }}</td><td>{{ $tour->currency }} {{ number_format($tour->normalPrice(), 2) }}</td></tr>
                @endif
            </tbody>
        </table>
    @endif

    @foreach([
        'inclusions' => 'Package included',
        'exclusions' => 'Package excluded',
        'transport' => 'Transport and transfers',
        'activities' => 'Activities and services',
        'options' => 'Optional extras',
    ] as $key => $heading)
        @if(filled($details[$key] ?? null))
            <h2>{{ $heading }}</h2>
            <div class="detail">{!! nl2br(e($details[$key])) !!}</div>
        @endif
    @endforeach
    @include('pdf.tour-quotation-policies')
</body>
</html>
