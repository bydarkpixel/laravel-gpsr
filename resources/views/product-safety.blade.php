<section {{ $attributes->class('gpsr')->merge(['aria-labelledby' => $headingId]) }}>
    <h{{ $level }} id="{{ $headingId }}">{{ __('gpsr::product-safety.title') }}</h{{ $level }}>

    @php
        $identification = array_filter([
            'type' => $safety->type,
            'batch_number' => $safety->batch_number,
            'serial_number' => $safety->serial_number,
            'identifier' => $safety->identifier,
        ], filled(...));
    @endphp
    @if($identification || filled($pictureUrl))
        <div class="gpsr-product">
            <h{{ $level + 1 }}>{{ __('gpsr::product-safety.product') }}</h{{ $level + 1 }}>
            @if(filled($pictureUrl))
                <img class="gpsr-picture" src="{{ $pictureUrl }}" alt="{{ trim(__('gpsr::product-safety.picture').' '.$safety->type) }}">
            @endif
            @if($identification)
                <dl>
                    @foreach($identification as $label => $value)
                        <dt>{{ __("gpsr::product-safety.{$label}") }}</dt>
                        <dd>{{ $value }}</dd>
                    @endforeach
                </dl>
            @endif
        </div>
    @endif

    @foreach(['manufacturer' => $safety->manufacturer, 'responsible_person' => $safety->responsiblePerson] as $role => $operator)
        @continue(! $operator)
        <div class="gpsr-{{ str_replace('_', '-', $role) }}">
            <h{{ $level + 1 }}>{{ __("gpsr::product-safety.{$role}") }}</h{{ $level + 1 }}>
            @foreach(array_unique(array_filter([$operator->name, $operator->trade_name], filled(...))) as $name)
                <p>{{ $name }}</p>
            @endforeach
            <dl>
                @if(filled($operator->postal_address))
                    <dt>{{ __('gpsr::product-safety.postal_address') }}</dt>
                    <dd>{!! nl2br(e($operator->postal_address)) !!}@if($operator->country)<br>{{ $operator->countryName() }}@endif</dd>
                @endif
                @if(filled($operator->electronic_address))
                    <dt>{{ __('gpsr::product-safety.electronic_address') }}</dt>
                    <dd>
                        @if($link = $operator->electronicAddressLink())
                            <a href="{{ $link }}">{{ $operator->electronic_address }}</a>
                        @else
                            {{ $operator->electronic_address }}
                        @endif
                    </dd>
                @endif
            </dl>
        </div>
    @endforeach

    @if($warning)
        <div class="gpsr-warnings">
            <h{{ $level + 1 }}>{{ __('gpsr::product-safety.warnings') }}</h{{ $level + 1 }}>
            <p lang="{{ $warning['language'] }}">{!! nl2br(e($warning['text'])) !!}</p>
        </div>
    @endif
</section>
