@props(['name', 'description', 'dateModified', 'faqs' => [], 'offers' => []])

@php
$webPage = [
    '@context' => 'https://schema.org',
    '@type' => 'WebPage',
    'name' => $name,
    'description' => $description,
    'url' => url()->current(),
    'dateModified' => $dateModified,
    'inLanguage' => 'en',
    'isPartOf' => [
        '@type' => 'WebSite',
        'name' => 'Acara Plate',
        'url' => url('/'),
    ],
];

$breadcrumbs = [
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => $name, 'item' => url()->current()],
    ],
];

$faqPage = $faqs === [] ? null : [
    '@context' => 'https://schema.org',
    '@type' => 'FAQPage',
    'mainEntity' => array_map(fn (array $faq): array => [
        '@type' => 'Question',
        'name' => $faq['question'],
        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['answer']],
    ], $faqs),
];

$application = $offers === [] ? null : [
    '@context' => 'https://schema.org',
    '@type' => 'SoftwareApplication',
    'name' => 'Acara Plate',
    'url' => url('/'),
    'applicationCategory' => 'HealthApplication',
    'operatingSystem' => 'Web, iOS',
    'offers' => array_map(fn (array $offer): array => [
        '@type' => 'Offer',
        'name' => $offer['name'],
        'price' => $offer['price'],
        'priceCurrency' => 'USD',
        'url' => $offer['url'],
    ], $offers),
];
@endphp
<script type="application/ld+json">{!! json_encode($webPage, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
<script type="application/ld+json">{!! json_encode($breadcrumbs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@if ($faqPage !== null)
<script type="application/ld+json">{!! json_encode($faqPage, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endif
@if ($application !== null)
<script type="application/ld+json">{!! json_encode($application, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endif
