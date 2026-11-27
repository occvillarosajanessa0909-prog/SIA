<?php
declare(strict_types=1);

require_once __DIR__ . '/_auth.php';

const STAGE_DAYS      = [1, 3, 7, 14, 30, 60]; // index = stage 0..5
const MAX_NEW_PER_DAY = 10;

function today(): string
{
    return date('Y-m-d');
}

function validate_title(array $d): string
{
    $t = trim((string)($d['title'] ?? ''));
    if ($t === '' || mb_strlen($t) > 150) {
        fail(422, 'Title is required (max 150 characters)');
    }
    return $t;
}

// Returns [front, back]. Both are required.
function validate_card(array $d): array
{
    $front = trim((string)($d['front'] ?? ''));
    $back  = trim((string)($d['back'] ?? ''));
    if ($front === '' || $back === '' || mb_strlen($front) > 500 || mb_strlen($back) > 1000) {
        fail(422, 'Front and back are required (max 500 and 1000 characters)');
    }
    return [$front, $back];
}

function validate_exam_date(mixed $value): string
{
    $s  = (string)$value;
    $dt = DateTime::createFromFormat('Y-m-d', $s);
    if (!$dt || $dt->format('Y-m-d') !== $s || $s < today()) {
        fail(422, 'Exam date must be a real date, today or later');
    }
    return $s;
}

function validate_answer(mixed $value): string
{
    if (!in_array($value, ['forgot', 'shaky', 'sure'], true)) {
        fail(422, 'Answer must be forgot, shaky or sure');
    }
    return $value;
}

// Returns [new_stage, next_review_date]. Never later than the exam date.
function schedule(int $stage, string $answer, string $examDate): array
{
    if ($answer === 'forgot') {
        $newStage = 0;
    } elseif ($answer === 'shaky') {
        $newStage = $stage;
    } else {
        $newStage = min($stage + 1, 5);
    }

    $days = $answer === 'forgot' || $answer === 'shaky' ? 1 : STAGE_DAYS[$newStage];
    $due  = date('Y-m-d', strtotime(today() . " +{$days} days"));

    if ($due > $examDate) {
        $due = $examDate;
    }
    return [$newStage, $due];
}

function new_cards_today(int $studentId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM reviews WHERE student_id = ? AND was_new = 1 AND reviewed_on = ?');
    $stmt->execute([$studentId, today()]);
    return (int)$stmt->fetchColumn();
}

// Sets whose exam has passed stop being active.
function archive_expired_sets(): void
{
    db()->prepare("UPDATE sets SET status = 'archived' WHERE status = 'active' AND exam_date < ?")
        ->execute([today()]);
}

function find_set(int $id): array
{
    $stmt = db()->prepare('SELECT * FROM sets WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: fail(404, 'Set not found');
}

function find_card(int $id): array
{
    $stmt = db()->prepare(
        'SELECT c.*, s.owner_id, s.kind, s.status, s.exam_date
         FROM cards c JOIN sets s ON s.id = c.set_id
         WHERE c.id = ?'
    );
    $stmt->execute([$id]);
    return $stmt->fetch() ?: fail(404, 'Card not found');
}