# Travel Health Report Examples

All traveler details, dates, and numbers are illustrative. Each date window is calculated from the dates shown. Nothing here is a current destination advisory. Risk levels are starting points until a source is consulted.

### Pre-Travel Review

Illustrative input: A traveler plans 14 days in Thailand, leaving 2027-01-23 and returning 2027-02-05. The stops are Bangkok, Chiang Mai, and 3 nights in a rural village in the north. The review is on 2026-12-26. The profile shows a severe penicillin allergy, hypertension, and amlodipine 5 mg once daily. The traveler has no vaccine record at hand. No web search tool was available, so no source was checked.

```markdown
# Pre-Travel Review

**Trip**: Thailand, 2027-01-23 to 2027-02-05 (14 days)
**Review date**: 2026-12-26 (28 days, or 4 weeks, before departure)
**Stops**: Bangkok, Chiang Mai, and 3 rural nights in the north
**Profile facts used**: severe penicillin allergy, hypertension, amlodipine 5 mg once daily
**Sources checked this turn**: none. Items marked unverified need an official lookup.

## Timeline

- 2026-12-12 to 2026-12-26 (4 to 6 weeks before departure): window for required vaccinations. Whether any is required is unverified.
- 2026-12-26 to 2027-01-09 (2 to 4 weeks before departure): window for recommended vaccinations.
- Today closes the first window and opens the second. Book a travel clinic this week. Even a late appointment can help.

## Destination risks (unverified starting points)

- Dengue: high risk, mosquito-borne. Use repellent and long sleeves.
- Hepatitis A and typhoid: ask the clinic whether they apply to these stops.
- Malaria: unverified for the rural nights. Ask the clinic.
- Food and water: medium risk. Bottled or boiled water, no ice, no raw food.

## For the traveler

1. Gather any vaccine record and the itinerary with the 3 rural nights.
2. Book a travel clinic, and bring this list.
3. Check entry and transit requirements with the destination authority.

## For the clinic and the pharmacist

- Clinic: which vaccines apply to this route and season, which are required for entry, whether malaria prevention is advised for the rural nights, and any contraindication given the penicillin allergy or hypertension.
- Pharmacist: how many extra days of amlodipine to carry, and a check of any travel medicine against it.

## Open questions

- Current outbreak notices and entry requirements: not checked.

Reference: https://wwwnc.cdc.gov/travel/destinations/list and https://www.who.int/health-topics/travel-and-health

This review is for reference only. All advice must be reviewed by a qualified clinician.
```

### Destination Assessment: Thailand

Illustrative input: The user asks, "Assess the health risks of Thailand." No dates were given and no source was checked.

```markdown
## Destination health risk assessment: Thailand (unverified starting point)

### Infectious disease risk

#### Dengue - high risk
- **Spread**: mosquito bites
- **Seasonality**: all year
- **Symptoms**: high fever, headache, muscle and joint pain, rash
- **Prevention**: use insect repellent, wear long sleeves, choose air-conditioned accommodation
- **Official lookup (not consulted this turn)**: https://www.cdc.gov/dengue/index.html and https://www.who.int/health-topics/travel-and-health

### Food and water safety

#### Medium risk
- Drink bottled or boiled water.
- Avoid ice.
- Avoid raw food.
- Peel fruit yourself.

### Current outbreak alerts

Not checked this turn. Look at the CDC travel health notices (https://wwwnc.cdc.gov/travel/notices) and the WHO disease outbreak news (https://www.who.int/emergencies/disease-outbreak-news) before departure.

### Environmental risks

Heat, altitude, and air pollution depend on the stops and the season. Ask which cities, rural areas, and heights are planned.
```

### Vaccine List

Illustrative input: The traveler reports a hepatitis A course finished on 2026-06-15, plans to ask the clinic about typhoid, and has not checked yellow fever.

| Vaccine | Status | Date | Booster required | Notes |
|---|---|---|---|---|
| Hepatitis A | Completed | 2026-06-15 | No | Traveler reports the course is complete and gives long-term protection |
| Typhoid | Planned | To be set by the clinic | Ask the clinic | Discuss at the travel clinic visit |
| Yellow fever | Not checked | Not applicable | Not applicable | Confirm entry rules with the destination authority |

Only the clinic can mark a vaccine contraindicated. The statuses above are what the traveler reports.

### Travel Kit List

Illustrative input: The same traveler, a 14-day trip with 3 rural nights, asks for a kit list.

