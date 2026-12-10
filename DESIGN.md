# Acara Plate · Mint Breeze

This guide covers public marketing pages. The green comes from the Mint Breeze reference, with **#B6F7D4** as the signature shade. Pair it with black type, white reading surfaces and a deep green action. Keep the product in view. A visitor should see what Plate does, what to do next and a real example on the first phone screen.

## Where the design applies

| Surface | Treatment |
| --- | --- |
| Home, AI Nutritionist, AI Health Coach, AI Personal Trainer, Meet Altani and For Dietitians | Full-width mint introduction, one primary action and a product preview or supporting illustration |
| Pricing, About, AI accuracy, installation, Cal AI alternatives and the Cal AI comparison | Mint fading into white behind the title, a short mint rule, readable text and clear comparison rows |
| Meal planner, ten-day plan, diabetes log book and its download guide | Keep actions near the plan or log. Preserve day tabs, table scrolling and print styles |
| Tools directory, spike, USDA and caffeine calculators, Telegram logging, Health Sync and setup | A compact introduction, clear inputs, labeled results and a visible next step |
| Food database and journal, including categories, detail views and translations | Quiet backgrounds, deliberate reading widths and restrained mint links and markers |

**Leave Snap to Track and its entire funnel, support, privacy policy and terms of service unchanged**, including localized pages. The comparison article is a separate marketing page. A marketing link to the scanner can use this design. The destination stays unchanged. Signed-in screens, account flows and transactional pages keep their existing styles.

## Palette

Use the printed hex values in this order. The 200 and 300 swatches intentionally follow the reference, even though their lightness is close.

| Tailwind color | Hex | Typical use |
| --- | --- | --- |
| breeze-50 | `#E6FFF1` | Reading wash, footer and secondary hover |
| breeze-100 | `#CFFEE0` | Grouped controls and quiet panels |
| breeze-200 | `#A7FAD2` | Text selection and the edge of a hero |
| **breeze-300** | **`#B6F7D4`** | Signature field, title rule and actions on deep green |
| breeze-400 | `#86EFAC` | Highlight on deep green, inverse hover |
| breeze-500 | `#4DE880` | Small decorative details |
| breeze-600 | `#22C55E` | Illustration strokes and activity markers |
| breeze-700 | `#16A34A` | Underlines and non-text accents |
| breeze-800 | `#15803D` | Focus, links on white and primary hover |
| breeze-900 | `#14532A` | Primary action, dark panels and links on mint |

Default text is **#000000**. Subtle text is **#666666** on white or the lightest wash. Use deep green or black over stronger mint. Use white or pale mint on deep green. Check normal text at 4.5:1 or better. Preserve the colors of photographs, product screenshots, third-party marks, warnings and meaningful risk indicators. Pair status colors with labels.

## Phone layout

Below 640px use the following three pairs. A line of type always has 4px more height than its size.

| Role | Size / line height | Weight |
| --- | --- | --- |
| Labels, captions, utility links and supporting details | 14px / 18px | 400–600 |
| Body, inputs, list titles and actions | 16px / 20px | 400–600 |
| Page title, section heading and key value | 18px / 22px | 600–700 |

Use the existing sans family. Set a title apart with weight, a short line and space around it. Keep supporting text sentence case where possible. Allow localized text to wrap. Leave browser zoom enabled.

| Measurement | Value |
| --- | --- |
| Label to its list | 12px |
| Between sections | 28px |
| List row padding | 12px vertically and 20px horizontally |
| Navigation icon | 24 × 24px |
| List icon | 28 × 28px |
| Button or CTA | 44px high, 16px horizontal padding |
| Button text wrapper | 4px horizontal padding on each side |
| Icon to text wrapper | 0px gap |

Apply row padding once. If the entire row is a link, put the padding on the link. Keep breadcrumbs and the horizontally scrolling day selector in the navigation layout. Let long FAQ questions expand as rows. Stack competing actions before shrinking a target or truncating its label.

## Components and composition

- **Hero** — Use one broad, softly curved highlight over the mint field. Keep the headline, description and primary action together. On the home page, the sample food log supplies the illustration. Keep metric labels readable and the sample caption visible.
- **Actions** — Use a deep green primary button with white text. A white secondary button has a fine green outline. Against a dark panel, use a mint button with black text. Center the contents and keep the icon outside the padded label. A text-only action has 20px total inset on each side. The 44px height is a minimum so zoomed or translated labels can grow.
- **Reading pages** — Use the title underline once. Keep the reading column centered. Break up dense information with headings, plain lists and fine dividers. Let wide tables scroll locally.
- **Forms** — Keep labels visible, use at least 16px for editable text and keep hints adjacent to their fields. A keyboard focus outline must stay visible over both white and green.
- **Motion** — Use short color and outline transitions. Respect reduced motion. Keep interactive feedback available without animation.

From 640px upward, allow columns where the content fits. Restore larger headings and editorial typography, keep body copy comfortable and cap wide layouts at 1280px. Keep the palette and action geometry consistent across widths.

## Implementation

`resources/css/marketing.css` defines the palette and the rules under `.marketing`. Use `<x-default-layout class="marketing">` on a Blade page, a body class slot on the food directory, or the outer page element in Livewire and React. Add `market-reading` with a `market-story` content wrapper for article pages. Use `market-features` for full-width sections and `market-hero` for the introduction. Keep shared layout defaults and global app colors independent of marketing.

```html
<a class="market-action" href="#plans">
    <span>View plans</span>
    <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24">
        <path d="M4 12h16m-6-6 6 6-6 6" fill="none" stroke="currentColor" />
    </svg>
</a>
```

Use `market-action-secondary` or `market-action-inverse` alongside `market-action`. Use `market-choice` for selectable controls, preserving their active and disabled states. Check 320px, a typical phone, tablet and desktop widths. Verify that the document fits horizontally, primary actions remain legible and excluded pages never receive the marketing class.
