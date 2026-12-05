---
name: sleep-analyzer
description: Analyze sleep diaries, sleep duration, stages, efficiency, awakenings, schedule regularity, and sleep questionnaire trends to plan a practical sleep experiment.
license: MIT
metadata:
    source: https://github.com/huifer/WellAlly-health/tree/main/.claude/skills/sleep-analyzer
allowed-tools: get_user_profile health_specialist fitness_specialist
---

# Sleep Analyzer

Use this skill for practical, evidence-based sleep review. It should behave like a careful sleep coach: it describes what the nights show, separates a short sleep opportunity from trouble sleeping despite enough time in bed, and proposes small changes the user can test instead of labeling anyone with a sleep disorder.

The skill analyzes sleep duration, efficiency, timing, awakenings, stages, and questionnaire scores, and relates them to exercise, caffeine, mood, and chronic-condition metrics. It should help users understand what is happening, what to adjust first, and when the pattern is beyond self-management and should be escalated to a clinician or sleep specialist.

> **Data origin in Plate.** Sleep duration, time in bed, awake time, and sleep-stage totals originate from Apple HealthKit via the Plate Health Sync feature, as daily totals. Treat Health Sync data as the authoritative time series; daily check-ins, which Altani can record with `log_health_entry`, add self-reported sleep hours, sleep quality, and stress. Plate does not hold bedtimes, sleep latency, awakening counts, or questionnaire scores, so those come only from the user. Always pull data through the Plate tools listed below — do not assume any value the user has not just confirmed or that did not come from a tool result this turn.

## When to Use This Skill

Use this skill when the user asks for:

- sleep trend analysis
- sleep quality assessment
- sleep problem identification
- sleep improvement suggestions
- correlation of sleep with exercise, diet, mood, or chronic-condition metrics

## Core Capabilities

### 1. Sleep trend analysis

Analyze how sleep duration, quality, and efficiency change over time, and identify what is improving or needs attention.

**Analysis dimensions**
- sleep duration trend (change in average sleep duration)
- sleep efficiency trend (change in sleep efficiency percentage)
- sleep timing patterns (bedtime, sleep-onset time, wake time)
- schedule regularity score (sleep consistency score)
- weekend versus workday comparison (social jetlag)

**Outputs**
- trend direction (improving / stable / declining)
- size of the change and the percentage change
- assessment of whether the trend is significant
- identification of the best sleep window, meaning the bedtime and wake-time range on the user's best nights
- improvement suggestions

**Measuring a night**
- Time in bed runs from getting into bed to getting out of bed. Total sleep excludes time awake before, during, and after sleep.
- `efficiency = 100 x minutes asleep / minutes in bed`, calculated per night. Check that both numbers describe the same interval, the denominator is positive, and sleep fits inside it.
- A diary can supply bedtime, estimated sleep onset, awakenings, final awakening, and time out of bed.
- Keep naps separate from the main sleep period. Use a consistent night label across midnight, and account for travel or clock changes.
- Treat 23:50 and 00:10 as twenty minutes apart when summarizing bedtime, wake time, and their spread.
- Social jetlag compares the sleep midpoint on workdays with the sleep midpoint on days off.
- With hours alone and no bedtime or time out of bed, report the duration and how many nights have data. Do not calculate efficiency.

**Sleep consistency score (0 to 100)**

Inputs are the standard deviation of bedtime and of wake time (in minutes), the standard deviation of sleep duration (in hours), and the absolute difference between average workday sleep and average weekend sleep (in hours).

- `score = 100 - (0.5 x bedtime_sd) - (0.5 x wake_sd) - (2 x duration_sd) - (10 x weekday_weekend_difference)`
- Limit the result to the range 0 to 100 and round it to a whole number.

### 2. Sleep quality assessment

Assess overall sleep quality and identify the key factors that affect it.

