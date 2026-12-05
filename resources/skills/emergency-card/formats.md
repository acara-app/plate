# Emergency card formats

Use the same reviewed facts in every format. Keep the date of preparation distinct from the date someone verified the contents. The templates below are blank: replace each placeholder with a confirmed value or an explicit "unknown". Altani answers in chat, so it produces the text card and the structured JSON card. The section on formats Altani cannot produce covers HTML pages, PDF files, and QR code images.

## Formats at a glance

| Format | Altani in chat | Typical use |
|---|---|---|
| Text card | Yes, the default | Easy to read and print; carried in a wallet or bag |
| Structured JSON | Yes, on request | Cloud backup, data migration, system integration, programmatic processing |
| HTML page | No | Printing and carrying, phone saving, sharing with a doctor, long-term archive, quick access |
| PDF file | No | Printing for a doctor, hospital file, travel visa materials, insurance claims |
| QR code image | No | Phone album, wristband or necklace tag, back of a wallet card, medical bracelet |

## Text card

### Wallet card

The concise card for daily carry. It holds key information only and is meant to print at 74 mm by 105 mm.

```text
EMERGENCY MEDICAL CARD
Name or identifier:
Severe allergies and reactions:
Time-critical conditions and devices:
Current medicines (name, dose, route, schedule):
Emergency contact:
Source:
Prepared:
Reviewed (only details the person has checked):
```

For two languages, translate each label and description beside the original. Copy generic drug names, doses, units, and telephone numbers exactly, with no translation or conversion. Put the most serious alert on the first visible side. Check for overflow before printing, and use a second side or page for a long medicine list.

### Full text card

The fuller layout for a medical visit or an A4 print. Use plain text, with no box frame or icons, so it survives copying and printing.

```text
EMERGENCY MEDICAL INFORMATION CARD
Name: [name]                  Age: [age]
Blood type: [blood type]      Weight: [weight]

SEVERE ALLERGIES
- [allergen] - [severity] (level [level])
  Reaction: [reaction description]

CURRENT MEDICATIONS
- [medicine] [dose] - [frequency], [purpose]

MEDICAL CONDITIONS
- [condition] (diagnosed [diagnosis date]) - [status]

IMPLANTS (if any)
- [implant type] (implanted [implant date])
  Hospital: [hospital name]
  Note: [note]

EMERGENCY CONTACT
- [name] ([relationship]) - [phone number]

DISCLAIMER
This information card is for reference only and does not replace professional medical diagnosis.
Source: [source]
Prepared: [YYYY-MM-DD HH:MM:SS]
Expires: [date three months after preparation]
```

Features of the text card:

- A clear hierarchy of labeled blocks
- Suitable for printing on A4 paper

Print scaling suggestions, for the user's own printing:

- Wallet card: shrink to 50%, cut it out, and keep it in a wallet
- Refrigerator: enlarge to 120% and stick it on the refrigerator door
- Carry card: shrink to 80% and laminate it so it lasts

## Structured JSON card

Structured data for backup, transfer, or use by other software. Use strings for doses and phone numbers to preserve units, leading zeros, and country codes. Use null for unknown fields. Use an empty list only when the person explicitly confirms there are no entries in that category. Return valid JSON when requested.

The layout below shows the fields. Each [...] stands for a list of entries shaped as described after it, and a real card replaces it with those entries.

```json
{
  "emergency_card": {
    "version": "1.0",
    "generated_at": "2025-12-31T12:34:56Z",
    "expires_at": "2026-03-31T12:34:56Z",
    "basic_info": {
      "name": "Alex Example",
      "age": 35,
      "gender": "male",
      "blood_type": "A+",
      "weight": "70kg",
      "height": "175cm",
      "bmi": 22.9
    },
    "critical_allergies": [...],
    "current_medications": [...],
    "medical_conditions": [...],
    "implants": [...],
    "recent_procedures": [...],
    "recent_radiation_exposure": {...},
    "emergency_contacts": [...],
    "disclaimer": "This information card is for reference only and does not replace professional medical diagnosis.",
    "data_source": "Plate profile and details supplied by the user"
  }
}
```

Field notes:

