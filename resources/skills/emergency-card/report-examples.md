# Emergency Card Report Examples

Every name, medicine, dose, date, and contact below is fictional and shows layout only. Never copy them into a real card. Angle brackets mark a value to fill in: `<local emergency number>` comes from the system prompt for a card used where the person lives, and `<phone number>` comes from the user.

## Example 1: Preparing an emergency card for travel

### User request

```text
I'm traveling next week and need an emergency medical information card.
```

### Data used

- The profile `safety` section: a severe penicillin allergy
- The profile medications: aspirin and amlodipine, confirmed as current by the user
- Supplied by the user: a cardiac pacemaker implanted on 2022-06-10, and a spouse as the emergency contact
- Output: a JSON card and a text card with the same facts. Altani cannot create a QR code image, so it says so and offers the compact text instead.

### Output

```json
{
  "emergency_card": {
    "version": "1.0",
    "generated_at": "2025-12-31T12:34:56Z",
    "basic_info": {
      "name": "Alex Example",
      "age": 35,
      "gender": "male",
      "blood_type": "A+",
      "weight": "70kg"
    },
    "emergency_contacts": [
      {
        "name": "Jordan Example",
        "relationship": "spouse",
        "phone": "<phone number>"
      }
    ],
    "critical_allergies": [
      {
        "allergen": "Penicillin",
        "severity": "Anaphylaxis (level 4)",
        "reaction": "Difficulty breathing, laryngeal edema, loss of consciousness",
        "diagnosed_date": "2010-05-15"
      }
    ],
    "current_medications": [
      {
        "name": "Aspirin",
        "dosage": "100mg",
        "frequency": "once daily",
        "instructions": "Take after breakfast",
        "purpose": "Cardiovascular prevention"
      },
      {
        "name": "Amlodipine",
        "dosage": "5mg",
        "frequency": "twice daily",
        "instructions": "Take morning and evening",
        "purpose": "Blood pressure treatment"
      }
    ],
    "medical_conditions": [
      {
        "condition": "Hypertension",
        "diagnosis_date": "2023-01-15",
        "status": "under control"
      },
      {
        "condition": "Type 2 diabetes",
        "diagnosis_date": "2022-08-20",
        "status": "under monitoring"
      }
    ],
    "implants": [
      {
        "type": "Cardiac pacemaker",
        "implant_date": "2022-06-10",
        "hospital": "Example Hospital",
        "notes": "Regular follow-up; avoid MRI (as documented by the device clinic)"
      }
    ],
    "disclaimer": "This information card is for reference only and does not replace professional medical diagnosis.",
    "data_source": "Plate profile and details supplied by the user"
  }
}
```

### Travel suggestions

```text
Travel suggestions
1. Keep the card on your phone where you can open it offline
2. Print the text version and keep it in your wallet
3. Keep a copy of the JSON card in storage you control
4. Carry your allergy emergency card
5. Tell your travel companions about your allergy

Special attention
- Cardiac pacemaker: tell airport security staff yourself
- Penicillin allergy: you must tell the doctor whenever you seek care
- Chronic condition medicines: carry enough for the trip and pack them in separate places
```

If the destination uses another language, offer a bilingual card. Each label and description gets a translation beside the original, and the generic drug names, doses, and units stay exactly the same in both languages.

## Example 2: Preparing an emergency card for an older adult

### User request

```text
I need an emergency card for my father. He is 75 and lives alone.
```

### Data used

- The card is for someone else, so every fact comes from what the user supplied about the father: age 75, blood type B+ from a documented result, a level 3 sulfonamide allergy, five regular medicines, three conditions, and two contacts.
- Altani does not read the account holder's profile for this card and does not save these details to it.
- Output: a large-print text card

### Output (text card)

