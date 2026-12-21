@props(['suggestions'])

{{--
    One tap records the expense against today's Nepali date. Each chip is its
    own form so the whole thing works without JavaScript.
--}}
<div class="flex flex-wrap gap-2">
    @foreach ($suggestions as $suggestion)
        <form method="POST" action="{{ route('quick-add.record') }}">
            @csrf
            <input type="hidden" name="category" value="{{ $suggestion->category->value }}">
            <input type="hidden" name="amount" value="{{ $suggestion->amount }}">
            <input type="hidden" name="description" value="{{ $suggestion->description }}">

            <button
                type="submit"
                class="group flex items-center gap-2 rounded-row border border-cream-200 bg-white py-2 pl-2.5 pr-3 text-left transition-colors duration-150
                       hover:border-blush-300 hover:bg-blush-50 active:scale-[0.98]
                       focus:outline-none focus-visible:ring-4 focus-visible:ring-blush-100"
            >
                <span
                    class="flex h-7 w-7 items-center justify-center rounded-control"
                    style="background-color: {{ $suggestion->category->colour() }}59; color: {{ $suggestion->category->iconColour() }};"
                >
                    <x-icon :name="$suggestion->category->icon()" size="xs" />
                </span>

                <span class="leading-tight">
                    <span class="flex items-center gap-1 text-sm font-medium text-ink-900">
                        {{ $suggestion->label() }}

                        @if ($suggestion->isPinned())
                            <x-icon name="zap" size="xs" class="text-butter-500" />
                            <span class="sr-only">(pinned)</span>
                        @endif
                    </span>
                    <span class="tabular block text-xs text-ink-500">Rs. {{ number_format($suggestion->amount) }}</span>
                </span>
            </button>
        </form>
    @endforeach
</div>
