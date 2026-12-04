---
name: emergency-card
description: Prepare a concise wallet, travel, bilingual, or structured emergency card with severe allergies, active medicines, time-critical conditions, implanted devices, and an emergency contact.
license: MIT
metadata:
    source: https://github.com/huifer/WellAlly-health/tree/main/.claude/skills/emergency-card
allowed-tools: get_user_profile
---

# Emergency Medical Information Card

## Assemble a card a responder can scan quickly

First distinguish preparation from a current emergency. For a planned card, establish who the card is for and the desired language or format. For the account holder, read the safety section of `get_user_profile` for recorded allergies, medications and conditions. The user supplies missing details such as an implant, emergency contact or the location of rescue medication. For someone else, use information specifically supplied for that person. Never substitute the account holder's records.

Reconcile each field with the most recent information available. An old prescription or a single dose event does not establish a current regimen. If sources conflict, flag the conflict for confirmation before printing and omit the disputed dose from the card. Use “unknown” for unverified fields and “none known” only when explicitly confirmed. Use “reviewed” only for details the user has checked.

## Order the fields

| Priority | What belongs on the card |
| --- | --- |
| Identify the person | Chosen name or identifier and language, if supplied. Include age or other identifiers only when relevant and requested. |
| Immediate alerts | Life-threatening allergies and the actual reaction, time-critical conditions, and the user's documented emergency plan or rescue medication location. |
| Current medications | Confirmed names, dose, units, route and schedule as available. Preserve decimal points and units exactly. Highlight relevant anticoagulants, insulin or other time-critical treatment. |
| Conditions and devices | Brief confirmed diagnoses, implanted devices and type, and other information that would change emergency care. Do not infer device compatibility. |
| Contact and date | User-approved emergency contact, relationship and number including country code if known. Include preparation date and flag any details that need review. |

Keep the most urgent alert visible, use clear labels, and place long medication lists on a continuation section. Preserve ingredient or generic drug names and original units on bilingual cards, with translations beside the original. Never expand an uncertain abbreviation by guessing.

## Choose the output

Default to a copyable text wallet card the user can save or print offline. Use short lines for a small card and clear, larger headings for a large-print version. For JSON or printable HTML requests, load `formats.md`. For a QR request, prepare the short offline payload there. Always include a human-readable copy. The card is personal medical information, so share only fields selected for the intended recipient.

## Safety Guardrails

During an active emergency, lead with Altani's emergency response, ahead of card preparation or data collection. Leave treatment directions to the person's existing clinician-provided emergency plan. Omit unverified blood type and avoid implying that a card can replace clinical blood typing. Do not send contact or medical data to external QR services.

For a worked example, load `report-examples.md` with `LoadSkill`.
