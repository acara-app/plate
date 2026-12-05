# Choosing a trend method

Use the simplest calculation that answers the question. Keep the observations, units, sample dates, missingness, and denominator visible in the answer.

This file explains each analysis method: what it is for, the inputs it needs, the steps and formulas, the exact parameters and thresholds, and how to read the result. SKILL.md decides which dimensions to analyze and when to raise a flag. This file decides how to calculate.

## How calculations work in chat

- You cannot run code, open files, or call a statistics library. Every calculation is done by hand in the reply, on the dated values that tools returned this turn.
- Show the inputs (the dates and values used), the formula, and the result, so the user can check them. State how many days or readings each result rests on.
- A calculated figure is your calculation from returned values. It is not a new measurement, and no program produced it.
- When a series is too long to calculate reliably in chat, ask `health_specialist` for aggregated daily summaries over the same window and calculate from those.
- If a method needs more data than exists, say so instead of approximating.
- The blocks below set out the order of the steps and the formulas. They are not programs to execute.

## Comparing windows and daily values

Use the daily statistic appropriate to the metric. Summing steps across a day is meaningful. Summing blood pressure readings is not. An average of daily means gives each observed day equal weight. If the user wants a mean across all individual readings, use the original observations or weight compatible unrounded daily means by their counts. State which question the result answers.

For two windows, change is the current summary minus the baseline summary. If 6 of 7 baseline days averaged 5,000 steps and 5 of 7 current days averaged 5,500 steps, the change is +500 steps per observed day (+10%). A smaller weekly total in the second window might simply reflect fewer recorded days.

## Algorithm overview

| Algorithm | Purpose | Data requirement | Output |
|---|---|---|---|
| Linear regression | Trend detection | 3 or more data points | Slope, intercept, R squared |
| Moving average | Smoothing | 5 or more data points | Smoothed curve |
| Pearson correlation | Continuous-variable correlation | 30 or more data points | Correlation coefficient (-1 to 1) |
| Spearman correlation | Ordinal-variable correlation | 30 or more data points | Correlation coefficient (-1 to 1) |
| CUSUM | Change-point detection | 10 or more data points | Change-point positions |
| Percentile | Outlier detection | 20 or more data points | List of outliers |
| Time series decomposition | Seasonality analysis | 12 or more data points | Trend + seasonal + residual |

Where this table and the data-volume table at the end of this file disagree, apply the larger minimum and say which one you used.

---

## 1. Time series analysis

### 1.1 Trend detection (linear regression)

**Purpose:** identify the direction and strength of a linear trend in the data over time.

**Method:** least-squares linear regression. Minimum 3 data points.

**Inputs:** n dated values in date order, for example (2025-10-01, 70.8 kg), and so on.

**Steps**
1. Turn each date into the number of days since the first date. The first point is day 0. Count calendar days so that gaps are kept.
2. Let x be those day numbers and y the values. Calculate the mean of x and the mean of y.
3. Calculate the slope and the intercept.
4. Calculate R squared, the coefficient of determination.
5. Calculate the total change and the percent change from the first and last observed values.
6. Label the direction and the trend strength.

```text
mean of x = (x1 + x2 + ... + xn) / n
mean of y = (y1 + y2 + ... + yn) / n

slope = SUM[(xi - mean of x) * (yi - mean of y)] / SUM[(xi - mean of x)^2]
intercept = mean of y - slope * mean of x

fitted value i = slope * xi + intercept
SS_total = SUM[(yi - mean of y)^2]
SS_residual = SUM[(yi - fitted value i)^2]
R^2 = 1 - SS_residual / SS_total

total change = last value - first value
percent change = total change / first value * 100
```

