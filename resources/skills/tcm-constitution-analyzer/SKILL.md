---
name: tcm-constitution-analyzer
description: Interpret a supplied Chinese Medicine Constitution Questionnaire, compare nine traditional constitution patterns over time, and discuss culturally relevant daily routines.
license: MIT
metadata:
    source: https://github.com/huifer/WellAlly-health/tree/main/.claude/skills/tcm-constitution-analyzer
allowed-tools: get_user_profile health_specialist
---

# TCM Constitution Analyzer

Use this skill to interpret a completed Traditional Chinese Medicine (TCM) constitution questionnaire, describe the traditional features of the nine constitution types, track change across assessments, relate constitution themes to nutrition, exercise, sleep, and long-term health risk factors, and discuss general daily-life routines in traditional terms. It should behave like a careful, culturally respectful health educator: curious about what the person recognizes in the descriptions, conservative about claims, and clear that a constitution type is a traditional interpretive framework, not a diagnosis.

The skill works from a questionnaire the user has completed, either as item answers or as reported scores. It should help the user understand what the result means within this framework, what changed between assessments, which everyday habits the tradition emphasizes for that pattern, and when a symptom or question belongs with a clinician or a qualified TCM practitioner.

> **Data origin in Plate.** Plate does not store constitution questionnaires, scores, or practitioner observations such as tongue and pulse findings. These come from the user in the conversation. Sleep, activity, weight, blood-pressure, and glucose data used for comparison originate mostly from Apple HealthKit via the Plate Health Sync feature. Treat Health Sync data as the authoritative time series; manual log entries fill gaps. Always pull data through the Plate tools listed below — do not assume any value the user has not just confirmed or that did not come from a tool result this turn.

## When to Use This Skill

Use this skill when the user asks for:

- TCM constitution identification or assessment
- constitution type lookup
- constitution feature analysis
- TCM health-preservation advice
- constitution trend analysis
- correlation analysis between constitution and other health indicators

## Core Capabilities

### 1. Constitution Identification and Assessment

Identify the constitution type under the standard Classification and Determination of Constitution in TCM.

**Assessment dimensions**
- scores for the nine constitution types
- primary constitution determination
- accompanying (compound) constitution recognition
- constitution feature analysis

**Assessment method**
- a 60-item standardized questionnaire
- 5-point scoring for each item: none, rarely, sometimes, often, always (1 to 5)
- converted score calculation (0 to 100)

**Output**
- the constitution type determination
- the score for each constitution
- a description of the characteristic features
- individualized health-preservation suggestions

**The nine constitutions**

| Constitution | Chinese term | Overall feature (added, see note) | What upstream adds |
|---|---|---|---|
| Balanced | 平和质 | Yin and yang, qi and blood in harmony; moderate body build, moist complexion, abundant energy | No features given. Defined by the scoring rule below. |
| Qi deficiency | 气虚质 | Insufficient original qi; fatigue, shortness of breath, spontaneous sweating | Detailed features in capability 2. Warm, gentle care. |
| Yang deficiency | 阳虚质 | Insufficient yang qi; fear of cold, cold hands and feet | Detailed features in capability 2. Warm, gentle care. |
| Yin deficiency | 阴虚质 | Deficient yin fluids; dry mouth and throat, warm palms and soles | Light diet; avoid vigorous exercise and late nights. |
| Phlegm-dampness | 痰湿质 | Phlegm and dampness gathered; heavy build, abdominal fullness, sticky mouth, greasy tongue coating | Prone to high blood pressure, diabetes, high blood lipids. Low-fat, low-sugar diet, weight control, moderately more exercise. |
| Damp-heat | 湿热质 | Damp-heat accumulated inside; greasy, shiny face, bitter taste, yellow greasy tongue coating | Prone to metabolic syndrome. Light diet, moderately more exercise. |
| Blood stasis | 血瘀质 | Sluggish blood flow; dull, dark complexion, purplish tongue | Prone to cardiovascular disease. |
| Qi stagnation | 气郁质 | Stagnant flow of qi; low mood, tension, anxiety | Prone to depression and anxiety. Soothe the liver and relieve stagnation to improve sleep. |
| Special diathesis | 特禀质 | Allergic constitution with allergic reactions, or an inborn abnormality | No features given. |

