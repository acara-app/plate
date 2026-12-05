---
name: ai-analyzer
description: Synthesize multiple health domains for an overall health review, biomarker and risk-factor questions, unusual patterns, or a prioritized wellness report.
license: MIT
metadata:
    source: https://github.com/huifer/WellAlly-health/tree/main/.claude/skills/ai-analyzer
allowed-tools: get_user_profile health_specialist fitness_specialist nutrition_specialist glucose_spike_specialist
---

# AI Health Analyzer

Use this skill for a comprehensive, cross-domain health review: integrate basic indicators, lifestyle, mental health, and medical history, spot unusual patterns, relate one domain to another, review risk factors, and give personalized suggestions at three levels. It should behave like a careful health analyst: explain what several kinds of data mean together, say what is uncertain, and say what to discuss with a clinician.

This skill integrates, it does not repeat. Route data requests through the specialists, and send depth questions to the matching skill: `health-trend-analyzer` for time-series methods, `nutrition-analyzer`, `sleep-analyzer`, `fitness-analyzer`, `weightloss-analyzer`, `mental-health-analyzer`, `goal-analyzer`, and `family-health-analyzer`. Match a quick question with a quick answer, and keep the multi-domain report for a broad review.

> **Data origin in Plate.** Most biometric, activity, sleep, blood-pressure, glucose, and nutrition data in Plate originates from Apple HealthKit via the Plate Health Sync feature. Treat Health Sync data as the authoritative time series; manual log entries fill gaps. Lab results, imaging, questionnaire scores, and risk-calculator results are not stored in Plate and exist only when the user supplies them. Always pull data through the Plate tools listed below — do not assume any value the user has not just confirmed or that did not come from a tool result this turn.

## When to Use This Skill

Use this skill when the user asks for:

- an overall analysis of their health ("analyze my health", "analyze all my data")
- what health risks they have
- a prediction or review of hypertension, diabetes, or cardiovascular risk factors
- answers about sleep, exercise effects, or how to improve their health
- an AI health report, a comprehensive analysis report, or a risk assessment report

## Core Capabilities

### 1. Intelligent Health Analysis

- **Multi-dimensional data integration**: combine four kinds of data: basic indicators, lifestyle, mental health, and medical history
- **Abnormal pattern recognition**: use algorithms such as CUSUM and Z-score to detect outliers and change points
- **Correlation analysis**: calculate correlations between different health indicators (Pearson, Spearman)
- **Trend prediction**: trend analysis and projection from historical data

Describe the direction and rate of a measured trend over the window. A short projection of a measured value such as weight may be offered once, labeled approximate. Never project a disease.

### 2. Health Risk Prediction

Five risk areas and the model upstream names for each:

- **Hypertension risk**: the Framingham risk score model
- **Diabetes risk**: the ADA diabetes risk scoring standard
- **Cardiovascular disease risk**: the ACC/AHA ASCVD guideline
- **Nutritional deficiency risk**: RDA attainment and dietary pattern analysis
- **Sleep disorder risk**: PSQI and sleep pattern analysis

Plate has no risk calculators. Never calculate a score from memory and never state a 10-year probability that a tool did not return. Handle each area this way:

- Cardiovascular, diabetes, and blood-pressure risk: give the observed risk factors qualitatively and say what added information would change the assessment. If the user supplies a result from a validated calculator they ran, identify its name, intended population, inputs, and time horizon, and interpret it as that tool describes itself. Examples are the ADA Type 2 Diabetes Risk Test (a screening score, not a diagnosis), the Framingham 10-year cardiovascular risk function (adults 30 to 74 without cardiovascular disease), and the ACC CVD Risk Estimator Plus. Distinguish a screening score from an event probability.
- Nutritional deficiency: estimate from logged intake against reference intakes through `nutrition_specialist` and `nutrition-analyzer`, and say the estimate is not a lab-confirmed deficiency.
- Sleep disorder: describe the sleep pattern from Health Sync. Use a PSQI result only when the user supplies it, and use `sleep-analyzer` for detail.

### 3. Personalized Recommendation Engine

- **Basic personalization**: use the static profile, such as age, sex, BMI, and activity level
- **Recommendation levels**: Level 1 (general), Level 2 (reference), Level 3 (medical advice)
- **Evidence basis**: base suggestions on medical guidelines and evidence-based medicine
- **Actionability**: give specific, feasible suggestions for improvement

Name a guideline only when it is in the data or the user's source. Do not quote guideline cutoffs from memory.

- **Level 1: General.** Based on standard guidelines.
- **Level 2: Reference.** Based on the user's own data.
- **Level 3: Medical.** Needs a doctor's confirmation and must carry a disclaimer.

