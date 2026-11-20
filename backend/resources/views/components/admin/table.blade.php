@props(['headers' => [], 'striped' => false])

<div class="admin-table-wrap">
    <table class="table table-hover align-middle admin-table {{ $striped ? 'table-striped' : '' }} {{ $attributes->get('class') }}" {{ $attributes->except('class') }}>
        @if ($headers !== [])
            <thead>
                <tr>
                    @foreach ($headers as $header)
                        <th scope="col">{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
        @endif
        <tbody>
            {{ $slot }}
        </tbody>
    </table>
</div>
