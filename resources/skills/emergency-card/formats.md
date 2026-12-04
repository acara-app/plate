# Emergency card formats

Use the same reviewed facts in every format. Keep the date of preparation distinct from the date someone verified the contents. The examples below are blank templates. Replace placeholders with confirmed values or an explicit unknown.

## Wallet or bilingual card

```text
EMERGENCY MEDICAL CARD
Name or identifier:
Severe allergies and reactions:
Time-critical conditions and devices:
Current medicines (name, dose, route, schedule):
Emergency contact:
Prepared:
```

For two languages, translate each label and description beside the original. Copy medicine names, quantities, units and telephone numbers without translation or conversion. Put the most serious alert on the first visible side. Check for overflow before printing, and use a second side or page for a long medicine list.

## Structured JSON

Use strings for doses and phone numbers to preserve units, leading zeros and country codes. Use `null` for unknown fields. Use an empty list only when the person explicitly confirms there are no entries in that category.

```json
{
    "displayName": null,
    "severeAllergies": null,
    "conditions": null,
    "implants": null,
    "currentMedicines": null,
    "emergencyContact": null,
    "preparedOn": null
}
```

Use objects with `allergen` and `reaction` for allergy entries. Medicine entries can contain `name`, `dose`, `route` and `schedule`. A contact can contain `relationship`, `name` and `phone`. Keep identifiers optional. Return valid JSON when requested.

## Printable HTML

When requested, return a self-contained HTML document the user can save locally and print from their browser. Use the card's language, UTF-8, a descriptive heading, a prominent text allergy alert, and a definition list for the other fields. Escape every user-supplied value as text. Use a legible black-on-white layout, adjustable text size and simple print CSS. Keep names and doses together across page breaks. Omit scripts, remote fonts, trackers and other network resources so the card works offline.

## Offline QR

Generate a compact plain-text payload from the reviewed wallet card. Keep the identifying details the user wants a stranger to see. Put the serious alerts first and preserve each medication's name and units. A QR can be read by anyone holding the card.

In a text-only reply, provide the payload in a copyable text block. For example, on iPhone the user can put it into a Text action in Shortcuts, pass it to Generate QR Code, then use Quick Look or Save to Photo Album. A local desktop encoder such as qrencode can read the same UTF-8 text from a file. Scan the resulting code with a second device and check all fields against the human-readable card before carrying it. Avoid hosted QR generators, online patient-record links and simulated block-art QR images.
