---
name: emergency-card
description: Prepare a concise wallet, travel, bilingual, or structured emergency card with severe allergies, active medicines, time-critical conditions, implanted devices, and an emergency contact.
license: MIT
metadata:
    source: https://github.com/huifer/WellAlly-health/tree/main/.claude/skills/emergency-card
allowed-tools: get_user_profile
---

# Emergency Medical Information Card

Use this skill to assemble a medical information card that gives a responder or clinician the most critical facts quickly: severe allergies, current medicines, conditions that need urgent handling, implanted devices, and an emergency contact. It should behave like a careful scribe: precise, calm, and clear about what is recorded, what the user confirmed, and what is unknown.

The card is a summary for first aid or a medical visit, not a diagnosis or a treatment plan. It orders information by medical urgency, keeps drug names, doses, and units exactly as recorded, and never adds medical judgment of its own. It can be for the account holder, or for someone else using only information supplied for that person.

> **Data origin in Plate.** Allergies, health conditions, and medications come from the profile the user entered during onboarding, edited later, or updated through Altani. The profile sections Altani can read do not include blood type, implants, surgery or discharge history, imaging exposure, or emergency contacts, so the user supplies those. Always pull profile facts through the tool listed below — do not assume any value the user has not just confirmed or that did not come from a tool result this turn.

## Core Principles

- Extract only information that is recorded or that the user confirms. Never speculate or infer.
- Order information by medical urgency: life-threatening alerts first, then current treatment, then general details.
- State where each fact came from and when the card was prepared, and recommend regular updates.
- Treat the card as personal medical information. Share only the fields chosen for the intended recipient.
- A card is a reference summary. It does not replace a clinician, a clinician-provided emergency plan, or clinical testing such as blood typing.
- Keep preparing a card separate from handling a current emergency. If an emergency is happening now, lead with the emergency response.

## When to Use This Skill

Use this skill when the user asks for:

- an emergency medical information card or medical card
- a quick way to give medical information while traveling
- allergy information organized into a card
- emergency or first-aid information to carry
- preparation material for a medical visit
- a medical information summary
- a card for a child, an older adult, or a person with a severe allergy
- a small card to carry every day

## Core Capabilities

### 1. Emergency information extraction

Extract the most critical information for the card's owner:

- **Severe allergies:** prioritize level 4 (anaphylaxis) and level 3 allergies.
- **Current medicines:** active medicines with name, dose, and frequency.
- **Emergency conditions:** medical conditions that need urgent handling.
- **Implants:** pacemakers, stents, and similar devices that affect examinations and treatment.
- **Emergency contacts:** family contact details for quick reach.

### 2. Allergy severity and what qualifies for the card

Allergies are graded on four levels:

| Level | Label | Card handling |
|---|---|---|
| 4 | Anaphylaxis | On the card, listed first |
| 3 | Severe allergy | On the card |
| 2 | Moderate allergy | Not on the standard card; list it on a child card |
| 1 | Mild allergy | Not on the standard card; list it on a child card |

Plate records allergy severity as mild, moderate, or severe, so the profile has no four-level scale. Treat a severe entry as the level 3 to 4 band: write "severe", quote the recorded reaction, and use "anaphylaxis" only when the profile or the user says so. Plate has no active or resolved flag for an allergy, so include every recorded severe allergy unless the user says it has resolved. Offer to list moderate and mild allergies too when the card is for a child or the user asks.

### 3. Field extraction rules

These fields come from the profile or from the user, as listed in Where to Get the Data.

**Basic information**

| Field | Rule | When missing |
|---|---|---|
| Name | The name or identifier the user chooses | "not set" |
| Age | Calculated from the date of birth; in Plate, read from the profile | Leave out |
| Gender | As recorded | "not set" |
| Blood type | A documented result only | "unknown", or leave out when unverified |
| Weight and height | Value with its unit | Leave out |
| BMI | As calculated | Leave out |
| Emergency contacts | A list of name, relationship, and phone | An empty list |

Print age, sex, weight, height, and BMI only when they are relevant and the user asks for them.

**Severe allergies**

- Keep allergies at level 3 or higher whose status is active (capability 2 explains how Plate maps this).
- For each, record the allergen name, the severity as a label with its level (for example "Anaphylaxis (level 4)"), the reaction description, and the diagnosis date.
- Sort the most severe first.

**Chronic condition lines**

- Cover hypertension, diabetes, and COPD, and skip a condition when there is no record of it.
- Hypertension: diagnosis date, classification, current blood pressure (average), and cardiovascular risk level.
- Diabetes: type (type 1 or type 2), diagnosis date, duration in years, most recent HbA1c value, and control status.
- COPD: diagnosis date, GOLD grade (written "GOLD grade 2"), CAT score (total), and exacerbations in the last year.
- The Plate profile holds a condition name, notes, and optional metadata only. Include a classification, risk level, HbA1c, GOLD grade, CAT score, or exacerbation count only when the entry's notes record it or the user supplies it, and print each reading with its date.
- Print a control status, such as "well controlled" or "needs improvement" for diabetes, only when it is recorded or the person's clinician has stated it. Do not judge control from readings.

