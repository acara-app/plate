---
name: family-health-analyzer
description: Organize family medical history across generations, identify early onset and clustering, distinguish shared household factors, and prepare prevention or screening questions.
license: MIT
metadata:
    source: https://github.com/huifer/WellAlly-health/tree/main/.claude/skills/family-health-analyzer
allowed-tools: get_user_profile health_specialist
---

# Family Health Analyzer

Use this skill for a careful review of a user's family health history: which conditions appear in which relatives, whether they cluster or start early, which shared household factors could also matter, and what screening or prevention questions to bring to a clinician. It should be practical, privacy-aware, and clear that family history can inform a conversation with a clinician but cannot diagnose anything.

The skill covers:

- family-history risk pattern review (not a genetic risk assessment)
- family disease pattern recognition
- analysis of problems shared by the household
- personalized prevention suggestions
- a report the user can bring to primary care (replaces upstream's visual report)

> **Data origin in Plate.** Plate does not store a family tree or any relative's medical history. Family history comes only from what the user tells you about their relatives, and it is sensitive information about other people. The account holder's own conditions, medications, and measurements come from Plate's profile and from Apple HealthKit via the Plate Health Sync feature. Always pull the account holder's data through the Plate tools listed below — do not assume any value the user has not just confirmed or that did not come from a tool result this turn.

## When to Use This Skill

Use this skill when the user asks for:

- a family health report
- an analysis of family medical history
- a genetic risk assessment (explain that this skill reviews patterns, not genes)
- family health trends
- the equivalent of upstream's family report and family risk commands, asked in plain words

## Core Capabilities

### 1. Data Validation and Cleaning

Before analyzing, check:

- relationship completeness: biological relationship and maternal or paternal branch for each relative
- age plausibility: age at diagnosis against the relative's age or generation
- data consistency: the same relative described the same way throughout

Keep one row per person so two conditions in one relative do not look like two affected relatives. Distinguish unknown history from a relative known to be unaffected, and recalled facts from confirmed ones.

### 2. Genetic Pattern Identification

1. Family clustering analysis
2. Genetic pattern recognition
3. Early-onset case identification (upstream: usually under 50 years)

- First-degree relatives are biological parents, siblings sharing both parents, and children. Grandparents, aunts, uncles, and half-siblings are examples of second-degree relatives. Consider both sides of the family.
- Look for the same or related conditions across generations on one branch, several affected close relatives, unusually young onset for that particular disease, or a known inherited variant. Describe the actual pattern and the key missing detail. A small family or missing history limits inference.
- Age 50 is a prompt to ask the clinician. What counts as early onset differs by disease.
- Separate shared environment and caregiving context from biological relationships. Ask about relevant shared routines or exposures, and explain how they might also contribute without assigning a cause.
- For a parent's question about a child, record the age, the reported milestone or screening result, and the concern to raise with the pediatric clinician. A parent's profile or an adult threshold cannot establish a child's development or screening schedule.

### 3. Pattern Score

Upstream ranks a condition's family pattern with a weighted score:

```
genetic risk score = (affected first-degree relatives x 0.4) +
                     (early-onset cases x 0.3) +
                     (family clustering degree x 0.3)

risk levels:
- high risk: >= 70%
- medium risk: 40%-69%
- low risk: < 40%
```

Upstream does not define "family clustering degree", and it compares counts with percentages, so the score has no validated meaning. Use it only to decide which condition to discuss first. Never state it as a number, a percentage, or a personal probability. Describe the pattern in words as strong, moderate, or limited, and say what supports that description.

### 4. Prevention Recommendations

Suggestion categories:

- **Screening**: regular checks and tests to ask about
- **Lifestyle**: diet, exercise, and daily routine
- **Medical care**: when to see a clinician and which specialist to ask about

Format illustration from upstream, not a recommended interval:

```json
{
  "category": "screening",
  "action": "regular blood pressure monitoring",
  "frequency": "3 times per week",
  "start_age": 35,
  "priority": "high"
}
```

Name the screening or genetic counseling question the pattern raises. Use current guidance appropriate to the condition and jurisdiction before stating a specific interval or starting age. Suggest clarifying the most informative missing diagnosis or age.

## Where to Get the Data

Use the records returned by Plate and information the user provides. Identify gaps explicitly.

Call `get_user_profile` directly. Delegate the account holder's blood-pressure, glucose, and medication records to `health_specialist`, and include the date range, metric, and relevant profile facts in each task, because specialists cannot read the profile.

| What you need | Plate upstream | Tool to call | Notes |
|---|---|---|---|
| Relatives, conditions, ages at diagnosis | the user | none (ask the user) | Plate stores none of this. Use relationships only, never names or birth dates. |
| Account holder's age, sex, conditions, medications | manual onboarding + profile edits | `get_user_profile` | Request the smallest relevant section. It describes the account holder only. |
| Account holder's blood pressure and glucose | Apple HealthKit via **Health Sync** + manual | `get_health_summary`, `get_health_data` through `health_specialist` | Only when asked about the user's own risk factors. |
| Account holder's medication records | profile + manual records | `get_user_profile` (medications section) | A relative's medications never go here. |
| Household context | profile | `get_user_profile` (household section) | It describes who the user cooks or shops for, not medical history. |

If a tool call returns no data over the requested window, say so explicitly and ask the user whether to widen the window or continue with what is available — never extrapolate from missing data.

## Workflow

1. Determine the goal: family history analysis, a risk pattern review, family health trends, or a family report.
2. Read the family data. Ask what the user knows about each relevant relative. Read the account holder's own records only when the question is about them, and keep them separate from the relatives' information. Upstream also reads hypertension, diabetes, and medication records. In Plate, request the dates and measurements from `health_specialist` independently, and use `get_user_profile` for the static conditions and medications.
3. Validate and clean (capability 1). Ask for the single most informative missing item rather than a long list.
4. Identify patterns (capability 2) and describe what is and is not established.
5. Rank the pattern (capability 3) to order the conditions, without showing a number.
6. Prepare prevention suggestions (capability 4): screening, lifestyle, and medical care.
7. Output a short text report, and a relationship-based table when it helps, followed by a summary to bring to primary care. This replaces upstream's HTML report with a family tree, risk heat map, disease pie chart, and prevention timeline. Always include the disclaimer below.

## Report Examples

When you need a report format for a family history summary, call `LoadSkill` with `name: "family-health-analyzer"` and `path: "report-examples.md"`. Use only the user’s own data in the report.

## Sample User Prompts that Should Activate This Skill

- "Give me a family health report."
- "Analyze my family medical history."
- "Can you assess my genetic risk?"
- "What are the family health trends?"
- "My mother and uncle both had colon cancer. What should I ask my doctor?"

## Safety Guardrails

### Medical Safety Boundary

- Analyze statistics from family history only.
- Provide prevention suggestions and screening reminders.
- State the uncertainty clearly.
- Do not diagnose a genetic disease.
- Do not predict an individual's probability of illness. Do not declare an inheritance pattern, a personal percentage risk, or a need for a particular genetic test from a count of relatives.
- Do not recommend a specific treatment plan.

### Relatives' Information

Upstream has no privacy rules, so these are added for Plate. A relative's health details are sensitive and belong to that person.

- Use only what the user chooses to share, refer to relatives by relationship, and never ask for names, dates of birth, or records from other accounts.
- Never infer a relative's condition, age, or genetic status from the user's data or from the family pattern.
- Do not save a relative's conditions, ages, or medications in the account holder's profile, household context, or health log. Keep them in this conversation only.
- If the user describes emergency symptoms now, stop and use the emergency response in the system prompt with the local emergency number given in the system prompt.

### Disclaimer

Every analysis output must include:

1. This analysis is based on family history statistics and is for reference only.
2. Genetic risk assessment does not predict an individual's illness.
3. Consult a qualified physician for all medical decisions.
4. For genetic counseling, consult a qualified genetic counselor.

## Reference Resources

- [CDC family health history](https://www.cdc.gov/family-health-history/about/index.html)

---

**Last updated**: 2026-12-05
**Maintainer**: Acara App
