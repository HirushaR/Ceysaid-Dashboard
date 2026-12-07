<?php

namespace App\Livewire\Admin\Tours\Concerns;

use App\Support\ItineraryDescription;
use DateTimeImmutable;
use DateTimeZone;

trait EditsItinerary
{
    public array $itineraryDays = [['title' => '', 'description' => '', 'travel_notes' => '', 'overnight' => '', 'meals' => '']];

    public function itineraryDayLimit(): int
    {
        $departure = $this->itineraryDate($this->departure_date);
        $return = $this->itineraryDate($this->return_date);

        return $departure && $return && $return >= $departure
            ? (int) $departure->diff($return)->days + 1
            : 1;
    }

    public function addItineraryDay(): void
    {
        if (count($this->itineraryDays) < $this->itineraryDayLimit()) {
            $this->itineraryDays[] = ['title' => '', 'description' => '', 'travel_notes' => '', 'overnight' => '', 'meals' => ''];
        }
    }

    public function removeLastItineraryDay(): void
    {
        if (count($this->itineraryDays) > 1) {
            array_pop($this->itineraryDays);
        }
    }

    protected function loadItinerary(): void
    {
        $savedDays = $this->planning_details['itinerary_days'] ?? null;
        $legacy = (string) ($this->planning_details['itinerary'] ?? '');
        unset($this->planning_details['itinerary_days'], $this->planning_details['itinerary']);

        if ($savedDays) {
            $this->itineraryDays = array_map(fn ($day) => is_array($day)
                ? array_replace($this->emptyDayExtras(), $this->dayExtras($day), [
                    'title' => $day['title'] ?? '',
                    'description' => ItineraryDescription::sanitize($day['description'] ?? ''),
                ])
                : $this->plainItineraryDay((string) $day), $savedDays);

            return;
        }

        $parts = preg_split('/^Day\s+(\d+)\s*:\s*/im', $legacy, -1, PREG_SPLIT_DELIM_CAPTURE);
        if (count($parts) < 3 || trim($parts[0]) !== '') {
            $this->itineraryDays = [$this->plainItineraryDay($legacy)];

            return;
        }

        $days = [];
        for ($index = 1; $index < count($parts); $index += 2) {
            if ((int) $parts[$index] !== count($days) + 1) {
                $this->itineraryDays = [$this->plainItineraryDay($legacy)];

                return;
            }
            $days[] = $this->plainItineraryDay(trim($parts[$index + 1]));
        }
        $this->itineraryDays = $days;
    }

    protected function itineraryRules(): array
    {
        return [
            'itineraryDays' => ['required', 'array', 'list', 'min:1', 'max:'.$this->itineraryDayLimit()],
            'itineraryDays.*' => ['array:title,description,travel_notes,overnight,meals'],
            'itineraryDays.*.title' => ['nullable', 'string', 'max:255'],
            'itineraryDays.*.description' => ['nullable', 'string', 'max:60000'],
            'itineraryDays.*.travel_notes' => ['nullable', 'string', 'max:4000'],
            'itineraryDays.*.overnight' => ['nullable', 'string', 'max:255'],
            'itineraryDays.*.meals' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function applyItinerary(array $data): array
    {
        $days = [];
        $lines = [];
        foreach ($data['itineraryDays'] as $index => $day) {
            $title = trim($day['title'] ?? '');
            $description = ItineraryDescription::sanitize($day['description'] ?? '');
            $text = ItineraryDescription::plainText($description);
            $extras = $this->dayExtras($day);
            $days[] = ['title' => $title, 'description' => $text === '' ? '' : $description] + $extras;
            if ($title !== '' || $text !== '' || $extras !== []) {
                $heading = 'Day '.($index + 1).($title === '' ? ':' : ': '.$title);
                $line = $heading.($text === '' ? '' : ($title === '' ? ' ' : "\n").$text);
                foreach (['travel_notes' => 'Travel notes', 'overnight' => 'Overnight', 'meals' => 'Meals included'] as $key => $label) {
                    if (isset($extras[$key])) {
                        $line .= "\n".$label.': '.$extras[$key];
                    }
                }
                $lines[] = $line;
            }
        }

        $data['planning_details']['itinerary_days'] = $days;
        $data['planning_details']['itinerary'] = implode("\n\n", $lines);
        unset($data['itineraryDays']);

        return $data;
    }

    private function emptyDayExtras(): array
    {
        return ['travel_notes' => '', 'overnight' => '', 'meals' => ''];
    }

    private function dayExtras(array $day): array
    {
        $extras = [];
        foreach (['travel_notes', 'overnight', 'meals'] as $key) {
            $value = trim($day[$key] ?? '');
            if ($value !== '') {
                $extras[$key] = $value;
            }
        }

        return $extras;
    }

    private function plainItineraryDay(string $description): array
    {
        return ['title' => '', 'description' => nl2br(e($description), false)] + $this->emptyDayExtras();
    }

    private function itineraryDate(string $value): ?DateTimeImmutable
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('UTC'));

        return $date && $date->format('Y-m-d') === $value ? $date : null;
    }
}
