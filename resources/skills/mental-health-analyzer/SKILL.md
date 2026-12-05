---
name: mental-health-analyzer
description: Review mood diaries, triggers, coping strategies, therapy goals, and changes in PHQ-9 or GAD-7 screening scores alongside sleep, stress, and activity.
license: MIT
metadata:
    source: https://github.com/huifer/WellAlly-health/tree/main/.claude/skills/mental-health-analyzer
allowed-tools: get_user_profile health_specialist fitness_specialist
---

# Mental Health Analyzer

Use this skill for careful, supportive review of mood, stress, and screening data. It should behave like a calm, conservative wellbeing analyst: it describes patterns and changes in what the user reported or recorded, never diagnoses, and treats any sign of self-harm as more important than any report.

The skill helps users track their mental state, identify mood patterns, notice crisis warning signals, and refine their coping strategies. It reviews questionnaire scores the user supplies (PHQ-9, GAD-7, PSQI), mood diary entries, triggers, coping strategies, therapy progress, and warning signals, then relates them to the sleep, activity, nutrition, and chronic-condition data Plate holds. Acknowledge how the person is feeling in one sentence before the analysis, and do not try to act as their therapist.

> **Data origin in Plate.** Most sleep, activity, nutrition, heart-rate, blood-pressure, and glucose data in Plate originates from Apple HealthKit via the Plate Health Sync feature. Treat Health Sync data as the authoritative time series; manual stress and sleep check-ins fill gaps. Plate keeps no structured record of questionnaire scores, mood diaries, triggers, coping strategies, therapy records, or crisis plans, so those come only from what the user tells you in this conversation. Always pull recorded data through the Plate tools listed below — do not assume any value the user has not just confirmed or that did not come from a tool result this turn.

## Core Principles

- Handle crisis first: current thoughts of self-harm or any immediate danger come before every lookup, tally, and report.
- Treat scores, tallies, and patterns as screening of reported symptoms over a window, never as a diagnosis.
- Do not predict suicide risk or self-harm behavior, and do not assign a risk level from a questionnaire.
- Use only what the user reported or a tool returned this turn, and never reconstruct questionnaire answers from diary language.
- Keep a Plate stress check-in separate from a depression or anxiety questionnaire: they measure different things.
- Treat links between mood and sleep, activity, nutrition, or health conditions as associations, not causes.
- Leave diagnosis, medication, and therapy decisions to the user's clinician or therapist.

## When to Use This Skill

Use this skill when the user asks for:

- a trend in PHQ-9 or GAD-7 scores over time
- emotion pattern analysis from a mood diary
- triggers and the coping strategies that help
- a therapy progress or goal review
- a check of recent entries for crisis warning signals
- a mental health summary report
- how sleep, exercise, nutrition, or a chronic condition relates to mood or anxiety

## Core Capabilities

### 1. Screening trend analysis

Compare the same instrument across dated assessments and describe how reported symptoms are changing.

**Minimum data**
- at least `3` PHQ-9 or GAD-7 assessments, or `7` days of mood diary entries
- with less than that, describe what is available and do not call it a trend

**Typical inputs**
- instrument name, assessment date, and total score
- item responses, especially PHQ-9 item 9 (thoughts of self-harm)
- how much the problems affected daily functioning
- PSQI total and component scores, when the user has them

**Scoring a supplied screen**
- use the instrument name, date, and two-week reporting window
- accept a clearly labeled total within range (PHQ-9 `0 to 27`, GAD-7 `0 to 21`), or sum the nine PHQ-9 or seven GAD-7 item responses, each scored `0 to 3`
- ask for a missing or ambiguous answer before calculating the total
- keep functioning and the PHQ-9 safety item (item 9) visible separately from the total
- never reconstruct responses from diary language

**Score bands for reported symptoms**

| Screen | Bands |
|---|---|
| PHQ-9 | 0 to 4 minimal, 5 to 9 mild, 10 to 14 moderate, 15 to 19 moderately severe, 20 to 27 severe |
| GAD-7 | 0 to 4 minimal, 5 to 9 mild, 10 to 14 moderate, 15 to 21 severe |

On a trend view the severity boundaries sit at `5`, `10`, and `15`, and also at `20` for PHQ-9. Name the boundary a score crossed when it moves between ranges. A band is a symptom range, not a diagnosis. These instruments screen for symptom burden and require clinical interpretation.

