<?php
require_once __DIR__ . '/_rules.php';

$user = current_user();
require_role($user, 'student');
$uid = (int)$user['id'];

archive_expired_sets();

switch ($_SERVER['REQUEST_METHOD']) {

    case 'GET':
        // Review history.
        if (isset($_GET['history'])) {
            $stmt = db()->prepare(
                'SELECT card_id, answer, from_stage, to_stage, reviewed_on, reviewed_at
                 FROM reviews WHERE student_id = ? ORDER BY reviewed_at DESC LIMIT 200'
            );
            $stmt->execute([$uid]);
            json_out($stmt->fetchAll());
        }

        // Cards due today or overdue, in the student's active personal sets.
        $stmt = db()->prepare(
            "SELECT c.id, c.front, c.back, c.stage, c.times_reviewed, s.id AS set_id, s.title AS set_title
             FROM cards c JOIN sets s ON s.id = c.set_id
             WHERE s.owner_id = ? AND s.kind = 'personal' AND s.status = 'active'
               AND c.next_review_date <= ?
             ORDER BY c.next_review_date, c.id"
        );
        $stmt->execute([$uid, today()]);

        json_out([
            'due'            => $stmt->fetchAll(),
            'new_left_today' => max(0, MAX_NEW_PER_DAY - new_cards_today($uid)),
        ]);

    case 'POST':
        $d      = body();
        $answer = validate_answer($d['answer'] ?? null);
        $cardId = (int)($d['card_id'] ?? 0);

        $pdo = db();
        $pdo->beginTransaction();
        try {
            // Lock the student row so two requests at once cannot both pass the daily limit.
            $pdo->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE')->execute([$uid]);

            // Lock the card so a double-submit cannot review it twice.
            $stmt = $pdo->prepare(
                'SELECT c.*, s.owner_id, s.kind, s.status, s.exam_date
                 FROM cards c JOIN sets s ON s.id = c.set_id
                 WHERE c.id = ? FOR UPDATE'
            );
            $stmt->execute([$cardId]);
            $card = $stmt->fetch() ?: fail(404, 'Card not found');

            if ((int)$card['owner_id'] !== $uid) {
                fail(403, 'Forbidden');
            }
            if ($card['kind'] !== 'personal' || $card['status'] !== 'active') {
                fail(409, 'This set is not active for study');
            }
            if ($card['next_review_date'] > today()) {
                fail(409, 'This card is not due yet');
            }

            $wasNew = (int)$card['times_reviewed'] === 0;
            if ($wasNew && new_cards_today($uid) >= MAX_NEW_PER_DAY) {
                fail(409, 'Daily limit of 10 new cards reached');
            }

            // Stage and next date are calculated here, never taken from the client.
            [$toStage, $nextDate] = schedule((int)$card['stage'], $answer, $card['exam_date']);

            $pdo->prepare(
                'UPDATE cards SET stage = ?, times_reviewed = times_reviewed + 1, next_review_date = ? WHERE id = ?'
            )->execute([$toStage, $nextDate, $cardId]);

            $pdo->prepare(
                'INSERT INTO reviews
                 (card_id, student_id, answer, was_new, from_stage, to_stage,
                  previous_due_date, next_review_date, reviewed_on, reviewed_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $cardId, $uid, $answer, $wasNew ? 1 : 0,
                (int)$card['stage'], $toStage,
                $card['next_review_date'], $nextDate,
                today(), date('Y-m-d H:i:s'),
            ]);

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        json_out(['card_id' => $cardId, 'stage' => $toStage, 'next_review_date' => $nextDate]);

    default:
        fail(405, 'Method not allowed');
}