# Health Trend Report Examples

Every name, date, and number below is illustrative. In a real answer, replace each one with the user's own values from tool results this turn or from what the user shared, and name where each dimension came from. Trim any section the question does not need.

## Example 1: General health trend

### User question

> How has my health changed over the past 3 months?

### How the analysis runs

1. **Determine the time range.** The past 3 months, from 2025-10-01 to 2025-12-31.
2. **Read the data.**
   - Weight history (Health Sync and manual entries, through `health_specialist`): 70.8 kg to 68.5 kg.
   - Symptom diary (shared by the user): headache 12 times, fatigue 8 times, insomnia 6 times.
   - Mood and sleep (check-ins, or scores the user shared): average mood score 6.8/10, average sleep 6.5 hours.
   - Medication records (logged dose events plus the schedule the user states): adherence 78% (8 missed doses).
   - Lab results (shared by the user): cholesterol 240 to 210 mg/dL, blood glucose 5.6 to 5.4 mmol/L.
3. **Trend analysis.**
   - Weight: down 2.3 kg (-3.2%), a positive trend.
   - Symptoms: headache frequency is falling (4 fewer than the previous period).
   - Labs: cholesterol improved (-30 mg/dL).
   - Adherence: Medication B is only 65%, which needs improvement.
4. **Correlation analysis.**
   - Sleep duration vs mood score: r = 0.78 (strong positive).
   - Medication adherence vs symptom frequency: r = -0.62 (moderate negative).
5. **Present the report** as text. Add charts only when the chat visual catalog supports them.

### Report

```markdown
# Health Trend Analysis Report

Generated: 2025-12-31
Analysis period: past 3 months (2025-10-01 to 2025-12-31)

## Overall assessment
- Improving: weight management, cholesterol level
- Stable: blood glucose control, mood
- Needs attention: medication adherence, sleep quality

## Weight and BMI trend
- Current weight: 68.5 kg
- Current BMI: 23.1 (normal range)
- 3-month change: -2.3 kg (-3.2%)
- Trend: gradual weight loss
- Assessment: positive trend, within the healthy range

## Medication adherence
- Current medications: 3
- Overall adherence: 78%
- Missed doses: 8
- Best: Medication A (95%)
- Needs improvement: Medication B (65%)

## Symptom patterns
- Most frequent: headache (12 times in the past 3 months)
- Trend: frequency falling (4 fewer than the previous period)
- Possible trigger: moderate correlation with sleep quality (r = 0.62)
- Suggestion: keep working on the sleep pattern

## Lab-result trends
- Cholesterol: 240 to 210 mg/dL (improved)
- Blood glucose: 5.6 to 5.4 mmol/L (stable)
- Last check: 30 days ago
- Suggestion: recheck in 3 months

## Mood and sleep
- Average mood score: 6.8/10
- Average sleep duration: 6.5 hours
- Trend: mood stable, sleep slightly improved
- Correlation: sleep duration and mood score are strongly correlated (r = 0.78)

## Correlation analysis
- Sleep duration and mood score: strong positive (r = 0.78)
- Weight change and diet records: moderate (r = 0.55)
- Medication adherence and symptom frequency: moderate negative (r = -0.62)

## Risk assessment and suggestions

### Keep going
- The current weight-management approach appears to be working
- Cholesterol has improved clearly

### Needs attention
- Improve adherence to Medication B (set a reminder)
- Raise sleep to 7 to 8 hours

### Follow-up plan
- Recheck the four-item lipid panel in 3 months
- Review medication adherence again in 1 month

## Data used
- Weight, BMI, sleep, and medication events: Health Sync and manual entries, 2025-10-01 to 2025-12-31
- Symptoms and lab results: shared by the user in this conversation
- Dimensions with no data: none

## Disclaimer
This analysis is for reference only. It does not replace a professional medical diagnosis. Please consult a clinician for professional advice.
```

### Visual options

Use only what the current chat visual catalog supports. Otherwise give a compact dated table.

- Weight and BMI line chart: shows the gradual decline in weight.
- Symptom frequency bar chart: headache (12), fatigue (8), insomnia (6), color-coded by frequency.
- Medication adherence gauge: 78%, at a warning level.
- Lab-result line chart: the cholesterol decline, with the reference line marked.
- Correlation heatmap: strong sleep and mood correlation, negative medication and symptom correlation.
- Mood and sleep area chart: two axes show the association.

### Analysis and recommendations

