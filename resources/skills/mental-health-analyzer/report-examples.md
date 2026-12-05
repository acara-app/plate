# Mental Health Report Examples

Every value below is an illustrative sample. Never present a sample value as the user's data, and never copy a sample date, score, or percentage into a report.

### Screening trend report

```markdown
# Mood and Screening Review

## Window
Last 3 months: 4 PHQ-9 assessments and 4 GAD-7 assessments that you supplied

## Overall trend
- PHQ-9: 14 points to 8 points, down 6 points, trend: improving
- GAD-7: 12 points to 6 points, down 6 points, trend: improving
- Rate of change: about 2 points per month

## Symptom range change
- PHQ-9: moderate range to mild range
- GAD-7: moderate range to mild range

## Positive signals
- Symptoms improved steadily across the window.
- PHQ-9 item 9 (thoughts of self-harm): 1 to 0. This is encouraging, but a score cannot show on its own that things are safe, so please tell someone if those thoughts return.
- The scores fell over the same months in which you have been attending therapy.

## What the totals do not show
- The totals do not show what changed in your daily life or how each item was answered.
- Functioning is reported separately from the total.

## Suggestions
- Keep following the plan agreed with your clinician, and mention the improvement at your next appointment.
- Keep the exercise and sleep habits you report as helpful.
- Repeat the same questionnaire in about 1 month and ask for another review, so the scores can be compared in points.
```

### Emotion pattern report

```markdown
# Emotion Pattern Review

## Window
28 days, 24 diary entries

## Common emotions (top 3)
1. Anxiety - 35% of entries, average intensity 7/10
2. Fatigue - 25% of entries, average intensity 6/10
3. Calm - 20% of entries, average intensity 7/10

## Time patterns
- Morning: calm (intensity 7/10)
- Afternoon: anxiety (intensity 7/10)
- Evening: fatigue (intensity 6/10)

## Main triggers (top 5)
1. Work pressure - 12 times, impact high
2. Not enough sleep - 8 times, impact medium
3. Exercise - 6 times, impact positive
4. Socializing - 5 times, impact positive
5. Traffic jams - 4 times, impact medium

## High-efficacy coping strategies (more than 80% effective)
1. Exercise - 90% effective
2. Meditation - 85% effective
3. Deep breathing - 82% effective

## Suggestions
- When afternoon work pressure is high, deep breathing or a short walk may help.
- Regular exercise shows a clear benefit for mood in this diary.
- Better sleep may help ease anxiety and fatigue.
```

### Crisis warning signal report

Use this format when the warning tier is low or medium. For the high tier, use the crisis response below.

```markdown
# Crisis Warning Signal Review

## Current warning tier: low

**Tally**: 1 (scale 0 to 20 or more)

A low tier does not establish safety. It means the signals reviewed do not call for urgent action on their own.

## Signal breakdown
| Signal | Points | Detail |
|---|---:|---|
| PHQ-9 item 9 | 0 | Scored 0 |
| Symptom change | -2 | Improving trend |
| Emotion intensity | 2 | High-intensity negative emotion in 55% of entries |
| Emotion volatility | 1 | Variance 4.5, moderate swings |
| Warning signals | 0 | None reported |
| Social withdrawal | 0 | Time alone well below 50% |
| Functional impairment | 0 | Functioning normal |
| Total | 1 | Low tier |

## Suggested actions
- Keep logging stress and sleep check-ins so the next review has more data.
- Keep up the healthy habits you report.
- Repeat the screening questionnaire about once a month and ask for another review.
- If you are in therapy, keep to the schedule you and your therapist agreed.

## Emergency resources (for reference)
- The local emergency number given in the system prompt
- The nearest emergency department or psychiatric emergency service
- A local 24-hour crisis line, where one is available

Seek professional help immediately if any of these occur:
- Thoughts of harming yourself or ending your life, or a plan to do so
- Hallucinations or delusions
- Complete loss of functioning
- Uncontrollable emotional outbursts
```

### Crisis response

Use this when the warning tier is high, or when the user describes current thoughts of self-harm or any immediate danger. The full safety response from the system prompt comes first.

```markdown
[Open with the full safety response from the system prompt, using the local emergency number it gives: "Call [local emergency number] immediately." Follow its remaining steps.]

Crisis warning: what you shared includes warning signals that need help right now.

What to do now:
1. Call the local emergency number above, or go to the nearest emergency department or psychiatric emergency service.
2. Contact a local 24-hour crisis line if one is available where you live.
3. Ask a family member or friend to stay with you.

Signals found:
- [list the signals found]

Do not hesitate. Please get professional help right now.

[End with the disclaimer paragraph the system prompt requires.]
```

