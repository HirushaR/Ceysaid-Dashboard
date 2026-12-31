<?php

namespace Tests\Feature\Admin;

use App\Enums\TourStatus;
use App\Livewire\Admin\Leads\Edit as EditLead;
use App\Livewire\Admin\Tours\Create;
use App\Models\Lead;
use App\Models\Tour;
use App\Models\TourDestination;
use App\Models\User;
use App\Enums\LeadStatus;
use App\Services\LeadWorkflowService;
use App\Services\TourBookingPricing;
use Illuminate\Validation\ValidationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TourPlanningTest extends TestCase
{
    use RefreshDatabase;

    public function test_airline_options_have_separate_flights_prices_and_booking_selection(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        $component = Livewire::test(Create::class)
            ->set('name', 'Malaysia five day tour')
            ->set('departure_date', '2027-03-18')
            ->call('addPricingOption')
            ->set('pricing_options.0.name', 'FitsAir · 20 kg + 7 kg')
            ->set('pricing_options.0.prices.adult_double', 149000)
            ->set('pricing_options.0.prices.child_under_3', 95000)
            ->call('addOptionFlight', 0)
            ->set('pricing_options.0.flight_rows.0.flight_number', '8D721')
            ->set('pricing_options.0.flight_rows.0.sector', 'Colombo to Kuala Lumpur')
            ->call('copyPricingOption', 0)
            ->set('pricing_options.1.name', 'Air Asia · 20 kg + 7 kg')
            ->set('pricing_options.1.prices.adult_double', 169000)
            ->set('pricing_options.1.prices.child_under_3', 110000)
            ->set('pricing_options.1.prices.infant', 45000)
            ->call('addOptionFlight', 1)
            ->set('pricing_options.1.flight_rows.0.flight_number', 'AK46')
            ->call('addOptionSupplierLine', 1)
            ->set('pricing_options.1.supplier_lines.0.description', 'Airfare')
            ->set('pricing_options.1.supplier_lines.0.category', 'adult_double')
            ->set('pricing_options.1.supplier_lines.0.rate', 100)
            ->call('save')->assertHasErrors('pricing_options.1.exchange_rates.USD')
            ->set('pricing_options.1.exchange_rates.USD', 300)
            ->assertSee('139,000.00')
            ->call('save');
        $component->assertHasNoErrors();

        $tour = Tour::where('name', 'Malaysia five day tour')->sole();
        $this->assertSame([0, 1], array_keys($tour->pricing_options));
        $this->assertCount(2, $tour->pricing_options);
        $this->assertSame('149000.00', $tour->package_price);
        $this->view('pdf.tour-pack', ['tour' => $tour])
            ->assertSee('FitsAir')->assertSee('Air Asia')->assertSee('8D721')
            ->assertSee('AK46')->assertSee('Child below 3')->assertSee('175,760.00');
        $this->get(route('admin.tours.pack', $tour))->assertConflict();
        Livewire::test(\App\Livewire\Admin\Tours\Edit::class, ['tour' => $tour])
            ->set('pricing_options.1.supplier_confirmed', true)
            ->call('save')->assertHasNoErrors();
        $this->get(route('admin.tours.pack', $tour))->assertOk();

        $lead = Lead::factory()->create([
            'tour_id' => $tour->id, 'status' => LeadStatus::SENT_TO_CUSTOMER->value,
            'number_of_adults' => 2, 'number_of_children' => 1, 'number_of_infants' => 1,
        ]);
        Livewire::test(EditLead::class, ['lead' => $lead])
            ->set('selected_pricing_option', $tour->pricing_options[1]['id'])
            ->set('room_plan', [['room_category' => 'Twin', 'adults' => 2, 'child_with_bed' => 0, 'child_without_bed' => 0, 'child_under_3' => 1, 'infant' => 1]])
            ->call('save')->assertHasNoErrors();

        $confirmed = app(LeadWorkflowService::class)->transition($lead, LeadStatus::CONFIRMED, $admin);
        $this->assertSame('Air Asia · 20 kg + 7 kg', $confirmed->booking_price_snapshot['pricing_option_name']);
        $this->assertSame(493000, $confirmed->booking_price_snapshot['cash_total']);
        $this->assertSame(3, $confirmed->occupied_seats);
    }

    public function test_separate_traveller_prices_appear_in_the_pdf_and_copy_to_a_new_tour(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        Livewire::test(Create::class)
            ->set('name', 'Family Bangkok tour')
            ->set('departure_date', '2027-02-15')
            ->set('package_price', 110400)
            ->set('price_tiers.adult_double', 110400)
            ->set('price_tiers.adult_triple', 99000)
            ->set('price_tiers.adult_single', 145000)
            ->set('price_tiers.child_with_bed', 80000)
            ->set('price_tiers.child_without_bed', 60000)
            ->set('price_tiers.infant', 10000)
            ->call('save')->assertHasNoErrors();

        $tour = Tour::where('name', 'Family Bangkok tour')->sole();
        $this->assertSame(99000.0, $tour->cashPriceFor('adult_triple'));
        $this->view('pdf.tour-pack', ['tour' => $tour])
            ->assertSee('Adult triple')->assertSee('102,960.00')
            ->assertSee('Child without bed')->assertSee('62,400.00');

        Livewire::withQueryParams(['copy' => $tour->id])->test(Create::class)
            ->assertSet('price_tiers.adult_triple', 99000)
            ->set('departure_date', '2027-03-15')
            ->call('save')->assertHasNoErrors();
        $this->assertDatabaseCount('tours', 2);
    }

    public function test_room_allocation_prices_and_freezes_a_booking_without_counting_infant_as_a_seat(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        $tour = Tour::factory()->create([
            'package_price' => 104000,
            'seat_capacity' => 4,
            'price_tiers' => ['adult_single' => 150000, 'adult_double' => 100000, 'adult_triple' => 90000, 'child_with_bed' => 70000, 'child_without_bed' => 50000, 'infant' => 10000],
        ]);
        $lead = Lead::factory()->create([
            'tour_id' => $tour->id, 'status' => LeadStatus::SENT_TO_CUSTOMER->value,
            'number_of_adults' => 3, 'number_of_children' => 2, 'number_of_infants' => 1,
        ]);
        $rooms = [
            ['room_category' => 'Twin', 'adults' => 2, 'child_with_bed' => 1, 'child_without_bed' => 0, 'infant' => 1],
            ['room_category' => 'Single', 'adults' => 1, 'child_with_bed' => 0, 'child_without_bed' => 1, 'infant' => 0],
        ];
        $quote = app(TourBookingPricing::class)->quote($tour, $rooms, 3, 2, 1);
        $this->assertSame(480000.0, $quote['cash_total']);
        $this->assertSame(499200.0, $quote['normal_total']);
        $this->assertSame(5, $quote['occupied_seats']);

        Livewire::test(EditLead::class, ['lead' => $lead])->set('room_plan', $rooms)->call('save')->assertHasNoErrors();
        $this->assertSame(5, $tour->fresh()->booked_seats);
        $this->assertSame(6, $lead->fresh()->booked_pax);

        $confirmed = app(LeadWorkflowService::class)->transition($lead, LeadStatus::CONFIRMED, $admin);
        $this->assertSame(499200, $confirmed->booking_price_snapshot['normal_total']);
        $tour->update(['price_tiers' => ['adult_single' => 200000]]);
        $this->assertSame(499200, $confirmed->fresh()->booking_price_snapshot['normal_total']);
        Livewire::withQueryParams(['lead' => $lead->id])
            ->test(\App\Livewire\Admin\Invoices\Create::class)
            ->assertSet('lines.0.quantity', 1)
            ->assertSet('lines.0.rate', 156000);
        Livewire::test(EditLead::class, ['lead' => $confirmed])
            ->set('number_of_infants', 2)
            ->call('save')
            ->assertHasErrors('room_plan');
    }

    public function test_room_allocation_requires_matching_party_and_a_price_for_each_used_category(): void
    {
        $tour = Tour::factory()->create(['price_tiers' => ['adult_double' => 100000]]);
        $rooms = [['room_category' => '', 'adults' => 2, 'child_with_bed' => 0, 'child_without_bed' => 1, 'infant' => 0]];

        try {
            app(TourBookingPricing::class)->quote($tour, $rooms, 2, 0, 0);
            $this->fail('Mismatched room allocation was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('room_plan', $exception->errors());
        }
        try {
            app(TourBookingPricing::class)->quote($tour, $rooms, 2, 1, 0);
            $this->fail('Missing child price was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('room_plan', $exception->errors());
        }
    }

    public function test_copying_a_tour_creates_an_independent_draft(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $source = Tour::factory()->create([
            'planning_details' => ['itinerary' => 'Original itinerary'],
            'notes' => 'Internal note',
            'package_price' => 300,
        ]);
        Lead::factory()->create(['tour_id' => $source->id]);

        Livewire::withQueryParams(['copy' => $source->id])
            ->test(Create::class)
            ->assertSet('status', TourStatus::Draft->value)
            ->assertSet('itineraryDays.0.description', 'Original itinerary')
            ->assertSet('package_price', 0)
            ->assertSet('notes', '')
            ->set('itineraryDays.0.description', 'Updated itinerary')
            ->set('departure_date', '2027-01-15')
            ->call('save')
            ->assertHasNoErrors();

        $copy = Tour::where('source_tour_id', $source->id)->sole();
        $this->assertNotSame($source->tour_code, $copy->tour_code);
        $this->assertSame('Day 1: Updated itinerary', $copy->planning_details['itinerary']);
        $this->assertSame('Original itinerary', $source->fresh()->planning_details['itinerary']);
        $this->assertFalse($copy->leads()->exists());
    }

    public function test_creating_from_a_lead_links_the_custom_tour_and_prevents_replacement(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $lead = Lead::factory()->create();
        $form = Livewire::withQueryParams(['lead' => $lead->id])
            ->test(Create::class)
            ->set('name', 'Private Bangkok trip')
            ->set('departure_date', '2027-02-15');

        $form->call('save')->assertHasNoErrors();

        $tour = $lead->fresh()->tourMaster;
        $this->assertSame('custom', $tour->tour_type);
        $this->assertSame(TourStatus::Draft, $tour->status);
        $form->call('save')->assertHasErrors('tour_type');
        $this->assertDatabaseCount('tours', 1);
    }

    public function test_standard_leads_can_share_a_departure(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $tour = Tour::factory()->create(['tour_type' => 'fixed_departure']);

        foreach (Lead::factory()->count(2)->create(['is_group_lead' => false]) as $lead) {
            Livewire::test(EditLead::class, ['lead' => $lead])
                ->set('tour_id', $tour->id)
                ->call('save')
                ->assertHasNoErrors();

            $this->assertEquals($tour->id, $lead->fresh()->tour_id);
        }
    }

    public function test_assigned_operations_user_can_copy_and_cost_a_tour_for_their_lead(): void
    {
        $operator = User::factory()->create(['role' => 'operation']);
        $lead = Lead::factory()->create(['assigned_operator' => $operator->id, 'number_of_adults' => 2]);
        $source = Tour::factory()->create([
            'name' => 'Vietnam five-day tour',
            'departure_date' => '2026-11-01',
            'return_date' => '2026-11-05',
            'status' => TourStatus::Open,
            'costing' => ['lines' => [['description' => 'Hotel and transfers', 'rate' => 320]], 'fx' => 300, 'markup' => 15, 'confirmed' => true],
        ]);
        $this->actingAs(User::factory()->create(['role' => 'operation']))
            ->get(route('admin.leads.tour-builder', $lead))->assertForbidden();
        $this->actingAs($operator)
            ->get(route('admin.leads.tour-builder', $lead))->assertOk()->assertSee($source->name);

        Livewire::test(\App\Livewire\Admin\Tours\ChooseSource::class, ['lead' => $lead])
            ->set('search', 'Vietnam')
            ->set('duration', '5')
            ->assertSee($source->name)
            ->set('duration', '7')
            ->assertSee('No tours match these filters.');

        Livewire::withQueryParams(['lead' => $lead->id, 'copy' => $source->id])
            ->test(Create::class)
            ->assertSet('costing.confirmed', false)
            ->assertSet('costing.markup_amount', 14400)
            ->set('departure_date', '2027-01-15')
            ->call('save')
            ->assertHasNoErrors();

        $tour = $lead->fresh()->tourMaster;
        $this->assertSame('114816.00', $tour->package_price);
        $this->assertTrue($source->fresh()->costing['confirmed']);
        $this->get(route('admin.tours.pack', [$tour, 'preview' => 1]))->assertOk();
        $this->get(route('admin.tours.pack', $tour))->assertConflict();

        Livewire::test(\App\Livewire\Admin\Tours\Edit::class, ['tour' => $tour])
            ->set('costing.confirmed', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->get(route('admin.tours.pack', $tour))->assertOk();
    }

    public function test_tours_index_opens_the_source_workflow_without_a_lead(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'account']));
        $source = Tour::factory()->create([
            'status' => TourStatus::Open,
            'costing' => ['lines' => [['description' => 'Hotel', 'rate' => 320]], 'fx' => 300, 'markup' => 15, 'confirmed' => true],
        ]);
        $chooser = route('admin.tours.choose-source');

        $this->get(route('admin.tours.index'))->assertOk()->assertSee($chooser);
        $this->get($chooser)->assertOk()
            ->assertSee('Browse existing tours')
            ->assertSee('Standard packages')
            ->assertSee('Create new tour')
            ->assertSee($source->name);
        $this->get(route('admin.tours.create'))->assertOk()->assertSee('Flight and price options');

        Livewire::withQueryParams(['copy' => $source->id])
            ->test(Create::class)
            ->assertSet('costing.confirmed', false)
            ->set('departure_date', '2027-01-15')
            ->set('seat_capacity', 2)
            ->assertSee('229,632.00')
            ->call('save')
            ->assertHasNoErrors();

        $copy = Tour::where('source_tour_id', $source->id)->sole();
        $this->assertSame('114816.00', $copy->package_price);
        $this->assertFalse($copy->leads()->exists());
        $this->get(route('admin.tours.edit', $copy))->assertOk()->assertSee('Preview customer PDF');
    }

    public function test_source_search_browses_only_open_tours_and_resets_filters(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $lead = Lead::factory()->create();
        $past = Tour::factory()->create([
            'name' => 'Autumn group departure',
            'status' => TourStatus::Open,
            'departure_date' => today()->subDays(10),
            'return_date' => today()->subDays(2),
            'planning_details' => ['destination' => 'China'],
        ]);
        $ongoing = Tour::factory()->create([
            'name' => 'Tour still in progress',
            'status' => TourStatus::Open,
            'departure_date' => today()->subDay(),
            'return_date' => today()->addDay(),
            'planning_details' => ['destination' => 'China'],
        ]);

        $draft = Tour::factory()->create([
            'name' => 'Upcoming custom draft',
            'status' => TourStatus::Draft,
            'tour_type' => 'custom',
            'departure_date' => today()->addMonth(),
            'planning_details' => ['destination' => 'China'],
        ]);

        $custom = Tour::factory()->create(['name' => 'Custom Japan tour', 'tour_type' => 'custom', 'status' => TourStatus::Open]);

        Livewire::test(\App\Livewire\Admin\Tours\ChooseSource::class, ['lead' => $lead])
            ->set('search', 'china')
            ->assertSee($past->name)
            ->assertSee($ongoing->name)
            ->assertDontSee($draft->name)
            ->assertDontSee($custom->name)
            ->set('duration', '10')
            ->call('chooseLibrary', 'history')
            ->assertSet('search', '')
            ->assertSet('duration', '')
            ->assertSee($custom->name)
            ->assertDontSee($draft->name);

        $this->get(route('admin.tours.create', ['lead' => $lead->id, 'copy' => $custom->id, 'library' => 'history']))
            ->assertOk()->assertSee($custom->name);
        $this->get(route('admin.tours.create', ['lead' => $lead->id, 'copy' => $draft->id, 'library' => 'history']))
            ->assertNotFound();
    }

    public function test_standalone_tours_default_to_custom_and_can_be_saved_as_standard(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        Livewire::test(Create::class)
            ->assertSet('tour_type', 'custom')
            ->set('name', 'Private trip')
            ->set('departure_date', '2027-02-01')
            ->call('save')->assertHasNoErrors();

        Livewire::test(Create::class)
            ->set('tour_type', 'fixed_departure')
            ->set('name', 'Standard departure')
            ->set('departure_date', '2027-02-01')
            ->call('save')->assertHasNoErrors();

        $this->assertDatabaseHas('tours', ['name' => 'Private trip', 'tour_type' => 'custom']);
        $this->assertDatabaseHas('tours', ['name' => 'Standard departure', 'tour_type' => 'fixed_departure']);
    }

    public function test_saving_persists_quotation_fields_for_pdf_preview(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'account']));

        TourDestination::create(['name' => 'Vietnam', 'normalized_name' => 'vietnam']);
        $form = Livewire::test(Create::class)
            ->set('name', 'Vietnam private escape')
            ->set('departure_date', '2027-01-21')
            ->set('planning_details.destination', 'Vietnam')
            ->set('planning_details.valid_until', '2027-01-15')
            ->call('save')
            ->assertHasNoErrors();

        $tour = Tour::sole();
        $form->assertRedirect(route('admin.tours.edit', $tour));
        $this->get(route('admin.tours.edit', $tour))
            ->assertOk()
            ->assertSee(route('admin.tours.pack', [$tour, 'preview' => 1]));
        $this->view('pdf.tour-pack', ['tour' => $tour])
            ->assertSee('Vietnam')
            ->assertSee('Quotation valid until 15 Jan 2027');
    }

    public function test_admin_can_remove_destinations_without_changing_existing_tours(): void
    {
        $url = route('admin.tours.destinations');
        $this->actingAs(User::factory()->create(['role' => 'account']))->get($url)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get($url)->assertOk();

        $catalogue = Livewire::test(\App\Livewire\Admin\Tours\Destinations::class)
            ->set('name', 'Vietnam')
            ->call('add')->assertHasNoErrors();
        $destination = TourDestination::sole();
        $this->get(route('admin.tours.create'))->assertSee('Vietnam');

        $tour = Tour::factory()->create(['planning_details' => ['destination' => 'Vietnam']]);
        $catalogue->call('setActive', $destination->id, false)->assertHasNoErrors();
        $this->get(route('admin.tours.create'))->assertDontSee('Vietnam');
        $this->get(route('admin.tours.edit', $tour))->assertSee('Vietnam (saved)');

        Livewire::test(Create::class)
            ->set('name', 'New tour')
            ->set('departure_date', '2027-01-21')
            ->set('planning_details.destination', 'Vietnam')
            ->call('save')->assertHasErrors('planning_details.destination');

        $catalogue->set('name', 'vietnam')->call('add')->assertHasNoErrors();
        $this->assertTrue($destination->fresh()->active);
        $this->assertDatabaseCount('tour_destinations', 1);
    }

    public function test_itinerary_days_follow_the_inclusive_trip_dates(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $form = Livewire::test(Create::class)
            ->assertSee('Day 1')
            ->assertDontSee('Add Day 2 itinerary')
            ->set('name', 'Ten-day tour')
            ->set('departure_date', '2027-01-01')
            ->set('return_date', '2027-01-10')
            ->assertSee('Add Day 2 itinerary');

        for ($day = 2; $day <= 10; $day++) {
            $form->call('addItineraryDay');
        }

        $form->assertSee('Day 10')
            ->assertDontSee('Add Day 11 itinerary')
            ->call('addItineraryDay')
            ->assertSet('itineraryDays', array_fill(0, 10, ['title' => '', 'description' => '', 'travel_notes' => '', 'overnight' => '', 'meals' => '']))
            ->set('itineraryDays.9.title', 'Beijing to Melbourne')
            ->set('itineraryDays.9.travel_notes', "Meet in the lobby\nBring your passport")
            ->set('itineraryDays.9.overnight', 'Beijing Meida Hotel or similar')
            ->set('itineraryDays.9.meals', 'In-Flight')
            ->set('itineraryDays.9.description', '<p onclick="alert(1)"><strong>Airport transfer</strong></p><ul><li>Breakfast included</li></ul><script>unsafe()</script>')
            ->set('return_date', '2027-01-09')
            ->call('save')->assertHasErrors('itineraryDays')
            ->set('return_date', '2027-01-10')
            ->call('save')->assertHasNoErrors();

        $tour = Tour::sole();
        $this->assertCount(10, $tour->planning_details['itinerary_days']);
        $this->assertStringContainsString('Day 10: Beijing to Melbourne', $tour->planning_details['itinerary']);
        $this->assertSame('<p><strong>Airport transfer</strong></p><ul><li>Breakfast included</li></ul>', $tour->planning_details['itinerary_days'][9]['description']);
        $this->view('pdf.tour-pack', ['tour' => $tour])
            ->assertSee('Beijing to Melbourne')
            ->assertSee('<strong>Airport transfer</strong>', false)
            ->assertSee('<li>Breakfast included</li>', false)
            ->assertSeeInOrder(['Travel notes', 'Meet in the lobby', 'Bring your passport', 'Overnight:', 'Beijing Meida Hotel or similar', 'Meals included:', 'In-Flight'])
            ->assertDontSee('unsafe()');
    }

    public function test_tour_saves_and_renders_multiple_hotels_and_flights(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $form = Livewire::test(Create::class)
            ->set('name', 'Bangkok holiday')
            ->set('departure_date', '2027-02-01')
            ->call('addHotel')
            ->set('planning_details.hotels', 'Old general hotel notes')
            ->set('planning_details.hotel_rows.0.name', 'City Hotel')
            ->set('planning_details.hotel_rows.0.room_category', 'Deluxe Twin')
            ->set('planning_details.hotel_rows.0.notes', 'Breakfast included')
            ->call('addHotel')
            ->set('planning_details.hotel_rows.1.name', 'Airport Hotel')
            ->call('addFlight')
            ->set('planning_details.flight_rows.0.flight_number', 'UL402')
            ->set('planning_details.flight_rows.0.date', '2027-02-01')
            ->set('planning_details.flight_rows.0.sector', 'Colombo to Bangkok')
            ->set('planning_details.flight_rows.0.departure', '22:30')
            ->set('planning_details.flight_rows.0.arrival', '03:10')
            ->call('addFlight')
            ->set('planning_details.flight_rows.1.flight_number', 'UL407');

        $form->call('save')->assertHasNoErrors();
        $tour = Tour::sole();

        $this->view('pdf.tour-pack', ['tour' => $tour])
            ->assertSeeInOrder(['Flight number', 'UL402', '01 Feb 2027', 'Colombo to Bangkok', '22:30', '03:10', 'UL407'])
            ->assertSeeInOrder(['Hotel name', 'City Hotel', 'Deluxe Twin', 'Breakfast included', 'Airport Hotel'])
            ->assertDontSee('Old general hotel notes');

        Livewire::withQueryParams(['copy' => $tour->id])->test(Create::class)
            ->assertSet('planning_details.flight_rows.0.date', null)
            ->assertSet('planning_details.hotel_rows.0.name', 'City Hotel');
    }

    public function test_fit_policy_preset_preserves_existing_terms_and_renders_in_the_pdf(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Livewire::test(Create::class)
            ->set('name', 'Custom tour')
            ->set('departure_date', '2027-02-01')
            ->set('planning_details.terms', 'Terms agreed for this particular trip.')
            ->call('applyFitTerms')
            ->assertSet('planning_details.terms', 'Terms agreed for this particular trip.')
            ->set('planning_details.payment', 'Balance due before departure.')
            ->call('save')->assertHasNoErrors();

        $this->view('pdf.tour-pack', ['tour' => Tour::sole()])
            ->assertSeeInOrder([
                'FIT tour', 'Terms agreed for this particular trip.', 'Airline terms',
                'Payment procedure', 'Balance due before departure.', 'Cancellations and amendments',
                'By submitting your documents',
                'Restrictions', 'Airline restrictions and time limits', 'Important notes',
                'Sinhala and Tamil customer notice', 'support@ceysaid.lk',
            ])
            ->assertDontSee('The balance is due 14 days before departure.');
    }

    public function test_pdf_treats_pre_existing_and_manual_package_prices_as_cash(): void
    {
        foreach ([null, ['markup' => 15]] as $costing) {
            $tour = Tour::factory()->create(['package_price' => 110400, 'costing' => $costing]);

            $this->view('pdf.tour-pack', ['tour' => $tour])
                ->assertSeeInOrder(['Cash price', 'Normal price', 'LKR 110,400.00', 'LKR 114,816.00']);
        }
    }

    public function test_fixed_markup_sets_cash_and_normal_prices_in_the_pdf(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Livewire::test(Create::class)
            ->set('name', 'Tour with fixed markup')
            ->set('departure_date', '2027-02-01')
            ->call('addCostComponent')
            ->set('costing.lines.0.description', 'Supplier package')
            ->set('costing.lines.0.rate', 320)
            ->set('costing.exchange_rates.USD', 300)
            ->call('addCostComponent')
            ->set('costing.lines.1.description', 'Local vendor')
            ->set('costing.lines.1.rate', 150000)
            ->set('costing.lines.1.currency', 'THB')
            ->assertSee('THB to LKR rate')
            ->call('save')->assertHasErrors('costing.exchange_rates.THB')
            ->set('costing.exchange_rates.THB', 10)
            ->call('addCostComponent')
            ->set('costing.lines.2.description', 'Sri Lankan vendor')
            ->set('costing.lines.2.currency', 'LKR')
            ->set('costing.lines.2.rate', 150000)
            ->set('costing.markup_amount', 14000)
            ->assertSee('1,760,000.00')
            ->assertSee('1,830,400.00')
            ->call('save')->assertHasNoErrors();

        $tour = Tour::sole();
        $this->assertSame('1830400.00', $tour->package_price);
        $this->assertEquals(14000, $tour->costing['markup_amount']);
        $this->view('pdf.tour-pack', ['tour' => $tour])
            ->assertSeeInOrder(['Cash price', 'Normal price', 'LKR 1,760,000.00', 'LKR 1,830,400.00']);
    }

    public function test_operations_can_view_every_tour_and_copy_open_custom_tours_from_assigned_leads(): void
    {
        $operator = User::factory()->create(['role' => 'operation']);
        $lead = Lead::factory()->create(['assigned_operator' => $operator->id]);
        $open = Tour::factory()->create(['tour_type' => 'custom', 'status' => TourStatus::Open]);
        $departed = Tour::factory()->create([
            'tour_type' => 'custom',
            'status' => TourStatus::Departed,
            'planning_details' => ['itinerary' => 'Customer itinerary'],
        ]);
        Lead::factory()->create(['tour_id' => $departed->id, 'customer_name' => 'Unrelated booking']);

        $this->actingAs($operator);
        $this->get(route('admin.tours.index'))->assertOk()->assertSee($open->name)->assertSee($departed->name);
        $this->get(route('admin.tours.show', $departed))->assertOk()
            ->assertSee('Customer itinerary')
            ->assertDontSee('Unrelated booking')
            ->assertDontSee('Common vendor bills');
        $this->get(route('admin.tours.pack', [$departed, 'preview' => 1]))->assertOk();
        $this->get(route('admin.tours.edit', $departed))->assertOk();
        Livewire::test(\App\Livewire\Admin\Tours\Edit::class, ['tour' => $departed])
            ->set('name', 'Updated by operations')
            ->set('status', TourStatus::Open->value)
            ->call('save')->assertHasNoErrors();
        $this->assertSame('Updated by operations', $departed->fresh()->name);
        $this->assertSame(TourStatus::Open, $departed->fresh()->status);
        $this->get(route('admin.tours.create'))->assertForbidden();
        $this->get(route('admin.leads.tour-builder', $lead))->assertOk()->assertSee($open->name);
        $this->get(route('admin.tours.create', ['lead' => $lead->id, 'copy' => $open->id, 'library' => 'history']))->assertOk();
    }

    public function test_sales_can_edit_a_tour_linked_to_their_lead(): void
    {
        $sales = User::factory()->create(['role' => 'sales']);
        $tour = Tour::factory()->create(['tour_type' => 'custom', 'status' => TourStatus::Draft]);
        $lead = Lead::factory()->create(['tour_id' => $tour->id, 'assigned_to' => $sales->id]);
        $unrelated = Tour::factory()->create();
        Lead::factory()->create(['tour_id' => $unrelated->id, 'assigned_to' => User::factory()->create(['role' => 'sales'])->id]);

        $this->actingAs($sales);
        $this->get(route('admin.leads.show', $lead))->assertOk()->assertSee(route('admin.tours.show', $tour));
        $this->get(route('admin.tours.show', $tour))->assertOk()->assertDontSee('Common vendor bills');
        $this->get(route('admin.tours.pack', [$tour, 'preview' => 1]))->assertOk();
        $this->get(route('admin.tours.edit', $tour))->assertOk();
        Livewire::test(\App\Livewire\Admin\Tours\Edit::class, ['tour' => $tour])
            ->set('itineraryDays.0.title', 'Revised arrival')
            ->set('status', TourStatus::Open->value)
            ->call('save')->assertHasNoErrors();
        $this->assertSame('Revised arrival', $tour->fresh()->planning_details['itinerary_days'][0]['title']);
        $this->assertSame(TourStatus::Open, $tour->fresh()->status);
        $this->get(route('admin.tours.edit', $unrelated))->assertForbidden();
        $this->get(route('admin.tours.index'))->assertForbidden();
        $this->get(route('admin.tours.show', $unrelated))->assertForbidden();
        $this->get(route('admin.tours.pack', $unrelated))->assertForbidden();
    }

    public function test_tour_featured_image_can_be_uploaded_copied_and_removed(): void
    {
        $disk = \Illuminate\Support\Facades\Storage::fake('s3');
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        Livewire::test(Create::class)
            ->set('name', 'Tour with featured image')
            ->set('departure_date', '2027-02-01')
            ->set('featuredImage', \Illuminate\Http\UploadedFile::fake()->image('cover.jpg', 800, 400))
            ->call('save')->assertHasNoErrors();

        $tour = Tour::sole();
        $path = $tour->featuredImagePath();
        $this->assertNotNull($path);
        $this->assertSame('s3', $tour->featuredImageDisk());
        $disk->assertExists($path);
        $coverUrl = route('admin.tours.cover', $tour);
        $this->get($coverUrl)->assertOk();
        $this->view('pdf.tour-pack', ['tour' => $tour])->assertSee('data:image/jpeg;base64,');

        $this->actingAs(User::factory()->create(['role' => 'sales']))->get($coverUrl)->assertForbidden();
        $this->actingAs($admin);
        Livewire::withQueryParams(['copy' => $tour->id])->test(Create::class)
            ->set('departure_date', '2027-03-01')
            ->call('save')->assertHasNoErrors();
        $copy = Tour::where('source_tour_id', $tour->id)->sole();
        $copyPath = $copy->featuredImagePath();
        $this->assertNotSame($path, $copyPath);
        $disk->assertExists($copyPath);

        Livewire::test(\App\Livewire\Admin\Tours\Edit::class, ['tour' => $tour])
            ->set('removeFeaturedImage', true)
            ->call('save')->assertHasNoErrors();
        $this->assertNull($tour->fresh()->featuredImagePath());
        $disk->assertMissing($path);
        $disk->assertExists($copyPath);
        $this->get($coverUrl)->assertNotFound();
    }

    public function test_avif_featured_image_is_stored_as_a_pdf_compatible_jpeg(): void
    {
        if (! function_exists('imagecreatefromavif') && ! (new \Symfony\Component\Process\ExecutableFinder)->find('ffmpeg')) {
            $this->markTestSkipped('AVIF conversion requires GD with AVIF support or FFmpeg.');
        }

        $disk = \Illuminate\Support\Facades\Storage::fake('s3');
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        Livewire::test(Create::class)
            ->set('name', 'AVIF cover tour')
            ->set('departure_date', '2027-02-01')
            ->set('featuredImage', \Illuminate\Http\UploadedFile::fake()->createWithContent(
                'tour-cover.avif', file_get_contents(base_path('tests/Fixtures/tour-cover.avif')),
            ))
            ->call('save')->assertHasNoErrors();

        $tour = Tour::sole();
        $path = $tour->featuredImagePath();
        $this->assertStringEndsWith('.jpg', $path);
        $this->assertSame('image/jpeg', getimagesize($disk->path($path))['mime']);
        $this->get(route('admin.tours.pack', [$tour, 'preview' => 1]))
            ->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_pdf_download_uses_the_tour_access_policy(): void
    {
        $tour = Tour::factory()->create([
            'planning_details' => ['itinerary' => 'Private transfer'],
            'notes' => 'Internal costing',
        ]);
        $url = route('admin.tours.pack', $tour);

        $this->actingAs(User::factory()->create(['role' => 'sales']))
            ->get($url)->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'account']))
            ->get($url)->assertOk()->assertHeader('content-type', 'application/pdf');

        $this->view('pdf.tour-pack', ['tour' => $tour])
            ->assertSee('Private transfer')
            ->assertDontSee('Internal costing');
    }
}