**Positive changes**
1. Weight is down 2.3 kg, and BMI fell from 23.9 to 23.1, within the healthy range.
2. Cholesterol fell from 240 to 210 mg/dL, a clear improvement.
3. Headache frequency fell from 16 in the previous period to 12.

**Needs attention**
1. Adherence to Medication B is only 65%, with many missed doses.
2. Average sleep is 6.5 hours, slightly below the 7 to 8 hours that is generally recommended.
3. There were still 6 insomnia episodes, which affect quality of life.

**Suggestions**
1. Set a reminder for Medication B (suggested time: 8 pm each evening).
2. Build a regular sleep routine, with a fixed bedtime and wake time.
3. Recheck the four-item lipid panel in 3 months to see whether the cholesterol improvement holds.
4. Consider sleep-hygiene education to help with the insomnia.

---

## Example 2: Symptom pattern analysis

### User question

> Why do I always get headaches? Analyze my symptom patterns.

### How the analysis runs

1. **Read the symptom data** (a dated diary shared by the user).
   - Past 3 months: 12 headache records.
   - Severity: moderate 7, severe 5.
   - Duration: 4 hours on average.
   - Triggers the user noted: stress (4), insufficient sleep (3), going without food (2).
2. **Time pattern analysis.**
   - Monday to Friday: 8 (work-day stress).
   - Weekend: 4 (relatively fewer).
   - Time of day: 2 to 4 pm (5), 8 to 10 pm (4).
3. **Correlation analysis.**
   - Headache frequency vs sleep duration: r = -0.68 (moderate negative).
   - Headache frequency vs stress score: r = 0.72 (strong positive).
   - Headache frequency vs medication adherence: r = -0.45 (moderate negative).
4. **Trend detection.**
   - October: 5. November: 4. December: 3.
   - Trend: frequency is falling (improving).

### Report

```markdown
# Symptom Pattern Report

Symptom analyzed: headache
Time range: past 3 months

## Symptom overview
- Total episodes: 12
- Average severity: moderate
- Average duration: 4 hours
- Trend: frequency falling (improving)

## Time pattern
- More on work days: Monday to Friday (8 episodes)
- Most common time of day: 2 to 4 pm (5 episodes)
- Month-by-month trend: decreasing (5, then 4, then 3)

## Possible triggers
- Stress (r = 0.72): 4 episodes
- Insufficient sleep (r = -0.68 with sleep duration): 3 episodes
- Going without food (r = 0.55): 2 episodes

## Suggestions
- Keep going: the current trend shows improvement
- Stress management: coping strategies for work days
- Sleep: raise sleep to 7 to 8 hours
- Regular meals: avoid long gaps without food

## Data used
- Symptom diary: shared by the user, 2025-10-01 to 2025-12-31
- Sleep: Health Sync and check-ins

## Disclaimer
This analysis is for reference only and is not a diagnosis. If the headaches do not improve or get worse, please see a clinician.
```

### Visual options

- Symptom frequency bar chart: headache (12) and the other symptoms at lower frequencies.
- Symptom time heatmap: work days darker (more episodes), weekends lighter.
- Correlation bar chart: stress (0.72), insufficient sleep (-0.68), going without food (0.55).
- Trend line chart: October (5), November (4), December (3), with a downward arrow.

### Analysis and recommendations

**Symptom characteristics**
- Episodes cluster on work days and go with stress. This pattern is worth describing to a clinician. It does not identify a type of headache or its cause.
- The trend is improving, from 5 episodes in October to 3 in December.

**Possible triggers**
1. **Work stress** (the main association): 8 episodes from Monday to Friday, with more in the afternoon.
2. **Insufficient sleep:** average sleep the night before a headache was only 6.2 hours.
3. **Irregular eating:** 2 headaches followed a long gap without food. Whether low blood sugar played a part cannot be known without a glucose reading.

**Suggestions**

1. **Stress management**
   - Take a 5-minute break every 2 hours on work days.
   - Plan a relaxing activity for the 2 to 4 pm period.
   - Consider learning deep breathing and meditation techniques.
2. **Sleep**
   - Raise sleep to 7 to 8 hours.
   - Keep a fixed schedule.
   - Avoid screens for 1 hour before bed.
3. **Diet**
   - Eat three regular meals and avoid long gaps without food.
   - Keep a healthy snack ready for the afternoon.
   - Stay well hydrated.
4. **Monitoring**
   - Keep a headache diary.
   - Reassess in 1 month.
   - If there is no improvement or it gets worse, see a doctor.

---

## Example 3: Medication effect analysis (blood pressure)

### User question

