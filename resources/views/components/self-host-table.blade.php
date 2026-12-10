@props(['table', 'labelledBy'])

<div class="mt-5 overflow-x-auto rounded-xl border border-slate-200">
    <table aria-labelledby="{{ $labelledBy }}" class="w-full text-left text-base leading-6 wrap-normal">
        <thead class="bg-breeze-50 text-breeze-900">
            <tr>
                @foreach ($table['headings'] as $heading)
                    <th scope="col" class="px-5 py-3 font-semibold first:w-[36%] sm:first:w-1/3">{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200 border-t border-slate-200 align-top">
            @foreach ($table['rows'] as $label => $row)
                <tr>
                    <th scope="row" class="px-5 py-3 font-semibold text-slate-900">
                        @isset($row['url'])
                            <a href="{{ $row['url'] }}" class="text-breeze-900 underline decoration-breeze-700 underline-offset-4">{{ $label }}<span aria-hidden="true">&nbsp;↗</span></a>
                        @else
                            {{ $label }}
                        @endisset
                    </th>
                    <td class="px-5 py-3">
                        {{ $row['description'] }}
                        @isset($row['links'])
                            <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1">
                                @foreach ($row['links'] as $name => $url)
                                    <a href="{{ $url }}" class="font-semibold text-breeze-900 underline decoration-breeze-700 underline-offset-4">{{ $name }} ↗</a>
                                @endforeach
                            </div>
                        @endisset
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
