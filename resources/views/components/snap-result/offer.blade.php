@props(['allowance', 'resultKey'])

<section
    aria-labelledby="result-offer-heading"
    x-data
    x-intersect.once="window.acaraTrackOnce?.('snap_to_track_offer_viewed', @js($allowance->publicOfferProperties('result')), @js('result:'.$resultKey)); $wire.offerViewed('result')"
    x-intersect:enter="actionsOnScreen.offer = true"
    x-intersect:leave="actionsOnScreen.offer = false"
    class="border-t pt-5 wrap-anywhere"
>
    <x-snap-scan-pack :allowance="$allowance" placement="result" />
</section>