```text
OLDER ADULT EMERGENCY INFORMATION CARD
Name: Example Person          Age: 75
Sex: male                     Blood type: B+

SEVERE ALLERGY (URGENT)
- Sulfonamide drugs - severe allergy (level 3)
  Reaction: widespread rash, fever

CURRENT MEDICATIONS (5)
1. Aspirin 100mg - once daily
2. Amlodipine 5mg - twice daily
3. Metformin 500mg - three times daily
4. Metoprolol 25mg - twice daily
5. Simvastatin 20mg - once nightly

MEDICAL CONDITIONS
- Hypertension (diagnosed 2018-03-10)
- Type 2 diabetes (diagnosed 2019-07-22)
- Coronary heart disease (diagnosed 2020-11-05)

EMERGENCY CONTACTS (2)
1. Example Son (son) - <phone number>
2. Example Daughter-in-law (daughter-in-law) - <phone number>

SPECIAL NOTES
- Lives alone: contact family first
- Severe sulfonamide allergy: do not give sulfonamide drugs
- Cardiovascular history: monitor blood pressure and heart rate (as documented by his clinician)

In an emergency, call <local emergency number> immediately.
Prepared: 2025-12-31 12:34:56
```

### Suggestions for older adults

```text
Suggestions for older adults
1. Print the card enlarged and stick it on the refrigerator
2. Carry a small-size copy
3. Tell neighbors and the community doctor
4. Set up speed dial for the emergency contact on the phone
5. Update the information once each quarter
```

## Example 3: Preparing a medical information card for a child

### User request

```text
My son is 8 and his school needs his medical information.
```

### Data used

- The card is for someone else, so every fact comes from what the parent supplied: age 8, blood type O+ from a documented result, an egg allergy (level 2) and a milk allergy (level 1), one asthma preventer medicine, and the asthma diagnosis.
- Altani does not save these details to the account holder's profile.
- Output: a child card with the parents' contact details first

### Output

The school instructions in this card come from the child's clinician and the family's documented plan. Altani does not write them.

```json
{
  "emergency_card": {
    "version": "1.0",
    "type": "pediatric",
    "generated_at": "2025-12-31T12:34:56Z",
    "basic_info": {
      "name": "Sam Example",
      "age": 8,
      "gender": "male",
      "blood_type": "O+",
      "weight": "25kg",
      "school": "Example Elementary School",
      "grade": "grade 2"
    },
    "allergies": [
      {
        "allergen": "Egg",
        "severity": "Moderate allergy (level 2)",
        "reaction": "Itchy skin, hives",
        "diagnosed_date": "2021-03-15"
      },
      {
        "allergen": "Milk",
        "severity": "Mild allergy (level 1)",
        "reaction": "Mild abdominal pain",
        "diagnosed_date": "2021-06-20"
      }
    ],
    "current_medications": [
      {
        "name": "Montelukast sodium",
        "dosage": "5mg",
        "frequency": "once nightly",
        "purpose": "Asthma prevention"
      }
    ],
    "medical_conditions": [
      {
        "condition": "Bronchial asthma",
        "diagnosis_date": "2022-09-10",
        "status": "under control",
        "triggers": ["pollen", "dust mites", "cold air"]
      }
    ],
    "emergency_contacts": [
      {
        "name": "Mr. Example (father)",
        "phone": "<phone number>"
      },
      {
        "name": "Ms. Example (mother)",
        "phone": "<phone number>"
      },
      {
        "name": "Example Elementary School nurse's office",
        "phone": "<phone number>"
      }
    ],
    "school_instructions": [
      "Avoid foods that contain egg or milk",
      "Stop PE class at once if breathing becomes difficult",
      "Reduce outdoor activity in spring and autumn",
      "Carry the asthma rescue medicine at all times"
    ],
    "disclaimer": "This information card is for reference only and does not replace professional medical diagnosis."
  }
}
```

### Suggestions for the school

```text
Suggestions for the school
1. Give a photocopy to the class teacher
2. Give a photocopy to the school nurse
3. Tell the PE teacher about the allergies
4. Update the emergency contacts regularly
5. Update the health information every semester
```

## Example 4: A healthy person with no recorded allergies or medicines

### User request

```text
Generate an emergency medical information card.
```

### Data used

- The profile `biometrics` section: age 28
- The profile `safety` section: no allergies, no medications, and no conditions recorded
- Nothing was supplied about implants
- Output: a basic card whose empty blocks say "none recorded", followed by a short note

