---
name: fitness-analyzer
description: Review workout frequency, strength, cardio performance, training load, recovery, and fitness milestones, then use the user's goals to plan the next training block.
license: MIT
metadata:
    source: https://github.com/huifer/WellAlly-health/tree/main/.claude/skills/fitness-analyzer
allowed-tools: get_user_profile health_specialist fitness_specialist
---

# Fitness Analyzer

Use this skill for practical, evidence-based exercise review. It should behave like a careful fitness analyst: it reads the training record honestly, compares like with like, flags the signals that belong with a clinician, and keeps recommendations general and achievable instead of prescribing exercise as medicine.

The skill analyzes workout volume, frequency, intensity, habits, and progress, and relates them to weight, blood pressure, glucose, mood, and sleep. It should help users understand what is changing, what to adjust next, and when a heart-rate, blood-pressure, overtraining, or weight-loss signal should be escalated to a clinician.

> **Data origin in Plate.** Workouts, exercise minutes, distance, heart rate, active energy, steps, and cardio fitness (VO2 max) originate from Apple HealthKit via the Plate Health Sync feature. Treat Health Sync data as the authoritative time series; Altani can also record an exercise entry (type and duration only) with `log_health_entry`. Plate does not store sets, repetitions, loads, perceived effort, or joint range of motion, so those come only from the user. Always pull data through the Plate tools listed below — do not assume any value the user has not just confirmed or that did not come from a tool result this turn.

## When to Use This Skill

Use this skill when the user asks for:

- exercise trend analysis
- exercise progress tracking, such as running, strength, endurance, or flexibility
- exercise habit analysis
- correlation of exercise with weight, blood pressure, glucose, mood, or sleep
- personalized exercise suggestions

## Core Capabilities

### 1. Exercise trend analysis

Analyze how exercise volume, frequency, and intensity change over time, and identify what is improving or needs adjusting.

**Analysis dimensions**
- exercise volume trend (duration, distance, calories)
- exercise frequency trend (exercise days per week)
- intensity distribution change (share of low, moderate, and high intensity)
- change in exercise type preference

**Outputs**
- trend direction (improving / stable / declining)
- size of the change and the percentage change
- trend significance
- improvement suggestions

**Counting volume**
- Count distinct sessions, active days, total minutes, and distance per sport per week. Identify breaks, usual times, and the mix of cardio, strength, and recovery.
- A watch workout and its component samples can represent the same session. Count each session once.
- A day with no workout record can be a rest day or a day the device was not worn. Do not treat missing wear time as rest.

**Linear regression trend**
- Model the metric as `y = a + b x`, where y is the exercise metric (duration, calories, distance, and so on), x is time, a is the intercept, and b is the slope (the direction and speed of the trend).
- `b > 0` is a rising trend, `b < 0` is a falling trend, and `b` close to 0 is stable.

**Energy estimate (MET)**
- `calories burned = MET x body weight (kg) x time (hours)`
- Use the device-reported active energy from Health Sync when it exists. Treat the MET formula as a rough estimate for sessions without it.

| Activity | MET |
|---|---|
| Walking (3-5 km/h) | 3.5-5 |
| Jogging (8 km/h) | 8 |
| Running (10 km/h) | 10 |
| Swimming | 6-10 |
| Cycling (leisure) | 4 |
| Strength training | 5 |
| Yoga | 3 |

### 2. Exercise progress tracking

Track progress in specific kinds of exercise and quantify the fitness effect.

**Supported progress tracking**
- **Running progress**: pace improvement, distance increase, heart-rate improvement
- **Strength training progress**: weight increase, volume increase, RPE change
- **Endurance progress**: longer duration, longer distance
- **Flexibility progress**: improved joint range of motion

**Outputs**
- start value versus current value
- percentage improvement
- a progress summary in a table rather than a chart
- milestones achieved

**Pace**
- `pace = exercise duration / distance`, in min/km or min/mile. Example: 30 minutes for 5 km gives 30 / 5 = 6 min/km.
- Calculate pace as moving minutes divided by distance in one stated unit. Use total minutes divided by total distance for a combined pace.
- Compare like with like: similar terrain, elevation, conditions, and effort. Compare heart rate at a similar pace, or pace at a similar heart rate. If heart rate cannot be matched to the run, say so instead of comparing unlike efforts.

**Strength**
- Compare the same lift, technique, and range of motion.
- Session volume for a lift is the sum of repetitions x load across the sets with known loads. Give the actual load and repetitions as well.
- Do not combine machines, and do not compare total tonnage across different exercises as a strength gain.

**Milestones**
- Record milestones such as a first 5 km run, a first 10 km run, or a pace breakthrough. Identify a repeatable benchmark and the upcoming milestone.

### 3. Exercise habit analysis

Identify the user's exercise habits and patterns.

**Analysis content**
- usual exercise time (morning, afternoon, evening)
- frequency pattern (days per week)
- exercise type preference
- rest-day distribution
- exercise consistency score