> Is my blood pressure medication working? Analyze the effect.

### How the analysis runs

1. **Read the medication data** (dose events logged or synced, plus the schedule the user states, because Plate does not hold the prescribed schedule).
   - Current medication: Medication B, as recorded by the user, twice daily.
   - Start date: 2025-09-15 (2.5 months ago).
   - Log: 150 doses planned, 98 taken (adherence 65%).
2. **Read the blood pressure data** (Health Sync and manual entries, through `health_specialist`).
   - Before the medication (September): average 158/95 mmHg.
   - 1 month after (October): average 142/88 mmHg.
   - 2 months after (November): average 135/85 mmHg.
   - 3 months after (December): average 132/82 mmHg.
3. **Read the symptom data** (a diary shared by the user).
   - Dizziness: 8 per month before, 3 per month after.
   - Palpitations: 5 per month before, 1 per month after.
4. **Evaluate the change after the start date.**
   - Blood pressure: systolic down 26 mmHg, diastolic down 13 mmHg.
   - Share of readings below 140/90: from 0% to 75% (9 of 12 readings). The 140/90 mmHg figure is illustrative. Use the target the user's clinician set.
   - Symptoms: dizziness and palpitations became clearly less frequent.
5. **Analyze adherence.**
   - Overall adherence: 65% (target 90% or higher).
   - Missed-dose pattern: the evening dose was missed more often (39 of 75 evening doses, against 13 of 75 morning doses).
   - Reasons recorded for 27 of the 52 missed doses: forgot after dinner (15), eating out (5), busy at work (7).

### Report

```markdown
# Blood Pressure Trend Review

Medication: Medication B (as recorded by the user, twice daily)
Start date: 2025-09-15
Analysis period: 2.5 months after the start date

## Blood pressure change
- Systolic: 158 to 132 mmHg (-26, improved)
- Diastolic: 95 to 82 mmHg (-13, improved)
- Readings below 140/90 mmHg: 0% to 75% (9 of 12 readings)
- Assessment: readings moved toward the target after the start date

## Symptom change
- Dizziness: 8 per month to 3 per month (62% fewer)
- Palpitations: 5 per month to 1 per month (80% fewer)
- Assessment: these symptoms became much less frequent

## Medication adherence
- Overall adherence: 65% (98 of 150 doses)
- Morning dose: 83% (62 of 75 doses)
- Evening dose: 48% (36 of 75 doses)
- Main recorded reason for missed doses: forgetting after dinner (15 of the 27 reasons recorded)

## Reading these results
- These are associations with the start date. They do not show that the medication caused the change.
- Diet, stress, sleep, and measurement conditions may also have changed.
- Whether the medication is working is for the prescriber to judge.

## Suggestions
- Keep taking the medication as the prescriber directed, and review this log with them.
- Raise evening adherence with a reminder.
- Ask the prescriber or pharmacist what to do after a missed dose.
- Reassess blood pressure stability in 1 month.

## Data used
- Blood pressure: Health Sync and manual entries, 2025-09-01 to 2025-12-31
- Medication: dose events and the schedule the user stated
- Symptoms: diary shared by the user

## Disclaimer
This analysis is for reference only. It does not replace a professional medical diagnosis, and it does not advise any change to the medication.
```

### Visual options

- Blood pressure line chart: before the medication (158/95), then falling month by month to 132/82.
- Share-at-target bar chart: 0% before, 75% after.
- Adherence gauge: 65% overall at a warning level, with the morning dose at 83% and the evening dose at 48%.
- Symptom change chart: dizziness and palpitations before and after.
- Missed-dose time heatmap: the evening slot (20:00) is darkest, meaning the most missed doses.

### Analysis and recommendations

**What the readings show**
1. Readings fell after the start date: systolic down 26 mmHg and diastolic down 13 mmHg.
2. The share of readings below 140/90 rose from 0% to 75%, approaching the control target used in this example.
3. Dizziness and palpitations became less frequent. These are associations with the start date. Other changes in the same period are not controlled for, so this does not show that the medication worked.

**Adherence problems**
1. Overall adherence of 65% is below the 90% target.
2. The evening dose is missed most: 39 of 75 doses (52%).
3. The most common recorded reason is forgetting after dinner (15 of the 27 reasons recorded, 56%).

**Suggestions**

1. **Raise evening adherence**
   - Set a reminder for the evening dose (for example 8 pm, 30 minutes after dinner).
   - Keep the medication where it is easy to see, such as the dining table or the bedside table.
   - Use a pill organizer to prepare the week's doses in advance.
