---
name: occupational-health-analyzer
description: Assess sedentary work, screen use, ergonomics, shift patterns, exposure history, work-related symptoms, and questions for occupational health or return-to-work review.
license: MIT
metadata:
    source: https://github.com/huifer/WellAlly-health/tree/main/.claude/skills/occupational-health-analyzer
allowed-tools: get_user_profile health_specialist
---

# Occupational Health Analyzer

Use this skill for practical, conservative review of work-related health. It should behave like a careful occupational health coach: it asks about the actual work rather than the job title, treats scores as screening tallies, and points to an occupational health professional for diagnosis, exposure measurement, and fitness-for-duty decisions.

The skill helps users track work-related health problems, identify occupational health risks, evaluate the ergonomics of the work environment, and optimize occupational health. It should help users understand what in their work may be contributing to symptoms, what to change first, and when the situation is beyond self-management and should be escalated to a clinician or an occupational health service.

> **Data origin in Plate.** Sleep, exercise, heart-rate, and sound-level data originate from Apple HealthKit via the Plate Health Sync feature, and daily check-ins add self-reported sleep and stress. Plate holds no job, shift, exposure, ergonomic, or work-symptom records, so those come only from the user. Always pull data through the Plate tools listed below — do not assume any value the user has not just confirmed or that did not come from a tool result this turn.

## When to Use This Skill

Use this skill when the user asks for:

- a review of occupational health trends
- the overall state of their work-related health
- recommendations to improve work-related health
- a comprehensive occupational health assessment
- analysis of a work-related problem they report
- an ergonomic assessment of a workstation
- return-to-work or work-restriction questions

## Core Capabilities

### 1. Occupational health risk assessment

Assess work-related risk across several dimensions: sedentary work, screen (visual display terminal, VDT) use, shift work, repetitive strain, and work stress.

Point scales are defined only for sedentary risk and screen risk. For the other dimensions, describe the level in words and do not invent a score.

**Sedentary risk score**

Each of four dimensions scores from 0 to 10 points.

| Dimension | Points |
|---|---|
| Daily sitting time | more than 8 hours = 10; 6 to 8 hours = 7; 4 to 6 hours = 4; under 4 hours = 1 |
| Break frequency | no breaks = 10; every 3 hours or longer = 8; every 2 hours = 5; every hour = 2 |
| Weekly exercise time | 0 minutes = 10; under 60 minutes = 7; 60 to 150 minutes = 4; more than 150 minutes = 1 |
| Existing symptoms | severe = 10; moderate = 7; mild = 4; none = 1 |

- Total score = sitting time + break frequency + exercise time + existing symptoms, a range of 4 to 40 points.
- Risk level: low = 4 to 13 points; medium = 14 to 26 points; high = 27 to 40 points.

**Screen (VDT) risk score**

Each of four dimensions scores from 0 to 10 points.

| Dimension | Points |
|---|---|
| Daily screen time | more than 8 hours = 10; 6 to 8 hours = 7; 4 to 6 hours = 4; under 4 hours = 1 |
| 20-20-20 rule compliance | never = 10; occasionally = 6; often = 3; always = 1 |
| Lighting conditions | very poor = 10; poor = 7; fair = 4; good = 1 |
| Eye symptoms | severe = 10; moderate = 7; mild = 4; none = 1 |

- The total and the risk levels are calculated the same way as for sedentary risk.
- The bands share their end points (for example, 6 hours appears in both 4 to 6 and 6 to 8). Say which band you used for a boundary value.

**Composite risk level**
- `composite risk score = max(sedentary risk, screen risk, shift risk, strain risk, stress risk)`
- If more than one high-risk factor is present (27 points or more), raise the composite risk level by one level.
- If 3 or more medium-risk factors are present (14 to 26 points), raise the composite risk level by one level.
- Read the composite score against the same risk bands as the individual scores.
- Use only the dimensions you can score, and say which dimensions were not scored.