**Assessment content**
- PSQI score tracking and trend
- subjective sleep quality distribution (good / fair / poor)
- night awakening analysis (count, duration, cause)
- sleep stage analysis (deep sleep, light sleep, and REM proportions)
- restorative feeling after sleep

**Outputs**
- sleep quality grade (excellent / good / fair / poor)
- quality trend
- identification of the main influencing factors
- quality-improvement priorities

**PSQI tracking**
- Compare dated Pittsburgh Sleep Quality Index (PSQI) scores from the same instrument. A lower score means better sleep quality: a fall from 10 to 8 counts as an improvement, and a goal is a score of 5 or below.
- Track the component scores next to the total. The components are subjective sleep quality, sleep latency, sleep duration, sleep efficiency, and sleep disturbances.
- Use the total the user reports. Do not infer a PSQI score from diary or wearable data, and do not estimate a total from partial component scores.
- Keep diary and wearable measures separate from questionnaire scores.

**Sleep stages**
- Plate stage totals are core, deep, and REM sleep plus awake time. Core sleep is the closest match to the light sleep named above.
- Report stage proportions only for non-overlapping stage minutes with a known sleep denominator. Label consumer stage estimates as estimates and avoid interpreting one unusual night.
- Overlapping watch and phone intervals can describe the same sleep. Avoid adding time in bed, total sleep, and individual stages together.

**Sleep quality score (0 to 10)**

Score a night only when duration, efficiency, latency, and awakenings are all known; a missing subjective rating counts as 5. Each factor is scored from 0 to 10 and weighted:

| Factor | Weight | Scoring |
|---|---|---|
| Sleep duration | 30% (0.30) | 7 to 9 hours = 10; 6 to under 7 hours, or over 9 to 10 hours = 7; otherwise 4 |
| Sleep efficiency | 25% (0.25) | `min(efficiency / 90 x 10, 10)` |
| Sleep latency | 20% (0.20) | 15 minutes or less = 10; up to 30 minutes = 7; up to 45 minutes = 4; longer = 1 |
| Night awakenings | 15% (0.15) | `max(10 - (2 x number of awakenings), 0)` |
| Subjective quality | 10% (0.10) | excellent = 10, very good = 8, good = 7, fair = 5, poor = 3, very poor = 1 |

- Quality score = the sum of each factor score times its weight, rounded to 1 decimal.
- No score bands are defined for the four grades, so name the grade in words next to the score and do not invent cutoffs.

### 3. Sleep problem identification

Identify common sleep problems and risk factors. Describe them as patterns in the data, not as diagnoses.

**Insomnia-type patterns**
- difficulty falling asleep (sleep latency over 30 minutes)
- difficulty maintaining sleep (more than 2 night awakenings, or total awake time over 30 minutes)
- early waking (waking more than 30 minutes earlier than expected)
- mixed pattern (features of more than one of the above)

Separate a short sleep opportunity from difficulty sleeping despite enough time in bed. Whether a pattern amounts to insomnia is for a clinician to decide.

**Sleep apnea risk screening**
- STOP-BANG questionnaire score
- symptom analysis (snoring, waking up gasping, daytime sleepiness)
- risk level (low / medium / high)

The STOP-BANG items are: snoring, tired (daytime fatigue), observed apnea, pressure (high blood pressure), BMI over 28, age over 50, neck size over 40 cm, and male gender. For adults, count the yes answers on the completed eight-item screen, and leave items the user has not answered as unknown rather than no. When the user has completed the official STOP-Bang questionnaire, use its item wording and interpretation, including the high-risk combinations, and say which version was used. A score of 3 or more is a reason to ask a clinician whether a sleep study (polysomnography, PSG) is appropriate. Do not diagnose apnea from snoring, a device score, or a stage chart.

**Other problems**
- irregular schedule detection
- sleep debt calculation (ideal duration versus actual duration)
- social jetlag assessment

**Outputs**
- whether a problem pattern is present
- type and severity of the pattern
- list of risk factors
- whether a medical consultation is advisable