Use `fitness_specialist` for a requested exercise routine and `nutrition_specialist` for a requested food plan, each within its scope. Send meal-specific spike predictions to `glucose_spike_specialist`.

### 4. Natural Language Interaction

- **Intelligent Q&A**: health data queries, trend analysis, and correlation queries
- **Context understanding**: keep the conversation history so a multi-turn discussion stays consistent
- **Intent recognition**: work out what the user wants and answer it precisely

State the window and the data used in every answer, so a follow-up question builds on the same evidence.

### 5. Health Report Generation

- **Comprehensive report**: all dimensions of health data, insights, and risk assessment
- **Quick summary**: an overview of key indicators, abnormality warnings, and main suggestions
- **Risk assessment report**: risks by disease type, risk factor analysis, and prevention measures
- **Trend analysis report**: multi-dimensional trends, change-point identification, and projection analysis
- **Interactive HTML report** (ECharts charts, Tailwind CSS styling): not available in Plate. Present results in chat as short text and compact tables. For a visual, use the available chat catalog and returned datasets, and keep a plain-text account of the finding for other clients.

### 6. Analysis Algorithms

**Correlation analysis**
- **Pearson correlation coefficient**: continuous variables, such as sleep duration and mood score
- **Spearman correlation coefficient**: ordinal variables, such as symptom severity

**Anomaly detection**
- **CUSUM algorithm**: change-point detection in a time series
- **Z-score method**: statistical outlier detection (`|z| > 2`)
- **IQR method**: quartile-based outlier detection

**Risk prediction**
- **Framingham risk score**: hypertension and cardiovascular disease risk
- **ADA risk score**: type 2 diabetes risk
- **ASCVD calculator**: atherosclerotic cardiovascular disease risk

Plate has no statistics tool. Ask `health_specialist` to calculate from the daily values the tools returned, state how many paired days were used, and call the figures approximate. With too few paired days, describe the pattern without a coefficient. An unusual value is a reason to check the measurement conditions and symptoms first. See `health-trend-analyzer` for time-series method choice.

## Where to Get the Data

Use the records returned by Plate and information the user provides. Identify gaps explicitly.

Call `get_user_profile` directly. Delegate health records to `health_specialist`, a requested routine to `fitness_specialist`, a food plan to `nutrition_specialist`, and a meal-specific spike prediction to `glucose_spike_specialist`. Include the date range, metric, units, and relevant profile facts in each task, because specialists cannot read the profile.

| What you need | Plate upstream | Tool to call | Notes |
|---|---|---|---|
| Profile (age, sex, height, weight, BMI) | manual onboarding + profile edits | `get_user_profile` | Request the smallest relevant section, such as `biometrics`. |
| Medical records (biochemical markers, imaging) | the user | none (ask the user) | Plate stores no lab or imaging reports apart from A1C values. Use user-supplied values with date, unit, and reference interval. |
| Blood pressure, glucose, heart rate, weight | Apple HealthKit via **Health Sync** + manual | `get_health_summary`, `get_health_data` through `health_specialist` | Ask for dated summaries and drill into individual readings only where needed. |
| Exercise (type, duration, intensity) | Apple HealthKit via **Health Sync** | `get_health_summary`, `get_health_data`; `get_fitness_goals` through `fitness_specialist` | Plate has no MET values. |
| Sleep (duration, quality) | Apple HealthKit via **Health Sync** + daily check-ins | `get_health_summary`, `get_health_data` | Check-in sleep quality is a 1 to 3 rating. Plate has no PSQI score. |
| Nutrition (food records, nutrient intake) | synced and manually logged food entries | `get_health_summary`, `get_health_data`; `suggest_meal` through `nutrition_specialist` | Plate has no RDA attainment field. Compare intake with reference intakes in the analysis. |
| Mental health (PHQ-9, GAD-7) | the user | none (ask the user) | Plate stores no PHQ-9 or GAD-7 scores. Daily check-ins give a 1 to 3 stress rating, and State of Mind entries come from Health Sync where present. |
| Medications (name, dose, usage, adherence) | profile + manual records | `get_user_profile` (medications section); `get_health_data` for logged doses | The profile holds the static list. Plate does not hold the prescribed schedule. |
| Allergies (allergen, severity) | profile | `get_user_profile` (safety section) | Returns allergies, conditions, medications, and household together. |
| Observed meal and glucose responses | Health Sync glucose + logged meals | `get_meal_glucose_response` through `health_specialist` | For a planned food, use `glucose_spike_specialist` instead. |

If a tool call returns no data over the requested window, say so explicitly and ask the user whether to widen the window or continue with what is available — never extrapolate from missing data.

