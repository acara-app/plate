---
name: health-trend-analyzer
description: Analyze longitudinal changes, change points, and associations in dated vitals, symptoms, labs, medication logs, sleep, or activity across comparable time windows.
license: MIT
metadata:
    source: https://github.com/huifer/WellAlly-health/tree/main/.claude/skills/health-trend-analyzer
allowed-tools: get_user_profile health_specialist
---

# Health Trend Analyzer

Use this skill to analyze trends and patterns in a person's health data over a period of time. It answers what changed, when it changed, how reliable the finding is, and whether two measures move together. It should behave like a careful health-data analyst: it reports what the records show and how much data supports it, and it never presents a screening signal as a diagnosis.

The skill covers five dimensions: weight and BMI, symptom patterns, medication adherence, lab-result trends, and mood and sleep. It compares time windows, measures associations between dimensions, detects change points, and raises flags that are worth discussing with a clinician. It should help users see what is improving, what is stable, what needs attention, and what to track or discuss next.

> **Data origin in Plate.** Most biometric, activity, sleep, blood-pressure, glucose, and nutrition data in Plate originates from Apple HealthKit via the Plate Health Sync feature. Treat Health Sync data as the authoritative time series; manual log entries fill gaps. Plate has no structured symptom log, no lab-report records, and no 1 to 10 mood score, so those exist only when the user shares them in the conversation. Always pull data through the Plate tools listed below — do not assume any value the user has not just confirmed or that did not come from a tool result this turn.

## Core Principles

- Analyze only what was recorded. Do not speculate, infer, or fill in values that are missing.
- Name the data source, the date range, the unit, and the number of days or readings behind every finding.
- Compare like with like: the same measure, unit, time of day, device or method, and window length.
- Treat every trend, correlation, and risk flag as a screening signal for review, never as a diagnosis or a prognosis.
- Associations in self-tracked data do not establish cause and effect, including whether a treatment worked.
- Symptoms and emergency-level readings take priority over averages.
- Keep three reference points apart and say which one each comparison uses: a clinical reference range, a target set by the user's own clinician, and the user's personal baseline.
- Lead with the most consequential change, and keep the main finding readable in plain text.

## When to Use This Skill

Use this skill when the user asks for:

- a summary of what has changed in their health over a period of time
- the trend in weight or BMI
- symptom patterns, frequency changes, or possible triggers
- medication adherence, or whether a treatment seems to be working
- changes in lab results or other measured indicators
- mood and sleep trends
- whether two measures move together
- early signs of decline, or confirmation that something is improving

For calorie targets, BMR or TDEE, and plateau coaching, use `weightloss-analyzer`. For validated mood or anxiety questionnaires, use `mental-health-analyzer`.

**Time range**
- Default: analyze the past 3 months.
- Supported: "past 1 month", "past 6 months", "past 1 year".
- Supported: "from January 2025 to now", "last 90 days".

**Which analysis fits the question**

| User question | Analysis focus | Main output |
|---|---|---|
| "How has my health changed over the past 3 months?" | Comprehensive analysis | Full report covering every dimension that has data |
| "Why do I always get headaches?" | Symptom patterns | Symptom frequency, triggers, trend, suggestions |
| "Is my blood pressure medication working?" | Medication effect | Blood-pressure change, adherence, improvement assessment |
| "Am I losing weight?" | Weight trend | Weight and BMI change, pace analysis, suggestions |
| "What is the relationship between my mood and my sleep?" | Correlation | Correlation coefficients, pattern recognition, suggestions |

**Trigger keywords**
- General: health trend, health change, health status, body change; analyze, summarize, evaluate, review; past X months, recently, trend.
- Dimension: weight, BMI, weight loss, getting heavier or thinner; symptom, headache, not feeling well; medication effect, medication use, adherence; lab, checkup, indicators; mood, feelings, sleep; related, relationship, influence.
- Analysis type: pattern, regularity, frequency; trend, change, rising or falling; correlation, association, influence; effective, effect, improvement.

