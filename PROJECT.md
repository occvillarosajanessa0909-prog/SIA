# BalikAral Cards: Spaced Repetition Flashcards

**Developer:** Janessa Villarosa (BSIT-3C) · **Users:** Learner, Admin  
**Final pull request deadline:** Friday, December 4

---

## Problem statement

TCC students preparing for board and licensure exams review with paper flashcards, spending as much time on cards they
already know as on ones they keep forgetting.

## General objective

To develop a flashcard app that schedules each card based on how well the learner remembers it.

## Core modules (deliver all of them)

- Login for each role (Learner, Admin), with pages and API checks per role
- Decks: full CRUD
- Cards (front and back): full CRUD
- Reviews (rating per answer): full CRUD
- Key feature: after each answer rated Again, Hard, Good or Easy, the card's next review date is computed (a forgotten card returns tomorrow, an easy one waits longer each time), and the review page shows only cards due today
- Search or filter on the main list, with pagination once records pass 20

**Main CRUD resources (minimum):** Decks, Cards, Reviews  
**Key feature beyond CRUD:** After each answer rated Again, Hard, Good or Easy, the card's next review date is computed (a forgotten card returns tomorrow, an easy one waits longer each time), and the review page shows only cards due today

## Who can do what

Learners manage only their own decks and can make a deck public for others to copy. The admin can remove public decks
that are reported.

---

## Requirements for every IT304 system

| Area | Requirement |
| --- | --- |
| Stack | React (Vite) frontend + PHP API in `api/` + MySQL in `database.sql`, on the IT304 template |
| Login and roles | Login with hashed passwords; every PHP endpoint checks the user's role on the server |
| CRUD | Full create, read, update, delete on at least 3 resources |
| Key feature | The feature above works and is enforced in PHP, not only in React |
| Security | Prepared statements only (`?` placeholders), no passwords in the code |
| Data | `database.sql` creates all tables and sample data, and can be imported twice. Your live site is public: sample data only |
| Design | Works on a phone and a laptop |
| Workflow | Work on `dev`; every release goes through a pull request to `main` |

## How to build it: **P**roblems **R**equire **D**ata, **A**PIs, **F**rontends, **T**ests

| Step | Do this | By |
| --- | --- | --- |
| 1. Problem | List the pain points above and what your system must guarantee | Nov 11 |
| 2. Requirements | Write your roles, resources and rules (who can do what) in your README | Nov 11 |
| 3. Database | `database.sql`: one table per resource, foreign keys, sample data | Nov 18 |
| 4. API | `api/*.php`: login, roles, CRUD, the key feature | Nov 25 |
| 5. Frontend | React pages, one per task, phone-friendly | Nov 25 |
| 6. Test and deploy | Try to break each rule, build, push to `dev`, open a pull request | Dec 4 |

## How you'll be graded (100 points)

Graded on your **live site**, released from `main`, against this file. Full rubric: ask your instructor for the IT304 Final Project Rubric.

| Criterion | Points |
| --- | --- |
| Core modules: every module above works | 25 |
| Key feature: works and is enforced in PHP | 20 |
| Login and roles: hashed passwords, roles checked in PHP | 15 |
| Database: `database.sql` with tables, foreign keys, sample data | 10 |
| Security: prepared statements, no secrets in the code | 10 |
| Design: usable on a phone and a laptop | 10 |
| Workflow: steady commits, pull request by Dec 4 | 10 |

AI tools are allowed, but you must be able to explain any part of your code during the demo.
