 My system: BalikAral Cards: Spaced Repetition Flashcards
Developer: Janessa Villarosa (BSIT-3C)

                                                    The problem in my own words
TCC students preparing for board and licensure exams still use paper flashcards. The problem is they repeat all their cards, even the ones they already know, so they waste a lot of review time. The cards they keep forgetting do not get extra practice. BalikAral Cards will fix this by scheduling each card — difficult cards will appear more often, while easy cards will appear less often.

 Roles
| Role | What they can do |
| --- | --- |
| Learner | Create, edit, delete and study their own decks and cards.
Can make their own deck public so others can copy it. Can rate their answers during review. |
| Admin | View all users, decks, and public decks. Can remove public decks that are reported or inappropriate. Cannot edit a learner's private decks. |

 Resources (my database tables)
| Resource | Fields |
| --- | --- |
| Users | id, name, email, password_hash, role, created_at |
| Decks | id, user_id, title, description, is_public, created_at |
| Cards | id, deck_id, front_text, back_text, next_review_date, interval_days, ease_factor, created_at |
| Reviews | id, card_id, user_id, rating, reviewed_at |

Key feature
After a learner answers a card and rates it Again, Hard, Good, or Easy, the system computes the card's next review date. A forgotten card returns tomorrow, while an easy card waits longer each time. The review page then shows only cards that are due today. This has to be checked in PHP, not only in React, because a user can bypass the frontend and call the API directly — the server must be the one to decide the correct next date and to block reviews for cards that are not due yet.

Rules (who can do what)
- A Learner can only view, edit, and delete their own decks and cards. They cannot access another learner's private decks.
- A Learner can only review cards from their own decks or from decks they copied.
- A Learner can make only their own deck public. They cannot publish someone else's deck.
- An Admin can delete a public deck that is reported, but cannot edit or view private decks of learners.
- Only a logged-in user can create a deck, card, or review. Guests cannot access the API without login.
  
