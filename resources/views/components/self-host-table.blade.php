@props(['table', 'labelledBy'])

<div class="mt-5 overflow-hidden rounded-xl border border-slate-200 dark:border-slate-700">
    <table aria-labelledby="{{ $labelledBy }}" class="w-full table-fixed text-left text-sm leading-6 sm:text-base">
        <thead class="bg-slate-50 text-slate-900 dark:bg-slate-900 dark:text-white">
            <tr>
                @foreach ($table['headings'] as $heading)
                    <th scope="col" class="px-3 py-3 font-semibold first:w-[36%] sm:px-5 sm:first:w-1/3">{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200 border-t border-slate-200 align-top dark:divide-slate-700 dark:border-slate-700">
            @foreach ($table['rows'] as $label => $row)
                <tr>
                    <th scope="row" class="px-3 py-3 font-semibold text-slate-900 sm:px-5 dark:text-white">
                        @isset($row['url'])
                            <a href="{{ $row['url'] }}" class="underline decoration-orange-400 underline-offset-4">{{ $label }}<span aria-hidden="true">&nbsp;↗</span></a>
                        @else
                            {{ $label }}
                        @endisset
                    </th>
                    <td class="px-3 py-3 sm:px-5">
                        {{ $row['description'] }}
                        @isset($row['links'])
                            <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1">
                                @foreach ($row['links'] as $name => $url)
                                    <a href="{{ $url }}" class="font-semibold underline decoration-orange-400 underline-offset-4">{{ $name }} ↗</a>
                                @endforeach
                            </div>
                        @endisset
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