### Output (text card)

```text
EMERGENCY MEDICAL INFORMATION CARD
Name or identifier: Example Person
Age: 28

SEVERE ALLERGIES
None recorded

CURRENT MEDICATIONS
None recorded

MEDICAL CONDITIONS
None recorded

IMPLANTS
None recorded

EMERGENCY CONTACT
Not provided

DISCLAIMER
This information card is for reference only and does not replace professional medical diagnosis.
Source: Plate profile
Prepared: 2025-12-31 12:34:56
```

### Note after the card

```text
You currently have no severe allergies, medicines, or conditions on record. "None recorded" is not the same as "none known", so tell me if you want the card to say you have confirmed there are none.

Suggestions
- Update your health information regularly
- Record any new diagnosis promptly
- Generate a fresh card again before you travel
```

## Example 5: Several severe allergies and many medicines

### User request

```text
I have several severe allergies and need a detailed emergency card.
```

### Data used

- The profile `safety` section: three severe allergies (penicillin at level 4, sulfonamide drugs at level 3, iodinated contrast agent at level 3), seven medicines, and three conditions
- The reactions, dates, and clinician notes below were confirmed by the user or supplied from the person's own documents.
- The interaction notes, notes for medical staff, and imaging alternative are quoted as documented by the person's clinicians. Altani does not generate them.
- Output: a detailed text card

### Output (text card)

```text
EMERGENCY MEDICAL INFORMATION CARD - MULTIPLE SEVERE ALLERGIES
Name: Sam Example             Age: 45
Blood type: AB+               Weight: 65kg

LIFE-THREATENING ALLERGIES
1. Penicillin - anaphylaxis (level 4)
   Reaction: difficulty breathing, laryngeal edema, drop in blood pressure, loss of consciousness
   Diagnosed: 2010-05-15
2. Sulfonamide drugs - severe allergy (level 3)
   Reaction: widespread rash, fever, joint pain
   Diagnosed: 2012-08-20
3. Iodinated contrast agent - severe allergy (level 3)
   Reaction: facial swelling, difficulty breathing, low blood pressure
   Diagnosed: 2018-03-10

AVOID (documented by the person's clinicians)
- All penicillin-class medicines
- Cross-allergy: cephalosporins need caution
- Sulfonamide antibacterial medicines
- Iodine-containing contrast agents (contrast-enhanced CT, angiography)
- Imaging alternative: MRI or ultrasound

CURRENT MEDICATIONS (7)
Interaction notes (documented by the prescriber or pharmacist)
- Aspirin + clopidogrel: increased bleeding risk
- ACE inhibitor + diuretic: effect on kidney function

Medication list
1. Aspirin 100mg - once daily
2. Clopidogrel 75mg - once daily
3. Amlodipine 5mg - twice daily
4. Benazepril 10mg - once daily
5. Hydrochlorothiazide 12.5mg - once daily
6. Montelukast sodium 10mg - once nightly
7. Budesonide inhaler - as needed

MEDICAL CONDITIONS
- Allergic asthma (diagnosed 2015-04-12)
- Hypertension (diagnosed 2018-06-20)
- Renal insufficiency (CKD stage 3, diagnosed 2020-11-05)

EMERGENCY CONTACT
- Spouse: Ms. Example - <phone number>

NOTES FOR MEDICAL STAFF (documented by the person's clinicians)
1. Tell the doctor about all three severe allergies
2. Avoid iodinated contrast agents; use MRI or ultrasound instead
3. Renal insufficiency: medicine doses may need adjusting
4. Antiplatelet medicines: the surgical team and prescriber decide whether any medicine is paused before surgery
5. Asthma: avoid beta-blockers

ALLERGY EMERGENCY STEPS
If there is difficulty breathing, laryngeal edema, or a drop in blood pressure:
1. Stop contact with the suspected allergen immediately
2. Call <local emergency number> immediately
3. Keep the airway open
4. If the person has a prescribed epinephrine auto-injector, use it as their clinician's emergency plan directs
5. Wait for professional emergency rescue

This person has multiple severe allergies. Take special care with any medicine.
Prepared: 2025-12-31 12:34:56
```

