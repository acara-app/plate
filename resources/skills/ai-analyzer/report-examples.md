# AI Analyzer Report Examples

Every number below is illustrative. Replace them with the user's own data.

### Comprehensive Report

```markdown
# Combined Health Review

## Window and Data Used
2026-10-01 to 2026-10-31. Health Sync: sleep, steps, weight, blood pressure. Not available: lab results, mental-health scores.

## Overall Assessment
- Sleep and activity are steady. Blood pressure readings are mostly in the user's usual range.
- One reading cluster needs follow-up with a clinician (see the risk factor review).

## Domain Table

| Domain | Dated evidence | Interpretation | Uncertainty |
|---|---|---|---|
| Sleep | 28 of 31 nights, average 6.9 hours | Slightly short on workdays | Three nights missing |
| Activity | 30 of 31 days, average 7,400 steps | Stable | Wrist not worn on one day |
| Blood pressure | 9 readings, 4 above the user's stated goal | Worth a clinician's review | Few readings, mixed times of day |

## Correlation Findings
- Across 12 paired days, sleep averaged 7.2 hours after the five longer-walk days and 6.5 hours after the other seven, about 0.7 hours more.
- Days off also tended to be longer-walk days, so the work schedule could explain part of the difference.
- This is an observation, not a cause. It does not supply a sleep-disorder or cardiovascular risk score.

## Personalized Suggestions
- **Level 1 (general)**: keep a regular sleep window.
- **Level 2 (reference)**: keep the same walking and sleep records for two weeks and separate workdays from days off.
- **Level 3 (medical)**: bring the blood pressure readings to your clinician. This needs a doctor's confirmation.

For reference only. This does not diagnose, treat, or replace medical care.
```

### Quick Summary

```markdown
# Quick Summary

- Key indicators: sleep 6.9 hours, steps 7,400, weight 78.2 kg (stable)
- Warning: 4 of 9 blood pressure readings above your goal
- Main suggestion: keep a sleep window and share the readings with your clinician
```

### Risk Factor Review

```markdown
# Risk Factor Review

## Observed Factors
- Blood pressure readings above goal on 4 of 9 days
- Weight stable over the window
- Family history and lab values: not available

## What Would Change the Assessment
- A clinician's blood pressure measurements and any lab results
- If you ran a validated calculator, share its name and result. It would be read as that tool describes itself, and a screening score is not a 10-year event probability.

## Next Step
Discuss the readings with your clinician. Plate does not calculate a risk score.
```

### Trend and Change-Point Report

```markdown
# Trend Report

| Measure | Direction | Change point | Note |
|---|---|---|---|
| Sleep duration | Flat | None | 28 nights |
| Daily steps | Up | Week of 2026-10-12 | Coincides with a new commute |
| Resting heart rate | Flat | None | One outlier reading, device was off the wrist |

The direction is described over this window only. No disease or future value is projected.
```

---

**Last updated**: 2026-12-05
**Maintainer**: Acara App
