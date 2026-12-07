@foreach(config('tour-quotation.policy_sections') as $key => $label)
    @if(filled($details[$key] ?? null))
        @if($key === 'acknowledgement')
            <p class="policy-acknowledgement">{{ $details[$key] }}</p>
        @else
            <section class="quotation-policy">
                <h2>{{ $key === 'terms' && !empty($details['fit_terms']) ? 'FIT tour – Terms and conditions' : $label }}</h2>
                <ul>
                    @foreach(preg_split('/\R/u', $details[$key], -1, PREG_SPLIT_NO_EMPTY) as $line)
                        @if(filled($line))
                            <li>{{ trim($line) }}</li>
                        @endif
                    @endforeach
                </ul>
            </section>
        @endif
    @endif
@endforeach

<section class="quotation-contact">
    <img class="customer-language-notice" src="{{ public_path('images/tour-documents/customer-language-notice.png') }}" alt="Sinhala and Tamil customer notice. Contact Ceysaid before payment if you need the tour details explained in Sinhala or Tamil.">
    <div class="quotation-contact-details">
        <img class="quotation-contact-logo" alt="{{ $company['name'] }}" src="{{ $logoPath }}">
        <strong>{{ $company['name'] }}</strong>
        <p>
            Office hours: {{ config('tour-quotation.office_hours') }}<br>
            Hotline: {{ $company['phone'] }}<br>
            Customer care: {{ config('tour-quotation.customer_care') }}<br>
            Email: <a href="mailto:{{ $company['email'] }}">{{ $company['email'] }}</a><br>
            Website: <a href="{{ config('tour-quotation.website') }}">www.ceysaid.lk</a><br>
            Address: {{ preg_replace('/\s+/', ' ', $company['address']) }}
        </p>
    </div>
</section>
