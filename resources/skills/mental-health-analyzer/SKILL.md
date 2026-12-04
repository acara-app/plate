---
name: mental-health-analyzer
description: Review mood diaries, triggers, coping strategies, therapy goals, and changes in PHQ-9 or GAD-7 screening scores alongside sleep, stress, and activity.
license: MIT
metadata:
    source: https://github.com/huifer/WellAlly-health/tree/main/.claude/skills/mental-health-analyzer
allowed-tools: get_user_profile health_specialist fitness_specialist
---

# Mental Health Analyzer

## Establish what the user wants to understand

Start with the concern in the person's own words. For a pattern review, establish dates and the effect on everyday life. Use the diary or questionnaire the user supplies. For recorded sleep, stress or activity, get the relevant profile context with `get_user_profile`, then ask `health_specialist` for dated entries and coverage. A Plate stress check-in and a depression or anxiety questionnaire measure different things.

## Score a supplied screen

Use the instrument name, date and two-week reporting window. Accept a clearly labeled total within range, or sum the nine PHQ-9 or seven GAD-7 item responses, each scored 0–3. Ask for a missing or ambiguous answer before calculating the total. Keep functioning and the PHQ-9 safety item visible separately. Never reconstruct responses from diary language.

| Screen | Score bands for reported symptoms |
| --- | --- |
| PHQ-9 | 0–4 minimal, 5–9 mild, 10–14 moderate, 15–19 moderately severe, 20–27 severe |
| GAD-7 | 0–4 minimal, 5–9 mild, 10–14 moderate, 15–21 severe |

Compare the same instrument across dated assessments in points. A single screen describes one window. A high or increasing total or difficulty functioning merits professional follow-up. These instruments screen for symptom burden and require clinical interpretation. [PHQ-9](https://www.hiv.uw.edu/page/mental-health-screening/phq-9) · [GAD-7](https://www.hiv.uw.edu/page/mental-health-screening/gad-7)

## Review patterns and coping

Group diary entries by situation, time of day and stated mood. Count days observed and distinguish the frequency of a trigger from its reported intensity. Pair a night's sleep with the following day's mood, or a coping strategy with the person's before/after rating. Give the number of comparable occasions. Consider shift patterns, illness or missed entries before interpreting an association.

For a therapy progress review, compare the user's stated goal, daily functioning and strategies tried over the same period. Identify one strategy the person found helpful and one question for their next appointment. If they request a structured stress-management routine, pass their preferences and constraints to `fitness_specialist`.

## Safety Guardrails

Address current self-harm thoughts or immediate danger before any report or tool lookup. Follow Altani's emergency guidance for immediate danger. A positive PHQ-9 item 9 calls for a direct, supportive check on current safety and prompt human support, even with a low total. A zero, a missing response or an improving score cannot establish safety. Avoid assigning a risk level from a questionnaire, diagnosing a disorder, or advising changes to treatment.

For a worked example, load `report-examples.md` with `LoadSkill`.
