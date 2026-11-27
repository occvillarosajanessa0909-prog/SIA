<?php
require_once __DIR__ . '/_rules.php';

$user      = current_user();
$uid       = (int)$user['id'];
$isTeacher = $user['role'] === 'teacher';

archive_expired_sets();

function copy_class_set(int $uid, bool $isTeacher, array $d, string $examDate): never
{
    if ($isTeacher) {
        fail(403, 'Only students copy class sets');
    }
    $source = find_set((int)($d['source_id'] ?? 0));
    if ($source['kind'] !== 'class' || $source['status'] !== 'active') {
        fail(409, 'Only active class sets can be copied');
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        // The unique key on (owner_id, copied_from_id) makes a second copy fail.
        $pdo->prepare(
            "INSERT INTO sets (owner_id, title, exam_date, kind, status, copied_from_id)
             VALUES (?, ?, ?, 'personal', 'active', ?)"
        )->execute([$uid, $source['title'], $examDate, $source['id']]);
        $newId = (int)$pdo->lastInsertId();

        // Copied cards start new and due today.
        $pdo->prepare(
            'INSERT INTO cards (set_id, front, back, stage, times_reviewed, next_review_date)
             SELECT ?, front, back, 0, 0, ? FROM cards WHERE set_id = ?'
        )->execute([$newId, today(), $source['id']]);

        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        if ($e->getCode() === '23000') {
            fail(409, 'You already copied this class set');
        }
        throw $e;
    }
    json_out(['id' => $newId, 'message' => 'Class set copied'], 201);
}

function create_set(int $uid, bool $isTeacher, array $d, string $examDate): never
{
    $title = validate_title($d);
    $kind  = $isTeacher ? 'class' : 'personal';

    db()->prepare("INSERT INTO sets (owner_id, title, exam_date, kind, status) VALUES (?, ?, ?, ?, 'active')")
        ->execute([$uid, $title, $examDate, $kind]);

    json_out(['id' => (int)db()->lastInsertId(), 'kind' => $kind], 201);
}

switch ($_SERVER['REQUEST_METHOD']) {

    case 'GET':
        if (isset($_GET['id'])) {
            $set = find_set((int)$_GET['id']);
            // Class sets are readable by any logged-in user. Personal sets only by their owner.
            if ($set['kind'] === 'personal' && (int)$set['owner_id'] !== $uid) {
                fail(403, 'Forbidden');
            }
            json_out($set);
        }

        if (($_GET['kind'] ?? '') === 'class') {
            json_out(db()->query("SELECT * FROM sets WHERE kind = 'class' AND status = 'active' ORDER BY title")->fetchAll());
        }

        $stmt = db()->prepare('SELECT * FROM sets WHERE owner_id = ? ORDER BY created_at DESC');
        $stmt->execute([$uid]);
        json_out($stmt->fetchAll());

    case 'POST':
        $d        = body();
        $examDate = validate_exam_date($d['exam_date'] ?? '');

        if (($d['action'] ?? '') === 'copy') {
            copy_class_set($uid, $isTeacher, $d, $examDate);
        }
        create_set($uid, $isTeacher, $d, $examDate);

    case 'PUT':
        $set = find_set((int)($_GET['id'] ?? 0));
        // Students never own class sets, so they get 403 here automatically.
        if ((int)$set['owner_id'] !== $uid) {
            fail(403, 'Forbidden');
        }

        $d        = body();
        $title    = isset($d['title']) ? validate_title($d) : $set['title'];
        $examDate = isset($d['exam_date']) ? validate_exam_date($d['exam_date']) : $set['exam_date'];
        $status   = $d['status'] ?? $set['status'];

        if (!in_array($status, ['active', 'archived'], true)) {
            fail(422, 'Status must be active or archived');
        }
        if ($status === 'active' && $examDate < today()) {
            fail(422, 'Cannot reactivate a set whose exam has passed');
        }

        db()->prepare('UPDATE sets SET title = ?, exam_date = ?, status = ? WHERE id = ?')
            ->execute([$title, $examDate, $status, $set['id']]);

        // If the exam moved earlier, pull any card scheduled past it back to the exam date.
        db()->prepare('UPDATE cards SET next_review_date = ? WHERE set_id = ? AND next_review_date > ?')
            ->execute([$examDate, $set['id'], $examDate]);

        json_out(['message' => 'Set updated']);

    default:
        fail(405, 'Method not allowed');
}