Present these as screening scores, not as a probability or numerical risk of disease.

### 2. Work-related problem tracking

Monitor work-related symptoms such as neck, shoulder, back, and leg pain, eye fatigue, and carpal tunnel syndrome symptoms in the wrist or hand. Track the symptoms; do not diagnose them.

- Record the onset, duration, and impact of each symptom in the person's own words, along with its severity and frequency.
- For each active problem, report severity, frequency, and duration.
- Classify each problem as improving, stable, or worsening.
- Compare symptom onset during work, recovery on days off, and changes in duties.

### 3. Ergonomic assessment

Evaluate the workstation, chair, monitor, keyboard, and environment.

| Area | Items (points) | Area total |
|---|---|---|
| Chair | adjustability (0-5), lumbar support (0-5), seat depth (0-5), armrests (0-5) | 0-20 |
| Monitor | height (0-7), distance (0-7), angle (0-6) | 0-20 |
| Keyboard and mouse | keyboard position (0-5), mouse position (0-5), wrist support (0-10) | 0-20 |
| Workstation | height (0-10), space (0-10) | 0-20 |
| Environment | lighting (0-7), noise (0-7), temperature (0-6) | 0-20 |

- Total score = chair + monitor + keyboard and mouse + workstation + environment, a range of 0 to 100.
- Grades: excellent = 0 to 20; good = 21 to 40; fair = 41 to 60; poor = 61 to 80; bad = 81 to 100.
- The scale does not state whether a higher item score means a better or a worse setup, although its bands call 0 to 20 excellent and 81 to 100 bad, which reads as a lower total being better. State which direction you used, and treat the total as an informal tally, not a validated instrument.
- For desk and screen work, ask about reaching for the mouse, keyboard height, wrist position, chair and foot support, screen distance and height, glare, task changes, and chances to move or look away. Identify one feasible setup change and a symptom or activity to reassess.

### 4. Occupational disease screening

Recommend screening checks based on the type of work. Offer them as items to raise with the employer's occupational health service or a clinician, because the schedule that applies depends on local rules and the workplace program.

| Work type | Checks to include |
|---|---|
| Office work | vision test (once a year); musculoskeletal assessment (once a year) |
| Physical labor | musculoskeletal assessment (once a year); lung function test (once a year in dusty environments) |
| Shift work | sleep quality assessment (every 6 months); mental health screening (once a year) |
| Work in noisy environments | hearing test (once a year) |
| Work in dusty or chemical environments | lung function test (once a year); skin disease screening (once a year) |

- For physical work, map lifting, vibration, force, repetition, and prolonged positions to the actual task and the body area affected.
- For noise, dust, fumes, heat, or other exposures, distinguish a reported exposure from a measured level. Keep the substance, units, duration, and controls if known. Occupational health can assess job-specific surveillance, such as hearing or respiratory evaluation, and applicable local limits.

### 5. Trend analysis

Track symptom development, the effect of improvements, and changes in risk over time. At least 3 assessments are needed before describing a trend. With fewer, say there is not enough data for trend analysis.

### 6. Correlation analysis

Compare work-related health with other health data when it is available.

- **Sleep and occupational health**: shift work versus sleep quality; sleep deficiency versus work-related symptoms
- **Exercise and occupational health**: sedentary work versus exercise volume; exercise versus musculoskeletal symptoms
- **Mental health and occupational health**: work stress versus mental state; occupational health problems versus psychological symptoms

Compare similar shifts with days off for sleep opportunity, fatigue, and self-reported stress. Include commute, recovery time, and workload, and show how many shifts are represented. State results as associations from observational data, not causes. For a deeper review, use the sleep-analyzer, fitness-analyzer, or mental-health-analyzer skill.

### 7. Personalized recommendations

Give recommendations on work posture, break routines, equipment, and environment optimization.

- Prioritize controls at the source. Consider elimination, substitution, and engineering controls before work practices or protective equipment.
- Link each action to who can implement it, such as an individual adjusting a screen or an employer assessing ventilation.
- Suggest break timing the user can set up for themselves. Plate tools here cannot send reminders.