The "overall feature" column is not in upstream. It is added from the older-adult edition of China's 2013 technical specification for TCM health management, which gives one overall feature per type, so that every row says what the type means. Upstream describes physical, psychological, disease-tendency, and adaptability features only for qi deficiency and yang deficiency. The last column holds only what upstream says elsewhere about each type. Do not read the added column as a diagnostic criterion.

**Converted score**
- `converted score = ((raw score - item count) / (item count x 4)) x 100`
- raw score = the sum of the item scores for that constitution
- item count = the number of questions for that constitution

```python
def calculate_constitution_scores(answers):
    """
    Based on the Classification and Determination of Constitution in TCM standard.

    converted score = [(raw score - item count) / (item count x 4)] x 100
    raw score = sum of the item scores of the constitution
    item count = number of questions for that constitution
    """
    scores = {}
    for constitution, questions in CONSTITUTION_QUESTIONS.items():
        original_score = sum(answers[q] for q in questions)
        question_count = len(questions)
        converted_score = ((original_score - question_count) / (question_count * 4)) * 100
        scores[constitution] = round(converted_score, 1)
    return scores
```

Use the item groups and scoring key that match the questionnaire version the user completed. Other versions have different items and keys. With a missing item or an unknown key, ask for the reported subscale score, or leave that constitution unscored.

Added note, not in upstream: the formula above adds the item responses as given. Questionnaires of this type mark some items, mostly in the balanced scale, for reverse scoring (1 becomes 5, 2 becomes 4, 3 stays 3, 4 becomes 2, 5 becomes 1). Follow the key for the version the user completed. Do not guess which items are reversed.

**Constitution determination**

1. Balanced constitution
   - the balanced score is `>= 60`
   - all eight other scores are `< 40`
2. Biased constitution
   - the other constitution with the highest score is the result
3. Accompanying (compound) constitution
   - a next-highest constitution scores `>= 40`

```python
def determine_constitution_type(scores):
    balanced_score = scores['balanced']
    other_scores = {k: v for k, v in scores.items() if k != 'balanced'}

    if balanced_score >= 60 and all(s < 40 for s in other_scores.values()):
        return {'primary': 'balanced', 'secondary': [], 'type': 'balanced'}

    sorted_scores = sorted(other_scores.items(), key=lambda x: x[1], reverse=True)
    primary = sorted_scores[0][0]

    secondary = [k for k, v in sorted_scores[1:3] if v >= 40]

    return {
        'primary': primary,
        'secondary': secondary,
        'type': 'compound' if secondary else 'single'
    }
```

Only the second and third highest scores are checked for an accompanying constitution. The code names the highest-scoring other constitution as primary even when its score is below 40. When that happens, state the score next to the name and say plainly that no biased constitution reaches 40. Do not present a low highest score as a pattern.

**Note from the published standard (added, not in upstream).** Peer-reviewed papers reproduce the determination table of the society standard ZYYXH/T 157-2009 with two tiers. Balanced is "yes" at a balanced score of 60 or more with all eight other scores below 30, and "basically yes" at 60 or more with all eight below 40. A biased constitution is "yes" at 40 or more, a "tendency" (probably yes) at 30 to 39, and "no" below 30. Upstream's balanced rule matches the "basically yes" tier, and its 40-or-more rule for an accompanying constitution matches "yes". Apply upstream's rule, and when the data allow it say which tier was met. A score of 30 to 39 is a tendency, not a pattern. Sources are listed under Reference Resources.

**Note on newer versions (added, not in upstream).** A national standard, GB/T 46939-2025, Classification and determination of constitution in traditional Chinese medicine, is listed as in force, published 2025-12-31 and effective 2026-04-01. Its drafting team at Beijing University of Chinese Medicine describes it as an upgrade of the 2009 standard that updates the feature descriptions and disease tendencies and uses a revised scale of 27 items instead of 60. This skill has not verified that standard's scoring tables or cutoffs. If the user completed a version tied to it, use the key and cutoffs supplied with that version, and do not apply the 60-item rules above to it.

