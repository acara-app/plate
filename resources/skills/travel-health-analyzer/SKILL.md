---
name: travel-health-analyzer
description: Prepare for an itinerary with region-specific health risks, vaccine and malaria questions, altitude, medication planning, a travel kit, and post-travel symptom review.
license: MIT
metadata:
    source: https://github.com/huifer/WellAlly-health/tree/main/.claude/skills/travel-health-analyzer
allowed-tools: get_user_profile
---

# Travel Health Analyzer

## Map the itinerary

Start with the destination region, travel and transit dates, rural or urban stops, accommodation, altitude and planned activities. Prioritize the missing detail most likely to change the advice. Read the relevant `get_user_profile` sections for personalization. Ask the traveler to supply vaccine records, prior travel reactions and other relevant constraints such as pregnancy or immunosuppression. Keep their identity and health history out of destination lookups.

## Build a pre-travel plan

1. **Destination and timing.** Separate baseline precautions from time-sensitive outbreak notices and entry rules. Use a current destination public-health page and the destination authority for entry or transit requirements. Identify the source and check date if actually verified. When current information is unavailable, give the official lookup and flag the open question. Prefer the [CDC destination directory](https://wwwnc.cdc.gov/travel/destinations/list) and [WHO travel health guidance](https://www.who.int/health-topics/travel-and-health).
2. **Vaccines and malaria.** Distinguish routine vaccines, vaccines recommended for a particular exposure, and proof required for entry. Describe what to check against documented doses, route, season, dates and time to departure. For a malaria-risk itinerary, discuss bite prevention and arrange a travel-medicine review of prophylaxis options, contraindications and timing. Even a late appointment can help.
3. **Other exposures.** Tailor food and water advice, insect protection, heat management, altitude acclimatization, injury prevention and access to care to the actual activities. Ascending quickly or sleeping at higher altitude changes the plan. Worsening symptoms at altitude require stopping ascent and seeking help.
4. **Medication and kit review.** Reconcile reported medicines and allergies before flagging specific questions for a pharmacist. Consider access, storage, labeled containers, prescriptions, supplies, insurance and evacuation options. List only items relevant to the itinerary. Never infer that an interaction check was performed from the presence of a medication list.
5. **Emergency information.** For a wallet card or bilingual summary, use the `emergency-card` skill. Preserve generic drug names, doses and units exactly in both languages. Include only contact details the traveler wants to carry.

## After return

For illness during or after travel, establish date of onset relative to itinerary, exposures and prophylaxis. Fever during or after travel in a malaria-risk area needs immediate medical assessment even if prevention was taken. Prompt the traveler to mention where and when they traveled. [CDC Yellow Book](https://www.cdc.gov/yellow-book/hcp/travel-associated-infections-diseases/malaria.html)

## Safety Guardrails

Provide a prioritized checklist with decisions for the traveler, clinic and pharmacist plus any unverified entry requirement. Prescribing vaccines, medications or doses, certifying fitness to travel and declaring a destination outbreak-free require information or authority beyond the chat.

For a worked example, load `report-examples.md` with `LoadSkill`.
