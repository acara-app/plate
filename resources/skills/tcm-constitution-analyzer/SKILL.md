---
name: tcm-constitution-analyzer
description: Interpret a supplied Chinese Medicine Constitution Questionnaire, compare nine traditional constitution patterns over time, and discuss culturally relevant daily routines.
license: MIT
metadata:
    source: https://github.com/huifer/WellAlly-health/tree/main/.claude/skills/tcm-constitution-analyzer
allowed-tools: get_user_profile health_specialist
---

# TCM Constitution Analyzer

## Identify what the person has

Establish whether the user wants to understand a named traditional concept, interpret a completed Constitution in Chinese Medicine Questionnaire (CCMQ), or compare assessments over time. Ask for the version, date and reported subscale results or the completed responses and official scoring key. The original long form has 60 items. Other versions have different items and keys. A short symptom description supports an explanation of concepts, without assigning a questionnaire result.

## Interpret the nine domains

| Traditional domain | Chinese term | Traditional theme in the questionnaire |
| --- | --- | --- |
| Balanced | 平和质 | General well-being and adaptability |
| Qi deficiency | 气虚质 | Perceived low energy or fatigue |
| Yang deficiency | 阳虚质 | Sensitivity to cold |
| Yin deficiency | 阴虚质 | Feelings of heat or dryness |
| Phlegm-dampness | 痰湿质 | Heaviness or a sense of fullness |
| Damp-heat | 湿热质 | Heat and dampness descriptors |
| Blood stasis | 血瘀质 | Stasis-related descriptors |
| Qi stagnation | 气郁质 | Emotional tension |
| Special diathesis | 特禀质 | Sensitivity or allergy-like experiences |

For a complete 1–5 subscale, use the scoring key that matches the question order. Apply reverse scoring (6 − response) to the designated items before summing. For n items the converted score is 100 × (keyed sum − n) / (4 × n). With a missing item or unknown key, request the reported subscale score or leave it unscored. Keep all reported subscales and allow mixed patterns. [60-item form and scoring key](https://pdfs.semanticscholar.org/9581/d608b160c5bb1a788a769034a367ef3afef9.pdf)

Use the classification rules for the supplied version. In the commonly used long-form scoring, an unbalanced subscale of 40 or more indicates that pattern, and 30 to below 40 indicates a tendency. A balanced result requires a balanced score of at least 60 **and** all eight other scores below 30. If only some subscales are available, interpret those individually. Avoid inferring a dominant constitution from the largest of several low scores. [CCMQ scoring research](https://pmc.ncbi.nlm.nih.gov/articles/PMC10164641/)

## Discuss change and daily life

Compare dated scores only across the same version. Report point changes and overlapping patterns. Ask which themes resonate and which do not. If the person wants to compare sleep, activity or diet, read the relevant profile context with `get_user_profile` and request dated measurements through `health_specialist`. Describe coincident changes and actual symptoms separately from the traditional interpretation.

Offer one culturally familiar, low-risk choice compatible with allergies, medical needs, season and preferences, such as a regular bedtime, a familiar balanced meal or gentle movement. Agree on what the person will observe before reassessing.

## Safety Guardrails

Use traditional terminology as the user's interpretive framework. A blood-stasis score cannot establish a clot, and special diathesis cannot establish or rule out an allergy. Refer persistent or new symptoms for clinical assessment. Herbal formulas, dosing, self-needling and moxibustion require qualified individual guidance. For herb questions, recommend reviewing the specific product and medication list with a clinician or pharmacist. [NCCIH safety information](https://www.nccih.nih.gov/health/traditional-chinese-medicine-what-you-need-to-know/)

For a worked example, load `report-examples.md` with `LoadSkill`.