## Core Capabilities

### 1. Multi-dimensional trend analysis

Analyze every dimension the question needs. For a general review, cover each dimension that has data and name the ones that do not.

**Weight and BMI trend**
- Extract the weight history and calculate the BMI change. Use the BMI that Plate returns when it is present. Otherwise calculate `BMI = weight_kg / (height_m ^ 2)`.
- Identify the trend direction (rising, falling, or stable) and evaluate the size of the change.
- Report the starting and current values, the total change in absolute terms and as a percentage, and the average change per week.
- Split a long window into months to show whether the pace is changing, for example a loss that slows month after month.
- Name the BMI standard behind any category label such as "normal range".
- A weight change of more than 10% within the window is a flag for review (see section 4).

**Symptom patterns**
- Count how often each symptom occurs and identify the most frequent ones.
- Analyze time patterns: weekdays versus weekends, time of day, and counts month over month.
- Describe severity (mild, moderate, severe) and average duration.
- Look for triggers the user recorded, such as stress, short sleep, or going a long time without eating, and for relationships with other series.
- Compare the count with the previous period of the same length, for example 12 headaches against 16.

**Medication adherence**
- `adherence = doses taken / doses planned x 100`, rounded to a whole percent, overall and for each medication.
- Find missed-dose patterns by time of day, by weekday, and by any reason the user noted.
- Evaluate room for improvement. The adherence target is 90% or higher, and adherence below 70% is flagged.
- For "is it working?" questions, anchor before and after windows to the confirmed start date and report the change in readings or symptoms as an association, not proof.

**Lab-result trends**
- Track each indicator across the reports the user shares.
- Compare each value with the reference range printed on that report, identify improvement or worsening, and flag abnormal values.
- A value that moves toward its reference range counts as improving. A value that moves away counts as worsening.

**Mood and sleep**
- Relate the mood score to sleep duration and to stress.
- Identify mood fluctuation patterns, including runs of low or high days and how much sleep surrounded them.
- Detect the stress level and assess the mental-health trend as a pattern in the records, not a diagnosis.

### 2. Correlation analysis

Use this to find out whether two series move together.

- **Medication and symptoms:** whether a new medication is associated with a change in symptoms.
- **Lifestyle impact:** how diet and sleep relate to symptoms and mood.
- **Treatment effect:** whether a treatment is followed by improvement. This is an association, not an effect estimate.
- **Cycle and symptoms:** cycle-related patterns in women's health tracking, only when the user has cycle records and wants them included.

Typical pairs:
- medication start date against symptom frequency
- sleep duration against mood score
- weight change against diet records
- exercise volume against mood state

**Methods**
- Pearson correlation for continuous variables.
- Spearman correlation for ordinal variables.
- Cross-correlation for time series where one series may lead the other.

**Strength of a correlation coefficient `r`**

| Value | Label |
|---|---|
| `r > 0.7` | Strong positive |
| `0.4 < r <= 0.7` | Moderate positive |
| `0.2 < r <= 0.4` | Weak positive |
| `-0.2 <= r <= 0.2` | No correlation |
| `-0.4 <= r < -0.2` | Weak negative |
| `-0.7 <= r < -0.4` | Moderate negative |
| `r < -0.7` | Strong negative |

**Significance:** p below 0.05 is significant, p below 0.1 is marginal, and anything else is not significant. Exact p-values need the Student t distribution, so show the t statistic and the degrees of freedom and say so when a p-value is not calculated.

**Rules**
- Pair observations on matching days or on an explicitly justified lag, and give the number of pairs.
- A correlation between two separately averaged windows does not describe a day-to-day association.
- Do not report a coefficient from fewer than the minimum number of pairs, or when a series is constant. Describe the observations instead.
- A shared trend, a weekly cycle, or trying many lags and keeping the strongest can create a misleading association.

### 3. Change detection