### Safety check after a positive item 9

Use this when a PHQ-9 item 9 response is above 0 and the user has not described current danger. Ask this one question before anything else.

```markdown
Thank you for sharing these answers. One of them stood out: item 9, which asks about thoughts of being better off dead or of hurting yourself. Are you having any of those thoughts right now?

[If the person says yes, is unsure, or describes any danger, give the full safety response from the system prompt.]

[If the person says no, say that a positive answer on this item still deserves a conversation with a clinician soon, name the care window that applies (within 24 hours for a score of 2 or more, otherwise within 48 hours), and offer to continue the review.]
```

### Therapy progress report

```markdown
# Therapy Progress Review

## Treatment overview
- Therapy type: CBT (cognitive behavioral therapy)
- Frequency: once a week
- Sessions so far: 24
- Duration: 5 months

## Goal progress
| Goal | Baseline | Current | Target | Progress | Estimated completion |
|---|---|---|---|---|---|
| Lower anxiety level (GAD-7) | 14 points | 6 points | 5 points | 89% | about 3 weeks at the current pace |
| Improve sleep quality (PSQI) | 10 points | 6 points | 4 points | 67% | about 2.5 months at the current pace |
| More pleasant activities | 2 per week | 5 per week | 7 per week | 60% | about 3 months at the current pace |

**Overall progress**: good

Estimated completion is a rough projection from the pace so far, not a promise.

## Symptom improvement
- PHQ-9: 14 points to 8 points, improved 43%
- GAD-7: 14 points to 6 points, improved 57%
- Overall functioning: significantly improved

## Homework completion
- Average completion rate: 85%
- High-quality completion: 60%
- Needs strengthening: cognitive restructuring practice

## Therapy highlights
- Anxiety symptoms improved significantly.
- Sleep quality improved noticeably.
- Behavioral activation went well.
- Recognizing cognitive distortions has improved.

## What appears to be helping
- Weekly sessions
- Daily relaxation practice
- Behavioral activation (exercise, social contact)
- Thought records

## Needs strengthening
- Cognitive restructuring practice
- Applying coping skills
- Keeping up sleep hygiene

## For the next appointment
- One strategy that helped: behavioral activation
- One question to ask: whether the sleep goal's target still fits
```

### Association report

```markdown
# Mental Health Association Review

Based on 12 weeks of data. Every coefficient below was computed from 12 paired weekly values. Report a coefficient only when it was computed from paired values, and state how many pairs.

## Sleep and mental health (strength of association: high)

### Main findings
- Weekly average sleep duration moved opposite to PHQ-9 totals (r = -0.72, p < 0.01)
- Sleep quality moved with emotional stability (r = 0.68, p < 0.01)
- Each 1-point improvement in PSQI went with a PHQ-9 total about 1.2 points lower on average

### Effects of sleep problems
- Trouble falling asleep: next-day anxiety about 40% higher
- Waking in the night: next-day low mood about 35% higher
- Not enough sleep: poorer concentration and larger mood swings

### Suggestions
- Keep a regular schedule and be in bed before 23:00.
- Improve sleep hygiene: avoid caffeine in the afternoon.
- Keep up the relaxation practice that helps with sleep.

## Exercise and mood (strength of association: high)

### Main findings
- Exercise frequency moved with the share of positive mood (r = 0.75, p < 0.01)
- Average mood intensity was 1.5 points higher on exercise days than on other days
- Anxiety was about 50% lower after exercise on average

### Most effective exercise types
1. Aerobic exercise (running, swimming) - mood improved 85% of the time
2. Yoga - 80%
3. Outdoor walking - 75%

### Suggestions
- Keep 3 to 5 sessions per week of 30 minutes or more.
- Favor aerobic exercise.
- Try an outdoor walk when anxious.

## Nutrition and mental health (strength of association: medium)

### Main findings
- Caffeine intake moved with GAD-7 scores (r = 0.52, p < 0.05)
- A high-sugar diet moved with mood swings (r = 0.48, p < 0.05)
- Low omega-3 intake may be related to depressive symptoms

### Suggestions
- Reduce caffeine (no more than 2 cups per day).
- Reduce added sugar.
- Ask a clinician or pharmacist whether an omega-3 supplement is appropriate.

## Overall suggestions
In this sample, these habits moved together with better scores:
1. Regular exercise (3 to 5 sessions per week, 30 minutes or more)
2. Enough sleep (7 to 8 hours, in bed before 23:00)
3. A balanced diet (less caffeine and sugar)
4. The care plan agreed with your clinician, such as CBT sessions

These are associations in self-tracked data. They do not show cause and effect, and the data cannot say how much each habit contributes.
```