**Direction** (the slope is in the metric's units per day)
- slope above 0.001: increasing
- slope below -0.001: decreasing
- otherwise: stable

**Trend strength** (by the absolute value of R squared)
- above 0.7: strong
- above 0.4, up to 0.7: moderate
- 0.4 or below: weak

**Reading the result**
- slope above 0: rising trend
- slope below 0: falling trend
- slope near 0: stable
- R squared above 0.7: strong trend (good fit)
- R squared below 0.4: weak trend (poor fit)
- R squared above 0.5 is the accuracy standard for a reliable trend (see Algorithm validation)

**Output:** slope (change per day), intercept, R squared (0 to 1, and closer to 1 means a better fit), direction, total change, percent change, trend strength.

**Worked example** (weight over 90 days)

| Field | Value |
|---|---|
| Slope | -0.018 (0.018 kg lost per day) |
| R squared | 0.82 (strong trend) |
| Direction | Decreasing |
| Total change | -2.3 kg over 90 days |
| Percent change | -3.2% |
| Trend strength | Strong |

**Notes**
- The slope is per day. Multiply it by 7 for a change per week.
- The percent change uses the first and last observed values, not the fitted line. It is undefined when the first value is 0.
- The 0.001 cutoff is in the metric's own units per day, so it does not scale across metrics. Report the total change and R squared next to the direction label.
- If every value is the same, R squared is undefined. Describe the series as flat.
- Two endpoints give an interval change only. They are not enough for a regression, so do not extrapolate from them.

### 1.2 Moving average (smoothing)

**Purpose:** smooth short-term fluctuation and bring out the longer-term trend.

**Method:** simple moving average (SMA). Minimum 5 data points. Default window size 7.

**Steps** (for each point i, counting points from 0)
1. half = the whole number part of (window size / 2). For a window of 7, half is 3.
2. The window runs from point i - half to point i + half, cut off at the first and last point of the series.
3. The smoothed value is the mean of the original values inside the window.
4. Keep the date and the original value beside the smoothed value.

```text
start = larger of 0 and (i - half)
end = smaller of n and (i + half + 1)
smoothed value i = mean of the original values from start up to, but not including, end
```

**Notes**
- Near the start and the end of the series the window is cut off, so the first and last few smoothed values average fewer points than the window size.
- For an even window size the window holds 2 x half + 1 points, for example 31 points for a window of 30.
- The window is counted in recorded points. It equals days only when there is one point per calendar day. With gaps, say how many observed days each window held.

**Window size choice**
- 7 days: weekly smoothing (removes fluctuation within the week)
- 30 days: monthly smoothing (removes fluctuation within the month)
- 90 days: quarterly smoothing (removes fluctuation within the quarter)

### 1.3 Weighted moving average

**Purpose:** give recent data a higher weight, so the average responds faster to a change in trend.

**Method:** linear weights. Default window size 7, so the weights are 1, 2, 3, 4, 5, 6, 7 with the highest weight on the most recent point.

**Steps** (the first window size - 1 points have no value, because they lack a full window)
1. For each point from the window-size-th point onward, take that point and the window size - 1 points before it.
2. Multiply each value by its weight: 1 for the oldest point in the window, up to the window size for the newest.
3. Add up the weighted values and divide by the sum of the weights. For a window of 7 the sum of the weights is 28.
4. Keep the date and the original value beside the smoothed value.

```text
smoothed value = (1 * oldest + 2 * next + ... + w * newest) / (1 + 2 + ... + w)
```

Here w is the window size.

### 1.4 Time series decomposition

**Purpose:** split a time series into a trend part, a seasonal part, and a residual part.

**Method:** a simplified additive model, Y = Trend + Seasonal + Residual. Minimum 12 data points. Default period 7. The method is sometimes called an STL decomposition (seasonal-trend decomposition using Loess), but the procedure below is the simplified version that is actually specified.

**Steps**
1. **Trend.** Apply the moving average of section 1.2 with the window size set to the period.
2. **Detrended value.** For each point, subtract its trend value from its original value.
3. **Seasonal part.** Number the points 0, 1, 2, and so on in date order. Group the detrended values by position in the cycle, which is the point number modulo the period. The seasonal value for each position is the mean of the detrended values in that group. This gives one seasonal value for each position in the cycle.
4. **Residual.** For each point, subtract the trend value and the seasonal value for its position from the original value.
5. **Seasonality check.** The series has seasonality when (largest seasonal value - smallest seasonal value) is greater than 0.5 times the standard deviation of the values.

```text
Y = Trend + Seasonal + Residual
residual i = value i - trend i - seasonal value for position (i modulo period)
has seasonality = (max seasonal - min seasonal) > 0.5 * standard deviation of the values
```

**Output:** the trend values, the seasonal values, the residuals, and whether seasonality is present.

**Notes**
- With a period of 7 and one value per day, each position is a day of the week counted from the first date. Say which weekday each position stands for.
- Use the sample standard deviation from section 5.1 and say so.

---

## 2. Correlation analysis

### 2.1 Pearson correlation

**Purpose:** measure the strength of the linear relationship between two continuous variables.

**Range:** -1 (perfect negative correlation) to 1 (perfect positive correlation). 0 means no linear relationship. Minimum 30 data points.

```text
r = SUM[(xi - mean of x) * (yi - mean of y)] / sqrt( SUM[(xi - mean of x)^2] * SUM[(yi - mean of y)^2] )
```

**Inputs:** two lists of numbers of the same length, paired by matching day or by a justified lag. At least 2 pairs are needed. If the lists differ in length or there are fewer than 2 pairs, the result is invalid.

**Steps**
1. Pair the observations. Drop dates that have only one of the two values, and record the number of pairs n.
2. Calculate the mean of x and the mean of y.
3. For each pair calculate dx = x - mean of x and dy = y - mean of y.
4. Add up dx * dy (the numerator), dx * dx (call it SXX), and dy * dy (call it SYY).
5. The denominator is the square root of (SXX * SYY). If the denominator is 0, one series does not vary. Some implementations return 0 in that case to avoid dividing by zero, but a 0 would read as "no correlation". Say instead that the correlation cannot be calculated because one series is constant.
6. r = numerator / denominator.
7. Calculate the significance (below).
8. Label the strength and the direction (below).

**Significance**

```text
t = r * sqrt((n - 2) / (1 - r^2))
p = 2 * (1 - cumulative Student t distribution at |t|, with n - 2 degrees of freedom)
```

- p below 0.05: significant
- p below 0.1: marginal
- otherwise: not significant

An exact p-value needs the Student t distribution. If you cannot calculate it reliably, show t and the degrees of freedom and say that significance was not assessed.

**Strength** (by the absolute value of r)
- above 0.7: strong
- above 0.4: moderate
- above 0.2: weak
- otherwise: very weak

**Direction**
- r above 0.3: positive
- r below -0.3: negative
- otherwise: none

**Reading the coefficient**

| r | Meaning |
|---|---|
| above 0.7 | Strong positive correlation |
| above 0.4, up to 0.7 | Moderate positive correlation |
| above 0.2, up to 0.4 | Weak positive correlation |
| -0.2 to 0.2 | No correlation |
| -0.4 up to, but not including, -0.2 | Weak negative correlation |
| -0.7 up to, but not including, -0.4 | Moderate negative correlation |
| below -0.7 | Strong negative correlation |

**Output:** coefficient, significance label, p-value, strength, direction.

**Worked example**
- Sleep hours: 7.5, 6.2, 5.8, 7.0, 6.5, 8.0, 6.8
- Mood scores: 8, 6, 5, 7, 6, 9, 7
- Means: 6.83 and 6.86. SXX is 3.41, SYY is 10.86, and the sum of dx * dy is 6.03.
- r = 6.03 / sqrt(3.41 * 10.86) = 6.03 / 6.09 = 0.99.
- t = 0.99 * sqrt(5 / (1 - 0.98)) = about 15.8 with 5 degrees of freedom, so p is below 0.001.
- Reading: sleep duration and mood score show a strong positive correlation that is statistically significant.

This example has 7 pairs, far below the 30-point minimum, and only shows the arithmetic. In a real answer with so few pairs, describe the observations instead of reporting a coefficient.

### 2.2 Spearman rank correlation

**Purpose:** measure the monotonic relationship between two ordinal variables or two non-normally distributed variables. Minimum 30 data points.

**Features**
- Not sensitive to outliers.
- Can detect a nonlinear monotonic relationship.
- Suits ordered categorical data.

**Steps**
1. Pair the observations as in section 2.1, with at least 2 pairs.
2. Rank each variable on its own: the smallest value gets rank 1, the next gets rank 2, and so on. Give tied values the average of their rank positions, so that equal values get equal ranks.
3. Apply the Pearson formula from section 2.1 to the two lists of ranks. The result is the Spearman coefficient, rho.
4. If the denominator is 0 (a series has the same rank for every value), rho cannot be calculated.
5. Label the strength and the direction.

**Strength** (by the absolute value of rho)
- above 0.7: strong
- above 0.4: moderate
- otherwise: weak

**Direction**
- rho above 0.3: positive
- rho below -0.3: negative
- otherwise: none

**Output:** coefficient, strength, direction. No p-value is specified for the Spearman method.

### 2.3 Cross-correlation

**Purpose:** detect a lagged relationship between two time series. For example: does today's sleep affect tomorrow's mood?

**Defaults:** maximum lag 7 days. A lag needs at least 10 pairs, otherwise it is skipped.

**Steps** (for each lag from minus the maximum lag up to plus the maximum lag)
1. Pair the observations:
   - lag 0 or positive: pair x on day t + lag with y on day t. That is, x is observed later than y by the lag.
   - lag negative: pair x on day t with y on day t + the size of the lag. That is, y is observed later than x.
2. If fewer than 10 pairs remain, skip this lag.
3. Calculate the Pearson coefficient and its significance for the pairs, as in section 2.1.
4. Keep the lag, the coefficient, and the significance.
5. After all lags, pick the lag with the largest absolute coefficient. This is the best lag.

**Output:** the coefficient for every lag, the strongest correlation, and the best lag.

**Reading the lag** (x is sleep hours, y is mood score)
- Lag 0: sleep and mood on the same day.
- Lag -1: sleep on day t with mood on day t + 1, which tests whether today's sleep affects tomorrow's mood.
- Lag 1: sleep on day t + 1 with mood on day t, which means the mood came before the sleep.

**Worked example:** sleep hours against mood scores with a maximum lag of 3. The strongest correlation is at lag 0 (r = 0.78). Today's sleep is most correlated with today's mood.

**Notes**
- Both series should have one value per day, aligned by date. With gaps, pair by date and drop the unpaired days.
- Trying many lags and keeping the strongest inflates the chance of a chance finding. Report how many lags were tried.
- A shared trend or a weekly cycle in both series can produce a lagged correlation that is not a real association.

---

## 3. Change point detection

### 3.1 CUSUM (cumulative sum)

**Purpose:** detect significant change points in a time series.

**Principle:** accumulate the deviations from the mean. When the cumulative sum changes sign or passes a threshold, mark a change point. Minimum 10 data points. Default threshold 5.

**Steps**
1. Calculate the mean of all n values.
2. Build the cumulative sum list. Start with 0, then add (value - mean) one value at a time. The list has n + 1 entries, numbered 0 to n.
3. For each entry i from 1 to n - 1, compare the previous entry p (entry i - 1) with the current entry c (entry i). Mark point i as a candidate when any of these holds:
   - p is above 0 and c is below 0
   - p is below 0 and c is above 0
   - the absolute value of c is above the threshold
4. For each candidate point i, calculate:
   - the mean of up to 5 values before point i (values i - 5 to i - 1, fewer at the start of the series)
   - the mean of up to 5 values from point i (values i to i + 4, fewer at the end of the series)
   - change = mean after - mean before
   - type = increase if change is above 0, decrease if below 0, no change if 0
   - magnitude = the absolute value of change
5. Report the point number, its date, the change, the type, and the magnitude.

```text
cumulative sum 0 = 0
cumulative sum i = cumulative sum (i - 1) + (value i - mean of all values)
```

**Notes**
- This version uses the series' own mean and a fixed threshold in the metric's own units. A formal CUSUM needs a specified baseline, expected variability, and decision limits. Without those inputs, treat the output as candidate dates to inspect, and describe the observed shift instead of reporting a calibrated alarm.
- A change point counts only when at least 2 consecutive data points support it.
- Show the dates on both sides, comparable window summaries, and whether the change persisted.
- A cuff replacement, a new logging schedule, or a changed lab assay can shift a whole series. Check for these before calling a change real.

### 3.2 Sliding-window t test

**Purpose:** detect whether the means of two adjacent time periods differ significantly.

**Default window size:** 7.

**Steps** (for each position i, counting values from 0, from i = window size up to i = n - window size - 1)
1. Take the window size values just before position i as the before window, and the window size values starting at position i as the after window.
2. Calculate the mean of each window.
3. Calculate the variance of each window, dividing by (window size - 1).
4. Calculate the t statistic.
5. Calculate the degrees of freedom.
6. Choose the critical value for alpha 0.05, two-tailed.
7. If the absolute value of t is above the critical value, record the position as a change point.

```text
pooled standard deviation = sqrt(variance before + variance after)
t = (mean after - mean before) / (pooled standard deviation * sqrt(2 / window size))
degrees of freedom = 2 * window size - 2
critical value = 1.96 if the degrees of freedom are above 30, otherwise 2.0 (a simplification)
```

With the default window of 7, the degrees of freedom are 12, so the critical value is 2.0.

**For each recorded change point:** the position, its date, the t statistic, the p-value (2 * (1 - the standard normal cumulative distribution at the absolute value of t)), the change (mean after - mean before), and the type (increase if the mean after is above the mean before, otherwise decrease).

**Notes**
- If both windows are constant, the pooled standard deviation is 0 and t cannot be calculated.
- A full scan evaluates every position, which is too long to do reliably by hand. In chat, evaluate the positions around a suspected change, for example a date flagged by CUSUM, a medication start date, or a change of device. Say which positions were tested.

---

## 4. Outlier detection

### 4.1 Percentile method

**Purpose:** identify extreme values that fall outside the normal range.

**Minimum:** 20 data points. **Defaults:** lower percentile 5, upper percentile 95.

**Steps**
1. Sort the values from smallest to largest.
2. Find the two bounds. Positions count from 0 in the sorted list.
3. Mark the outliers: a value below the lower bound is low, and a value above the upper bound is high.
4. Report the two bounds, each outlier (date, value, type), the number of outliers, and the outlier rate.

```text
lower bound = sorted value at position floor(n * lower percentile / 100)
upper bound = sorted value at position floor(n * upper percentile / 100)
outlier rate = number of outliers / n
```

### 4.2 IQR method (interquartile range)

**Purpose:** detect outliers with the boxplot rule.

**Default multiplier:** 1.5.

**Steps**
1. Sort the values from smallest to largest. Positions count from 0.
2. Find the quartiles.
3. Calculate the interquartile range and the two fences.
4. Mark the outliers: a value below the lower fence is low, and a value above the upper fence is high.
5. Rate the severity of each outlier.
6. Report Q1, Q2, Q3, the IQR, both fences, and each outlier (date, value, type, severity).

```text
Q1 = sorted value at position floor(n * 0.25)
Q2 = sorted value at position floor(n * 0.5)   (the median)
Q3 = sorted value at position floor(n * 0.75)
IQR = Q3 - Q1
lower fence = Q1 - multiplier * IQR
upper fence = Q3 + multiplier * IQR
```

**Severity**
- extreme: the value is below (lower fence - 2 * IQR) or above (upper fence + 2 * IQR)
- mild: any other outlier

**Notes**
- A value beyond a fence is a candidate for inspection. This statistical flag neither sets a medical threshold nor justifies dropping the value automatically.
- Check the source, the unit, symptoms, and repeat measurements. Keep the original reading whenever an extreme is relevant to safety.
- Use the rule on a sufficiently sampled and stable baseline.

---

## 5. Statistical measures

### 5.1 Descriptive statistics

For n values, sorted from smallest to largest (positions count from 0):

```text
count = n
mean = sum of the values / n
median = sorted value at position floor(n / 2)
mode = the most frequent value
variance = SUM[(value - mean)^2] / (n - 1)
standard deviation = sqrt(variance)
range = largest value - smallest value
minimum = smallest value
maximum = largest value
25th percentile = sorted value at position floor(n * 0.25)
50th percentile = the median
75th percentile = sorted value at position floor(n * 0.75)
IQR = 75th percentile - 25th percentile
coefficient of variation (CV) = standard deviation / mean * 100   (0 when the mean is 0)
```

**Notes**
- The variance divides by (n - 1), so it is the sample variance.
- The coefficient of variation compares variability across data with different units.
- If several values tie for the most frequent, report the first one reached when counting frequencies, or name them all.

### 5.2 Rate of change

Needs at least 2 values.

**Steps**
1. Simple rate, from first to last value.
2. Step rate for every pair of consecutive values.
3. Average step rate, and the standard deviation of the step rates (dividing by the number of step rates minus 1).
4. Largest and smallest step rates.

```text
simple rate (%) = (last value - first value) / first value * 100
step rate i (%) = (value i - value i-1) / value i-1 * 100
average step rate = mean of the step rates
volatility = standard deviation of the step rates
maximum gain = the largest step rate
maximum loss = the smallest step rate (the most negative)
```

**Output:** total rate of change (%), average daily rate (%), standard deviation of the daily rate, volatility, maximum daily gain (%), maximum daily loss (%).

**Notes**
- The step rates are per consecutive record. They are daily rates only when records are daily.
- A previous value of 0 makes a step rate undefined.
- Two other ways to express a change: sequential change compares a period with the one immediately before it, and year over year compares it with the same period a year earlier.

---

## 6. Predictive insight generation

These rules generate flags for review. They are screening prompts, not diagnoses. Word every message as something to discuss with a clinician.

### 6.1 Risk assessment

**Inputs:** the current BMI, the percent change in weight across the window, the most frequent symptom and its count, and the overall medication adherence percentage.

**Rules**

| Risk | Condition | Severity | Message |
|---|---|---|---|
| Underweight | BMI below 18.5 | Moderate | A low BMI may affect immunity |
| Overweight | BMI above 28 | Moderate, and high when BMI is above 30 | A high BMI raises chronic disease risk |
| Rapid weight change | Absolute percent change above 10 | High | A weight change of that size (to 1 decimal place) needs attention |
| Frequent symptoms | Average monthly count above 10 | High | The symptom occurs about N times a month, so consider seeing a clinician |
| Poor adherence | Adherence below 70 | Moderate | Low adherence may affect how well the treatment works |

**How to calculate**
- The average monthly count is the symptom count divided by the number of months in the window. The original rule divides by 3 because it assumes a 3-month window.
- N in the message is the average monthly count rounded to a whole number.
- Report each risk with its type, severity, the factor, and the value that triggered it.

### 6.2 Preventive suggestion generation

**Inputs:** the trends, the correlations, and the risks from section 6.1.

**Rules**

| Condition | Type | Priority | Message |
|---|---|---|---|
| Weight trend is decreasing | Maintain | Low | Weight management is going well, so keep the current approach |
| Symptom trend is decreasing | Positive | Low | Symptom frequency is falling, so continue the current care plan |
| Sleep duration against mood score has a coefficient above 0.7 | Improvement | High | Raising sleep to 7 to 8 hours may improve mood |
| Medication adherence against symptom frequency has a coefficient below -0.6 | Improvement | High | Improving adherence may reduce symptom episodes |
| A poor-adherence risk was found | Action | High | Set medication reminders and raise adherence to above 90% |

**Ordering:** sort the suggestions by priority, high first, then moderate, then low.

**Notes**
- The two improvement messages rest on correlations. State that they are associations, not proof that the change would help.
- Do not give the "weight management is going well" message when the loss is also flagged as rapid or unintentional.
- The reminder in the last rule is a suggestion for the user to set one on their own phone or with a pill organizer.

### 6.3 Early warnings

**Inputs:** the weight trend, the symptom trend, and the lab results.

**Rules**

| Warning | Condition | Urgency | Message |
|---|---|---|---|
| Weight loss | Percent change below -10 | High | Rapid weight loss of more than 10%, so consider talking to a clinician |
| Symptom increase | Symptom frequency trend is increasing | Moderate | Symptoms are becoming more frequent, so pay attention and record the triggers |
| Lab worsening | An indicator's trend is worsening and its value is abnormal | High | The indicator is worsening and abnormal, so consider seeing a clinician |

**For each warning, report:** its type, urgency, and message. For the weight warning, also report the threshold (-10) and the current value. For a lab warning, also report the indicator name, its current value, and its reference range.

---

## 7. Preparing chart data

These sections describe what a chart should contain. In chat, follow the current visual catalog, use a returned dataset for personal time-series charts when one is available, and otherwise give a compact dated table.

### 7.1 Line chart data

- X axis: dates, as categories, labeled "Date".
- Y axis: values, labeled with the metric name and its unit.
- One series named for the metric, drawn as a smooth line.
- A reference line at the average of the series, labeled "Mean".
- Table version: dated rows with the value in the column heading's unit and a final row for the mean.

### 7.2 Heatmap data

- Input: a correlation matrix. Each cell holds the position on the x axis, the position on the y axis, and the correlation value.
- Axes: variable names on both axes.
- Tooltip text: the two variable names, then "correlation coefficient" and the value to 2 decimal places.
- Scale: from -1 to 1, shown horizontally, as an 11-step diverging scale that runs from dark blue (strong negative) through pale yellow (near 0) to dark red (strong positive).
- Each cell shows its value to 2 decimal places.
- Table version: a compact matrix of coefficients to 2 decimal places, with the number of pairs behind each.

---

## Algorithm selection guide

### By data type

| Data type | Recommended method | Output |
|---|---|---|
| Weight or BMI trend | Linear regression | Slope, R squared, direction |
| Symptom frequency | Descriptive statistics | Counts, percentages |
| Medication adherence | Percentage calculation | Adherence % |
| Continuous variable correlation | Pearson correlation | Correlation coefficient |
| Ordinal variable correlation | Spearman correlation | Correlation coefficient |
| Time series pattern | Time series decomposition | Trend + seasonal + residual |
| Change detection | CUSUM or t test | List of change points |
| Extreme value detection | IQR method | List of outliers |

### By data volume

| Data volume | Recommended method | Caution |
|---|---|---|
| Fewer than 5 points | Descriptive statistics | No trend analysis is possible |
| 5 to 20 points | Linear regression, moving average | Trend reliability is limited |
| 20 to 60 points | Linear regression, correlation analysis | Preliminary analysis is possible |
| More than 60 points | All methods | Results are reliable |

---

## Efficiency in chat

The original performance rules were about reading data files and caching results. In chat the same ideas apply as follows.

- Ask only for the window and the metrics that the question needs, and do not request the same series twice in one answer.
- Reuse intermediate results, such as a mean or a sum of squared deviations, instead of recalculating them.
- Calculate only the dimensions the question needs, and prepare chart data only when a chart is wanted.

---

## Algorithm validation

### Validation methods

- **Cross-validation:** split the data into a training set and a test set and check that the algorithm gives stable results. This is practical only for a series long enough to split. Otherwise say the check was not done.
- **Visual check:** lay the data out as a chart or a dated table and check by eye that the detected trend matches what the data shows.
- **Sensitivity analysis:** adjust a parameter, such as the window size, and check whether the result holds.

### Accuracy standards

- **Trend detection:** R squared above 0.5 is a reliable trend.
- **Correlation analysis:** p below 0.05 is statistically significant.
- **Change-point detection:** at least 2 consecutive data points must support the change.