- `"version"`: the card version number
- `"generated_at"`: the generation time, in ISO 8601 format
- `"expires_at"`: the expiry time; regenerate the card after 3 months
- `"basic_info"`: the basic information object
- `"critical_allergies"`: an array of severe allergies, levels 3 and 4 only
- `"current_medications"`: an array of current medicines, active ones only
- `"medical_conditions"`: an array of medical conditions
- `"implants"`: an array of implants
- `"recent_procedures"`: an array of recent procedures or operations
- `"recent_radiation_exposure"`: an object for recent radiation exposure
- `"emergency_contacts"`: an array of emergency contacts
- `"disclaimer"`: the disclaimer text
- `"data_source"`: where the information came from, for example the Plate profile and the details the user supplied

The card carries no QR code image field, because Altani cannot create one.

Entry shapes:

- Allergy: allergen, severity (a label with its level), reaction, diagnosed_date
- Medicine: name, dosage, frequency, instructions, purpose, with warnings and route as optional fields
- Condition: condition, diagnosis_date, status; the chronic condition lines may be repeated as a separate chronic_conditions field for quick access
- Implant: type, implant_date, hospital, notes
- Contact: name, relationship, phone
- Keep identifiers optional

Keep the emergency contacts in the top-level list shown above, not inside the basic information object.

## Card variants

| Variant | When it applies | Main differences |
|---|---|---|
| Standard | Most adults | The core fields in priority order |
| Child | Under 18 | School information, parent contacts first |
| Older adult | 65 or older | Large type, high contrast, lives-alone marker |
| Severe allergy | Any level 3 or 4 allergy | Allergy block first and emphasized, with emergency steps |

### Child card

Features:

- School and grade information
- Parent contact details first
- School nurse contact details
- Notes for teachers

```json
{
  "basic_info": {
    "name": "Sam Example",
    "age": 8,
    "school": "Example Elementary School",
    "grade": "grade 2",
    "class": "class 2"
  },
  "school_contacts": [
    {"role": "class teacher", "name": "Teacher Example", "phone": "<phone number>"},
    {"role": "school nurse", "name": "Nurse Example", "phone": "<phone number>"}
  ],
  "school_instructions": [...]
}
```

The school instructions come from the child's clinician and the family's documented plan. Altani does not write them.

### Older adult card

Features:

- Large type (18 to 20 pt)
- High-contrast colors
- A marker that the person lives alone
- Contact details for the community doctor
- Contact details for a neighbor

```text
OLDER ADULT EMERGENCY CARD (PLEASE ENLARGE)
Name: Example Person          Age: 75 (lives alone)
Blood type: B+

SEVERE ALLERGY (URGENT)
[large type] Sulfonamide drugs - severe allergy (level 3)
             Reaction: widespread rash, fever

EMERGENCY CONTACTS (CALL IMMEDIATELY)
[large type] Son: Mr. Example - <phone number>
             Community doctor: Dr. Example - <phone number>
             Neighbor: Ms. Example - <phone number>
```

### Severe allergy card

Features:

- Allergy information at the top, in bold
- A cross-allergy warning
- A detailed allergy emergency procedure
- A list of medicines to avoid

Cross-allergy warnings, lists of medicines to avoid beyond the recorded allergen, and treatment directions appear only when the person's clinician documented them. Name that source on the card.

```text
SEVERE ALLERGY ALERT
Do not give: penicillin
Allergen: Penicillin
Severity: Anaphylaxis (level 4)
Diagnosed: 2010-05-15

CROSS-ALLERGY WARNING (documented by the person's clinician)
- Cephalosporin antibiotics (use with caution)
- May cross-react with penicillin

ALLERGY EMERGENCY STEPS (the person's clinician-provided plan comes first)
1. Stop contact with the suspected allergen immediately
2. Call <local emergency number> immediately
3. If the person has a prescribed epinephrine auto-injector, use it as their emergency plan directs
4. Keep the airway open and wait for rescue
```

## Print sizes and page layout

These settings are guidance for the user's own printing of the text card. Altani does not create print-ready files.

| Size | Specification | Use |
|---|---|---|
| Wallet card | 74 mm by 105 mm, key information only | Carrying |
| A4 standard | Full information | Printing or archiving |
| Large print | A4 with larger type (16 to 18 pt) | Older adults |

Page layout for a printed A4 summary:

- A4 (210 mm by 297 mm), portrait, 20 mm margins on all sides
- A font that supports the card's language, with the title at 18 pt and body text at 12 pt
- Page 1, the emergency summary: title and preparation date, basic information, severe allergy alert, current medicine list, medical conditions, and emergency contact
- Page 2, only if needed, the details: implant details, recent procedures, recent radiation exposure, documented interaction notes, and notes for medical staff

## Formats Altani cannot produce

