---
name: rehabilitation-analyzer
description: Review clinician-directed physical or occupational therapy progress using functional assessments, pain response, home exercise adherence, goals, and recovery milestones.
license: MIT
metadata:
    source: https://github.com/huifer/WellAlly-health/tree/main/.claude/skills/rehabilitation-analyzer
allowed-tools: get_user_profile health_specialist
---

# Rehabilitation Analyzer

Use this skill to review progress in clinician-directed rehabilitation. It should behave like a careful rehabilitation-data analyst: organized, conservative, and clear that the treating clinician or therapist decides loading, phase changes, restrictions and clearance.

The skill analyzes functional measures (range of motion, strength, balance), pain patterns, training adherence, goals and rehabilitation phase. It should help users see what is improving, what has stalled or is getting worse, and what to bring to the next appointment, and it should say when a change needs a clinician rather than more analysis.

> **Data origin in Plate.** Most biometric, activity, sleep, and mobility data in Plate originates from Apple HealthKit via the Plate Health Sync feature. Treat Health Sync data as the authoritative time series; manual log entries fill gaps. Plate has no rehabilitation tracker: range-of-motion, strength, balance, pain and phase information comes from the user and their therapy notes. Always pull data through the Plate tools listed below — do not assume any value the user has not just confirmed or that did not come from a tool result this turn.

## Core Principles

- All rehabilitation plans follow the guidance of the treating clinician or therapist. This skill organizes the data and never replaces that guidance.
- Regular professional assessment is the key to rehabilitation success. Use the analysis to prepare for it.
- Base every result on the user's real data. Never alter recorded values or fill gaps with guesses.
- Compare like with like: the same joint, side, movement, test, position and method.
- Keep personal health information strictly confidential.
- Suggestions are for reference only and do not replace professional judgment.

## When to Use This Skill

Use this skill when the user asks for:

- a rehabilitation progress review or report
- a functional improvement trend, such as range of motion, strength or balance over time
- pain pattern or pain trigger analysis
- a goal achievement review
- a rehabilitation phase review or readiness for the next phase
- a training adherence review
- how rehabilitation relates to daily activity, sleep or pain-medicine use
- help deciding what to track when starting rehabilitation after an injury or surgery

## Core Capabilities

### 1. Rehabilitation progress analysis

Assess functional improvement trends and rehabilitation effect. A full review has six modules:

1. rehabilitation progress analysis: functional improvement trends and rehabilitation effect
2. functional improvement curve: change in range of motion, strength, balance and similar measures over time
3. pain pattern recognition: pain-score trends and triggers
4. goal achievement rate: completion of rehabilitation goals
5. rehabilitation phase analysis: progress in the current phase and readiness for a phase change
6. training adherence: how fully the training plan is being carried out

**Overall rating**
- Summarize overall progress as excellent, good, fair, or needs improvement.
- This rating has no fixed cutoffs. Name the facts it rests on instead of inventing a threshold.
- Alongside it report rehabilitation duration (days and week), sessions completed, adherence percentage and current phase progress.

### 2. Functional improvement tracking

Track functional measures as a dated timeline in text, for example each range-of-motion reading with its date and the change since the last one, rather than a drawn curve.

**Range of motion (ROM)**
- analyze ROM measurements at different time points
- calculate the improvement rate in degrees per week
- identify plateaus or regression
- estimate the time to reach the target ROM (see the goal forecast in capability 5)
- compare against the target range

**Muscle strength**
- track strength grade changes (manual muscle testing, MMT, scores)
- identify strength improvement patterns
- compare the recovery speed of different muscle groups
- assess strength imbalance

**Balance function**
- balance test score trend
- improvement in single-leg stance time
- balance stability
- change in fall risk, as judged by the clinician rather than inferred here

**Compare like assessments**

| Measure | What to compare |
|---|---|
| Range of motion | Same joint, side, movement, position and active/passive method. Report change in degrees and distance to the prescribed target. |
| Strength | Same test and muscle group. Report manual muscle testing grades as ordinal steps. For measured force, retain units. |
| Balance and mobility | Same test, aid and level of assistance. Shorter Timed Up and Go time and longer walking distance measure different outcomes. |
| Everyday function | Identify the activity, distance or duration, pain and assistance needed, such as stairs with a rail or dressing independently. |

