---
name: goal-analyzer
description: Set or refine SMART health goals, measure progress and habit consistency, identify barriers, and choose the next milestone across fitness, sleep, and nutrition.
license: MIT
metadata:
    source: https://github.com/huifer/WellAlly-health/tree/main/.claude/skills/goal-analyzer
allowed-tools: get_user_profile health_specialist fitness_specialist
---

# Health Goal Analyzer

## Define a goal the person can act on

Get the relevant goals from `get_user_profile`. Use `health_specialist` for health targets and dated measurements, and `fitness_specialist` for saved fitness goals. If there is no saved goal, work with a user-stated goal or offer a draft. A proposed goal in chat is a proposal until the person adopts it.

Check the SMART elements in plain language. Specify the behavior or outcome, measure and unit, realistic baseline, reason it matters, and review date. Include direction (increase, decrease or stay in range), frequency and accommodations. Translate “be more active” into a draft such as “walk after lunch on three workdays each week for four weeks” if that fits the user's capacity. For several goals, surface competing demands and ask which matters most.

## Measure progress fairly

| Goal type | Measure |
| --- | --- |
| Move from a baseline to a target | 100 × (current − baseline) / (target − baseline). Works for increasing and decreasing targets. Give the values and remaining gap. For an unchanged target, assess maintenance instead. |
| Stay in a range or meet a threshold | Count observed eligible days in range or meeting the threshold / observed eligible days. Also give coverage across planned days. |
| Repeat a habit | Count completed scheduled opportunities, confirmed misses and unrecorded opportunities separately. Treat planned rest as outside the denominator. |
| Reach a milestone by a date | Compare distance remaining and time remaining with the observed pace. Give a conditional estimate only when repeated measurements support it. |

Use the same measurement method across windows. For habit streaks, count consecutive scheduled opportunities with confirmed completions. A gap ends the *verified* streak but says nothing about what the person did. For a calendar view, use distinct marks for done, missed, unscheduled and unknown. Highlight a milestone or personal best the records support.

## Adjust the plan

Compare the person's stated confidence, motivation and obstacles over time. Ask what helped on successful days and what got in the way on difficult ones. If sleep, stress or work schedules appear relevant, compare only dates with both observations. Offer one achievable adjustment such as a smaller minimum action, a cue or a backup time. Close with the next checkpoint and what to measure then.

## Safety Guardrails

Keep targets consistent with recovery needs and clinician-set limits. Respond to distress, compulsive exercise or unsafe restriction before coaching toward higher adherence. Never translate a sparse log into a probability of success or a judgment about motivation.

For a worked example, load `report-examples.md` with `LoadSkill`.