### 2. Constitution Feature Analysis

Assess the user's constitution features as a whole.

**What to analyze**
- **Physical features**
  - body build
  - complexion
  - tongue and pulse
- **Psychological features**
  - personality
  - emotional tendency
- **Disease tendency**
  - conditions the type is prone to
  - health risks
- **Adaptability**
  - adaptation to the environment
  - adaptation to the seasons

Tongue and pulse findings need a practitioner's examination. Include them only when the user supplies them.

**Output**
- constitution type classification
- feature description
- risk assessment
- priorities for care

**Qi deficiency features (upstream)**
- Physical: soft muscles, easily fatigued, weak voice, prefers quiet and is reluctant to speak, sweats easily
- Psychological: introverted, dislikes taking risks, emotionally unstable
- Disease tendency: catches colds easily, visceral prolapse, fatigue
- Adaptability: poor tolerance of wind, cold, summer-heat, and dampness; falls ill easily in autumn

**Yang deficiency features (upstream)**
- Physical: fear of cold, cold hands and feet, prefers hot food and drink
- Psychological: mostly calm, introverted
- Disease tendency: prone to phlegm-fluid retention, swelling, and diarrhea; susceptible to cold pathogens
- Adaptability: poor tolerance of cold, tolerates summer heat; falls ill easily in winter

For the other types, describe only what the overall-feature column and the quick reference in capability 4 support. Do not invent features.

### 3. Constitution Trend Analysis

Track constitution change and evaluate the effect of care.

**What to analyze**
- comparison across several assessments
- trend in score changes
- stability of the constitution
- evaluation of the effect of care

**Methods**
- linear regression to calculate the trend
- moving average to smooth fluctuation
- statistical significance testing

Plate has no statistics tool. Compare dated scores only across the same questionnaire version, report the point change for each constitution, and state how many assessments were used. With two assessments, describe the change in points and do not fit a trend line or claim significance. For general time-series methods see `health-trend-analyzer`.

**Output**
- a trend (a compact dated table of scores)
- the size of any improvement
- an assessment of stability
- suggestions for continuing care

### 4. Correlation Analysis

Analyze how the constitution relates to other health indicators.

**Supported correlations**
- **Constitution and nutrition**
  - relationship between constitution type and food preferences
  - effect of nutritional status on the constitution
  - individualized diet suggestions
- **Constitution and exercise**
  - exercise types suited to each constitution
  - effect of exercise on improving the constitution
- **Constitution and sleep**
  - relationship between constitution and sleep quality
  - effect of sleep on the constitution
- **Constitution and chronic disease**
  - diseases each constitution is prone to
  - relationship between constitution and disease

**Output**
- correlation coefficient
- strength of the correlation
- statistical significance
- practical suggestions

Plate cannot calculate significance. Ask `health_specialist` for dated values of the requested measure, compare them with the dates of the assessments, and report how many days were available. Describe coincident changes as observations, not as proof that the constitution caused them. Use the quick reference below only as traditional themes.

**Constitution and nutrition**
- Qi deficiency and yang deficiency: warm, tonifying diet
- Yin deficiency and damp-heat: light diet
- Phlegm-dampness: low-fat, low-sugar diet and weight control

**Constitution and exercise**
- Qi deficiency and yang deficiency: mainly gentle exercise
- Damp-heat and phlegm-dampness: moderately increased exercise intensity
- Yin deficiency: avoid vigorous exercise

**Constitution and sleep**
- Qi deficiency and yang deficiency: get enough sleep
- Yin deficiency: avoid staying up late
- Qi stagnation: soothe the liver and relieve stagnation to improve sleep quality

**Constitution and chronic disease**
- Phlegm-dampness: prone to hypertension, diabetes, and hyperlipidemia
- Damp-heat: prone to metabolic syndrome
- Blood stasis: prone to cardiovascular disease
- Qi stagnation: prone to depression and anxiety

These are traditional tendencies, not risk estimates. For sleep detail use `sleep-analyzer`, for diet detail `nutrition-analyzer`, for exercise `fitness-analyzer`, and for mood or stress `mental-health-analyzer`.