**Improvement rate**
- `improvement rate = (current value - baseline value) / time interval`
- With three or more observations, a least-squares line through the points can describe the trend. With two, report the change between visits only.
- Use dates for the baseline and the latest observation. Look for repeated observations under similar conditions before suggesting a plateau or a rate of improvement.
- Use a published meaningful-change threshold only for the same instrument and applicable population.

**Improvement patterns**
- Linear improvement: steady, continuous improvement
- Stepwise improvement: rapid improvement after a plateau
- Plateau: improvement has stalled
- Regression: function is declining, which needs attention and a message to the clinical team

### 3. Pain pattern recognition

Analyze how pain changes and what it is linked to.

**Pain timeline**
- morning pain trend
- pain trend after activity
- patterns of pain getting worse or easing
- link between pain and training intensity

**Pain triggers**
- link between specific exercises and pain
- correlation between training intensity and pain
- link between activity type and pain
- effect of time factors on pain

**Moving average and trend rule**
- `7-day moving average pain = sum of the last 7 days of pain / 7`
- Improving: pain score falls by 20% or more
- Stable: pain score changes by less than 20%
- Worsening: pain score rises by 20% or more
- Name the comparison used, such as the baseline or the previous 7-day average. For example, a fall from 5/10 to 2/10 is a 3-point, 60% improvement.

**Keep the symptom picture complete**
- Compare rest, activity, immediate post-exercise and next-day pain on the same scale.
- Record swelling, fatigue, instability and loss of function in the user's words.
- Identify exercises followed by repeated symptom increases.
- Keep changes in daily workload and sleep in view.

### 4. Training adherence evaluation

Analyze how fully the training plan is being carried out.

**Adherence formulas**
- `adherence = (actual training sessions / planned training sessions) x 100%`
- `overall adherence = (actual training days / planned training days) x 100%`
- `adherence by training type = (completed of that type / planned of that type) x 100%`
- State whether sessions or training days are being counted.

**Dimensions**
- weekly adherence
- monthly adherence
- overall adherence
- adherence by training type

**Adherence rating**

| Rating | Adherence |
|---|---|
| Excellent | `>= 90%` |
| Good | `75% to 89%` |
| Fair | `60% to 74%` |
| Needs improvement | `< 60%` |

**Counting rules**
- State the counts behind each percentage.
- Account separately for clinician-directed holds, modified sessions and missing logs.
- Step counts alone cannot establish completion of a prescribed exercise.
- Analyze the reasons for missed training when the user gives them.

### 5. Goal achievement evaluation

Track each rehabilitation goal against its own criterion.

**Goal progress**
- calculate the completion percentage for each goal
- estimate the time to reach each goal
- identify lagging goals
- offer goal adjustment suggestions, framed as questions for the therapist
- mark each functional milestone met, in progress or unknown against its own criterion

**Goal-attainment forecast**
- `predicted date = current date + ((target value - current value) / improvement rate)`
- Factors to weigh: the recent improvement rate, plateau history and training adherence.
- Give a conditional estimate only when repeated measurements support it. It is a planning estimate and not a recovery prognosis, and the therapist sets targets and timelines.

### 6. Rehabilitation phase analysis

Assess where the user is in the plan and what the current phase still needs.

**Current phase**
- how many of the phase goals are met
- whether the user appears ready for the next phase
- phase transition suggestions, which belong to the therapist

**Readiness score**
- `readiness = (phase goals achieved / total phase goals) x 100%`
- `80% or more`: this points toward moving to the next phase, so raise it with the therapist, who decides
- `60% to 79%`: a move may be considered, with caution, and only with the therapist's agreement
- `below 60%`: this points toward continuing the current phase
- Report the criteria still needed for the next phase and one specific question for the therapist. The treating team decides phase changes.

### 7. Correlation with other health data

Relate rehabilitation to other tracked data, as associations only. Self-tracked data cannot establish cause and effect.

**Rehabilitation and activity**
- rehabilitation training and recovery of exercise capacity
- rehabilitation training intensity and heart-rate changes
- functional improvement and the amount of daily activity