### Suggestions for people with severe allergies

```text
Suggestions for people with severe allergies
1. Carry an allergy emergency kit
2. Wear a medical alert bracelet
3. Set an allergy alert as the phone wallpaper
4. Tell the doctor about your allergy history at every visit
5. Update your allergy information regularly
6. Teach your family what to do in an allergy emergency
```

## Example 6: A daily-carry wallet card

### User request

```text
Make a small card with my allergies and medicines to carry every day.
```

### Data used

- The profile `safety` section: a severe peanut allergy and one medicine
- Confirmed by the user: the reaction was anaphylaxis, the prescribed epinephrine auto-injector is kept in the front pocket of the backpack, and the medicine is taken each morning
- The user chose to leave identifying details and the emergency contact blank
- Output: a wallet card with key information only

### Output

```markdown
# Emergency Wallet Card

EMERGENCY MEDICAL CARD
Severe allergy: Peanuts. Previous anaphylaxis.
Rescue medication: Prescribed epinephrine auto-injector in front pocket of backpack.
Current medicine: Levothyroxine 50 micrograms by mouth each morning.
Other conditions and implanted devices: Unknown.
Emergency contact: Not provided.
Source: Plate profile and details confirmed by the person.
Prepared: May 14, 2026.
Reviewed: Not yet.
```

Before carrying the card, check the medicine list against the current labels and add a contact the person wants a responder to call.

## Example 7: A full text card with chronic condition lines

### User request

```text
Prepare my emergency card with my conditions on it.
```

### Data used

- The profile `safety` section: a severe penicillin allergy, two medicines, and three conditions
- Condition details such as classification, average blood pressure, HbA1c, GOLD grade, and CAT score were recorded in the profile notes or supplied by the user, each with its date.
- The control statuses are quoted as stated by the person's clinician. Altani does not judge control from readings.
- Supplied by the user: a cardiac pacemaker implanted on 2022-06-10, and a spouse as the emergency contact
- Output: a full text card

### Output (text card)

```text
EMERGENCY MEDICAL INFORMATION CARD
Name: Alex Example            Age: 35
Blood type: A+                Weight: 70kg

SEVERE ALLERGY
- Penicillin - anaphylaxis (level 4)
  Reaction: difficulty breathing, laryngeal edema, loss of consciousness

CURRENT MEDICATIONS
- Amlodipine 5mg - once daily (hypertension)
- Metformin 1000mg - twice daily (diabetes)

CHRONIC CONDITIONS
- Hypertension (diagnosed 2023-01-01, grade 1, under control)
  Average blood pressure: 132/82 mmHg
- Type 2 diabetes (diagnosed 2022-05-10, HbA1c 6.8%)
  Control status: good (as stated by the clinician)
- COPD (diagnosed 2020-03-15, GOLD grade 2)
  CAT score: 18

OTHER CONDITIONS
(other emergency or surgical diagnoses, if any)

IMPLANTS
- Cardiac pacemaker (implanted 2022-06-10)
  Hospital: Example Hospital
  Note: regular follow-up; avoid MRI (as documented by the device clinic)

EMERGENCY CONTACT
- Jordan Example (spouse) - <phone number>

DISCLAIMER
This information card is for reference only and does not replace professional medical diagnosis.
Source: Plate profile and details supplied by the user
Prepared: 2025-12-31 12:34:56
```

## Common scenarios

| Scenario | Key information | Suggested format |
|---|---|---|
| Travel | Allergy history, medicines, implants | Text card, bilingual if needed, plus JSON |
| Older adult living alone | Several medicines, emergency contacts | Large-print text card |
| Child at school | Allergies, parents' contact details | Child card |
| Severe allergy | Allergens, cross-allergies, emergency steps | Detailed card with allergy emergency steps |
| Surgery preparation | Medicines, implants, allergies | Text summary for the clinician |
| Daily carry | Concise key information | Wallet card |