- **Significant changes:** rapid weight change, new symptoms, medication changes.
- **Deterioration patterns:** early identification of a decline in health.
- **Improvement identification:** highlight the positive changes too.
- **Threshold alerts:** warn when a value approaches a dangerous level, such as BMI extremes (below 18.5, above 28, above 30) or a radiation dose above the safe limit that the user's clinician or report states.

**Methods**
- Change-point detection: CUSUM, and a sliding-window t test.
- Outlier detection: the IQR rule, and percentile bounds.
- Typical findings: a sudden weight drop, a sudden rise in symptoms.

A flagged change point counts only when at least 2 consecutive data points support it. Show the dates on both sides, comparable window summaries, and whether the change persisted. Inspect an isolated extreme, a change of device or logging schedule, and a gap in the data before calling it a trend.

### 4. Predictive insights

These are flags for review, not diagnoses or forecasts.

**Risk assessment**

| Signal | Rule | Severity |
|---|---|---|
| Low BMI | BMI below 18.5 | Moderate |
| High BMI | BMI above 28 | Moderate, and high when BMI is above 30 |
| Rapid weight change | Absolute percent change above 10% over the window | High |
| Frequent symptom | Average monthly count above 10 | High |
| Low medication adherence | Adherence below 70% | Moderate |

The average monthly count is the total count divided by the number of months in the window. The default 3-month window gives a divisor of 3.

**Early warnings**

| Signal | Rule | Urgency |
|---|---|---|
| Rapid weight loss | Percent change below -10% | High |
| Rising symptom frequency | Frequency trend is increasing | Moderate |
| Lab indicator worsening | Trend is worsening and the value is abnormal | High |

Persistent low mood is another early warning. There is no numeric rule for it, so describe the pattern and suggest support. If mood records or the conversation point to thoughts of self-harm, treat it as an emergency (see Safety Guardrails).

**Preventive suggestions**
- Weight trend decreasing: low priority, "weight management is going well, continue the current approach". Do not say this when the loss is also flagged as rapid or unintentional.
- Symptom trend decreasing: low priority, "symptom frequency is falling, continue the current care plan".
- Sleep-mood coefficient above 0.7: high priority, increasing sleep to 7 to 8 hours may improve mood. State that this is an association.
- Adherence-symptom coefficient below -0.6: high priority, improving adherence may reduce symptom episodes. State that this is an association.
- Poor adherence flagged: high priority, suggest a medication reminder on the user's own phone or a pill organizer, with a goal of adherence above 90%.
- Order the suggestions high, then moderate, then low priority.

**Outlook**
Describe what to monitor if the pattern continues. When a user asks for a projection, state the observed rate, the horizon, and the conditions under which it would fail. Sparse, irregular, or shifting data support a descriptive comparison only.

### 5. Analysis methods and how to calculate in chat

**Methods**
- Time-series analysis: trend detection by linear regression, seasonality analysis, outlier detection.
- Correlation: Pearson (continuous variables), Spearman (ordinal variables), cross-correlation (time series).
- Change points: CUSUM, a sliding-window t test, and Bayesian change-point detection. No procedure is specified for the Bayesian method, so do not claim to have run it.
- Statistical measures: mean, median, and standard deviation; percentiles (25%, 50%, 75%); rate of change, both sequential (against the previous period) and year over year (against the same period a year earlier).

For formulas, parameters, thresholds, and worked examples, call `LoadSkill` with `name: "health-trend-analyzer"` and `path: "algorithms.md"`.

**Which method for which data**

| Data type | Method | Output |
|---|---|---|
| Weight or BMI trend | Linear regression | Slope, R squared, direction |
| Symptom frequency | Descriptive statistics | Counts, percentages |
| Medication adherence | Percentage calculation | Adherence % |
| Continuous variable correlation | Pearson | Coefficient |
| Ordinal variable correlation | Spearman | Coefficient |
| Time-series pattern | Time-series decomposition | Trend, seasonal, residual |
| Change detection | CUSUM or t test | List of change points |
| Extreme values | IQR rule | List of outliers |