2. **Missed doses**
   - What to do after a missed dose depends on the medicine, so ask the prescriber or pharmacist.
   - Avoid taking a double dose next time to make up for it, unless the prescriber or pharmacist says otherwise.
3. **Monitoring plan**
   - Keep measuring blood pressure and recording the readings.
   - Reassess blood pressure stability and adherence in 1 month.
   - If adherence reaches 90% and blood pressure is still not at target, bring the log to the prescriber so they can review the plan. Do not change the dose on your own.
4. **Lifestyle support** (general guidance, to confirm with the clinician)
   - Low-salt diet (below 6 g a day).
   - Regular exercise (150 minutes a week at moderate intensity).
   - Limit alcohol (below 25 g a day for men, below 15 g a day for women).

---

## Example 4: Weight and BMI trend analysis

### User question

> Am I losing weight? Analyze my weight trend.

### How the analysis runs

1. **Read the weight data** (Health Sync and manual entries, through `health_specialist`).
   - Time range: past 3 months.
   - Entries: 28 (about 2 to 3 per week).
   - Starting weight (October 1): 70.8 kg.
   - Current weight (December 31): 68.5 kg.
   - Lowest weight (December 25): 68.2 kg.
   - Highest weight (October 15): 71.2 kg.
2. **Calculate BMI.**
   - Height: 172 cm (from the profile).
   - Starting BMI: 23.9.
   - Current BMI: 23.1.
   - BMI change: -0.8.
3. **Trend analysis.**
   - **Overall trend:** down 2.3 kg (-3.2%), a continuing loss.
   - **Pace:** an average of 0.18 kg per week (healthy range: 0.5 to 1 kg per week).
   - **Stability:** some fluctuation, but the overall downward trend is clear.
4. **Link to diet and activity.**
   - Diet records: average intake 1650 kcal per day.
   - Protein: average 75 g per day (recommended 60 to 100 g).
   - Activity: an average of 150 minutes of moderate-intensity exercise per week.
5. **Phase analysis.**
   - Month 1 (October): 70.8 to 69.5 kg (-1.3 kg).
   - Month 2 (November): 69.5 to 68.8 kg (-0.7 kg).
   - Month 3 (December): 68.8 to 68.5 kg (-0.3 kg).
   - Observation: the pace of loss is slowing.

### Report

```markdown
# Weight and BMI Trend Report

Time range: past 3 months
Entries: 28

## Weight trend
- Starting weight: 70.8 kg (October 1)
- Current weight: 68.5 kg (December 31)
- Change: -2.3 kg (-3.2%)
- Average pace: 0.18 kg per week
- Trend: continuing weight loss

## BMI assessment
- Height: 172 cm
- Starting BMI: 23.9 (upper end of the normal range)
- Current BMI: 23.1 (normal range)
- BMI change: -0.8
- Assessment: within the healthy range, close to the ideal value

## Phase analysis
- Month 1: -1.3 kg (faster loss)
- Month 2: -0.7 kg (moderate pace)
- Month 3: -0.3 kg (possible plateau)

## Related factors
- Diet: average 1650 kcal per day (appropriate)
- Exercise: 150 minutes per week (meets the target)
- Sleep: average 6.5 hours (slightly short)

## Observations and suggestions
- Current trend: the pace of loss is slowing
- Possible reason: weight is approaching the goal, and the body may be adapting
- Suggestion: continue the current approach and consider more exercise intensity
- Goal: consider maintaining the current weight and shifting toward building muscle

## Data used
- Weight and BMI: Health Sync and manual entries, 2025-10-01 to 2025-12-31 (28 entries)
- Diet, exercise, and sleep: Health Sync, food entries, and check-ins

## Disclaimer
This analysis is for reference only. It does not replace professional medical or dietitian advice.
```

### Visual options

- Weight trend line chart: a smooth curve falling from 70.8 kg to 68.5 kg.
- BMI chart with two axes: weight on the left axis and BMI on the right axis, both falling.
- Phase bar chart: the loss in each of the 3 months (1.3 kg, 0.7 kg, 0.3 kg).
- Daily calorie chart: daily intake laid over the weight trend.
- Exercise bar chart: weekly exercise time, compared with the pace of loss.

### Analysis and recommendations

**Positive trend**
1. **Continuing loss:** down 2.3 kg in 3 months, with good consistency.
2. **BMI improvement:** from 23.9 (the upper end of the normal range) to 23.1 (the middle of the normal range).
3. **A healthy method:** diet control plus exercise, nothing extreme.