HTML pages, PDF files, and QR code images are normally files. Altani cannot create or send files, QR code images, PDFs, printable pages, or NFC tags in chat, and it cannot save anything to the user's device. When the user asks for one, say so plainly, give the text card or JSON, and let the user print, save, or encode it on their own device. Do not promise a file, and do not draw a QR code out of text or block characters.

### HTML page

A standalone, print-optimized page with a responsive layout, three print sizes (A4, wallet card, large print), and automatic card-type detection. It stays usable offline once loaded. Its sections, in order, are the title bar (preparation date, expiry date, card type), basic information, severe allergies (levels 3 and 4 only, shown as a red warning), current medicines, medical conditions, implants where they apply, emergency contacts, and the disclaimer. The text card keeps the same sections in the same order. The page needs no software, works on Windows, Mac, and Linux, prints or saves as PDF directly, reads well on a phone, looks professional, and hides buttons and borders when printing.

### PDF file

A PDF is for professional printing and long-term archive: printing for a doctor at a visit, a hospital file, travel visa materials, and insurance claims. Its page layout is under print sizes and page layout above.

### QR code image

A QR code image holds the card's data for phone scanning. It can be saved in a phone album, on a wristband or necklace tag, on the back of a wallet card, or on a medical bracelet. It can be scanned with the phone camera on iOS, with a scanning app on Android, or with a dedicated QR scanner.

The payload has two options:

| Payload | Advantage | Disadvantage |
|---|---|---|
| Full card data (JSON) | Works with no network and decodes directly | A dense code that can be hard to scan |
| Short link to an online record | A simple code that is easy to scan | Needs a network and depends on a server |

Prefer the full-data payload so the card works offline. Never use an online record link, and keep any payload compact, with the serious alerts first and each medicine's name and units preserved. A QR code can be read by anyone holding the card.

If the user wants a QR code, give the compact text of the reviewed wallet card. Tell them to make the code on their own device with a tool that works offline, then scan it with a second device and check every field against the text card before carrying it. Avoid hosted QR generators, online patient-record links, and simulated block-art QR images.

## Choosing a format

### By use

| Use | Use in chat |
|---|---|
| Keeping it on a phone | Text card saved on the phone, with the JSON card as a second copy |
| Carrying every day | Text card printed smaller, or the compact text for a QR code the user makes |
| Refrigerator or front door | Text card printed larger |
| Travel preparation | Text card, bilingual if needed, with the compact text for a QR code and the JSON card as a backup |
| Medical visit preparation | Text card |
| Cloud backup | JSON card, or the text card |
| Data migration | JSON card |
| Sharing with a doctor | Text card |
| Emergency | Text card, with the compact text for a QR code the user makes |

### By device

| Device | Use in chat | Reason |
|---|---|---|
| Smartphone | Text card saved on the phone, or a QR code the user makes from the compact text | Scanning is fast and the information is complete; the text needs no scan |
| Feature phone | Text card | No scan needed, read directly |
| Tablet | Text card | Good reading experience |
| Computer | JSON card or text card | Easy to process and print |
| Printed paper | Text card | Clear and easy to read |

## Suggested file names

Altani does not create files. If the user saves their own copy, these names keep copies easy to tell apart. Use the extension `.txt` for the text card or `.json` for the JSON card.

| Card | Name pattern |
|---|---|
| Standard | `emergency-card-YYYY-MM-DD.txt` |
| Child | `emergency-card-child-{name}-YYYY-MM-DD.txt` |
| Older adult | `emergency-card-elderly-{name}-YYYY-MM-DD.txt` |
| Severe allergy | `emergency-card-allergy-{name}-YYYY-MM-DD.txt` |

For example, a standard card prepared on 2025-12-31 is named `emergency-card-2025-12-31.txt`.

## Update schedule

| Group | Suggested update frequency | Trigger |
|---|---|---|
| Healthy adults | Every 6 months | Health information changes |
| People with chronic conditions | Every 3 months | A medication adjustment |
| Severe allergy | Every month | New allergy test results |
| Older adults | Every 3 months | A change in health status |
| Children | Each semester | The start of a new semester |
| Before travel | 1 week before departure | Not applicable |
| Before surgery | 1 day before surgery | Not applicable |

## Worked examples

For complete cards for travel, an older adult, a child, several severe allergies, a person with no recorded history, and daily carry, call `LoadSkill` with `name: "emergency-card"` and `path: "report-examples.md"`.