**Which method for how much data**

| Data volume | Method | Caution |
|---|---|---|
| Fewer than 5 points | Descriptive statistics | No trend analysis |
| 5 to 20 points | Linear regression, moving average | Trend reliability is limited |
| 20 to 60 points | Linear regression, correlation analysis | Preliminary analysis is possible |
| More than 60 points | All methods | Results are reliable |

**Accuracy standards**
- Trend detection: R squared above 0.5 is a reliable trend.
- Correlation: p below 0.05 is statistically significant.
- Change points: at least 2 consecutive data points must support the change.

**How calculations work in chat.** You cannot run code, open files, or call a statistics library. Calculate by hand from the dated values that tools returned this turn. Show the inputs, the formula, and the result, and state how many days or readings each result rests on. A calculated figure is your calculation from returned values, not a new measurement. When a series is too long to calculate reliably in chat, ask `health_specialist` for aggregated daily summaries over the same window and calculate from those. If a method needs more data than exists, say so instead of approximating.

## Where to Get the Data

Use the records returned by Plate and information the user provides. Identify gaps explicitly.

Call `get_user_profile` directly. Delegate health records and goals to `health_specialist`. Include the date range, metric, daily statistic and relevant profile facts in each task, because specialists cannot call `get_user_profile`.

| What you need | Plate upstream | Tool to call | Notes |
|---|---|---|---|
| Profile and baseline context (age, sex, height, weight, BMI, conditions, medications, allergies) | manual onboarding + profile edits | `get_user_profile` | Request the smallest relevant section, such as `biometrics` for measurements, `goals` for target weight, or `safety` for allergies, conditions and medications. |
| Weight, BMI, waist circumference, body-fat trend | Apple HealthKit via **Health Sync** + manual entries | `get_health_summary` (daily values), `get_health_data` (individual entries) | Ask for the daily value, its unit, and how many readings fed each day. |
| Blood pressure | Apple HealthKit via **Health Sync** + manual entries | `get_health_summary`, `get_health_data` | Systolic and diastolic arrive as separate series. Pair them by timestamp. Keep home and clinic readings apart. |
| Glucose | Apple HealthKit (CGM) via **Health Sync** + manual | `get_health_summary`, `get_health_data`, `get_meal_glucose_response` | Values arrive in the user's chosen unit. Keep fasting and post-meal readings apart. Ask `health_specialist` for observed responses to logged meals. |
| Sleep | Apple HealthKit via **Health Sync** + daily check-ins | `get_health_summary`, `get_health_data` | Check-ins hold self-reported sleep hours and a sleep quality score of 1 (poor), 2 (fair), or 3 (good). |
| Mood and stress | Daily check-ins; State of Mind entries from **Health Sync** where present | `get_health_summary`, `get_health_data` | Check-in stress uses 1 (calm), 2 (moderate), 3 (high). Plate has no 1 to 10 mood score, so use one only when the user shares a dated series. |
| Activity (steps, exercise minutes, workouts) | Apple HealthKit via **Health Sync** + manual entries | `get_health_summary`, `get_health_data` | Use for exercise-against-mood or weight comparisons. |
| Food intake (calories, protein, carbohydrate, fat) | synced and manually logged food entries | `get_health_summary` (food), `get_health_data` | Days without entries are logging gaps, not zero-calorie days. |
| Medication events | manual records + Health Sync (where supported) | `get_health_data` (medication-typed entries); `get_user_profile` for the static medication list | Plate does not hold the prescribed schedule. The planned-dose count must come from the user. An empty log cannot establish missed doses. |
| Menstrual cycle events | Apple HealthKit via **Health Sync** | `get_health_data` | Use only when the user has cycle records and wants them included. |
| Allergies | profile | `get_user_profile` (`safety`) | Annotate allergy risk when symptoms in the trend could be related. |
| Health goals | profile + goal store | `get_health_goals` | Reconcile the stated goal with what the data shows. |
| Symptom diary | the user, in the conversation | none | Plate has no structured symptom log. Use dated entries the user shares and label them user-supplied. |
| Lab results | the user, in the conversation | none | Plate does not import lab reports. Ask for the date, value, unit and reference range of each value. |
| Imaging or radiation dose | the user, in the conversation | none | Plate holds no radiation records. Use a dose limit only if the user's clinician or report states one. |