**Rehabilitation and sleep**
- training intensity and sleep quality
- pain level and sleep duration
- sleep needs during the recovery period

**Rehabilitation and medication**
- pain-reliever use trend, as reported or logged
- medication use and training intensity
- pain control and medication adherence
- Describe patterns only. Any change to a medicine is a decision for the prescriber.

## Typical inputs

Plate has no rehabilitation tracker. These are the fields a review normally needs. Collect them from the user and their therapy notes, and mark any that are missing.

**Rehabilitation record**
- user profile and basic rehabilitation information
- rehabilitation goals list
- exercise log
- functional assessments
- phase progression records
- pain diary
- summary statistics

**Daily log**
- daily training summary
- exercise session details
- pain entries
- assessments
- daily notes

## Where to Get the Data

Use the records returned by Plate and information the user provides. Identify gaps explicitly.

Call `get_user_profile` directly. Delegate dated health records and goals to `health_specialist`. Include the date range, metric and relevant profile facts in each task.

| What you need | Plate upstream | Tool to call | Notes |
|---|---|---|---|
| Rehabilitation context (body region and side, injury or procedure date, current phase, clinician-set restrictions, planned sessions) | the user and their therapy notes | ask the user | Plate does not store these. Ask for the details that change the analysis. |
| Profile (age, sex, conditions, medications, saved goals) | manual onboarding + profile edits | `get_user_profile` | Request the smallest relevant section, such as `safety` for conditions and medications or `goals` for saved goals. |
| Range of motion, strength grades, balance and function tests | therapist-recorded values the user shares | ask the user | Plate has no field for these. Use only values the user states, with date, side, position and method. |
| Pain scores, swelling, fatigue and instability notes | the user's pain diary or chat | ask the user | Plate has no pain log. Use only what the user reports. |
| Completed exercise sessions (type, duration) | manual log entries + Apple HealthKit workouts via **Health Sync** | `get_health_data` with `type: "exercise"` | A logged exercise has a type and duration but no field for sets, repetitions or pain. Treat days without entries as logging gaps. |
| Daily activity (steps, flights climbed, exercise minutes) and mobility metrics (walking speed, walking asymmetry, step length, double-support percentage, stair speed, six-minute walk distance) | Apple HealthKit via **Health Sync** | `get_health_summary` (daily aggregates), `get_health_data` (specific entries) | Context only. These are phone and watch estimates, not therapist-measured tests, so never substitute them for range of motion, strength or balance results. |
| Sleep | Apple HealthKit via **Health Sync** + chat check-ins | `get_health_summary`, `get_health_data` | For the sleep and pain comparison. Days without sleep data are gaps, not zero. |
| Medications, including pain relievers as logged | manual records + Health Sync (where supported) | `get_health_data` (medication-typed entries); `get_user_profile` for the static medication list | Describe use over time only. Starting, stopping or changing a medicine is for the prescriber. |
| General health goals | profile + goal store | `get_health_goals`, `get_user_profile` (`goals`) | Therapist-set rehabilitation goals are not stored in Plate. Ask the user for them. |

If a tool call returns no data over the requested window, say so explicitly and ask the user whether to widen the window or continue with what is available — never extrapolate from missing data.

**Missing rehabilitation data.** Plate has no range-of-motion, strength-grade, balance-test, pain or phase fields. Include these only when the user supplies them with dates, and never infer them from Health Sync activity data.

**Minimum data.** Do not produce a trend report from fewer than 3 functional assessments or 10 days of training records. Show the values received, say how many assessments and days of records there are, and suggest continuing to record.

## Workflow

### Step 1: Establish the plan and read the data

Identify the body region and side, injury or procedure date, current therapy phase, clinician-set restrictions, planned sessions and the functional task that matters to the user. Use their therapy measurements, exercise log and stated goals.

Call `get_user_profile` for relevant conditions, medications and saved goals. When broader activity or sleep could explain a change, ask `health_specialist` for that dated context. Step counts alone cannot establish completion of a prescribed exercise.

Validate the data before analyzing it:
- confirm which inputs exist and that dates and units are consistent
- check that there are enough data points: at least 3 functional assessments or 10 days of training records
- if not, stop and explain what is needed, as in the minimum data rule above