### 5. Personalized Recommendations

Generate health-preservation suggestions from the constitution type.

**Types of suggestion**
- **Diet**
  - list of foods traditionally favored
  - list of foods traditionally avoided
  - recommended recipes
  - dietary principles
- **Daily living**
  - rest and sleep schedule
  - environmental requirements
  - living habits
- **Exercise**
  - recommended exercise types
  - frequency and intensity
  - precautions
- **Emotional regulation**
  - emotion management
  - psychological adjustment
- **Acupoint care**
  - recommended points
  - massage method
  - moxibustion
- **Herbal conditioning**
  - traditional formulas
  - composition
  - cautions

**Basis for suggestions**
- TCM constitution theory
- the user's constitution type
- seasonal factors
- the user's health status

Check allergies, conditions, medications, and food preferences with `get_user_profile` (the safety and dietary preferences sections) before suggesting any food, and keep every suggestion compatible with them. Offer a few low-risk choices, not a full regimen. Report-examples.md shows the full set upstream gives for qi deficiency and yang deficiency.

**Acupoint self-massage**

Upstream gives three points for qi deficiency and yang deficiency with a location, a traditional purpose, and a method. The method is daily massage with the fingers.

| Point | Chinese term | Location | Traditional purpose |
|---|---|---|---|
| Zusanli | 足三里 | Outer side of the lower leg, 3 cun below the knee eye | Strengthens the spleen and benefits qi; strengthens the body |
| Qihai | 气海 | 1.5 cun below the navel | Replenishes original qi |
| Guanyuan | 关元 | 3 cun below the navel | Consolidates the foundation; warms kidney yang |

A cun is a traditional body-proportion unit (added gloss). Present self-massage as education: gentle pressure for 3 to 5 minutes a day, as upstream describes. Do not use points to treat a diagnosed condition. Persistent or new symptoms go to a clinician. Upstream also mentions moxibustion at these points. Leave moxibustion, including its timing, to a qualified practitioner because of the burn risk. Acupuncture and other treatment procedures are outside this skill.

**Herbal conditioning**

Upstream's herbal section is for a TCM practitioner's reference, and the user must not buy or take herbs on their own. The educational concept is the traditional formula. For qi deficiency upstream names the Four Gentlemen Decoction (Sijunzi Tang) with additions, a formula from Taiping Huimin Heji Ju Fang. Its traditional four ingredients are ginseng (greatly tonifies original qi), white atractylodes (strengthens the spleen and benefits qi), poria (strengthens the spleen and drains dampness), and licorice (harmonizes the other ingredients). A practitioner adjusts a formula to the individual, for example when qi deficiency is marked, when dampness is prominent, or when appetite is poor with bloating.

Do not give amounts, a preparation, a schedule, or an adjustment for the user's own symptoms, and do not recommend a product. Say that choosing, dosing, and stopping a formula belongs to a qualified TCM practitioner who knows the person's conditions and medications. Upstream lists these cautions for formula use, and each one stays:

- a qualified TCM practitioner must assess the pattern before any use
- pregnant women, children, and frail people need a practitioner's guidance
- avoid raw, cold, greasy, and spicy foods while taking a formula
- pause during a cold or fever
- stop and seek medical care if an adverse reaction occurs

### 6. Seasonal Care

Traditional seasonal themes upstream lists. Use them as general suggestions and check them against the user's food and medical constraints.

**Spring**
- nourish yang and follow the rising energy of the season
- eat more Chinese chives, spinach, and Chinese yam
- keep mood cheerful and exercise moderately
- guard against wind and keep warm

**Summer**
- clear summer heat and nourish the heart and spirit
- eat more mung bean, winter melon, and bitter melon
- prevent heatstroke and keep cool
- keep a calm mood

**Autumn**
- consolidate, moisten dryness, and nourish the lungs
- eat more tremella (white fungus), lily bulb, and pear
- keep warm and avoid chills
- keep emotions steady

**Winter**
- store energy, and warm and tonify kidney yang
- eat more lamb, walnuts, and chestnuts
- keep warm, especially the waist and abdomen
- go to bed early, rise late, and avoid overexertion