**Pace analysis**
1. **Month 1:** 1.3 kg lost. A fast pace, which may be mostly water.
2. **Month 2:** 0.7 kg lost. A moderate pace, which may be mostly fat.
3. **Month 3:** 0.3 kg lost. The pace is slowing and may be a plateau.

**Possible reasons for a plateau**
1. **Metabolic adaptation:** the resting metabolic rate falls after weight is lost.
2. **Higher intake:** food may not have been logged strictly.
3. **Exercise adaptation:** the body has adapted to the current exercise intensity.

**Suggestions**

1. **Continue the current approach**
   - The current diet and exercise plan is working, so stay with it.
   - Avoid cutting calories too far (below 1500 kcal).
2. **Increase exercise intensity** (if it suits the user's health and fitness)
   - Raise moderate-intensity exercise from 150 minutes a week to 200 minutes.
   - Add strength training 2 to 3 times a week.
   - Try interval training (HIIT) to raise metabolism.
3. **Diet**
   - Keep protein at 75 to 100 g a day to maintain muscle.
   - Add fiber (vegetables, whole grains).
   - Stay well hydrated (2 to 2.5 L a day).
4. **Sleep**
   - Raise sleep to 7 to 8 hours, because short sleep affects metabolism.
   - Keep a fixed schedule.
5. **Goal adjustment**
   - A BMI of 23.1 is already close to the ideal value (22 to 23).
   - Consider shifting from weight loss to maintaining weight and building muscle.
   - Watch body-fat percentage, not weight alone.
6. **Monitoring plan**
   - Keep weighing in 2 to 3 times a week.
   - Watch body-fat percentage and waist circumference.
   - Reassess in 1 month to see whether the strategy needs to change.

---

## Example 5: Correlation analysis

### User question

> What is the relationship between my mood and my sleep? Analyze the correlation.

### How the analysis runs

1. **Read the mood data** (past 3 months, 90 days; scores the user shared).
   - Valid records: 82 days (91% recording rate).
   - Mood score range: 3 to 10.
   - Average mood score: 6.8/10.
   - Mood variability: standard deviation 1.2.
2. **Read the sleep data** (Health Sync and check-ins).
   - Sleep duration range: 4.5 to 9 hours.
   - Average sleep duration: 6.5 hours.
   - Sleep quality: good 6 days, fair 48 days, poor 28 days.
3. **Calculate the correlations** on days that have both values.
   - **Sleep duration vs mood score:** r = 0.78 (strong positive).
   - **Sleep quality vs mood score:** r = 0.65 (moderate positive).
   - **Stress score vs mood score:** r = -0.52 (moderate negative).
   - **Exercise time vs mood score:** r = 0.43 (moderate positive).
4. **Recognize patterns.**
   - **High-mood days** (8 or above): average sleep 7.2 hours.
   - **Low-mood days** (5 or below): average sleep 5.4 hours.
   - **Large mood swings:** irregular sleep (standard deviation above 1.5 hours).
5. **Time-series analysis.**
   - Low period: mid-October (5 consecutive days at 5 or below), matching a short-sleep period (average 5.2 hours).
   - High period: early December (7 consecutive days at 8 or above), matching a well-rested period (average 7.5 hours).
6. **Other factors.**
   - Work stress: high-stress days average mood 5.9, low-stress days 7.4.
   - Exercise: exercise days average 7.2, other days 6.5.
   - Social activity: social days average 7.8, days alone 6.3.

### Report

```markdown
# Mood and Sleep Correlation Report

Analysis period: past 3 months (90 days)
Valid records: 82 days (91% recording rate)

## Overall data
- Average mood score: 6.8/10
- Average sleep duration: 6.5 hours
- Sleep quality: good on 6 days, fair on 48 days, poor on 28 days
- Mood variability: standard deviation 1.2 (moderate fluctuation)

## Correlation analysis
- Sleep duration and mood: r = 0.78 (strong positive)
- Sleep quality and mood: r = 0.65 (moderate positive)
- Stress and mood: r = -0.52 (moderate negative)
- Exercise and mood: r = 0.43 (moderate positive)

## Key findings
- High-mood days (8 or above): average sleep 7.2 hours
- Low-mood days (5 or below): average sleep 5.4 hours
- Gap: 1.8 hours of sleep goes with a 3-point difference in mood

## Low period
- When: mid-October (5 consecutive days)
- Mood: average 4.2
- Sleep: average 5.2 hours
- Possible contributors: work stress and short sleep

## High period
- When: early December (7 consecutive days)
- Mood: average 8.4
- Sleep: average 7.5 hours
- Possible contributors: enough sleep, exercise, and social contact

## Suggestions
- Priority 1: raise sleep to 7 to 8 hours
- Priority 2: build a regular routine (fixed bedtime and wake time)
- Priority 3: manage stress (meditation, exercise, social contact)
- Monitoring: keep recording and reassess in 2 weeks

## Data used
- Mood scores and stress: shared by the user, 82 of 90 days
- Sleep and exercise: Health Sync and check-ins

## Disclaimer
This analysis describes associations in self-tracked data. It is for reference only and does not diagnose a mood condition.
```

### Visual options

- Mood and sleep scatter chart: sleep duration on the horizontal axis and mood score on the vertical axis, showing a clear positive trend.
- Area chart with two axes: mood score on the left axis and sleep duration on the right axis, with the curves rising and falling together.
- Correlation bar chart: the four coefficients in order (sleep 0.78, sleep quality 0.65, stress -0.52, exercise 0.43).
- Time-series chart: 90 days of mood and sleep, with the low period and the high period marked.
- Box plot: the distribution of sleep duration on high-mood days against low-mood days.

### Analysis and recommendations

**Strong correlations**
1. **Sleep duration and mood:** r = 0.78 (strong positive).
   - In this record, each extra hour of sleep goes with about 1.5 points higher mood. This is an observed pattern, not a promise.
   - More than 7 hours of sleep goes with a clearly higher chance of a high-mood day (8 or above).
2. **Sleep quality and mood:** r = 0.65.
   - Days with sleep quality "good" average a mood of 7.9.
   - Days with sleep quality "poor" average a mood of 5.3.

**Mood fluctuation patterns**
1. **The low period** (mid-October):
   - 5 consecutive days of mood at 5 or below.
   - Average sleep only 5.2 hours.
   - High work-stress score (8/10).
   - Little exercise or social activity.
2. **The high period** (early December):
   - 7 consecutive days of mood at 8 or above.
   - Average sleep 7.5 hours.
   - Low work-stress score (3/10).
   - Plenty of exercise and social activity.

**Suggestions**

1. **Priority: raise sleep duration** (the strongest association in this record)
   - Target: from 6.5 hours to 7 to 8 hours.
   - Methods:
     - Fix the bedtime, for example 22:30 to 23:00.
     - Fix the wake time, for example 6:30 to 7:00.
     - Avoid screens for 1 hour before bed, because blue light affects melatonin.
     - Make the bedroom dark, quiet, and cool.
2. **Build a regular routine**
   - Avoid sleeping in to catch up on weekends, to keep the body clock stable.
   - Limit naps to 20 to 30 minutes so they do not disturb night sleep.
   - Build a bedtime ritual, such as reading, meditation, or a warm bath.
3. **Manage stress**
   - Learn deep breathing and meditation techniques.
   - Plan a relaxing activity each week, such as yoga, tai chi, or a walk.
   - Develop hobbies such as music, drawing, or gardening.
   - Keep up social contact with friends and family.
4. **Add exercise** (as a supporting change)
   - Aim for at least 150 minutes a week at moderate intensity.
   - Exercise days average a mood 0.7 points higher.
   - Avoid vigorous exercise within 3 hours of bedtime.
5. **Monitoring and adjustment**
   - Keep recording mood and sleep, and keep the high recording rate of 91%.
   - Reassess in 2 weeks.
   - If there is no improvement, consider professional counseling.

**Possible improvement** (illustrative only; self-tracked data cannot promise these results)
- Sleeping 7 to 8 hours may go with mood scores of 7.5 to 8.0.
- A regular routine may reduce mood swings, with the standard deviation falling below 0.8.
- Stress management may stabilize mood further.

---

## Use-case summary

| User question | Analysis focus | Main output | Example |
|---|---|---|---|
| "How has my health changed over the past 3 months?" | Comprehensive analysis | Full report covering every dimension that has data | 1 |
| "Why do I always get headaches?" | Symptom patterns | Symptom frequency, triggers, trend, suggestions | 2 |
| "Is my blood pressure medication working?" | Medication effect | Blood-pressure change, adherence, improvement assessment | 3 |
| "Am I losing weight?" | Weight trend | Weight and BMI change, pace analysis, suggestions | 4 |
| "What is the relationship between my mood and my sleep?" | Correlation | Correlation coefficients, pattern recognition, suggestions | 5 |