### Step 2: Analyze functional trends

For each measure, list the dated observations, then calculate the change from baseline, the rate per week where three or more observations support it, the pattern (linear, stepwise, plateau or regression) and the distance to the target. Compare ROM, strength and balance only under matching conditions.

### Step 3: Analyze pain patterns

Calculate the 7-day moving average and classify the trend with the 20% rule. Then look at timing (morning, after activity, at rest) and at triggers: which exercises, intensities, activities and times of day go with higher pain. Note swelling, fatigue, instability and loss of function in the user's words.

### Step 4: Calculate training adherence

Calculate weekly, monthly and overall adherence and adherence by training type. State the counts, separate holds, modified sessions and missing logs, and rate the result with the adherence table.

### Step 5: Assess goal achievement

Calculate each goal's completion percentage, group goals as achieved, in progress or lagging, and forecast the date only where repeated measurements support it. Offer adjustments as questions for the therapist.

### Step 6: Evaluate the rehabilitation phase

Count the phase goals met, calculate readiness, and report the criteria still needed for the next phase. Present the readiness result as input for the therapist, who decides on any phase change.

### Step 7: Generate the report

Include:

1. rehabilitation progress summary
2. functional improvement trend
3. pain control
4. training adherence evaluation
5. goal achievement evaluation
6. phase progress and readiness
7. personalized suggestions: training suggestions, goal adjustment suggestions, phase transition suggestions and precautions, all within the treating team's plan
8. next assessment: date and focus

Close with the data gaps and one specific question for the therapist.

## Report Examples

When you need a report format for a full rehabilitation review, a brief summary, range-of-motion or pain trends, adherence, goals and phase readiness, correlations, or an insufficient-data reply, call `LoadSkill` with `name: "rehabilitation-analyzer"` and `path: "report-examples.md"`. Use only the user’s own data in the report.

## Sample User Prompts that Should Activate This Skill

- "How is my rehab going?"
- "Can you analyze my rehabilitation progress over the last month?"
- "Show me my knee range-of-motion trend."
- "What patterns do you see in my pain?"
- "Make me a rehab progress report I can bring to my physio."
- "Am I ready for the next phase of my rehab?"
- "How consistent have I been with my home exercises?"
- "Is my sleep affecting my pain and recovery?"
- "I'm starting rehab after ACL surgery. What should I keep track of?"

A message that only records a session, such as "I did straight leg raises, 3 sets of 15, pain 2 out of 10", does not need a full analysis. Acknowledge it, and note that a logged exercise has a type and duration but no field for sets, repetitions or pain scores.

## Safety Guardrails

### This skill can help with

- data analysis and trend recognition
- progress tracking and goal management
- general rehabilitation suggestions that stay within the treating clinician's plan
- reminders to seek professional rehabilitation care
- summarizing the training and assessment data the user provides into a progress report

### This skill must not do

- provide specific rehabilitation exercise prescriptions
- replace the therapist's professional guidance
- diagnose injuries or complications
- adjust the rehabilitation phase plan
- predict a recovery prognosis timeline
- handle acute pain or injury
- change loading, restrictions or clearance set by the treating team

### Stop and seek care

- Pain above 4/10: seek prompt medical evaluation.
- Any worsening pain or functional regression, such as a pain trend that rises by 20% or more or falling range of motion, strength or balance: seek prompt medical attention and tell the treating team.
- New weakness, rapidly increasing swelling, wound drainage or fever: contact the treating team promptly.
- Current chest pain or sudden shortness of breath: this takes priority over the exercise review. Lead with the emergency response and the local emergency number given in the system prompt.
- Acute pain or a new injury: do not coach or analyze. The user needs timely clinical assessment.

### Important reminders

- All rehabilitation training plans should follow the therapist's guidance.
- Any pain increase or functional regression should lead to timely medical attention.
- Regular professional assessment is the key to rehabilitation success.
- The skill's suggestions are for reference only and do not replace professional judgment.

### Medical disclaimer

This skill provides educational rehabilitation data review only. It does not diagnose, treat, or replace the care of the treating clinician or therapist.

---

**Last updated**: 2026-12-05
**Maintainer**: Acara App