```markdown
## Travel kit: items to ask a pharmacist or clinician about

- Prescription: amlodipine 5 mg (enough for 14 days plus extra, in the labeled container), malaria prevention medicine only if the clinic advises it, and any other travel medicine the clinic prescribes
- Over the counter: antidiarrheal medicine (loperamide), oral rehydration salts, fever and pain reliever (acetaminophen or ibuprofen), antihistamine (loratadine), motion sickness medicine, antacid
- Protective items: insect repellent (DEET 20-30%), sunscreen (SPF 50+), mask (N95)
- First aid: adhesive bandages, antiseptic, gauze and bandages, thermometer, small scissors and tweezers

### Personal notes
- Severe penicillin allergy: carry it on the emergency card.
- Rural nights: add insect protection and check access to care.
- The pharmacist confirms suitability, doses, and any interaction with amlodipine.
```

### Medication Interaction Check

Illustrative input: The traveler asks whether a malaria prevention medicine could affect their regular medicines. The clinic may prescribe doxycycline, and the traveler may also use an antacid.

```markdown
## Medication interaction questions

### Possible interactions found

**Doxycycline and antacids**
- **Effect**: antacids reduce doxycycline absorption
- **Question for the pharmacist**: should the doses be spaced apart, and by how long? A typical answer is a 2 hour gap.
- **Severity**: medium

### No known interaction raised
- Amlodipine against the travel items listed here. This is not a completed interaction check. Ask the pharmacist to confirm before relying on it.
```

### Bilingual Emergency Card

Illustrative input: A different traveler flies to Spain for 10 days and wants an English and Spanish card. Her doctor describes her hypertension as controlled. The profile shows a severe penicillin allergy with the reaction in its notes and amlodipine 5 mg once daily. She gives a documented blood type, her date of birth, and two contacts. Follow the `emergency-card` skill for the layout.

```text
EMERGENCY MEDICAL INFORMATION CARD
TARJETA DE INFORMACIÓN MÉDICA DE EMERGENCIA

Name | Nombre: Alex Rivera
Blood type | Grupo sanguíneo: A+
Date of birth | Fecha de nacimiento: 1990-01-01

SEVERE ALLERGIES | ALERGIAS GRAVES
- Penicillin (severe: rash, difficulty breathing) | Penicillin (grave: erupción cutánea, dificultad para respirar)

CURRENT MEDICATIONS | MEDICAMENTOS ACTUALES
- Amlodipine 5 mg once daily (blood pressure) | Amlodipine 5 mg una vez al día (presión arterial)

MEDICAL CONDITIONS | AFECCIONES MÉDICAS
- Hypertension (controlled) | Hipertensión (controlada)

EMERGENCY CONTACT | CONTACTO DE EMERGENCIA
- Spouse | Cónyuge: Sam Rivera +1-555-0143
- Doctor | Médico: Dr. Lee +1-555-0144

Local emergency number | Número de emergencias local: <local emergency number>
Source | Fuente: profile and traveler | perfil y viajero
Prepared | Preparada: 2026-12-26

This information card is for reference only and does not replace professional medical diagnosis.
Esta tarjeta es solo de referencia y no sustituye el diagnóstico médico profesional.
```

Generic drug names, doses, units, and telephone numbers are copied exactly in both languages. Confirm the destination's emergency number before printing. Altani cannot create a QR code. Save the text on a phone or print it to carry.

### Post-Trip Review

Illustrative input: The traveler returned on 2027-02-05 after the 14-day trip that began on 2027-01-23. A fever started on 2027-02-11.

```markdown
## Post-trip review

- Exposure window: 2027-01-23 to 2027-02-05
- Fever onset: 2027-02-11, which is 19 days after departure and 6 days after return
- Fever watch: for 2 to 4 weeks after return, so until 2027-02-19 at the earliest and 2027-03-05 at the latest

### Onset timing (not a diagnosis)

| Disease | Usual onset | Exposure dates that fit |
|---|---|---|
| Dengue | 3 to 14 days | 2027-01-28 to 2027-02-05 |
| Typhoid | 1 to 3 weeks | 2027-01-23 to 2027-02-04 |
| Hepatitis A | 2 to 6 weeks | 2027-01-23 to 2027-01-28 |
| Malaria | Can appear within months of returning | Any exposure in a risk area |

Timing cannot narrow this down. It is for the clinician.

### What to do now

- Fever after travel needs medical assessment now, because the malaria-risk status of the rural nights was never checked.
- Tell the clinician where and when you traveled, any prevention taken, and any other symptoms.
- Report digestive symptoms or skin changes too.
- If symptoms become severe, call your local emergency number.
```

### Official Lookup Without Search

Illustrative input: The user asks whether Thailand has any current outbreak and what the entry rules are. No web search tool is available.

```text
I can't check current notices from here, so this is open and unverified. Look at the CDC travel health notices (https://wwwnc.cdc.gov/travel/notices) and the WHO disease outbreak news (https://www.who.int/emergencies/disease-outbreak-news). For entry and transit rules, ask the destination authority.
```
