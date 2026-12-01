@if($currentSection && $currentGroup)
    @php
        $groups = $navigation[$currentSection]['grupos'];
        $pages = $groups[$currentGroup];
    @endphp
    @if(count($groups) > 1 || count($pages) > 1)
        <div class="section-navigation">
            @if(count($groups) > 1)
                <nav class="section-links" aria-label="{{ $currentSection }}">
                    @foreach($groups as $label => $destinations)
                        @php
                            $destination = head($destinations);
                            $active = $currentGroup === $label;
                        @endphp
                        <x-navigation-link :label="$label" :destination="$destination" :active="$active"
                            :current="$active ? (count($destinations) === 1 && $matchesPage($destination) ? 'page' : 'location') : null" />
                    @endforeach
                </nav>
            @endif
            @if(count($pages) > 1)
                <nav class="section-links section-pages" aria-label="{{ $currentGroup }}">
                    @foreach($pages as $label => $destination)
                        <x-navigation-link :label="$label" :destination="$destination"
                            :current="$matchesPage($destination) ? 'page' : null" />
                    @endforeach
                </nav>
            @endif
        </div>
    @endif
@endif