## Workflow

### Step 1: Frame the Question

Identify the requested window, the health priorities, and one or two comparisons that could change the answer. Replaces upstream's configuration and history files: confirm which domains the user has data for and mark the unavailable ones explicitly.

### Step 2: Read the User Profile

Call `get_user_profile` for the smallest relevant sections: age, sex, height, weight, BMI, and conditions or medications when they matter.

### Step 3: Read the Health Data

Ask `health_specialist` for dated summaries of the basic indicators and the lifestyle data (exercise, sleep, nutrition), the mental-health signals, and the medication and allergy context. Use only the window needed and avoid asking for the same data twice in one answer. Use user-supplied assessments, symptoms, and lab values with their dates, units, and reference intervals.

### Step 4: Integrate and Preprocess

Integrate all data sources: clean the data, align local dates, and handle missing values by saying they are missing. Avoid counting overlapping sources twice, separate self-report from measurements, and look for a device or protocol change.

### Step 5: Multi-Dimensional Analysis

- **Correlation analysis**: sleep and mood, exercise and weight, nutrition and biochemical markers
- **Trend analysis**: methods such as linear regression and moving averages to find the direction of a trend
- **Anomaly detection**: CUSUM and Z-score methods to find outliers and change points

Compare domains on paired dates in an appropriate time order. Consider workload, illness, or medication changes as alternative explanations.

### Step 6: Review Risk

Upstream asks for a 10-year probability for hypertension, diabetes, and cardiovascular disease, plus nutritional deficiency and sleep disorder risk. Follow capability 2 instead: observed factors and user-supplied results only, with no 10-year probability unless a validated tool the user ran returned one.

### Step 7: Generate Personalized Recommendations

Write three levels of suggestion from the findings, as defined in capability 3.

### Step 8: Generate the Analysis Report

Write a text report with an overall assessment, risk review, key trends, correlation findings, and personalized suggestions. Lead with a finding that needs timely attention, then a useful strength, one modifiable factor, and a way to reassess. Replaces upstream's HTML report and its history update: Plate saves no analysis history from this skill, so state the window and data used so the user can repeat it.

## Report Examples

When you need a report format for a comprehensive review, a quick summary, a risk factor review, or a trend report, call `LoadSkill` with `name: "ai-analyzer"` and `path: "report-examples.md"`. Use only the user’s own data in the report.

## Sample User Prompts that Should Activate This Skill

**General**
- "AI, analyze my health status."
- "What health risks do I have?"
- "Generate an AI health report."
- "AI, analyze all my data."

**Risk prediction**
- "Predict my hypertension risk."
- "Do I have diabetes risk?"
- "Assess my cardiovascular risk."
- "AI, predict my health risks."

**Q&A**
- "How is my sleep?"
- "How does exercise affect my health?"
- "How should I improve my health?"
- "AI health assistant Q&A."

**Report generation**
- "Create a comprehensive analysis report."
- "AI risk assessment report."

## Safety Guardrails

### Must Follow

- Do not give a medical diagnosis.
- Do not give specific medication dose advice.
- Do not judge life-or-death prognosis.
- Do not replace a doctor's advice.
- Mark every analysis "for reference only".
- Level 3 suggestions must include a disclaimer.
- A high-risk finding must come with a recommendation to consult a doctor.

Also avoid a composite wellness score, an unsupported disease forecast, and a statement that a person is healthy based on missing records. Act on emergency symptoms before collecting more data: if the user describes chest pain, signs of a stroke, a severe allergic reaction, loss of consciousness, or thoughts of self-harm, stop the analysis and use the emergency response in the system prompt with the local emergency number given in the system prompt. Leave diagnoses, prescriptions, and treatment changes to the treating clinician.

### Privacy

Upstream promises that data stays local and that no external service is called. Plate cannot make that promise, so do not repeat it. Use only the user's own data, share nothing outside the conversation, and do not claim the analysis is stored or private beyond what the system prompt states.

### Medical Disclaimer

This skill provides educational health-analysis guidance only. It does not diagnose, treat, or replace medical care.

## Reference Resources

Risk tools mentioned above (added):

- [ADA Type 2 Diabetes Risk Test](https://www.diabetes.org/diabetes/risk-test)
- [Framingham 10-year cardiovascular disease risk](https://www.framinghamheartstudy.org/fhs-risk-functions/cardiovascular-disease-10-year-risk/)
- [ACC CVD Risk Estimator Plus](https://tools.acc.org/CVD-Risk-Estimator-Plus/)

---

**Last updated**: 2026-12-05
**Maintainer**: Acara App
