## My system: BalikAral Cards: Spaced Repetition Flashcards

**Developer:** Janessa Villarosa (BSIT-3C)

                                  The problem in my own words
Students who lose their personal belongings inside the school often have difficulty finding
them because there is no centralized system for reporting and tracking lost items. Sometimes, 
found belongings are not returned to their rightful owners because information about the items 
is unavailable. CampusFind will provide an online platform where students can report lost belongings,
view found items, and submit claims to recover their possessions.

Roles
| Role    | What they can do |
|---------|------------------|
| Student | Register, log in, report lost items, view found items, submit claims, and track claim status. |
| Admin   | Manage student accounts, review lost and found reports, verify claims, and update item statuses. |

Resources (my database tables)
| Resource   | Fields |
|------------|--------|
| Users      | id, fullname, email, password, role, created_at |
| Lost_Items | id, user_id, item_name, description, location_lost, date_lost, status |
| Found_Items| id, user_id, item_name, description, location_found, date_found, status |
| Claims     | id, found_item_id, student_id, proof_description, claim_status, created_at |

Key feature
The system will have an Item Claim Verification feature that checks whether a student is
the rightful owner of a found item before it can be returned. PHP must verify the student's 
claim, check the item's availability, and prevent multiple approved claims for the same item 
because React alone cannot securely protect database records from unauthorized requests.

Rules (who can do what)
- Students can only edit or delete their own lost item reports and found item submissions.
- Students can only submit claims for items that are available and cannot approve their own claims.
- Admins can review submitted claims, approve or reject requests, and update item statuses.
- Only approved claims can result in an item being marked as returned.
- Students cannot access admin pages or perform administrative actions.