**Outputs**
- habit summary
- consistency score (0 to 100)
- optimization suggestions
- habit-formation suggestions

No formula is given for the consistency score. If you report one, say how you calculated it and treat it as a rough summary.

### 4. Correlation analysis

Analyze how exercise relates to other health indicators.

**Supported correlations**
- **Exercise and weight**: exercise energy expenditure versus weight change
- **Exercise and blood pressure**: long-term effect of exercise on blood pressure
- **Exercise and glucose**: effect of exercise on glucose control
- **Exercise and mood or sleep**: effect of exercise on mood and sleep

**Outputs**
- correlation coefficient (-1 to 1)
- correlation strength (weak / moderate / strong)
- statistical significance
- interpretation, stated as an association; observational, self-logged data cannot establish causation
- practical suggestions

**Pearson correlation coefficient**
- `r = sum[(xi - mean of x) x (yi - mean of y)] / sqrt[sum (xi - mean of x)^2 x sum (yi - mean of y)^2]`
- Range: `-1 <= r <= 1`. `r = 1` is a perfect positive correlation, `r = -1` is a perfect negative correlation, and `r = 0` is no linear correlation.
- Strength: `|r| < 0.3` is weak, `0.3 <= |r| < 0.7` is moderate, and `|r| >= 0.7` is strong.
- Measurements for health associations, such as activity and blood pressure, need to come from comparable times.
- Plate has no statistics tool. Ask `health_specialist` to calculate from the daily values the tools returned, state how many paired days were used, and call the figures approximate. With too few paired days, describe the pattern in words instead of quoting `r`.

### 5. Personalized recommendations

Generate personalized exercise suggestions from the user's data.

**Recommendation types**
- **Frequency**: whether to increase or reduce exercise frequency
- **Intensity**: intensity adjustments
- **Type**: exercise types worth trying
- **Timing**: the best time to exercise
- **Recovery**: rest and recovery suggestions

**Basis**
- WHO, ACSM, and AHA exercise guidelines
- the user's exercise history
- the user's health status
- the user's fitness goals

To plan the next training block, use the user's goals, available days, recent tolerable load, rest, and any event date to separate work weeks from recovery weeks. When the user wants a program, ask `fitness_specialist` for a routine and give it the actual findings and restrictions.

## Where to Get the Data

Use the records returned by Plate and information the user provides. Identify gaps explicitly.

Call `get_user_profile` directly. Delegate health records to `health_specialist` and fitness goals and routines to `fitness_specialist`. Specialists cannot call `get_user_profile`, so include the date range, metric and relevant profile facts in each task.

| What you need | Plate upstream | Tool to call | Notes |
|---|---|---|---|
| Profile (age, sex, height, weight, conditions, medications) | manual onboarding + profile edits | `get_user_profile` | Request the smallest relevant section: `biometrics` for body size and `safety` for conditions and medications, which may carry clinician-set exercise limits. |
| Workouts (type, duration, start time, distance) | Apple HealthKit via **Health Sync** (workouts, exercise minutes, distance) + chat-logged exercise entries | `get_health_summary`, `get_health_data` (`type: "exercise"` for workouts and exercise minutes, `type: "distance"` for walking and running distance) | A chat-logged entry holds only the exercise type and duration. Ask for cycling or swimming distance by name. Count each session once. |
| Calories burned | Apple HealthKit via **Health Sync** (active energy) | `get_health_summary` (`type: "active_energy"`) | Prefer the device value over the MET estimate. |
| Heart rate (exercise, resting, at a given pace) | Apple HealthKit via **Health Sync** | `get_health_summary`, `get_health_data` (`type: "heart_rate"`) | Needed for the heart-rate flags below and for heart rate at a similar pace. |
| Cardio fitness (VO2 max) | Apple HealthKit via **Health Sync** (device estimate) | `get_health_summary` | Report it as the device's estimate. This skill has no VO2 max formula, so do not derive it from heart-rate averages or pace. |
| Strength log (exercises, sets, repetitions, load), perceived effort (RPE), soreness, joint range of motion | not stored by Plate | ask the user | Use only the figures the user states and mark them as user-reported. These cannot be logged. |
| Fitness goals | profile + goal store | `get_fitness_goals`, via `fitness_specialist` | Reconcile the stated goal with what the data show. |
| Weight, BMI, body composition | Apple HealthKit via **Health Sync** + manual | `get_health_summary`, `get_health_data` | For the exercise and weight correlation and the rapid weight-loss flag. |
| Blood pressure | Apple HealthKit via **Health Sync** + manual | `get_health_summary`, `get_health_data` | For the correlation and the blood-pressure flags. |
| Glucose | Apple HealthKit (CGM) via **Health Sync** + manual | `get_health_summary`, `get_health_data` | For the exercise and glucose correlation. |
| Sleep, mood and stress | Apple HealthKit via **Health Sync** + daily check-ins | `get_health_summary`, `get_health_data` | For the exercise and mood or sleep correlation. |
| Workout programs and wellness routines | routine builders | `suggest_workout_routine`, `suggest_wellness_routine`, via `fitness_specialist` | Give the specialist the actual findings and restrictions. |