**PHQ-9 depression score trend**
- analyze the scores at each assessment date
- calculate the rate of change in points per month: `rate = (later score - earlier score) / months between assessments`
- a positive rate means the score is rising, which means more reported symptoms
- identify changes in severity range (none, mild, moderate, severe)
- detect changes in item 9 (thoughts of self-harm)
- project the likely direction (improving, stable, or worsening) from the dated scores, as an outlook and not a forecast
- relate the change to treatment progress

**GAD-7 anxiety score trend**
- analyze the GAD-7 time series
- identify patterns of change in anxiety symptoms
- relate triggers to anxiety level
- evaluate how well coping approaches work
- project the likely direction of anxiety, as an outlook and not a forecast

**PSQI sleep quality and mental state**
- relate the PSQI score to PHQ-9 and GAD-7 scores
- look at how sleep disturbance affects mood
- look at how sleep improvement relates to improvement in mental state
- use the sleep-analyzer skill for PSQI scoring; this skill defines no PSQI score bands

**Severity change detection**
- identify an escalation in severity range (needs attention)
- identify a de-escalation in severity range (a positive signal)
- detect rapid worsening (`5 or more points per month`), which is a crisis warning
- detect rapid improvement and reinforce the strategies that appear to be working

**Reading the result**
- Compare the same instrument across dated assessments, in points.
- A single screen describes one window.
- A high or increasing total, or difficulty functioning, merits professional follow-up.

### 2. Emotion pattern recognition

Find the emotions, times of day, triggers, and coping approaches that shape the user's mood. Group diary entries by situation, time of day, and stated mood.

**Typical inputs**
- date and time of the entry
- primary emotion and its intensity (for example out of `10`)
- trigger or situation
- coping approach used and whether it helped
- any rating the user gave before and after the coping approach

**Common emotions**
- count the most frequent primary emotions (top `5`)
- calculate the average emotion intensity
- identify the distribution of emotions
- assess emotional diversity

**Time patterns**
- mood across the day (morning, midday, evening)
- mood across the week (Monday to Sunday)
- degree of fluctuation (variance or standard deviation)
- assess emotional stability

**Triggers**
- count the most frequent triggers (top `10`)
- calculate the average impact of each trigger
- identify priority triggers (high impact and high frequency)
- relate triggers to emotion types
- distinguish how often a trigger occurs from how intense the user rated it

**Coping effectiveness**
- calculate how effective each coping approach is (the share of uses that helped versus did not help)
- identify high-efficacy strategies (`> 80%` effective)
- identify low-efficacy strategies (`< 50%` effective)
- match coping approaches to emotion types
- pair a coping strategy with the person's before-and-after rating where available

**Reading the result**
- Count the days observed and give the number of comparable occasions behind each pattern.
- Consider shift patterns, illness, or missed entries before interpreting an association.

### 3. Psychotherapy progress tracking

Review progress toward the user's therapy goals using what the user reports. Describe changes over the treatment period; do not judge the treatment or advise changing it.

**Typical inputs**
- therapy type (for example CBT, psychodynamic, humanistic), frequency, sessions so far, and duration in months
- each goal with its baseline, current, and target values
- homework completion and quality
- the user's own rating of the therapeutic alliance and of mood before and after sessions

**Treatment goal achievement**
- calculate the completion percentage of each goal: `progress = (baseline - current) / (baseline - target)` for a score that should fall, or `progress = (current - baseline) / (target - baseline)` for a count that should rise
- assess symptom improvement (baseline, current, target)
- estimate the time to reach each goal from the pace so far, as a rough projection; if there has been no progress, say no date can be estimated
- identify lagging goals that may need adjusting, which is a question for the therapist

