<?php
require_once __DIR__ . '/_rules.php';

$user = current_user();
$uid  = (int)$user['id'];

switch ($_SERVER['REQUEST_METHOD']) {

    case 'GET':
        $set = find_set((int)($_GET['set_id'] ?? 0));
        if ($set['kind'] === 'personal' && (int)$set['owner_id'] !== $uid) {
            fail(403, 'Forbidden');
        }
        $stmt = db()->prepare(
            'SELECT id, set_id, front, back, stage, times_reviewed, next_review_date
             FROM cards WHERE set_id = ? ORDER BY id'
        );
        $stmt->execute([$set['id']]);
        json_out($stmt->fetchAll());

    case 'POST':
        $d   = body();
        $set = find_set((int)($d['set_id'] ?? 0));
        if ((int)$set['owner_id'] !== $uid) {
            fail(403, 'Forbidden');
        }
        [$front, $back] = validate_card($d);

        // New cards are always stage 0 and due today. Stage is never taken from the client.
        db()->prepare(
            'INSERT INTO cards (set_id, front, back, stage, times_reviewed, next_review_date)
             VALUES (?, ?, ?, 0, 0, ?)'
        )->execute([$set['id'], $front, $back, today()]);

        json_out(['id' => (int)db()->lastInsertId()], 201);

    case 'PUT':
        $card = find_card((int)($_GET['id'] ?? 0));
        if ((int)$card['owner_id'] !== $uid) {
            fail(403, 'Forbidden');
        }
        [$front, $back] = validate_card(body());

        // Only the text can change. Stage and dates stay as the scheduler set them.
        db()->prepare('UPDATE cards SET front = ?, back = ? WHERE id = ?')
            ->execute([$front, $back, $card['id']]);

        json_out(['message' => 'Card updated']);

    default:
        fail(405, 'Method not allowed');
}