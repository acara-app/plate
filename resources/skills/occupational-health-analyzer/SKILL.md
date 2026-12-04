---
name: occupational-health-analyzer
description: Assess sedentary work, screen use, ergonomics, shift patterns, exposure history, work-related symptoms, and questions for occupational health or return-to-work review.
license: MIT
metadata:
    source: https://github.com/huifer/WellAlly-health/tree/main/.claude/skills/occupational-health-analyzer
allowed-tools: get_user_profile health_specialist
---

# Occupational Health Analyzer

## Describe a typical shift

Ask about the task and setting, shift length, longest uninterrupted sitting or screen bout, breaks, physical demands, exposure controls and the user's main concern. Identify what changes between shifts, tasks and days off. Record the onset, duration and impact of symptoms in the person's own words. A job title alone gives little information about actual exposure.

Use `get_user_profile` for the smallest relevant health context. For dated sleep, activity or stress check-ins ask `health_specialist` for the relevant work and rest days. The user supplies work schedules, ergonomic details, occupational restrictions and exposure measurements. A low step count cannot identify seated time, chemical exposure or unsafe noise levels.

## Match the assessment to the work

- **Desk and screen work.** Ask about reaching for a mouse, keyboard height, wrist position, chair and foot support, screen distance/height, glare, task changes and opportunities to move or look away. Identify one feasible setup change and a symptom or activity to reassess.
- **Physical work.** Map lifting, vibration, force, repetition and prolonged positions to the actual task and body area affected. Compare symptom onset during work, recovery on days off and changes in duties.
- **Shift work and psychosocial load.** Compare similar shifts with days off for sleep opportunity, fatigue and self-reported stress. Include commute, recovery time and workload. Show how many shifts are represented.
- **Noise, dust, fumes, heat or other exposures.** Distinguish reported exposure from a measured level, retaining substance, units, duration and controls if known. Occupational health can assess job-specific surveillance such as hearing or respiratory evaluation and applicable local limits.

Prioritize controls at the source. Consider elimination, substitution and engineering controls before work practices or protective equipment. Link actions to who can implement them, such as an individual adjusting a screen or an employer assessing ventilation. [NIOSH hierarchy of controls](https://www.cdc.gov/niosh/hierarchy-of-controls/about/)

## Return-to-work review

Summarize current abilities, task demands, existing restrictions, possible accommodations and review date. Record which restrictions came from the treating team. Leave fitness-for-duty decisions, exposure measurements and formal occupational disease assessment to qualified professionals.

## Safety Guardrails

For an active hazardous exposure or severe acute symptoms, prioritize leaving danger when safe and obtaining urgent local help. Avoid assigning an occupational diagnosis, legal conclusion or numerical risk from a symptom checklist. Report relevant exposure details without employer or coworker identifiers.

For a worked example, load `report-examples.md` with `LoadSkill`.