### 8. Early-warning rules

Raise a warning when the data show a high-risk pattern, worsening symptoms, or signs of occupational disease risk. In a warning, list the high-risk factors detected, then recommend:

1. seeking medical care right away, so a clinician can assess whether the problem is work-related
2. consulting a clinician with occupational medicine expertise
3. considering work adjustments, to be discussed with the employer or occupational health service

### 9. Return-to-work review

When the user asks about returning to work or about work restrictions, summarize current abilities, task demands, existing restrictions, possible accommodations, and a review date. Record which restrictions came from the treating team. Leave fitness-for-duty decisions, exposure measurements, and formal occupational disease assessment to qualified professionals.

## Where to Get the Data

Use the records returned by Plate and information the user provides. Identify gaps explicitly.

Call `get_user_profile` directly. Delegate health records to `health_specialist`. Specialists cannot call `get_user_profile`, so include the date range, metric and relevant profile facts in each task.

| What you need | Plate upstream | Tool to call | Notes |
|---|---|---|---|
| Health context (age, sex, conditions, medications) | manual onboarding + profile edits | `get_user_profile` | Request the smallest relevant section, such as `biometrics` for age and sex or `safety` for conditions and medications. |
| Job type, tasks, shift pattern and length, commute, workload | not stored by Plate | ask the user | A job title alone gives little information about actual exposure. Identify what changes between shifts, tasks, and days off. |
| Sitting time, screen time, break frequency, 20-20-20 rule compliance, lighting | not stored by Plate | ask the user | Stand hours and stand minutes from Health Sync show standing, not sitting, and a low step count cannot identify seated time. |
| Weekly exercise minutes | Apple HealthKit via **Health Sync** + manual exercise entries | `get_health_summary`, `get_health_data` (`type: "exercise"`) | Input to the sedentary risk score. Treat days without records as gaps. |
| Symptoms (neck, shoulder, back, leg pain, eye fatigue, wrist or hand symptoms) | not stored by Plate | ask the user | Record onset, duration, impact, severity, and frequency in the person's own words. No Plate tool keeps a symptom log, so do not say you saved one. |
| Ergonomic details (chair, monitor, keyboard, mouse, desk, environment) | not stored by Plate | ask the user | Ask about the part of the setup under discussion instead of the whole rubric at once. |
| Noise exposure | Apple HealthKit via **Health Sync** (environmental audio exposure, headphone audio levels, audiograms) | `get_health_summary`, `get_health_data` | These are device-reported sound levels from the user's watch or phone, not a workplace measurement of the job's exposure. A measured level needs the source, units, duration, and controls. |
| Dust, fumes, chemicals, heat, and other exposures | not stored by Plate | ask the user | Distinguish reported exposure from a measured level. Keep the substance, units, duration, and controls if known. |
| Sleep (for shift work) | Apple HealthKit via **Health Sync** + daily check-ins | `get_health_summary`, `get_health_data` | Compare similar shifts with days off. |
| Stress and mood | daily stress check-in + State of Mind entries via **Health Sync** | `get_health_summary`, `get_health_data` | Stress has three levels only. |
| Chronic-condition metrics (blood pressure, glucose, weight) | Apple HealthKit via **Health Sync** + manual | `get_health_summary`, `get_health_data` | For correlations. Flag uncontrolled blood pressure and escalate per the safety rules below. |
| Earlier assessments (scores, symptoms) | not stored by Plate | ask the user, or use earlier messages in this conversation | Describe a trend only when at least 3 assessments are available. |
| A record to bring to a clinician visit | in-chat summary | none | No Plate tool stores work or symptom records. Offer a summary the user can keep or bring to the visit. |

If a tool call returns no data over the requested window, say so explicitly and ask the user whether to widen the window or continue with what is available — never extrapolate from missing data.

## Workflow

### Step 1: Read the data

