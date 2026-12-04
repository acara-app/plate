# Choosing a trend method

Use the simplest calculation that answers the question. Keep the observations, units, sample dates, missingness and denominator visible in the answer.

## Daily values and window comparisons

Use the daily statistic appropriate to the metric. Summing steps across a day is meaningful. Summing blood pressure readings is not. An average of daily means gives each observed day equal weight. If the user wants a mean across all individual readings, use the original observations or weight compatible unrounded daily means by their counts. State which question the result answers.

For two windows, change is current summary minus baseline summary. If 6 of 7 baseline days averaged 5,000 steps and 5 of 7 current days averaged 5,500 steps, the change is +500 steps per observed day (+10%). A smaller weekly total in the second window might simply reflect fewer recorded days.

## Smoothing and slope

A seven-day trailing mean uses the seven *calendar days* ending on each date. Keep missing days missing. If using partial windows, state how many observed days were required and report their counts. A weekly median is useful when a few readings are unusually high or low. Retain the original readings when an extreme is relevant to safety.

For a linear trend, use elapsed days as the time axis, including gaps. The least-squares slope is the sum of (time deviation × value deviation) divided by the sum of squared time deviations, where deviations are from the sample means. Report units per day or multiply by seven for units per week. Require multiple distinct dates, comparable methods and a reasonably linear pattern. Two endpoints yield an interval change, with little evidence for extrapolation.

## Outliers and sustained changes

On a sufficiently sampled and stable baseline, the interquartile range is Q3 − Q1. A value beyond Q1 − 1.5 × IQR or Q3 + 1.5 × IQR is a candidate for inspection. Check the source, unit, symptoms and repeat measurements. This statistical flag neither sets a medical threshold nor justifies automatically dropping the value.

For a suspected change point, show the dates on both sides, comparable window summaries and whether the change persisted. A cuff replacement, new logging schedule or changed lab assay can shift a whole series. A CUSUM chart requires a specified baseline, expected variability and decision limits. Without those inputs, describe the observed shift instead of reporting a calibrated alarm.

## Paired and lagged relationships

Pair observations by the question's time ordering, for example evening activity on day D with sleep that night, or sleep ending on day D with mood later on day D. Exclude unpaired dates and give the remaining count. A correlation of two separately averaged windows does not describe day-to-day association.

Pearson r is the sum of paired deviation products divided by the square root of the product of each series' summed squared deviations. Use Spearman correlation for monotonic rank comparisons by assigning average ranks to ties before applying the same calculation. A constant series has undefined correlation. With few pairs or a pattern driven by a single point, describe the observations. A shared trend, weekly cycle or repeatedly trying different lags can create a misleading association.