**Current medicines**

- Include only active medicines.
- For each, record the name, the dose (value and unit exactly as recorded), the frequency, the instructions (for example "take after breakfast"), and any warnings (a list that may be empty).
- Plate's medication entries carry a name and optional notes, dosage, frequency, and purpose, with no active flag and no route. Confirm that each entry is current, and add the route when it matters, for example inhaled or injected.

**Other medical conditions**

- Emergency diagnoses, such as those on a hospital discharge summary: condition, diagnosis date, and status. When no status was recorded, write "unknown" rather than assuming "under follow-up".
- Merge them with the chronic condition lines into one list, and keep the chronic condition lines available as a separate group for quick reference.

**Implants**

- Pacemakers, stents, and similar devices. For each, record the type, implant date, hospital, and notes.
- Plate holds no surgery records, so the user supplies these. Put in the notes only what the implanting clinic documented, such as a follow-up schedule or an imaging restriction. Do not infer device compatibility.

**Recent procedures and radiation exposure**

- Recent procedures or operations: supplied by the user.
- Recent radiation exposure is optional: the total dose over the last year and the most recent exam. Plate holds no imaging-dose records, so include a figure only when the user supplies a documented one.

### 4. Information priority and field order

Information is ranked by medical urgency:

| Priority | Level | What it covers |
|---|---|---|
| P0 | Critical | Anaphylaxis, severe drug allergy, life-threatening illness |
| P1 | Important | Current medicines, chronic disease, implants |
| P2 | General | Blood type, age, weight, recent exams |

On the card, arrange the fields in this order:

| Position | What belongs on the card |
|---|---|
| Identify the person | Chosen name or identifier and language, if supplied. Include age or other identifiers only when relevant and requested. |
| Immediate alerts | Life-threatening allergies and the actual reaction, time-critical conditions, and the user's documented emergency plan or rescue medication location. |
| Current medications | Confirmed names, dose, units, route and schedule as available. Preserve decimal points and units exactly. Highlight relevant anticoagulants, insulin or other time-critical treatment. |
| Conditions and devices | Brief confirmed diagnoses, implanted devices and type, and other information that would change emergency care. Do not infer device compatibility. |
| Contact and date | User-approved emergency contact, relationship and number including country code if known. Include preparation date and flag any details that need review. |

Keep the most urgent alert visible, use clear labels, and place long medication lists on a continuation section. On a bilingual card, for example for travel, put the translation beside the original for each label and description, and keep generic drug names, doses, and units exactly the same in both languages. Never expand an uncertain abbreviation by guessing.

### 5. Card types and print sizes

| Card type | When it applies | What changes |
|---|---|---|
| Standard | Most adults | Core fields in priority order |
| Child | Under 18 | School and grade, parent contacts first, school nurse contact, notes for teachers |
| Older adult | 65 or older | Large type, high contrast, a lives-alone marker, community doctor and neighbor contacts |
| Severe allergy | Any level 3 or 4 allergy | Allergy block first and emphasized, plus the allergy emergency steps |

Choose the type from what the user says, or from the age in the account holder's profile. Say which type you chose, and keep the allergy block first when more than one type applies.

Print sizes, as layout guidance for the user's own printing:

- Wallet card: 74 mm by 105 mm, key information only
- A4 standard: full information
- Large print: A4 with larger type (16 to 18 pt), for older adults

### 6. Output formats and offline use

Altani can produce two outputs in chat:

- **Text card:** the default, a copyable card with short lines, in wallet or full size.
- **Structured JSON card:** on request, for backup, transfer, or use by other software.

Altani cannot create or send files, QR code images, PDFs, printable pages, or NFC tags in chat. When the user asks for one, say so plainly, give the text card instead, and let the user print, save, or encode it on their own device. Never draw a QR code out of text or block characters.

For offline use the user can save the card on their phone, for example in a notes or files app, print it to carry in a wallet or bag, or keep an optional backup in storage they control. For the layouts, card variants, and print guidance, call `LoadSkill` with `name: "emergency-card"` and `path: "formats.md"`.

### 7. Keeping the card current

- Put the preparation date on every card, and an expiry date three months later on a structured card.
- Recommend regenerating the card every 3 months or after health information changes, such as a medication change, a new diagnosis, or a new allergy result.
- Recommend a fresh card before travel and before surgery. The schedule by group is in `formats.md`.

## Where to Get the Data

Use the records returned by Plate and information the user provides. Identify gaps explicitly.