### Full review template

In chat, present these sections as text and small tables. Describe trends in words. Do not offer an HTML file, interactive charts, or a download.

```markdown
# Mental Health Review

**Report date**: YYYY-MM-DD
**Analysis period**: YYYY-MM-DD to YYYY-MM-DD
**Data completeness**: good

Important: this report is for reference only and is not a medical diagnosis. If you are experiencing serious emotional distress, please seek help from a qualified mental health professional.

---

## Crisis warning signals

**Current warning tier**: low | medium | high

**Tally**: X (scale 0 to 20 or more)

[for a low tier, add: a low tier does not establish safety]

**Signals found**:
- [list the signals detected]

**Suggested action**:
- [specific suggestions for the tier]

---

## 1. Mental health summary

[overall impression of the data reviewed: excellent / good / fair / needs improvement / crisis]
- PHQ-9 score: X points (symptom range)
- GAD-7 score: X points (symptom range)
- Sleep quality: X points (PSQI)
- Overall trend: improving / stable / worsening

## 2. Screening trend analysis

### PHQ-9 depression score trend
- Current score: X points
- Baseline score: X points
- Change: +/- X points
- Rate of change: X points per month
- Trend: improving / stable / worsening
- Severity range change: [range 1] to [range 2]
- Trend in words: [one or two sentences naming any boundary at 5, 10, 15, or 20 that was crossed]

**Special attention**:
- Item 9 (thoughts of self-harm) response: X
- Highest-scoring items: [item names]
- Problems that persist: [list the items]

### GAD-7 anxiety score trend
- Current score: X points
- Baseline score: X points
- Change: +/- X points
- Rate of change: X points per month
- Trend: improving / stable / worsening
- Trend in words: [one or two sentences naming any boundary at 5, 10, or 15 that was crossed]

**Main anxiety symptoms**:
- Highest-scoring items: [item names]
- Main triggers: [list]

### PSQI sleep quality
- Total score: X points
- Sleep quality: [assessment]
- Main problems: [list the problem components]

## 3. Emotion pattern analysis

### Common emotions
1. [emotion 1] - X% of entries, average intensity X/10
2. [emotion 2] - X% of entries, average intensity X/10
3. [emotion 3] - X% of entries, average intensity X/10

### Time patterns
- Morning: main emotion [emotion], average intensity X/10
- Afternoon: main emotion [emotion], average intensity X/10
- Evening: main emotion [emotion], average intensity X/10

### Weekly pattern
- Monday to Friday: main emotion [emotion], average intensity X/10
- Weekend: main emotion [emotion], average intensity X/10

### Emotional stability
- Degree of fluctuation: high / medium / low
- Variance of intensity: X
- Trend in words: [how intensity moved across the period and its range]

## 4. Trigger analysis

### Most frequent triggers (top 10)
| Rank | Trigger | Count | Average impact |
|---|---|---:|---|
| 1 | [trigger 1] | X times | high / medium / low |
| 2 | [trigger 2] | X times | high / medium / low |
| ... | | | |

### Priority triggers (high impact and high frequency)
- [trigger 1] - count X, impact high, suggestion: [coping suggestion]
- [trigger 2] - count X, impact high, suggestion: [coping suggestion]

## 5. Coping effectiveness

### Coping approaches ranked by effectiveness
| Coping approach | Times it helped | Times it did not help | Effectiveness | Rank |
|---|---:|---:|---:|---:|
| [approach 1] | X | X | XX% | 1 |
| [approach 2] | X | X | XX% | 2 |
| ... | | | | |

### High-efficacy strategies (more than 80% effective)
- [strategy 1] - XX% effective, worth using
- [strategy 2] - XX% effective, worth using

### Low-efficacy strategies (less than 50% effective)
- [strategy 1] - XX% effective, consider adjusting or dropping
- [strategy 2] - XX% effective, consider adjusting or dropping

## 6. Therapy progress

### Treatment overview
- Therapy type: [CBT / psychodynamic / humanistic / other]
- Frequency: [weekly / every two weeks / other]
- Sessions so far: X
- Duration: X months

### Goal progress
| Goal | Baseline | Current | Target | Progress | Estimated completion |
|---|---|---|---|---|---|
| [goal 1] | X points | X points | X points | XX% | [rough projection] |
| [goal 2] | X points | X points | X points | XX% | [rough projection] |

**Overall progress**: [excellent / good / fair / needs improvement]

### Symptom improvement
- PHQ-9 change: X points to X points, improved XX%
- GAD-7 change: X points to X points, improved XX%
- Overall functioning: improving / stable / worsening

### Homework completion
- Average completion rate: XX%
- High-quality completion: XX%
- Areas to strengthen: [list]

## 7. Crisis warning signal review

### Warning tier
**Current warning tier**: low | medium | high

**Tally**: X (scale 0 to 20 or more)

[for a low tier, add: a low tier does not establish safety]

### Signal breakdown
| Signal | Points | Detail |
|---|---:|---|
| PHQ-9 item 9 | X | Scored X, [detail] |
| Symptom change | X | [rapid worsening / worsening / stable / improving] |
| Emotion intensity | X | High-intensity negative emotion in XX% of entries |
| Emotion volatility | X | Swings [large / moderate / small] |
| Warning signals | X | X signals present: [list] |
| Social withdrawal | X | [severe / moderate / mild / none] withdrawal |
| Functional impairment | X | [severe / moderate / mild / none] impairment |

### Warning signals detected
- [list, if any]

### Suggested action
- [specific actions for the tier]

### Emergency resources
- The local emergency number given in the system prompt
- The nearest emergency department or psychiatric emergency service
- A local 24-hour crisis line, where one is available

## 8. Links with other health factors

### Sleep and mental health
**Strength of association**: high / medium / low

**Main findings**:
- Sleep duration versus PHQ-9 score: [description; a coefficient only if computed from paired values, with the number of pairs]
- Sleep quality versus emotional stability: [description]
- Main sleep problems: [list]
- Possible benefit of better sleep for mental state: [description]

**Suggestions**:
- [specific sleep suggestions]

### Exercise and mood
**Strength of association**: high / medium / low

**Main findings**:
- Exercise frequency versus mood improvement: [description]
- Most effective exercise types: [list]
- Mood change after exercise: [description]

**Suggestions**:
- [specific exercise suggestions]

### Nutrition and mental health
**Strength of association**: high / medium / low

**Main findings**:
- Caffeine intake versus anxiety: [description]
- Sugar intake versus mood swings: [description]
- Possible low nutrient intake: [list]

**Suggestions**:
- [specific nutrition suggestions]

### Chronic conditions and mental health
**Strength of association**: high / medium / low

**Main findings**:
- [Condition] versus mental state: [description]
- Effect of condition burden on mental health: [description]
- Functional limits versus mood: [description]

**Suggestions**:
- [specific overall health-management suggestions]

## 9. Overall suggestions

### Immediate action (if applicable)
- [if there is an urgent issue, list the action needed now]

### This week's action plan
1. [action 1] - priority: high / medium / low
2. [action 2] - priority: high / medium / low
3. ...

### This month's goals
1. [goal 1]
2. [goal 2]
3. ...

### What to keep doing
- [list what is going well and encourage it]

### What to improve
- [list what needs improvement, with specific suggestions]

### Recommended resources
- [books, apps, support groups, online resources]

## 10. Data quality notes

- Data completeness: [excellent / good / fair / needs improvement]
- PHQ-9 assessments: X
- GAD-7 assessments: X
- Mood diary entries: X
- Time span: X days

---

**Suggested next assessment**: [date or interval]

Disclaimer: this review is for reference only and is not a medical diagnosis or treatment advice. If you have any mental health concern, please seek help from a qualified mental health professional or psychiatrist.
```

