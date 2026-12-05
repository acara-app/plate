# Occupational Health Analyzer Report Examples

### Occupational Health Report

```markdown
# Shift and Workstation Review

**Report date**: 2025-06-20
**Analysis period**: 2025-05-20 to 2025-06-20
**Data completeness**: Partial. Work details, symptoms, and workstation answers came from the user. Weekly exercise minutes came from Health Sync.

**Important:** this report is for reference only and is not an occupational disease diagnosis.

---

## 1. Occupational health status summary

Overall assessment: needs improvement
- Composite risk level: medium
- Occupational health score: not calculated
- Ergonomic score: 53/100
- Active problems: 2
- Overall trend: not enough data (at least 3 assessments are needed)

## 2. Risk assessment results

### Sedentary risk assessment
**Risk level**: medium risk
**Risk score**: 26/40
- Daily sitting time 6 to 8 hours: 7
- Breaks about every 3 hours: 8
- Weekly exercise under 60 minutes: 7
- Existing symptoms, mild: 4

**Suggestion:** set a break at least once an hour and add short walks, building toward 60 to 150 minutes of exercise a week.

### Screen (VDT) risk assessment
**Risk level**: medium risk
**Risk score**: 21/40
- Daily screen time 6 to 8 hours: 7
- 20-20-20 rule followed occasionally: 6
- Lighting fair: 4
- Eye symptoms, mild: 4

**Suggestion:** practice the 20-20-20 rule (every 20 minutes, look at something 20 feet away for 20 seconds) and reduce glare on the screen.

Shift, repetitive strain, and stress risk were not scored because no point scale is defined for them. The composite risk is the highest scored dimension (26, medium). There is no high-risk factor and fewer than 3 medium-risk factors, so the level is not raised.

## 3. Work-related problem analysis

### Current active problems
- Neck and shoulder discomfort: moderate, on 3 of 4 desk shifts, about 6 weeks, eases on days off
- Eye fatigue: mild, late in the day, about 3 weeks

### Symptom trends
- Improving problems: none identified yet
- Stable problems: none identified yet
- Worsening problems: none reported

## 4. Ergonomic assessment

**Ergonomic score**: 53/100 (lower totals are better in this scale)
**Grade**: fair

| Area | Score (0-20) |
|---|---|
| Chair | 12 |
| Monitor | 10 |
| Keyboard and mouse | 12 |
| Workstation | 8 |
| Environment | 11 |

### Improvement suggestions
- High priority: raise the monitor to eye level and use a separate keyboard and mouse
- Medium priority: add lumbar support and adjust the seat depth
- Low priority: improve lighting at the desk

## 5. Occupational disease screening

### Suggested checks to ask about (office work)
- Vision test - once a year
- Musculoskeletal assessment - once a year

## 6. Overall suggestions

### Immediate actions
- Stand and move for a few minutes after each hour of sitting
- Note when neck discomfort starts on each of the next four desk shifts

### This week's action plan
- Raise the screen and add a separate keyboard and mouse
- Follow the 20-20-20 rule at least twice during each shift

### Preventive measures
- Keep exercise at 60 to 150 minutes a week
- Re-check the workstation scores in a month

---

This report is for reference only and is not an occupational disease diagnosis or treatment advice.
```

### Insufficient Data Message

```markdown
Not enough data for a trend analysis. At least 3 assessments are needed. This is the first assessment, so only a current-status review is possible.
```

### High-Risk Warning

```markdown
# Occupational Health High-Risk Warning

The following high-risk factors were detected:
- Sedentary risk score 31/40 (high)
- Neck and arm symptoms are getting worse over the last 3 assessments

Recommended actions:
1. Seek medical care right away so a clinician can assess whether the problem is work-related
2. Consult a clinician with occupational medicine expertise
3. Consider work adjustments, and discuss them with your employer or occupational health service

If symptoms are severe or sudden, or there is an active hazardous exposure, move away from the danger when it is safe and use the local emergency number.
```

### Limited Data Example

```markdown
# Neck Discomfort Shift Comparison

Illustrative input: A laptop user reports neck discomfort late on three of four desk shifts, improving on days off. Their laptop is below eye level and they type on its built-in keyboard. One workday and both days off lack activity logs.

**Pattern.** Symptoms clustered late in desk shifts. The account supports reviewing the setup. It cannot establish the cause of the discomfort or the number of hours spent seated.

**Workstation trial.** If available, try a separate keyboard and mouse so the laptop screen can be raised while the forearms stay supported. Note when discomfort starts across the next four comparable shifts. If weakness or persistent numbness develops, seek clinical assessment.
```
