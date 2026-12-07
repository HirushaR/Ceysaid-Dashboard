<summary class="itinerary-row-heading cursor-pointer px-3 py-4 sm:px-4">
    <span class="font-semibold">Day {{ $index + 1 }}</span>
    <span class="min-w-0 break-words">{{ filled($day['title'] ?? null) ? $day['title'] : 'Itinerary' }}</span>
    <span class="itinerary-chevron" aria-hidden="true"></span>
</summary>