If a tool call returns no data over the requested window, say so explicitly and ask the user whether to widen the window or continue with what is available — never extrapolate from missing data.

**Data Plate does not hold.** Plate has no structured record of symptoms, mood scores from 1 to 10, lab reports, pregnancy or menopause tracking, hormone-therapy use, or radiation exposure. Use such information only when the user shares it in the conversation, and label it user-supplied. If the user is pregnant, treat that as a reason to involve a clinician rather than to interpret trends alone.

**Recording more data.** When a series is too thin to analyze, say what is missing. Altani can record readings that the user reports in chat: weight, blood pressure, glucose, insulin, medication, food, water, exercise, and sleep or stress check-ins. It cannot record symptoms or a mood score.

## Data quality

Check the data before interpreting it, and state the data quality in the answer whenever it limits the conclusion.

### Minimum data by analysis

| Analysis | Minimum | Recommended |
|---|---|---|
| Weight and BMI trend | 2 time points | 5 or more time points |
| Symptom patterns | 1 month of records | 3 months of records |
| Medication adherence | 2 weeks of records | 1 month of records |
| Lab-result trend | 2 reports | 3 or more reports |
| Mood and sleep correlation | 2 weeks of daily records | 1 month of records |
| Correlation analysis | 30 data points | 60 or more data points |

Two time points support only a before-and-after change. When two minimums in this skill disagree for the same statistic, such as 14 days for a mood and sleep correlation against 30 points for Pearson, apply the larger one and say which minimum you used. With fewer points, describe the observed values only.

### Record density and coverage

- Symptom record density is the number of records divided by the number of days in the window.
  - Excellent: density of 0.5 or more (at least 1 record every 2 days on average).
  - Good: 0.3 or more (at least 1 record every 3 days).
  - Fair: 0.1 or more (at least 1 record every 10 days).
  - Insufficient: below 0.1. Trend reliability is low.
- Symptom day coverage is the days with at least one symptom record divided by the days in the window: good at 0.3 or more, fair at 0.1 or more, poor below 0.1.
- Mood day coverage is the days with a mood record divided by the days in the window: good at 0.5 or more, fair at 0.3 or more, poor below 0.3.
- For any other series, report coverage as days with data out of days in the window. No rating bands exist for other series, so do not invent any.
- When data quality is fair, label the result: "Data quality: fair. The trend is for reference only."

### Missing data

| Situation | What to do |
|---|---|
| No profile, or no weight history | Skip the weight and BMI analysis and say no profile data was found. With only a current weight and BMI, report them as a single point. No trend is possible. |
| No symptom diary | Skip the symptom analysis and say there are no symptom records. Ask whether the user can share a dated diary. |
| Symptom records cover less than 1 month | Say so and recommend a longer record period. |
| No sleep hours alongside the mood records | Skip the sleep and mood correlation. |
| No stress ratings | Skip the stress and mood correlation. |
| Mood records on fewer than 30% of days | Say mood records are sparse and recommend daily records. |
| No diet records | Diet is optional. The other dimensions proceed. |
| No calorie data | Skip the diet and weight correlation. |
| Diet records on fewer than 20% of days | Say they are sparse and recommend logging each meal. |
| No medication records | Skip the adherence analysis. |
| Medication records cover less than 1 month | Say so and recommend a longer record period. |
| No lab results | Skip the lab analysis. |
| Only 1 lab report | Show the current value and say at least 2 reports are needed for a trend. |
| Lab reports less than 1 month apart | Note the short interval. A recheck every 3 to 6 months is the suggested default, but the clinician sets the real interval. |
| Cycle data | Use only when the user is tracking a cycle. Treat pregnancy and menopause information as user-supplied. |

