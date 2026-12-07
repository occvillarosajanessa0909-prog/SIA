## My system: BalikAral Cards: Spaced Repetition Flashcards

**Developer:** Janessa Villarosa (BSIT-3C)

### The problem in my own words
Students who prepare for quizzes and long exams often study everything in one sitting the night before, and within a week they forget most of it. Their paper notes never tell them what to review or when, so they have to relearn the same lessons before the finals. My system spreads each card's reviews across the days before the exam, so students review a little every day instead of cramming.

### Roles
| Role | What they can do |
| --- | --- |
| Student | Log in, create and manage their own sets and cards, set an exam date, study the cards due today and answer each as forgot, shaky or sure, see their review history, and add a copy of a teacher's class set to their own list. |
| Teacher | Log in, create and manage class sets and their cards for the whole class. Cannot see or change a student's personal sets, cards or reviews. |

### Resources (my database tables)
| Resource | Fields |
| --- | --- |
| users | id, username, full_name, password_hash, role (student/teacher), created_at |
| sets | id, owner_id, title, exam_date, kind (personal/class), status (active/archived), copied_from_id, created_at |
| cards | id, set_id, front, back, stage (0 to 5), times_reviewed, next_review_date, created_at |
| reviews | id, card_id, student_id, answer (forgot/shaky/sure), was_new, from_stage, to_stage, previous_due_date, next_review_date, reviewed_on, reviewed_at |

### Key feature
When a student answers a card, PHP computes its next review date from the card's stage (a forgotten card returns tomorrow, a sure card waits longer each time) but never later than the exam date, and it blocks starting more than 10 new cards in one day; the study page shows only cards due today. This must be checked in PHP because anyone can skip the React page and call the API directly to pick their own date or start 50 new cards at once.

### Rules (who can do what)
- A student can only view, edit or delete their own sets, cards and reviews. Touching another student's data gives 403.
- Only a teacher can create class sets. A student trying this gets 403.
- Class sets cannot be edited by students. A student can only add a copy to their own list (once), and the copied cards start new and due today.
- A card must have a front and a back. An empty one gives 422.
- The answer must be forgot, shaky or sure. Anything else gives 422.
- The exam date must be a real date that is today or later. Anything else gives 422.
- A card can only be studied when it is due today or overdue, and its set must be active. Otherwise it gives 409.
- A student can start at most 10 new cards per day. The 11th new card gives 409.
- The stage and the next review date are calculated by PHP, never sent by React. The date is never later than the exam date.
- Every endpoint needs a login (401) and the correct role (403). Passwords are saved hashed, never as plain text."# SIA" 
