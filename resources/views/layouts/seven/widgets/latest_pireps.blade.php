<table class="table table-responsive">
    @foreach ($pireps as $p)
        <tr>
            <td>
                <span class="title">{{ $p->ident }}</span>
            </td>
            <td>
                <a href="{{ route('frontend.airports.show', [$p->dpt_airport_id]) }}">{{ $p->dpt_airport->icao }}</a>
                &nbsp;-&nbsp;
                <a href="{{ route('frontend.airports.show', [$p->arr_airport_id]) }}">{{ $p->arr_airport->icao }}</a>
            </td>
            <td>
                {{ optional($p->aircraft)->ident }}
            </td>
        </tr>
    @endforeach
</table>