## Where to Get the Data

Use the records returned by Plate and information the user provides. Identify gaps explicitly.

Call `get_user_profile` directly. Delegate health records to `health_specialist`, and include the date range, metric, and relevant profile facts in each task, because specialists cannot read the profile.

| What you need | Plate upstream | Tool to call | Notes |
|---|---|---|---|
| Questionnaire version, date, item answers or subscale scores | the user | none (ask the user) | Plate stores no constitution assessments. Ask for the version, date, the nine reported scores, or the completed answers with the official key. |
| Profile (age, sex, conditions, medications, allergies, dietary preferences) | manual onboarding + profile edits | `get_user_profile` | Request the smallest relevant section, such as `safety` for allergies, conditions, and medications. Use it to keep suggestions compatible. |
| Tongue, pulse, complexion, and other practitioner findings | a practitioner or the user's own report | none (ask the user) | Not observable by Plate. Label them user-supplied. |
| Nutrition (intake, food entries) | synced and manually logged food entries | `get_health_summary`, `get_health_data` | Use for the constitution-and-nutrition comparison. Treat days without entries as logging gaps. |
| Exercise (workouts, exercise minutes, steps) | Apple HealthKit via **Health Sync** | `get_health_summary`, `get_health_data` | Use for the constitution-and-exercise comparison. |
| Sleep (duration, check-in sleep quality) | Apple HealthKit via **Health Sync** + daily check-ins | `get_health_summary`, `get_health_data` | Check-in sleep quality is a 1 to 3 rating. Plate has no PSQI score. |
| Chronic-condition markers (blood pressure, glucose, weight, A1C) | Apple HealthKit via **Health Sync** + manual | `get_health_summary`, `get_health_data` | Use for the constitution-and-chronic-disease theme. Do not infer a diagnosis. |
| Stress and mood | daily check-ins; State of Mind and mindful minutes from **Health Sync** where present | `get_health_summary`, `get_health_data` | Check-in stress is a 1 to 3 rating. Plate has no depression or anxiety score. |

If a tool call returns no data over the requested window, say so explicitly and ask the user whether to widen the window or continue with what is available — never extrapolate from missing data.

## Workflow

### Step 1: Determine the Scope

Identify what the user is asking for:

- constitution identification and assessment
- a constitution feature lookup
- health-preservation suggestions
- trend analysis
- correlation analysis

Ask which questionnaire version the user completed, and when. A short symptom description supports an explanation of concepts only, and cannot produce a questionnaire result.

### Step 2: Read the Data

Collect the assessment inputs from the user: the version, date, item answers or the nine reported scores, and any earlier assessments. For comparison with other indicators, call `get_user_profile` for the relevant section and ask `health_specialist` for dated measurements, as in the table above.

### Step 3: Analyze

Run the analysis that matches the scope:

- Constitution scoring: calculate the converted scores, apply the determination rule, and state the tier when you can.
- Trend analysis: compare dated scores across the same version and report point changes.
- Correlation analysis: compare dated measurements with assessment dates and describe coincidences without claiming cause.
- Check the red flags in the safety section before writing suggestions.

### Step 4: Generate the Report

Present the analysis in the standard format shown in `report-examples.md`: assessment date, determination, a score table, feature analysis, then suggestions, seasonal care, and safety notes. Give one or two culturally familiar, low-risk choices compatible with allergies, medical needs, season, and preferences, and agree on what the person will observe before the next assessment.

## Report Examples

When you need a report format for a constitution assessment, a trend comparison, a correlation summary, or an assessment record, call `LoadSkill` with `name: "tcm-constitution-analyzer"` and `path: "report-examples.md"`. Use only the user’s own data in the report.

## Sample User Prompts that Should Activate This Skill

- "Can you interpret my TCM constitution questionnaire results?"
- "What constitution type am I based on these scores?"
- "What are the features of a qi deficiency constitution?"
- "What TCM health-preservation advice fits my constitution?"
- "Has my constitution score changed since my last assessment?"
- "Does my constitution relate to my sleep, diet, or exercise?"

## Safety Guardrails