**Treatment process**
- session frequency and adherence
- homework completion rate and quality
- strength of the therapeutic alliance (the user's own rating of how well they work with their therapist)
- mood change before and after sessions

**Symptom improvement**
- change in PHQ-9 and GAD-7 from before treatment to now
- percentage of symptom reduction: `improvement = (baseline - current) / baseline`
- improvement in daily functioning
- change in quality of life

**Reading the result**
- Compare the user's stated goal, daily functioning, and strategies tried over the same period.
- Identify one strategy the person found helpful and one question for their next appointment.
- Any change to the treatment plan is for the therapist or prescriber to decide.

### 4. Crisis warning signal screen

**Priority: highest.** Run this screen before any report and put its result first in the report. It surfaces warning signals and sets how urgently to point the user toward human support. It does not predict suicide or self-harm, does not give the person a risk level, and does not replace an assessment by a qualified professional.

**Immediate danger comes first**
- Current thoughts of self-harm or suicide, a plan, intent, or any immediate danger reported in chat: stop here and use the full safety response from the system prompt, which opens with the local emergency number given there.
- Do not run a tally, a lookup, or a report first.
- Never write a hotline or emergency number from memory.

**Typical inputs**
- the PHQ-9 item 9 response
- the share of diary entries with high-intensity negative emotion, and the variance of the intensity ratings
- crisis warning signals the user reports
- the share of time spent alone
- the number of days per week that problems affect functioning

**Warning signal tally**

Add the points from the seven components below. The tally runs from `0` to `20` or more, and an improving trend can pull it below zero. The tier is read from the total. Score only what the user reported: a component that was not reported is unknown, not zero. State which components were scored.

**1. PHQ-9 item 9 (highest priority)**
- scored `2` (often): `+10`, which places the tally in the high tier directly
- scored `1` (sometimes): `+5`
- scored `0` (not at all): `+0`
- a score of `3` is not listed above; treat it like `2`, in line with the escalation rule for item 9 of `2` or more

**2. Rapid symptom worsening**
- rapid worsening (`5 or more points per month`): `+5`
- worsening (`2 to 4 points per month`): `+3`
- stable (`-1 to 1 points per month`): `+0`
- improving (`-2 points per month or lower`): `-2`
- a rate that falls between two listed ranges takes the higher-scoring range

**3. Share of high-intensity negative emotion**
- above `70%`: `+3`
- `50% to 70%`: `+2`
- below `50%`: `+0`
- state the intensity cutoff you used for "high intensity" on the user's own scale

**4. Emotional volatility**
- variance above `6` (large swings): `+2`
- variance `4 to 6` (moderate swings): `+1`
- variance below `4` (small swings): `+0`

**5. Crisis warning signals present**
- each warning signal present: `+2`

**6. Social withdrawal**
- severe (time alone above `80%`): `+3`
- moderate (time alone `50% to 80%`): `+2`
- mild or none: `+0`

**7. Functional impairment**
- severe (`5 or more days per week`): `+4`
- moderate (`3 to 4 days per week`): `+2`
- mild or none: `+0`

**Crisis warning signals**
- hopelessness
- social withdrawal
- extreme mood swings
- talk of death
- giving away possessions
- thoughts of self-harm
- suicidal thoughts
- substance misuse

**Warning tier from the total**
- high (`10 or more`): seek help immediately; follow the crisis-first rules in the safety guardrails
- medium (`5 to 9`): close attention; consider seeking care within `48 hours`
- low (`0 to 4`): continue monitoring and review at regular intervals

**Reading the tally**
- The tier sets how urgently to point toward human support. State it as what to do next, not as the person's risk of self-harm.
- A zero or negative total, a missing response, or an improving score cannot establish safety.
- A positive item 9 (any score above `0`) calls for a direct, supportive check on current safety and prompt human support, even when the total is low. Treat it as at least the medium tier, whatever the total.
- Suicidal thoughts, thoughts of self-harm, talk of death, and giving away possessions are never low-tier signals when they are current. The emergency rule applies whatever the tally says.
- If only a total was supplied, ask for the item 9 response. If it stays unknown, say that item 9 is unknown.
- Do not infer a warning signal, social withdrawal, or impairment from sleep, step, or activity data.

### 5. Sleep and mental health association

**Typical inputs**
- sleep duration and time of falling asleep
- sleep quality (PSQI from the user, or the Plate sleep-quality check-in)

**Association analysis**
- sleep duration versus PHQ-9 score
- sleep quality versus GAD-7 score
- insomnia symptoms versus emotional stability
- the time relationship between sleep improvement and improvement in mental state
- sleep disturbance types versus specific psychological symptoms

**Analysis output**
- correlation coefficient and statistical significance, only when computed from paired daily values and with the number of pairs stated; otherwise describe the pattern in words
- degree to which sleep affects mental state (high, medium, low)
- suggestions for improving sleep
- the two-way relationship between sleep and mood

### 6. Exercise and mood association

**Typical inputs**
- exercise frequency, type, intensity, and duration

**Association analysis**
- exercise frequency versus average mood intensity
- exercise type versus mood improvement
- exercise intensity versus anxiety level
- exercise duration versus mood duration
- the pattern of mood change after exercise
- exercise habits versus depressive symptoms

**Analysis output**
- degree of positive effect of exercise on mood
- the most effective exercise types
- the best exercise frequency
- the relationship between exercise and coping approaches

### 7. Nutrition and mental health association

**Typical inputs**
- caffeine intake, sugar intake, and eating habits

**Association analysis**
- caffeine intake versus GAD-7 anxiety score
- sugar intake versus mood swings
- regularity of meals versus emotional stability
- possible low intake of specific nutrients (vitamin D, omega-3) versus depressive symptoms
- eating pattern versus overall mental health

**Analysis output**
- degree to which diet affects mental state
- nutrition suggestions (for example, reducing caffeine and eating a balanced diet)
- hints of possible nutrient shortfalls
- dietary adjustment suggestions

Intake below a target does not prove a deficiency. A clinician confirms any shortfall and says whether a supplement is appropriate.

### 8. Chronic condition and mental health association

**Typical inputs**
- how well the condition is controlled, symptom burden, and functional limits
- conditions and medications from the profile

**Association analysis**
- chronic pain versus depressive symptoms
- disease control versus psychological state
- functional limitation versus mental health
- disease burden versus anxiety level
- comorbidity pattern recognition
- the effect of medication side effects on mood
- medication adherence versus symptom improvement

**Analysis output**
- degree of influence of the chronic condition on mental health
- psychological issues that need special attention
- overall health-management suggestions
- the benefit of psychological support for managing the condition

When a mood change coincides with a medication start, a dose change, or missed doses, say so and suggest the user raise it with their prescriber. Do not conclude that a medication caused it, and never advise starting, stopping, or adjusting one.

## Where to Get the Data

Use the records returned by Plate and information the user provides. Identify gaps explicitly.

Call `get_user_profile` directly. Delegate recorded health data to `health_specialist`, and structured stress-management routines to `fitness_specialist`. Include the date range, metric and relevant profile facts in each task. Specialists return data only, so apply every safety rule in this skill yourself.

| What you need | Plate upstream | Tool to call | Notes |
|---|---|---|---|
| Profile (age, health conditions, medications) | manual onboarding + profile edits | `get_user_profile` | Request the smallest relevant section, such as the health conditions or medications section. Pass the relevant facts to specialists in each task. |
| Questionnaire scores (PHQ-9, GAD-7, PSQI), item responses, functioning | the user, in this conversation | none (ask the user) | Use the instrument name, date, and two-week window. Ask for item 9 when only a total is given. Never reconstruct items from diary language. |
| Mood diary (emotion, intensity, trigger, coping, whether it helped) | the user, in this conversation | none (ask the user) | Count entries and days observed. A stress check-in is not a diary entry. |
| Therapy details (type, frequency, sessions, goals, homework) | the user, in this conversation | none (ask the user) | Take baseline, current, and target values from the user. |
| Crisis-related reports (warning signals, time alone, days with impaired functioning, hallucinations or delusions) | the user, in this conversation | none (ask the user) | Ask; do not infer from sleep, step, or activity data. |
| Stress, sleep-quality, and sleep-hours check-ins | daily check-ins recorded in chat | `get_health_summary` (daily values), `get_health_data` (specific entries) | Stress is 1 calm, 2 moderate, 3 high. Sleep quality is 1 poor, 2 fair, 3 good. Ask the health specialist to report how many days had data. |
| State of Mind and mindful minutes | Apple HealthKit via **Health Sync** | `get_health_summary`, `get_health_data` | Present only when the user records them in Apple Health and Health Sync is on. If absent, say so. |
| Sleep | Apple HealthKit via **Health Sync** + check-ins | `get_health_summary`, `get_health_data` | Name the source of each duration. Pair each night with the next day's mood or stress check-in. |
| Exercise (steps, exercise minutes, workouts) | Apple HealthKit via **Health Sync** + manual entries | `get_health_summary`, `get_health_data` | Type, intensity, and duration only when the returned entries carry them; otherwise ask the user. |
| Nutrition (caffeine, sugar, vitamin D, meal timing) | synced and manually logged food entries | `get_health_summary`, `get_health_data` | Treat days without intake entries as logging gaps. |
| Condition control (glucose, A1C, blood pressure) | Apple HealthKit via **Health Sync** + manual entries | `get_health_summary`, `get_health_data` | Use for the chronic-condition association only. |
| Medications | manual records + Health Sync (where supported) | `get_user_profile` for the static list; `get_health_data` for medication-typed entries | Plate may not know the prescribed schedule. Ask the user before judging adherence. |
| Structured stress-management routine | n/a | `fitness_specialist` | Pass the user's preferences and constraints in the task. |
| Recording today's stress or sleep | the user, in this conversation | `log_health_entry` (check-in) | Log only the answers the user gave. |

If a tool call returns no data over the requested window, say so explicitly and ask the user whether to widen the window or continue with what is available. Never extrapolate from missing data.

## Workflow

### Step 1: Check for immediate danger

Read the user's message first. If it describes current thoughts of self-harm or suicide, a plan or intent, or any immediate danger, give the full safety response from the system prompt before any other content. Do not call tools or start the analysis first. If it describes hallucinations or delusions, advise professional care within `24 hours`.

### Step 2: Clarify the request

Determine whether the user wants:

- a screening trend
- emotion patterns and triggers
- a therapy progress review
- a check for crisis warning signals
- an association review (sleep, exercise, nutrition, or a chronic condition)
- a full summary report

Start with the concern in the person's own words. Establish the dates and the effect on everyday life. Ask only the single most important question at a time.

### Step 3: Read and validate the data

Call `get_user_profile` for the sections that matter, then ask `health_specialist` for the recorded data the question needs: dated stress and sleep check-ins, State of Mind and mindful-minute entries, sleep, activity, nutrition, and condition-control measures. Use what the user has supplied this turn for questionnaires, diary entries, therapy details, and crisis-related answers.

Validate before analyzing:

- confirm each tool returned data and note how many days it covered
- confirm there are enough data points (see the minimum data in capability 1)
- if there are not, say so plainly: "Not enough data for a trend analysis. At least 3 PHQ-9 or GAD-7 assessments or 7 days of mood diary entries are needed. Current data: X PHQ-9 assessments and X diary entries." Then ask whether to widen the window or continue with what is available

For a long window, such as more than `6` months of diary entries:

- aggregate by week or month
- when the user has had a review before, focus on entries added since then
- never aggregate away or skip item 9 responses or warning signals; review each one

### Step 4: Analyze screening trends

Apply capability 1 to the dated PHQ-9, GAD-7, and PSQI scores. Report the current score, baseline, change in points, rate of change in points per month, trend direction, and any change in severity range. Report item 9 and functioning on their own lines.

### Step 5: Identify emotion patterns

Apply capability 2 to the diary entries: common emotions, time patterns, triggers, and coping effectiveness.

### Step 6: Review therapy progress

Apply capability 3 to the goals, process, and symptom changes the user reports.

### Step 7: Screen for crisis warning signals

Apply capability 4 using the results of steps 4 and 5. Run the full tally for a warning-signal check or a full report, and whenever a warning signal or a positive item 9 appears in any other request. Choose the warning tier and the escalation timing from the safety guardrails, and put this result first in the report.

### Step 8: Review links with sleep, exercise, nutrition, and chronic conditions

Apply capabilities 5 to 8 to paired daily values, such as a night's sleep and the next day's stress check-in. Report how many pairs sit behind each finding. For a full review of one area, use the sleep-analyzer, fitness-analyzer, or nutrition-analyzer skill. If the user asks for a structured stress-management routine, pass their preferences and constraints to `fitness_specialist`.

### Step 9: Generate the report

Include, in this order:

- crisis warning signals and the suggested action
- mental health summary
- screening trend analysis
- emotion patterns and triggers
- therapy progress
- links with other health factors
- personalized suggestions and an action plan
- data-quality notes (completeness, number of assessments and diary entries, time span)

Close with the one-line disclaimer. Suggest repeating the same questionnaire in about a month and continuing the stress and sleep check-ins, so a later review has more data.

## Report Examples

When you need a report format for a screening trend, emotion patterns, therapy progress, crisis warning signals, associations, or a full review, call `LoadSkill` with `name: "mental-health-analyzer"` and `path: "report-examples.md"`. Use only the user’s own data in the report.

## Sample User Prompts that Should Activate This Skill

- "How have my PHQ-9 and GAD-7 scores changed over the last three months?"
- "Can you look at my mood diary and tell me what patterns you see?"
- "Which coping strategies are actually helping me?"
- "What triggers my anxiety the most?"
- "How is my therapy going? Am I getting closer to my goals?"
- "Can you check what I have shared for any crisis warning signs?"
- "Give me a full mental health summary report."
- "Does my sleep affect my mood?"
- "Does exercise help my anxiety?"
- "Is caffeine making me more anxious?"
- "How does my diabetes seem to affect my mood?"
- "I filled in the PHQ-9 today. What does my score mean?"

## Safety Guardrails

### Crisis first

- Current thoughts of self-harm or suicide, a plan or intent, or any immediate danger come before every lookup, tally, and report. Respond with the full safety response from the system prompt, exactly as written there. It opens with the local emergency number the system prompt gives.
- After that response, encourage the person to contact a local 24-hour crisis line if one is available, to go to the nearest emergency department or psychiatric emergency service, and to ask a family member or friend to stay with them.
- Never write a hotline or emergency number from memory. Use only the number given in the system prompt.
- A positive PHQ-9 item 9 (any score above `0`) calls for a direct, supportive check on current safety and prompt human support, even when the total is low.
- A zero, a missing response, or an improving score cannot establish safety. Never tell the user they are safe, or at low risk, because of a score.
- Suicidal thoughts, thoughts of self-harm, talk of death, and giving away possessions are never low-tier signals when they are current. The emergency rule applies whatever the tally says.

### Seek professional help immediately if

- there are thoughts of self-harm or suicide, or a plan to act on them
- there are hallucinations or delusions
- functioning is lost completely
- emotional outbursts cannot be controlled

### Escalation timing

Name the care window that matches the strongest trigger. "Care" means a clinician or mental health professional. Current danger overrides these windows: the crisis-first rules apply at once, without waiting for any window.

**Seek care immediately (within `24 hours`)**
- PHQ-9 item 9 scored `2` or more
- warning tally of `10 or more`
- hallucinations or delusions
- a plan to harm oneself or end one's life

**Seek care soon (within `48 hours`)**
- PHQ-9 of `15` or more, or GAD-7 of `15` or more
- PHQ-9 item 9 scored `1`
- warning tally of `5 to 9`
- rapid worsening of symptoms (`5 or more points per month`)
- severe impact on functioning

**Seek regular care (within `1 month`)**
- PHQ-9 of `10 to 14`, or GAD-7 of `10 to 14`
- warning tally below `5` with symptoms that persist
- a need for professional support

### This skill can help with

- identifying mental health trends and patterns
- surfacing crisis warning signals and how urgently to seek human support
- offering general, non-therapeutic coping suggestions
- tracking therapy progress and goal achievement
- pointing to professional care and resource information
- analyzing how mental health relates to sleep, exercise, nutrition, and chronic conditions

### This skill must not do

- diagnose a mental health disorder
- prescribe or recommend psychiatric medication
- predict suicide risk or self-harm behavior
- assign a risk level from a questionnaire
- replace professional psychotherapy
- handle an acute psychiatric crisis
- advise starting, stopping, or changing a medication or treatment
- reconstruct questionnaire answers from diary language

### Medication and supplement boundaries

- Medication information is educational only. Starting, stopping, or adjusting a medication or supplement is a decision for the prescriber or a pharmacist.
- Supplements can interact with medications, so a question about omega-3 or any other supplement goes to a clinician or pharmacist.

### Recommendation tiers

- **General coping guidance** — non-therapeutic suggestions drawn from the user's own data, such as a short walk or deep breathing when afternoon pressure builds, a steadier sleep schedule, or less caffeine.
- **Professional follow-up** — timed by the escalation windows above.
- **Clinical decisions** — diagnosis, medication, and changes to therapy belong to the user's clinician.

### Medical disclaimer

This skill provides educational mental health screening and pattern review only. It does not diagnose, treat, or replace professional mental health care. If you are experiencing serious emotional distress, please seek help from a qualified mental health professional. End a report with a one-line disclaimer to this effect, in its own paragraph, in the format the system prompt uses for disclaimers.

## Reference Resources

- [PHQ-9 (National HIV Curriculum, University of Washington)](https://www.hiv.uw.edu/page/mental-health-screening/phq-9)
- [GAD-7 (National HIV Curriculum, University of Washington)](https://www.hiv.uw.edu/page/mental-health-screening/gad-7)

---

**Last updated**: 2026-12-05
**Maintainer**: Acara App
