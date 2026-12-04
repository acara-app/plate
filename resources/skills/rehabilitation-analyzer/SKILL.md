---
name: rehabilitation-analyzer
description: Review clinician-directed physical or occupational therapy progress using functional assessments, pain response, home exercise adherence, goals, and recovery milestones.
license: MIT
metadata:
    source: https://github.com/huifer/WellAlly-health/tree/main/.claude/skills/rehabilitation-analyzer
allowed-tools: get_user_profile health_specialist
---

# Rehabilitation Analyzer

## Establish the rehabilitation plan

Identify the body region and side, injury or procedure date, current therapy phase, clinician-set restrictions, planned sessions and the functional task that matters to the user. Use their therapy measurements, exercise log and stated goals. When broader activity or sleep could explain a change, get the relevant profile section with `get_user_profile` and ask `health_specialist` for that dated context. Step counts alone cannot establish completion of a prescribed exercise.

## Compare like assessments

| Measure | What to compare |
| --- | --- |
| Range of motion | Same joint, side, movement, position and active/passive method. Report change in degrees and distance to the prescribed target. |
| Strength | Same test and muscle group. Report manual muscle testing grades as ordinal steps. For measured force, retain units. |
| Balance and mobility | Same test, aid and level of assistance. Shorter Timed Up and Go time and longer walking distance measure different outcomes. |
| Everyday function | Identify the activity, distance or duration, pain and assistance needed, such as stairs with a rail or dressing independently. |

Use dates for baseline and latest observations. Two observations show change between visits. Look for repeated observations under similar conditions before suggesting a plateau or rate of improvement. Use a published meaningful-change threshold only for the same instrument and applicable population.

## Pain, adherence and milestones

Compare rest, activity, immediate post-exercise and next-day pain on the same scale. Record swelling, fatigue, instability and loss of function in the user's words. Identify exercises followed by repeated symptom increases. Keep changes in daily workload and sleep in view.

For a defined prescription and date range, adherence is 100 × completed prescribed sessions / scheduled sessions. State the counts and account separately for clinician-directed holds, modified sessions and missing logs. Compare each functional milestone to its own criterion and mark it met, in progress or unknown. Report criteria still needed for the next phase and one specific question for the therapist.

## Safety Guardrails

The treating team determines loading, phase changes and clearance after injury or surgery. Preserve their restrictions. New weakness, rapidly increasing swelling, wound drainage or fever warrants prompt clinical contact. Current chest pain or sudden shortness of breath takes priority over the exercise review and needs emergency help.

For a worked example, load `report-examples.md` with `LoadSkill`.