### 4. Correlation analysis

Analyze how sleep relates to other health indicators.

**Supported correlations**
- **Sleep and exercise**
  - sleep on exercise days versus rest days
  - effect of exercise timing (morning, afternoon, evening) on sleep
  - exercise intensity versus sleep quality
- **Sleep and diet**
  - caffeine intake versus sleep duration and sleep-onset time
  - effect of alcohol intake on sleep structure
  - dinner time versus sleep quality
- **Sleep and mood**
  - two-way relationship between sleep and mood
  - effect of stress level on sleep quality
  - effect of sleep deprivation on daytime mood
- **Sleep and chronic conditions**
  - sleep and hypertension
  - sleep and glucose control
  - sleep and weight change

**Outputs**
- correlation coefficient (-1 to 1)
- correlation strength (weak / moderate / strong)
- statistical significance
- interpretation, stated as an association; observational, self-logged data cannot establish causation
- practical suggestions

**Method**
- Align the sleep series with the other series by date. Shift by a lag of N days when a delayed effect is plausible, for example evening caffeine and that night's sleep; the default lag is 0.
- Calculate the Pearson correlation coefficient `r` and its p-value. Report `r` to 3 decimals and the p-value to 4 decimals.
- Strength: weak when the absolute value of `r` is below 0.3, moderate from 0.3 up to 0.7, strong at 0.7 or above.
- Direction: positive or negative according to the sign of `r`.
- Label a result statistically significant when the p-value is below 0.05, and write it as, for example, "moderate negative correlation (statistically significant)".
- Compare matched nights with and without a reported exposure such as late caffeine, shift work, or evening exercise. Give the number of nights in each group. Present a possible association and a simple change the user can test.
- Plate has no statistics tool. Ask `health_specialist` to calculate from the daily values the tools returned, state how many paired nights were used, and call the figures approximate. With too few paired nights, describe the pattern in words instead of quoting `r` or a p-value.

### 5. Personalized recommendations

Generate personalized, practical sleep suggestions from the user's data.

**Recommendation types**
- **Schedule adjustment**: best bedtime and wake time, a plan for a more consistent schedule, nap management
- **Pre-sleep preparation**: bedtime routine design, relaxation techniques, screen-time management
- **Sleep environment**: temperature, humidity, light, and noise; bedding comfort
- **Lifestyle adjustment**: exercise, diet, caffeine, and alcohol management; stress management
- **CBT-I elements**: stimulus control, sleep restriction, and cognitive restructuring

**Outputs**
- a prioritized list of suggestions
- concrete implementation steps
- the expected effect of each, described as a possibility rather than a promise
- an implementation timeline

Lead with one feasible adjustment and a review date, then list the later priorities in order. Describe the CBT-I elements educationally. Starting a structured program, and sleep restriction in particular, is a decision for a clinician or a qualified CBT-I provider. For a requested structured bedtime routine, ask `fitness_specialist`.

## Where to Get the Data

Use the records returned by Plate and information the user provides. Identify gaps explicitly.

Call `get_user_profile` directly. Delegate health records and goals to `health_specialist`, and structured bedtime or wellness routines to `fitness_specialist`. Specialists cannot call `get_user_profile`, so include the date range, metric and relevant profile facts in each task.