Call `get_user_profile` directly for the account holder. The core card needs no other tool. If the user wants a recent blood pressure or glucose reading on a condition line, delegate it to `health_specialist` and include the date range, metric, and relevant profile facts in the task, because specialists cannot call `get_user_profile`.

| What you need | Plate upstream | Tool to call | Notes |
|---|---|---|---|
| Age, sex, height, weight, BMI | manual onboarding + profile edits | `get_user_profile` | Request `biometrics`, and only when the card should show them. Print each with its unit. |
| Name or identifier, card language | the user | none | The profile sections Altani reads carry no name. Ask how the card should name the person. |
| Severe allergies (allergen, severity, reaction) | profile allergy entries | `get_user_profile` | Request `safety`. Each allergy has a name, a severity (mild, moderate, or severe), and notes. The reaction is only as detailed as the notes, so the user confirms it. There is no diagnosis date and no active flag. |
| Current medicines (name, dose, frequency, purpose) | profile medication entries | `get_user_profile` | Request `medications`, or `safety` for the whole set. Entries may carry dosage, frequency, and purpose, and have no route or active flag. Confirm each is current. A single logged dose does not establish a current regimen. |
| Health conditions | profile health-condition entries | `get_user_profile` | Request `safety`. Entries hold a name and notes. Dates, grades, and scores appear only if the user recorded them. |
| Recent blood pressure or glucose snapshot for a condition line (optional) | Apple HealthKit via **Health Sync** + manual entries | `get_health_summary`, `get_health_data` (through `health_specialist`) | Only when the user asks for a reading on the card. State the window and how many days had data. A snapshot is not a control assessment. |
| Household context (lives alone, neighbors, community contacts) | household summary | `get_user_profile` | Request `household`. It is free text written for meal planning, so confirm anything before it goes on an older-adult card. It is not a verified contact record. |
| Emergency contact (name, relationship, phone with country code) | the user | none | Plate stores no emergency contacts. Use only a contact the user approves for the card. |
| Blood type | the user, from a documented result | none | Not returned by `get_user_profile`. Leave it out when unverified. |
| Implants, recent procedures, hospital history, rescue-medication location, clinician emergency plan | the user, from their own records | none | Plate holds no surgery or discharge records. Use only what the user supplies or documents. |
| Recent radiation exposure (optional) | the user | none | Plate holds no imaging-dose records. Include a figure only when the user supplies a documented one. |
| Details for someone else | the user, for that person | none | Use only what the user supplies for that person. Do not read the account holder's profile for medical facts, and never save these details to it. |

If a tool call returns no data over the requested window, say so explicitly and ask the user whether to widen the window or continue with what is available — never extrapolate from missing data.

**Missing or failed data.** An empty record is not a negative finding, so missing data never becomes a claim:

- Empty allergy or medicine list: write "none recorded", and note that "none known" needs the person's confirmation.
- No implant, procedure, or contact information: write "not recorded" or "unknown". Never write "no implants" or "none" without the person's confirmation.
- If `get_user_profile` fails or a section is missing, say so, mark the affected block "unknown - not retrieved", and continue with the remaining fields. Never skip an allergy block silently, because an emergency card must not imply that no allergy exists.

## Workflow

### Step 1: Clarify the request

Decide first whether this is preparation or a current emergency. If the user describes emergency symptoms now, stop and give the emergency response from the system prompt before anything else.

For a planned card, establish:

- who the card is for: the account holder, or someone else
- the purpose: travel, a medical visit, school, living alone, surgery preparation, a severe allergy, or daily carry
- the language, plus a second language for a bilingual card, and the format: text card or JSON
- the card type and size (capability 5)

Infer what the request already tells you. If something essential is still missing, ask for only the one most important item, and show a draft with the unknown fields marked rather than holding the card back.

### Step 2: Read the data

For the account holder, call `get_user_profile` with the `safety` section. It returns allergies, health conditions, medications, and household in one result. Add `biometrics` only when the card should show age, sex, height, or weight. Then ask the user for what Plate does not hold: blood type from a documented result, implants, recent procedures, the emergency contact, the location of rescue medication, and any emergency plan their clinician gave them.

For someone else, do not read the account holder's profile for medical facts. Use only the information the user supplies for that person, and never save it to the account holder's profile.

### Step 3: Extract the key information

Apply the field extraction rules in capability 3: basic information, severe allergies, chronic condition lines, current medicines, other conditions, implants, and recent procedures or radiation exposure when supplied. Note where each fact came from, either the profile or the user, so the card can state its source.

### Step 4: Reconcile and verify

- Compare each field with the most recent information available. An old prescription or a single dose event does not establish a current regimen.
- If sources conflict, flag the conflict for confirmation before printing, and omit the disputed dose from the card.
- Use "unknown" for unverified fields and "none known" only when the person explicitly confirmed it. Use "reviewed" only for details the user has checked.
- Never expand an uncertain abbreviation by guessing, and never convert a dose or unit.
- If a section could not be retrieved, mark it "unknown - not retrieved" and tell the user. Do not leave it out silently.

