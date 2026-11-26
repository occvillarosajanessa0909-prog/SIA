Developer: Janessa Villarosa (BSIT-3C)

The problem in my own words

TCC students who prepare for board and licensure exams review with paper flashcards. They spend the same time on cards they already know as on cards they keep forgetting, so review time is wasted. BalikAral Cards schedules every card by how well the learner remembers it, so hard cards come back soon and easy cards come back later.

Roles
Role	What they can do
Learner	Log in, create, edit and delete their own decks, cards and reviews. Review the cards due today. Make a deck public, copy a public deck, and report a public deck.
Admin	Log in, see reported public decks, and remove them. The admin cannot see or edit a learner's private decks, cards or reviews.
Resources (my database tables)

Resource	Fields
users	id, username, full_name, password_hash, role (learner/admin), created_at
decks	id, user_id, title, description, visibility (private/public), status (active/reported/removed), copied_from_id, created_at
cards	id, deck_id, front, back, interval_days, next_review_date, created_at
reviews	id, card_id, user_id, rating (again/hard/good/easy), previous_interval_days, previous_due_date, new_interval_days, next_review_date, reviewed_at
deck_reports	id, deck_id, reporter_id, reason, created_at

Key feature
After a learner rates an answer Again, Hard, Good or Easy, the system computes the card's next review date: Again returns tomorrow, Hard grows a little, Good doubles the gap and Easy triples it, so easy cards wait longer each time. The review page only lists cards due today. This must be checked in PHP because React can be bypassed: anyone could send a request straight to the API to review a card that is not due, or to give a card a date they choose.

Rules (who can do what)
1. A learner can only view, edit or delete their own decks, cards and reviews. Another learner's deck returns 403.
2. Only public, active decks can be copied. A private deck returns 403, and a copy always starts as a private deck of the new owner.
3. The admin can only remove public decks that are reported. Any other deck returns 409. A learner calling this returns 403.
4. The rating must be again, hard, good or easy. Anything else returns 422.
5. A card can only be reviewed when it is due today or overdue. A card due later returns 409, and the review list shows only due cards.
6. The next review date is calculated by PHP, never sent by React: Again = tomorrow, Hard = interval x 1.2, Good = interval x 2, Easy = interval x 3.
7. A learner can report a public deck of another learner once. Reporting your own deck returns 409, and reporting it twice returns 409.
8. Every endpoint needs a login (401) and the right role (403). Passwords are stored hashed
