@props([
    'cols' => 6,
    'rows' => 5,
])

<tbody {{ $attributes->merge(['class' => 'divide-y divide-slate-100 animate-pulse']) }}>
    @for($r = 0; $r < $rows; $r++)
        <tr>
            @for($c = 0; $c < $cols; $c++)
                <td class="py-3.5 px-3">
                    @if($c === 0)
                        <div class="h-3.5 w-36 bg-slate-200 rounded"></div>
                        <div class="h-2.5 w-20 bg-slate-100 rounded mt-1.5"></div>
                    @elseif($c === $cols - 1)
                        <div class="h-5 w-20 bg-slate-200 rounded-md mx-auto"></div>
                    @else
                        <div class="h-3.5 {{ $c % 2 === 0 ? 'w-24 ml-auto' : 'w-28' }} bg-slate-200 rounded"></div>
                    @endif
                </td>
            @endfor
        </tr>
    @endfor
</tbody>