### Data messages

Not enough data:

```markdown
Not enough data for a trend analysis. At least 3 PHQ-9 or GAD-7 assessments, or 7 days of mood diary entries, are needed. Current data: 2 PHQ-9 assessments and 4 diary entries. Do you have earlier scores or diary notes to add, or would you like me to continue with what is available?
```

No data returned by a tool:

```markdown
I found no stress or sleep check-ins between [start date] and [end date]. Would you like me to look further back, or continue with what you have shared?
```

Nothing supplied by the user:

```markdown
I have no questionnaire scores or mood diary entries for this review. Those come from you, so if you share your PHQ-9 or GAD-7 totals with their dates, or a few days of diary notes, I can start from there.
```

### Short chat summary

Illustrative input: The user supplies PHQ-9 totals of 13 on May 2 and 9 on May 23. They also describe six evening diary entries. Three mention a difficult commute. On two of those evenings the user reports feeling calmer after talking with a friend.

```markdown
**Screening.** Your PHQ-9 score fell four points, from the moderate to the mild symptom range. The totals alone do not tell us what changed in daily life or how you answered the safety question.

**Diary.** You mentioned the commute in three of six entries. On two of those evenings a call with a friend felt helpful. That gives you a strategy to try on the next difficult commute. At your next appointment, it may help to bring one example of how the evenings affected your sleep or functioning.
```
