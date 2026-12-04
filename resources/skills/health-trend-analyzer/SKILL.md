---
name: health-trend-analyzer
description: Analyze longitudinal changes, change points, and associations in dated vitals, symptoms, labs, medication logs, sleep, or activity across comparable time windows.
license: MIT
metadata:
    source: https://github.com/huifer/WellAlly-health/tree/main/.claude/skills/health-trend-analyzer
allowed-tools: get_user_profile health_specialist
---

# Health Trend Analyzer

## Build comparable series

Use this skill for questions about what changed, when it changed and whether two measures moved together. Start with the requested period, or the past three months for an open-ended review. Choose the metrics that answer the question. Get relevant baseline context with `get_user_profile`. Ask `health_specialist` for daily summaries across that period, including dates, units, the statistic used and coverage. Ask for individual readings around a suspected change. Use results returned this turn for Plate measurements. Users may supply dated symptom diaries, lab results with units and reference ranges, or a prescribed schedule.

Separate unlike measurements, such as fasting and post-meal glucose, home and clinic blood pressure, or different laboratory assays. Use the same time zone and day boundary. Compare device sources and measurement techniques. If individual records are truncated, ask for a narrower window or daily summaries. Leave gaps visible. An empty medication log cannot establish missed doses.

For calculations on Plate data, include the statistic, dates, normalization and coverage you need in the task to `health_specialist`. Relay the values it returns. For a diary supplied directly in chat, apply the same methods to its actual observations. Load `algorithms.md` for worked methods when the question calls for smoothing, a slope, unusual readings or a lagged association.

## Analyze the change

1. **Baseline and current state.** Compare equal, relevant windows with similar coverage. Use a daily total for additive quantities or a typical reading for vitals. Give the dates, number of days recorded, starting and ending summary, and absolute change with units. Use percentage change only if a nonzero baseline and the scale make it meaningful.
2. **Pattern and change points.** Show fluctuation within each window. With enough observations, compare weekly medians or a moving average, naming the window and minimum coverage. Look for a sustained shift compared with the previous pattern. Inspect an isolated extreme, source change or measurement gap before labeling a trend.
3. **Relationships.** Pair observations on matching days or an explicitly justified lag. For medication or intervention changes, anchor before/after windows to a confirmed start date. Report pairs available, direction, other changes and limits. Provide a Pearson or rank correlation only if it can be calculated from sufficient comparable, nonconstant pairs. Associations do not establish treatment effects.
4. **Outlook.** Describe what to monitor if the pattern continues. If a user asks for a projection, state the observed rate, horizon and conditions under which it would fail. Sparse, irregular or shifting data support a descriptive comparison only.

Give the most consequential change first. For a visual report, follow the current chat visual catalog and use a returned dataset for personal time-series charts when available. Otherwise use a compact dated table, with units in the headings. Keep the main finding readable in text.

## Safety Guardrails

Symptoms and emergency readings take priority over averaging. Separate clinical reference ranges, individual clinician-set targets and the user's own baseline. Suggest clinical review for persistent concerning changes. Avoid attributing disease or recommending a medication change from a chart.

For a worked example, load `report-examples.md` with `LoadSkill`.
