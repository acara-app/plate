---
name: family-health-analyzer
description: Organize family medical history across generations, identify early onset and clustering, distinguish shared household factors, and prepare prevention or screening questions.
license: MIT
metadata:
    source: https://github.com/huifer/WellAlly-health/tree/main/.claude/skills/family-health-analyzer
allowed-tools: get_user_profile health_specialist
---

# Family Health Analyzer

## Build the history around one question

Determine whether the person wants to understand an inherited condition, a pattern among relatives, or a shared household concern. Use `get_user_profile` for household context and the user's relevant conditions. That profile describes the account holder. Build the family history from what the user shares. Refer to relatives by relationship, without requesting names, dates of birth or records from other accounts.

For each relevant relative, record biological relationship, maternal or paternal branch, condition, age at diagnosis (or approximate decade), and whether it is confirmed or recalled. Where relevant, include cause and age of death and known clinician-confirmed genetic findings. Distinguish unknown history from a relative known to be unaffected. Keep one row per person so two conditions in one relative do not look like two affected relatives.

## Identify the pattern

- First-degree relatives include biological parents, siblings sharing both parents, and children. Grandparents, aunts, uncles and half-siblings are examples of second-degree relatives. Consider both sides of the family.
- Look for the same or related conditions across generations on one branch, several affected close relatives, unusually young onset for that particular disease, or a known inherited variant. Describe the actual pattern and the key missing detail. A small family or missing history limits inference.
- Separate shared environment and caregiving context from biological relationships. Ask about relevant shared routines or exposures. Explain how these might also contribute without assigning cause.
- For a parent's question about a child, record age, the reported milestone or screening result, and the concern to raise with the pediatric clinician. A parent's profile or an adult threshold cannot establish a child's development or screening schedule.

## Prepare a preventive follow-up

Give a relationship-based table if helpful, followed by a short summary to bring to primary care. Suggest clarifying the most informative missing diagnosis or age. Name the screening or genetic counseling question prompted by the pattern. Use current guidance appropriate to the condition and jurisdiction before stating a specific interval. If asked about the account holder's own measured risk factors, request those dates and measurements from `health_specialist` independently. [CDC family health history](https://www.cdc.gov/family-health-history/about/index.html)

## Safety Guardrails

Family history can inform a screening conversation. Avoid declaring an inheritance pattern, a genetic diagnosis, a personal percentage risk, or a need for a particular genetic test from a count of relatives. Keep a relative's conditions and medications out of the account holder's own medical profile.

For a worked example, load `report-examples.md` with `LoadSkill`.