### Cleaning

- **Date filter.** Keep records dated inside the window, with the start and end dates included. Use one time zone and one day boundary for every series.
- **Outlier screen.** A value more than 2 standard deviations from the series mean is a candidate for inspection. This screen uses the population standard deviation, which divides by n. Check the source, unit, symptoms, and repeat measurements before setting anything aside. The IQR and percentile rules in `algorithms.md` are the other screens.
- **Missing values.** A common cleaning step fills a gap by linear interpolation (the average of the previous and next recorded values, when both exist) or by forward fill (the most recent earlier value). Do not use filled values as measurements or in any calculation, because this skill forbids inferring missing information. Leave gaps visible and say when a gap prevented a method.

### Units, scales and daily values

- Carry the unit with every value, for example kg and cm for body measures, mmHg for blood pressure, mg/dL or mmol/L for glucose and lab chemistry, hours for sleep, and mSv for a radiation dose. Read the unit on each result. Never mix units within one series.
- When a user-supplied value could be in a different unit from the series, ask which unit it is before comparing. If you convert, state the factor you used.
- Keep scales apart and name the one in use: symptom severity (mild, moderate, severe, as levels 1 to 3); mood, energy and stress scores (1 to 10, where 10 is the best mood and the most stress); sleep quality categories (excellent, good, fair, poor); Plate check-in scores (1 to 3 for sleep quality and for stress).
- Medication status is taken, missed, skipped, or delayed. Count a dose as taken only when the record says so, and say how skipped and delayed doses were treated.
- Plate summarizes each metric per day with the statistic suited to it: a total for cumulative measures such as steps, active energy, nutrients, water and exercise minutes; an average with the minimum and maximum for point-in-time measures such as heart rate; the latest reading and a weighted average for slowly changing measures such as weight, glucose and blood pressure; a count for events such as medication doses, workouts and cycle events; a duration total for sleep. Name the statistic used and the number of readings behind each day.
- Individual records are capped. If a result is marked truncated, narrow the window or switch to daily summaries. Never treat a truncated list as complete.

### Typical fields by input

- Weight history: date, weight (kg), BMI, height (cm).
- Symptom diary: date, symptom name, severity, onset time, duration (hours or days), description, triggers, location, associated symptoms, relief factors.
- Mood and sleep: date and time, mood score, mood description, energy level and score, sleep quality, sleep hours, stress level and score, notes.
- Diet: meal type (breakfast, lunch, dinner, snack), meal time, foods with amount, unit, calories, protein, carbohydrate and fat, plus meal and daily totals.
- Medication: medication name, scheduled time and dose, actual time and dose, status, notes.
- Lab results: report date, indicator name, value, unit, reference range with lower and upper limits, status (normal, below range, above range), change since the previous report (improved, worsened, stable, new).
- Cycle: period start and end dates, cycle length, daily symptoms, mood, flow intensity.
- Pregnancy: start date, current week, weight gain, checkups. Menopause: symptoms, hormone-therapy use.
- Allergies: allergen, type, severity, current status. Radiation: exam date, exam type, dose, unit.

## Workflow

### Step 1: Determine the analysis time range

- Take the range from the user's request, or default to the past 3 months.
- Convert it to explicit start and end dates, and state them in the answer.

### Step 2: Read the data

- Call `get_user_profile` for the smallest relevant section of baseline context.
- Ask `health_specialist` for daily summaries across the window for the metrics that answer the question. Include the dates, units, the daily statistic wanted, and a request for the number of readings per day.
- Ask for individual readings only around a suspected change.
- Add what the user supplies: dated symptom diaries, mood scores, lab results with units and reference ranges, a prescribed medication schedule, imaging dose records.
- The sources to look for are weight and BMI history, symptom records, mood records, diet records, medication records, cycle information where applicable, allergies, and radiation records. The table above shows where each one lives.