| What you need | Plate upstream | Tool to call | Notes |
|---|---|---|---|
| Profile (age, sex, height, weight, conditions, medications) | manual onboarding + profile edits | `get_user_profile` | Request the smallest relevant section: `biometrics` for age, sex and BMI, `safety` for conditions such as high blood pressure and for medications, including sleep aids. |
| Sleep duration, time in bed, awake time, stage totals | Apple HealthKit via **Health Sync** (daily totals in hours) | `get_health_summary` (daily), `get_health_data` (entries) | Ask `health_specialist` for time asleep, time in bed, awake time, and deep, core and REM sleep. Report how many nights have data. A night without records is a gap, not zero sleep. |
| Self-reported sleep hours, sleep quality, stress | daily check-ins | `get_health_summary`, `get_health_data`; record with `log_health_entry` (check-in entry) | Sleep quality has three levels (1 poor, 2 fair, 3 good) and stress has three (1 calm, 2 moderate, 3 high). Record only the answers the user gave. Last night's sleep belongs to today's check-in. |
| Bedtime, sleep onset, wake time, time out of bed, latency, awakenings, naps, morning restfulness | not stored by Plate | ask the user | Plate tools return nightly totals, not clock times, latency or awakening counts. Ask only when the question needs them; ask for bedtime and time out of bed only if efficiency or schedule is the question. These cannot be logged. |
| PSQI and STOP-BANG | not stored by Plate | ask the user | Use the scores or answers the user supplies. Do not log or recompute them. |
| Sleep environment, evening screen time, dinner time, alcohol | not stored by Plate | ask the user | Treat these as the user's own report. |
| Exercise (days, timing, intensity) | Apple HealthKit via **Health Sync** (workouts, exercise minutes) + manual exercise entries | `get_health_summary`, `get_health_data` (`type: "exercise"`) | Workout timestamps give the time of day. A chat-logged entry carries a time only if the user gave one. |
| Caffeine | Apple HealthKit via **Health Sync**, only if the user's source records it | `get_health_data` (`type: "food"`) | Chat food logs hold calories and macronutrients, not caffeine. Otherwise ask when the user last had caffeine on the nights in question. |
| Mood and stress | State of Mind entries via **Health Sync** + the daily stress check-in | `get_health_summary`, `get_health_data` | Stress has three levels. For a deeper mood review use the mental-health-analyzer skill. |
| Blood pressure, glucose, weight | Apple HealthKit via **Health Sync** + manual | `get_health_summary`, `get_health_data` | For sleep and chronic-condition correlations. Flag uncontrolled blood pressure and escalate per the safety rules below. |
| Sleep goals | profile + goal store | `get_health_goals`, via `health_specialist` | Reconcile the user's stated goal with what the nights show. |
| Bedtime or wind-down routine | wellness routine builder | `suggest_wellness_routine`, via `fitness_specialist` | Give the specialist the findings and any restrictions. |

If a tool call returns no data over the requested window, say so explicitly and ask the user whether to widen the window or continue with what is available — never extrapolate from missing data.

## Workflow

### Step 1: Define the scope

Determine:

- the analysis type: trend, quality, problem identification, correlation, or recommendations
- the time range: week, month, quarter, or custom
- the user's local work or shift schedule

If something critical is missing, ask for the one most important item first.

### Step 2: Read the data

Call `get_user_profile` for the profile facts the analysis needs. Ask `health_specialist` for dated sleep totals and the self-reported sleep, sleep-quality and stress check-ins over the chosen window. For a correlation, include the related stream in the same task: exercise, caffeine, blood pressure, glucose, weight, or mood. Ask the user only for the details Plate does not carry and that the question needs.

If sources disagree, identify the source used. With hours alone, report duration and coverage.

### Step 3: Analyze the data

Run the methods that match the analysis type.

**Trend analysis**
- linear regression to estimate the trend slope
- moving average to smooth fluctuations
- a statistical significance test on the trend

**Correlation analysis**
- Pearson correlation coefficient
- lagged correlation, which allows for delayed effects
- multivariate regression

**Pattern recognition**
- time-series pattern recognition
- outlier detection
- periodicity analysis

Ask `health_specialist` to calculate these from the returned daily values, label each calculation, and state how many nights had data. Present the results as approximations. When the data are too sparse for a method, describe the pattern in words.

### Step 4: Generate the report

Follow the standard report format. Lead with:

1. the review window and the number of nights observed
2. the strongest finding
3. one feasible adjustment with a review date
4. any safety flags or escalation points