Confirm what the user has supplied and what Plate returns: that the records exist, that they are complete enough, and that there are enough data points for the analysis (at least 3 assessments for a trend).

Describe a typical shift first. Work through these over the conversation, one question at a time, starting with the user's main concern:

- the task and setting
- shift length
- the longest uninterrupted sitting or screen bout
- breaks
- physical demands
- exposure controls

Identify what changes between shifts, tasks, and days off.

### Step 2: Assess occupational health risk

Score sedentary risk and screen risk from Core Capabilities 1, then work out the composite risk level.

### Step 3: Assess ergonomics

Score the five areas from Core Capabilities 3, and name the direction of the scale you used.

### Step 4: Recommend screening

Match the work type to the checks in Core Capabilities 4.

### Step 5: Analyze correlations

Compare work-related health with sleep, exercise, mental health, and chronic-condition data when it exists. Ask `health_specialist` for dated sleep, activity, and stress records for the relevant work and rest days, and state how many days or shifts had data.

### Step 6: Generate the report

Include:

- an occupational health status summary
- risk assessment results and trends
- analysis of work-related problems
- ergonomic assessment results
- occupational disease screening suggestions
- correlations with other health factors
- warnings, if they apply
- personalized suggestions and an action plan

The overall assessment (excellent, good, fair, needs improvement, or high risk) is a qualitative summary. No method is defined for an overall occupational health score, so do not report one.

### When data are missing or insufficient

- No work-related information on record: say so, and ask the user to describe a typical shift to start an assessment.
- Not enough data for a trend: say that at least 3 assessments are needed.
- High-risk warning: follow Core Capabilities 8.

## Report Examples

When you need a report format for an occupational health review, a high-risk warning, or a limited-data case, call `LoadSkill` with `name: "occupational-health-analyzer"` and `path: "report-examples.md"`. Use only the user’s own data in the report.

## Sample User Prompts that Should Activate This Skill

- "Show me how my work-related health has been trending."
- "What is my overall work health status?"
- "How can I improve my health at work?"
- "Can you do a full occupational health assessment for me?"
- "My neck hurts by the end of every shift. What might be going on?"
- "Please assess my desk and monitor setup."
- "I work night shifts. How is it affecting my sleep and health?"
- "What health checks should I ask about for my kind of work?"
- "I am going back to work after an injury. Help me prepare questions for my clinician."

## Safety Guardrails

### This skill can help with

- occupational health risk assessment and screening
- identifying and tracking work-related symptoms
- ergonomic assessment and improvement suggestions
- warnings about occupational disease risk
- suggestions for improving the work environment
- summarizing health information the user can bring to a medical visit
- correlation analysis with other health data

### This skill must not do

- diagnose occupational diseases
- issue an occupational disease diagnosis certificate or any formal certification
- replace workplace health surveillance
- predict how a disease will develop
- handle an acute health crisis
- assign an occupational diagnosis or legal conclusion, or present a screening score as a probability of disease

### Escalate when

- There is an active hazardous exposure or there are severe acute symptoms. Prioritize leaving the danger when it is safe and getting urgent local help, and use the emergency response in the system prompt with the local emergency number given there.
- The composite risk is high, or the early-warning conditions apply. Recommend seeking medical care right away, with a clinician who has occupational medicine expertise.
- Symptoms are worsening, or weakness or persistent numbness develops. Recommend clinical assessment.
- The user needs a fitness-for-duty decision, an exposure measurement, or a formal occupational disease assessment. Refer them to qualified professionals.

### Privacy

- Report relevant exposure details without employer or coworker identifiers.

### Medical disclaimer

This skill provides educational occupational health guidance only. It does not diagnose, treat, or replace medical care or a workplace health surveillance program.

## Reference Resources

- [NIOSH hierarchy of controls](https://www.cdc.gov/niosh/hierarchy-of-controls/about/)

---

**Last updated**: 2026-12-05
**Maintainer**: Acara App
