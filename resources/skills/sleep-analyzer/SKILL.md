---
name: sleep-analyzer
description: Analyze sleep diaries, sleep duration, stages, efficiency, awakenings, schedule regularity, and sleep questionnaire trends to plan a practical sleep experiment.
license: MIT
metadata:
    source: https://github.com/huifer/WellAlly-health/tree/main/.claude/skills/sleep-analyzer
allowed-tools: get_user_profile health_specialist fitness_specialist
---

# Sleep Analyzer

## Reconstruct the nights

Clarify the review window and local work or shift schedule. Get relevant profile context with `get_user_profile`, then ask `health_specialist` for dated self-reported sleep hours, quality check-ins and any available synced sleep records. A diary can supply bedtime, estimated sleep onset, awakenings, final awakening and time out of bed. Keep naps separate from the main sleep period. Use a consistent night label across midnight, and account for travel or clock changes.

If sources disagree, identify the source used. Overlapping watch and phone intervals can describe the same sleep. Avoid adding time in bed, total sleep and individual stages together. With hours alone, report duration and coverage. Ask for bedtime and time out of bed only if efficiency or schedule is the question.

## Measure the pattern

- **Duration and efficiency.** Time in bed runs from getting into bed to getting out. Total sleep excludes time awake before, during and after sleep. Nightly efficiency is 100 × minutes asleep / minutes in bed. Check that both refer to the same interval, the denominator is positive and sleep fits inside it.
- **Timing and regularity.** Summarize typical bedtime and wake time, their spread, and sleep midpoints on workdays versus days off. Treat 23:50 and 00:10 as twenty minutes apart. Separate short sleep opportunity from difficulty sleeping despite enough time in bed.
- **Fragmentation and stages.** Describe sleep latency, time awake after sleep onset and morning restfulness if available. Report stage proportions only for nonoverlapping stage minutes with a known sleep denominator. Label consumer stage estimates and avoid interpreting one unusual night.
- **Screening.** Compare dated Pittsburgh Sleep Quality Index (PSQI) global scores on the same 0–21 scale, where higher scores reflect more difficulty. If given all seven scored components (0–3 each), sum them. For adult STOP-Bang, count yes answers on the completed eight-item screen and use the official interpretation, including the high-risk combinations. Leave omitted items unknown. Keep diary and wearable measures separate from questionnaire scores. [STOP-Bang screening guide](https://www.stopbang.ca/patient/screening.html)
- **Context.** Compare matched nights with and without a reported exposure such as late caffeine, shift work or evening exercise. Give nights in each group. Present a possible association and a simple change the user can test.

Return the window, nights observed, strongest finding and one feasible adjustment with a review date. For a requested structured bedtime routine use `fitness_specialist`.

## Safety Guardrails

Persistent insomnia, witnessed breathing pauses, gasping, or substantial daytime sleepiness warrant medical evaluation. If the person is falling asleep while driving, advise stopping driving and arranging safe transportation. Avoid diagnosing apnea from snoring, a device score or a stage chart.

For a worked example, load `report-examples.md` with `LoadSkill`.
