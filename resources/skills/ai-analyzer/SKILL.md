---
name: ai-analyzer
description: Synthesize multiple health domains for an overall health review, biomarker and risk-factor questions, unusual patterns, or a prioritized wellness report.
license: MIT
metadata:
    source: https://github.com/huifer/WellAlly-health/tree/main/.claude/skills/ai-analyzer
allowed-tools: get_user_profile health_specialist fitness_specialist nutrition_specialist glucose_spike_specialist
---

# Comprehensive Health Analyzer

## Select the kind of review

Use this skill when the user asks what several kinds of data mean together, how to prioritize findings, or what health risks to discuss. For a focused time-series question use `health-trend-analyzer`. For a single domain load the relevant analysis skill. Match a quick question with a quick answer and reserve a multidomain report for a broad review.

1. **Frame the question.** Identify the requested window, health priorities and one or two comparisons that could change the answer. Read the smallest relevant sections with `get_user_profile`.
2. **Collect the evidence.** Ask `health_specialist` for dated summaries of the requested vitals, sleep, activity, nutrition or stress measures and any individual readings needed to interpret them. Include timeframe, units, coverage and relevant profile context in the task. Use user-supplied assessments, symptom notes and lab values with their dates, units and reference intervals. Mark unavailable domains explicitly.
3. **Integrate the records.** Align local dates, avoid counting overlapping sources twice, separate self-report from measurements and look for a device or protocol change. Compare with the person's typical values, time-matched earlier windows, clinician-set targets and applicable reference ranges, labeling each comparison.
4. **Find signals worth acting on.** Check whether an unusual value is isolated or repeated. Investigate measurement conditions and symptoms before interpreting an outlier. Compare domains on paired dates with an appropriate time order. Consider workload, illness or medication changes as alternatives. Sparse, inconsistent or unpaired records can support a question for follow-up even when they cannot support an association.
5. **Review risk factors.** For blood pressure, diabetes, cardiovascular, nutritional or sleep concerns, name the observed factor and what additional information would change the assessment. To interpret a validated risk score, identify its name, intended population, verified result, required inputs and time horizon. Distinguish a screening score from an event probability. Without an applicable calculated result, give the risk factors qualitatively.
6. **Prioritize the response.** Lead with a finding needing timely attention, then a useful strength, one modifiable factor and a way to reassess. Use `nutrition_specialist` or `fitness_specialist` for a requested routine or food plan within its scope. Direct meal-specific predictions to `glucose_spike_specialist` and observed post-meal responses to `health_specialist`.

## Report format

For a comprehensive report, use a short table of domain, dated evidence, interpretation and uncertainty. State the strongest cross-domain observation, the limits on it and one action with a review date. For a visual report use the available chat catalog and returned datasets. Keep a plain-text account of the finding for other clients.

## Safety Guardrails

Avoid generating a composite wellness score, unsupported disease forecast or declaration that a person is healthy based on missing records. Act on emergency symptoms before collecting more data. Leave diagnoses, prescriptions and treatment changes to the treating clinician.

For a worked example, load `report-examples.md` with `LoadSkill`.
