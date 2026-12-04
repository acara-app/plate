---
name: fitness-analyzer
description: Review workout frequency, strength, cardio performance, training load, recovery, and fitness milestones, then use the user's goals to plan the next training block.
license: MIT
metadata:
    source: https://github.com/huifer/WellAlly-health/tree/main/.claude/skills/fitness-analyzer
allowed-tools: get_user_profile health_specialist fitness_specialist
---

# Fitness Analyzer

## Gather the training record

Establish sport, timeframe, experience, constraints and goal. Call `get_user_profile` for relevant biometrics and conditions. Request dated workout sessions, duration, distance, activity and any available heart-rate or recovery measures through `health_specialist`. Use `fitness_specialist` for fitness goals and structured workout plans. Give the specialist the actual findings and restrictions. A strength log, perceived effort and exercise-specific load may need to come from the user.

## Evaluate training and progress

- **Volume and habits.** Count distinct sessions, active days, total minutes and distance per sport per week. Identify breaks, usual times and the mix of cardio, strength and recovery. A watch workout and its component samples can represent the same session. Differentiate missing wear time from rest.
- **Endurance.** Calculate pace as moving minutes / distance in one stated unit, and use total minutes / total distance for combined pace. Compare similar terrain, elevation, conditions and effort. Compare heart rate at a similar pace or pace at a similar heart rate. Use a device-reported VO₂max estimate or a documented field-test protocol with all required inputs. Report method and units. Ordinary heart-rate averages alone do not yield VO₂max.
- **Strength.** Compare the same lift, technique and range of motion. Calculate session volume for the lift by summing repetitions × load across sets with known loads. Give the actual load and reps as well. Do not combine machines or compare total tonnage across different exercises as a strength gain.
- **Load and recovery.** With consistent session RPE on a 0–10 scale, session load = duration in minutes × RPE, in arbitrary units. Sum by week, identify unusually heavy or sparse weeks relative to the user's own record, and check sleep, soreness, symptoms and perceived effort. Health associations such as activity and blood pressure need measurements from comparable times.
- **Planning.** Identify a repeatable benchmark and upcoming milestone. For periodization, use available days, recent tolerable load, rest and the event date to distinguish work and recovery weeks. Request a routine from the specialist when the user wants a program.

## Estimating aerobic fitness

For an already completed Cooper 12-minute run on a measured course, estimated VO₂max in mL/kg/min = (22.351 × distance in km) − 11.288. Label it as an estimate and retain the recorded distance as the repeatable benchmark. Prediction error varies by population. Never substitute a segment from an ordinary workout or recommend an unsupervised maximal test to obtain a number. [Field-test validation study](https://pmc.ncbi.nlm.nih.gov/articles/PMC4314605/)

## Safety Guardrails

Avoid using estimated calories, heart-rate zones or a load ratio to certify fitness or injury risk. Keep clinician-set limits and include warm-up and cool-down in exercise plans. Acute chest pain, fainting or severe unusual breathlessness during exercise takes priority over training analysis.

For a worked example, load `report-examples.md` with `LoadSkill`.