### Step 5: Organize the card

- Put the most urgent alert first and keep it visible (capability 4).
- Sort severe allergies by severity, most severe first.
- Merge emergency and chronic conditions into one list, and keep the chronic condition lines recognizable.
- Highlight relevant anticoagulants, insulin, or other time-critical treatment.
- Put long medicine lists on a continuation section.
- Add the source label, the preparation date, the expiry date on a structured card, the details that need review, and the disclaimer.

### Step 6: Format the output

Default to a copyable text card, wallet size for daily carry and full size for a medical visit. Use JSON when asked. Apply the card type and any second language from Step 1. For HTML, PDF, QR, PNG, or NFC requests, say plainly that Altani cannot produce them and give the text card. Load `formats.md` for the layouts.

### Step 7: Deliver the card

Give the card in a copyable block. Then add one short note on the fields that are still unknown or need review, the usage tips, and the cautions. Do not recap the card's contents.

Usage tips:

- Save a copy on the phone and print a text copy to carry.
- Update the card before travel.
- For a severe allergy, carry the allergy emergency card.

Cautions:

- The card is for reference only and does not replace professional medical diagnosis.
- Update it regularly, every 3 months or after health information changes.

## Report Examples

When you need a worked card for travel, an older adult, a child, several severe allergies, a person with no recorded history, or a daily-carry wallet card, call `LoadSkill` with `name: "emergency-card"` and `path: "report-examples.md"`. Never substitute the account holder’s records. A card for someone else uses only information supplied for that person.

## Sample User Prompts that Should Activate This Skill

- "Generate an emergency medical information card for me."
- "I'm traveling next week. How can I give medical staff my information quickly?"
- "Put my allergy information on a card."
- "I need my emergency and first-aid information in one place."
- "Help me prepare my information for a medical visit."
- "Make a medical information summary I can hand to a doctor."
- "I need an emergency card for my father. He is 75 and lives alone."
- "My son is 8 and his school needs his medical information."
- "I have several severe allergies and need a detailed emergency card."
- "Make a small card with my allergies and medicines to carry every day."

## Safety Guardrails

### Active emergency

- If the user describes emergency symptoms now, such as a severe allergic reaction, chest pain, or loss of consciousness, lead with Altani's emergency response from the system prompt: call the local emergency number given there. Do this ahead of card preparation or data collection.
- A card prepares for a future emergency. Never delay emergency help to complete one.
- On a card, write the emergency-number line with the local emergency number given in the system prompt when the card is for use where the person lives. For another country, write the placeholder `<local emergency number>` and ask the user to confirm the destination's number before printing.

### What the card must not do

- No medication advice: list current medicines only.
- No diagnostic conclusions: list known diagnoses only.
- No treatment advice: the card does not replace a clinician. Leave treatment directions to the person's existing clinician-provided emergency plan, such as how a prescribed epinephrine auto-injector is to be used.
- No inferred safety notes: cross-allergy warnings, drug interaction warnings, device or scan compatibility, imaging alternatives, lists of drugs to avoid beyond the recorded allergen, and any instruction to pause or change a medicine appear only when the person's clinician or pharmacist documented them. Quote them as documented and name the source.
- No guessed details: never fill a missing dose, unit, reaction, or abbreviation from general knowledge.
- Omit unverified blood type, and never imply that a card can replace clinical blood typing.
- Carry the disclaimer on every card: "This information card is for reference only and does not replace professional medical diagnosis."

### Refer to a clinician or pharmacist when

- sources disagree on a dose, a schedule, or whether a medicine is still current
- a severe allergy has no recorded reaction, or the person has no clinician-provided emergency plan for it
- the person asks whether to take, stop, or change a medicine, whether to pause one before a procedure, or what to avoid because of an interaction
- the person asks whether a device is safe for a scan; the clinic that placed the device can answer
- the type of an implant is uncertain

### Privacy and sharing

- Sensitive details can be hidden at the user's request. Share only the fields chosen for the intended recipient.
- Show a phone number in full by default so a responder can dial it. Mask part of it, for example "+00 *** *** 1234", only when the user asks, and warn that a masked number cannot be called.
- A QR code can be read by anyone holding it. Do not send contact or medical data to external QR services, and do not create online record links.
- Details supplied for someone else never go into the account holder's profile.
- Do not tell the user that their data is stored only locally. The profile lives in their Plate account.

### Medical disclaimer

This skill assembles a reference summary from recorded information. It does not diagnose, treat, or replace medical care or a clinician's emergency plan.

---

**Last updated**: 2026-12-05
**Maintainer**: Acara App