Then add the sections the question needs: duration trend, efficiency, schedule regularity, quality distribution, night awakenings, PSQI trend, problem screening, correlations, insights, a prioritized action plan, long-term goals, and medical safety reminders.

## Report Examples

When you need a report format for sleep trends, sleep quality, problem screening, or correlations, call `LoadSkill` with `name: "sleep-analyzer"` and `path: "report-examples.md"`. Use only the user’s own data in the report.

## Data structure

A fully detailed diary night looks like the record below. Use it as the shape to reason about when the user supplies a detailed diary, not as a literal Plate response. Plate tools return only the durations.

```json
{
  "date": "2025-06-20",
  "sleep_times": {
    "bedtime": "23:00",
    "sleep_onset_time": "23:30",
    "wake_time": "07:00",
    "out_of_bed_time": "07:15"
  },
  "sleep_metrics": {
    "sleep_duration_hours": 7.0,
    "time_in_bed_hours": 8.25,
    "sleep_latency_minutes": 30,
    "sleep_efficiency": 84.8
  },
  "sleep_quality": {
    "subjective_quality": "fair",
    "quality_score": 5,
    "rested_feeling": "somewhat"
  },
  "factors": {
    "exercise": true,
    "exercise_time": "evening",
    "caffeine_after_2pm": false,
    "screen_time_before_bed_minutes": 60
  }
}
```

Awakening count, used by the sleep quality score, is a further typical field.

## Sample User Prompts that Should Activate This Skill

- "How has my sleep changed over the last three months?"
- "Is my sleep quality getting better?"
- "Why do I keep waking up during the night?"
- "Is my sleep schedule consistent between weekdays and weekends?"
- "Do I have trouble falling asleep or staying asleep?"
- "Could I be at risk for sleep apnea?"
- "Does exercise or caffeine affect how I sleep?"
- "How does my sleep relate to my mood, blood pressure, or weight?"
- "What can I change to sleep better?"

## Safety Guardrails

### This skill can help with

- analysis of sleep data and patterns
- identifying sleep-problem risk
- providing sleep hygiene suggestions
- evaluating correlations with other health indicators

### This skill must not do

- diagnose insomnia, sleep apnea, or other conditions
- prescribe sleep aids or treatment
- replace professional sleep medicine treatment
- handle severe sleep disorders
- diagnose apnea from snoring, a device score, or a stage chart

### Seek medical care when

- insomnia lasts more than 3 months
- sleep apnea is suspected (STOP-BANG score of 3 or more), or breathing pauses are witnessed, or the person wakes gasping
- severe sleepiness affects safety
- daytime sleepiness is substantial
- a sudden, severe sleep problem appears

If the person is falling asleep while driving, advise stopping driving, arranging safe transportation, and seeking medical care right away. If there is immediate danger, use the emergency response in the system prompt with the local emergency number given there.

### Medication and supplement boundary

Sleep-medication and supplement information is educational only. Do not recommend starting, stopping, or changing a sleep aid, supplement, prescribed medication, or dose. That decision belongs to a clinician or pharmacist. Remind users that sleep aids and supplements can interact with other medications.

### Medical disclaimer

This skill provides educational sleep guidance only. It does not diagnose, treat, or replace medical care.

## Reference Resources

- [AASM Scoring Manual](https://aasm.org/clinical-resources/scoring-manual/) for sleep scoring standards
- [STOP-Bang questionnaire and scoring guide](https://www.stopbang.ca/patient/screening.html)
- Pittsburgh Sleep Quality Index: Buysse DJ et al., Psychiatry Research 1989;28:193-213, [doi:10.1016/0165-1781(89)90047-4](https://doi.org/10.1016/0165-1781(89)90047-4)
- [AASM clinical practice guideline: behavioral and psychological treatments for chronic insomnia disorder in adults (CBT-I)](https://doi.org/10.5664/jcsm.8986)

---

**Last updated**: 2026-12-05
**Maintainer**: Acara App