This analysis is for health reference only. It is not a medical diagnosis or treatment advice. Use traditional terminology as the user's interpretive framework. A blood-stasis score cannot establish a clot, and a special-diathesis score cannot establish or rule out an allergy.

### What the Skill Can Do

- TCM constitution identification and assessment
- constitution feature analysis
- general health-preservation suggestions
- TCM knowledge education
- constitution trend tracking

### What the Skill Must Not Do

- diagnose disease in the TCM framework
- write herbal prescriptions or give herbal doses
- replace a TCM practitioner's care
- perform acupuncture or other treatment procedures
- handle serious health problems

### Red Flags

1. Severe constitution bias
   - a single biased constitution score above 80
   - several biased constitutions occurring together
2. Health-risk prompts
   - phlegm-dampness: risk of high blood pressure and diabetes
   - damp-heat: risk of metabolic syndrome
   - blood stasis: risk of cardiovascular disease
   - qi stagnation: risk of depression
3. Referral
   - symptoms that suggest a disease: advise seeing a clinician
   - a wish for herbal treatment: consult a TCM practitioner
   - constitution conditioning that does not help: seek professional help

Treat these as prompts to suggest an assessment, not as findings. Persistent or new symptoms need clinical assessment.

Added for Plate, not in upstream: if the user describes chest pain, signs of a stroke, severe allergic reaction, loss of consciousness, or thoughts of self-harm, stop the constitution analysis and use the emergency response in the system prompt with the local emergency number given in the system prompt.

### Recommendation Levels

**Level 1: General suggestions**
- based on TCM constitution theory
- suitable for the general population
- no medical supervision needed

**Level 2: Reference suggestions**
- based on the user's constitution and health status
- must fit the individual's circumstances
- recommend consulting a TCM practitioner

**Level 3: Medical suggestions**
- involve herbal conditioning
- need a TCM practitioner's confirmation
- the user must not take herbs on their own

For a herb or supplement question, recommend reviewing the specific product and the medication list with a clinician or pharmacist.

### Medical Disclaimer

This skill provides educational information about traditional constitution types only. It does not diagnose, treat, or replace medical care.

## Reference Resources

**TCM constitution theory** (named in upstream)
- the standard Classification and Determination of Constitution in TCM
- Wang Qi's nine-constitution theory
- the textbook Constitution of Traditional Chinese Medicine

**Health-preservation principles** (named in upstream)
- basic theory of TCM
- the principles of seasonal health preservation
- the principles of pattern differentiation and treatment

**Herbal formulas** (named in upstream)
- the Formulas textbook
- Taiping Huimin Heji Ju Fang
- Jin Gui Yao Lue (Synopsis of the Golden Chamber)

**Sources checked for the notes above (added)**
- Classification and determination of TCM constitution (ZYYXH/T 157-2009), as reproduced in [Evidence-Based Complementary and Alternative Medicine, 2022](https://pmc.ncbi.nlm.nih.gov/articles/PMC9126728/) and described in [Journal of Traditional Chinese Medicine, 2021](https://pmc.ncbi.nlm.nih.gov/articles/PMC10164641/)
- Two-tier balanced rule in [Frontiers in Medicine, 2023](https://pmc.ncbi.nlm.nih.gov/articles/PMC10625410/)
- GB/T 46939-2025 on the [national standards platform](https://openstd.samr.gov.cn/bzgk/std/newGbInfo?hcno=827D6D266BA52A2983F93638DA871028) and the [drafting team's announcement](https://tizhi.bucm.edu.cn/yjyxw/67e436aa773649ed898764d09ab9686d.htm)
- Overall feature per constitution: the older-adult edition of the 2013 TCM health management technical specification, [reprinted by a district health bureau](http://www.zhangdian.gov.cn/gongkai/site_zdqwsjkj/channel_61ca5ac4e266410b7143a1c8/doc_61ca5d4ec26d914be843a1c5.html)
- [NCCIH on traditional Chinese medicine](https://www.nccih.nih.gov/health/traditional-chinese-medicine-what-you-need-to-know/) for herb safety

---

**Last updated**: 2026-12-05
**Maintainer**: Acara App