If a tool call returns no data over the requested window, say so explicitly and ask the user whether to widen the window or continue with what is available — never extrapolate from missing data.

## Workflow

### Step 1: Clarify the scope

Determine:

- the analysis type: trend, progress, habits, correlation, or recommendations
- the time frame, for example the last 3 months
- the sport, the user's experience, constraints, and goal

If something critical is missing, ask for the one most important item first.

### Step 2: Read the data

Call `get_user_profile` for the relevant biometrics and conditions. Ask `health_specialist` for dated workouts, durations, distances, and any available heart-rate data over the chosen window. For a correlation, include the related stream in the same task: weight, blood pressure, glucose, sleep, or mood. Use `fitness_specialist` for fitness goals and structured workout plans.

### Step 3: Check data quality

- Completeness: check that the required fields exist.
- Plausibility: check that the values fall in a reasonable range.
- Time consistency: check that the timestamps make sense.
- Duplicates: detect and handle duplicate records, such as a watch workout and its component samples.

### Step 4: Analyze

Apply the capability that matches the question. Compare like with like, label estimates as estimates, and state how many days or sessions each figure covers.

### Step 5: Screen for flags

Run the checks under Flags for review and escalation before giving advice. If one appears, lead with it.

### Step 6: Generate recommendations and the report

Label each recommendation with its tier (Level 1, 2, or 3). Follow the report formats in the examples file.

## Report Examples

When you need a report format for exercise trends, correlations, or running progress, call `LoadSkill` with `name: "fitness-analyzer"` and `path: "report-examples.md"`. Use only the user’s own data in the report.

## Sample User Prompts that Should Activate This Skill

- "Show my exercise trends over the last three months."
- "How is my running progress?"
- "Am I getting faster, and is my heart rate improving?"
- "How consistent are my workouts?"
- "Does exercise affect my blood pressure?"
- "Is exercise helping my weight, glucose, mood, or sleep?"
- "Is my training intensity balanced?"
- "What should I change to keep improving?"

## Safety Guardrails

### This skill can help with

- exercise data statistics and analysis
- trend identification and summary
- correlation calculation and interpretation
- general exercise suggestions

### This skill must not do

- diagnose disease
- assess exercise risk
- design specific exercise prescriptions
- diagnose or treat exercise injuries
- use estimated calories, heart-rate zones, or a load ratio to certify fitness or injury risk
- recommend an unsupervised maximal-effort test

### Flags for review and escalation

Check for these during every analysis. They are prompts for review and escalation, not diagnoses. When one appears, say so plainly, do not interpret it medically, and recommend that the user discuss it with a clinician. If chest pain or signs of a stroke come with it, use the emergency response in the system prompt.

**Heart rate**
- exercise heart rate above 95% of maximum heart rate
- resting heart rate above 100 bpm

**Blood pressure**
- systolic blood pressure at or above 180 mmHg
- diastolic blood pressure at or above 110 mmHg

**Signs of overtraining**
- 7 consecutive days of high-intensity exercise
- exercise that keeps feeling worse (RPE above 17)

**Rapid weight loss**
- weight loss above 1 kg per week, which may be unhealthy

Applying the flags:

- Use the user's known or measured maximum heart rate. No formula is given for estimating it, so if you must estimate, label it as an estimate.
- RPE above 17 only applies to a rating scale that runs above 17. Check which scale the user's ratings use before applying this flag.

### Recommendation tiers

- **Level 1: general advice** — based on WHO and ACSM guidelines; suitable for the general population.
- **Level 2: reference advice** — based on the user's data; combine it with the person's circumstances.
- **Level 3: medical advice** — involves disease management and needs a doctor's confirmation. Exercise advice tied to a condition such as high blood pressure belongs here. Never advise changing prescribed treatment.

### Other constraints

- Keep clinician-set limits, and include warm-up and cool-down in exercise plans.
- Acute chest pain, fainting, or severe unusual breathlessness during exercise takes priority over training analysis. Stop the analysis and use the emergency response in the system prompt with the local emergency number given there.

### Medical disclaimer

This skill provides educational fitness guidance only. It does not diagnose, treat, or replace medical care.

## Reference Resources

- [WHO guidelines on physical activity and sedentary behaviour](https://www.who.int/publications/i/item/9789240015128)
- [ACSM physical activity guidelines](https://acsm.org/education-resources/trending-topics-resources/physical-activity-guidelines/)
- [AHA recommendations for physical activity in adults](https://www.heart.org/en/healthy-living/fitness/fitness-basics/aha-recs-for-physical-activity-in-adults)

---

**Last updated**: 2026-12-05
**Maintainer**: Acara App