### Step 3: Filter and align

- Keep only records dated inside the window.
- Separate unlike measurements, such as fasting and post-meal glucose, home and clinic blood pressure, or different laboratory assays.
- Compare device sources and measurement techniques.
- Keep gaps visible.

### Step 4: Analyze each dimension

**4.1 Weight and BMI trend**
- Extract the weight history.
- Calculate the BMI change.
- Identify the direction (rising, falling, stable).
- Evaluate the size of the change.

**4.2 Symptom patterns**
- Count symptom frequency.
- Identify the high-frequency symptoms.
- Analyze time patterns.
- Look for triggers.

**4.3 Medication adherence**
- Calculate the overall adherence rate.
- Analyze adherence for each medication.
- Identify missed-dose patterns.
- Evaluate suggestions for improvement.

**4.4 Lab results**
- Track the biochemical indicators across several reports.
- Compare each value with its reference range.
- Identify improvement and worsening.
- Flag abnormal indicators.

**4.5 Mood and sleep**
- Relate mood scores to sleep duration.
- Identify mood fluctuation patterns.
- Detect the stress level.
- Evaluate the mental-health trend.

For each dimension compare equal, relevant windows with similar coverage. Use a daily total for additive quantities and a typical reading for vitals. Give the dates, the number of days recorded, the starting and ending summary, and the absolute change with units. Use a percentage change only when the baseline is nonzero and the scale makes it meaningful.

### Step 5: Correlation analysis

Use the statistical methods in section 2 on paired observations. Apply them to these pairs:

- medication start date against symptom frequency
- sleep duration against mood score
- weight change against diet records
- exercise volume against mood state

Report the number of pairs, the direction and strength, other changes that happened at the same time, and the limits. Associations do not establish treatment effects.

### Step 6: Change detection

- Look for change points, for example a sudden weight drop or a sudden rise in symptoms.
- Check thresholds, for example BMI above 30, or a radiation dose above the safe limit stated by the clinician or report.
- Inspect an isolated extreme, a change of source, and a measurement gap before labeling a trend.

### Step 7: Generate insights

- Risk assessment: identify high-risk trends, such as rapid weight loss or frequent symptoms.
- Preventive suggestions: for example improve sleep, or improve medication adherence.
- Early warnings: for example rising symptom frequency, or persistently low mood.
- Use the rules in section 4 for thresholds, severity, and priority.

### Step 8: Present the report

Give the most consequential change first. The report has these parts:

1. Overall assessment: what is improving, what is stable, and what needs attention.
2. One block for each dimension that has data, with dates, units, and coverage.
3. Correlation analysis with strength labels and the number of pairs.
4. Risk assessment and suggestions: what to keep doing, what needs attention, and a follow-up plan.
5. Data used: the source, the window, and which dimensions had no data.
6. The disclaimer from the Safety Guardrails.

Keep the main finding readable in text. For a visual report, follow the current chat visual catalog and use a returned dataset for personal time-series charts when available. Otherwise use a compact dated table with units in the headings. Useful visuals, where the catalog supports them, are:

- overall assessment cards
- a weight and BMI line chart with two axes
- a symptom frequency bar chart, color-coded by high, medium, and low frequency
- an adherence gauge showing overall and per-medication adherence
- lab-result lines with reference lines
- a correlation heatmap
- a mood and sleep area chart with two axes

Offer a short dated summary that the user can take to a clinician.

## Report Examples

When you need a report format for a health trend overview, symptom patterns, medication effectiveness, a weight or BMI trend, or a correlation review, call `LoadSkill` with `name: "health-trend-analyzer"` and `path: "report-examples.md"`. Use only the user’s own data in the report.

## Sample User Prompts that Should Activate This Skill

- "How has my health changed over the past 3 months?"
- "Analyze my health trends."
- "What changes are there in my physical condition?"
- "Give me a summary of my health status."
- "What is the trend in my weight and BMI?"
- "Am I losing weight? Analyze my weight trend."
- "Why do I always get headaches? Analyze my symptom patterns."
- "How is my medication adherence?"
- "Is my blood pressure medication working? Analyze the effect."
- "What has changed in my lab results?"
- "How have my mood and sleep been trending?"
- "What are my symptoms related to?"
- "What is the relationship between my sleep and my mood?"

## Safety Guardrails

### This skill must not

- give a medical diagnosis, including naming a type of headache or a cause such as low blood sugar from a pattern alone
- give specific medication advice: starting, stopping, changing, dosing, or what to do about a missed dose
- judge whether someone will live or die, or give a prognosis
- say that a treatment worked or failed from a chart
- present an association as cause and effect
- present results without the disclaimer

### Information accuracy

- Analyze only the data that was recorded.
- Do not speculate or infer information that is missing.
- State the data source and the time range clearly.
- Recommendations should be reviewed by a medical professional.

### Privacy

- Use only the user's own records, from the Plate tools above and from what the user types in this conversation.
- Do not fold another person's data into the user's report.
- Do not look up or send the user's health data anywhere else.

### Error handling

**Missing data**
- No data: say so, ask whether to widen the window or continue with what is available, and suggest recording the missing data type if Plate can log it. Never extrapolate.
- Insufficient data: say "Insufficient data. At least 1 month of data is needed for a trend analysis."
- Narrow range: use the data that exists and say the record period should be longer for a more accurate trend.

**Analysis failure**
- A trend cannot be calculated: say "Unable to calculate a trend. There are not enough data points."
- A correlation cannot be calculated: say "Correlation analysis needs more data."
- A visual cannot be produced: give the same figures as a text report or a dated table.

### Red flags to surface

These are screening prompts for review with a clinician. They are not diagnoses.

- BMI below 18.5 (a low BMI may affect immunity)
- BMI above 28, or above 30 for a higher-severity flag (a high BMI raises chronic disease risk)
- a weight change of more than 10% within the window, in either direction (a loss of more than 10% is also an early warning)
- a symptom averaging more than 10 times a month
- medication adherence below 70%
- symptom frequency that is rising
- a lab indicator that is worsening and outside its reference range
- persistently low mood
- a radiation dose above the safe limit that the user's clinician or report states
- a persistent concerning change in any series

Emergency symptoms or readings take priority over averaging. If the user describes chest pain, signs of a stroke, a severe allergic reaction, loss of consciousness, thoughts of suicide, or extremely high or low blood sugar with symptoms, stop the analysis and follow the emergency response in the system prompt. Lead with the local emergency number given in the system prompt.

### Escalate to a clinician when

- a symptom averages more than 10 times a month, or has not improved or has worsened
- adherence has reached 90% and the readings still miss the target the clinician set, so that the clinician can review the plan
- weight loss is rapid or unintentional
- a lab indicator is worsening and abnormal
- low mood persists, in which case suggest professional counseling or support
- readings stay concerning across windows

### Recommendation limits

- General lifestyle suggestions are fine, for example sleep routine, stress management, regular meals, reminders, and activity.
- Anything about a medication belongs to the prescriber or pharmacist. Keep taking medication as prescribed unless the prescriber says otherwise, and do not take a double dose to make up for a missed one without asking.
- Use the target set by the user's clinician when one exists. The 140/90 mmHg figure in the examples is illustrative.
- When the answer interprets lab values or glucose readings, or touches on medication, end with the one-line medical note that the system prompt requires.

### Medical disclaimer

This analysis is for reference only. It does not diagnose, treat, or replace professional medical care. Please consult a clinician for professional advice.

---

**Last updated**: 2026-12-05
**Maintainer**: Acara App
