<?php
declare(strict_types=1);

const CAMPUS_PROVISIONAL_SECONDS = 30 * 86400;

function campusReviewDeadline(int $timestamp): string
{
    return (new DateTimeImmutable('@' . $timestamp))
        ->setTimezone(new DateTimeZone('America/Mexico_City'))
        ->format('d/m/Y H:i');
}

function campusPendingReview(int $user): ?int
{
    $deadline = campusQuery(
        'SELECT expires_at FROM CampusAccountReviews WHERE user_id = ? AND verified_at IS NULL',
        [$user]
    )->fetchColumn();
    return $deadline === false ? null : (int) $deadline;
}

function campusRequireReviewAdmin(?array $actor): array
{
    if ($actor === null || $actor['role'] !== 'Administración' || campusSchool() === 0) {
        throw new CampusError('La revisión de cuentas está disponible para Administración.', 403);
    }
    return $actor;
}

function campusPendingReviewCount(): int
{
    return (int) campusQuery(
        "SELECT COUNT(*) FROM CampusAccountReviews r
         JOIN Users u ON u.id = r.user_id AND u.role = 'Alumno' AND u.userstatus = 'Activo'
         JOIN UserSchools us ON us.UserId = r.user_id AND us.SchoolId = r.school_id
         JOIN Schools s ON s.id = r.school_id AND s.school_status = 'Activo'
         WHERE r.school_id = ? AND r.verified_at IS NULL",
        [campusSchool()]
    )->fetchColumn();
}

function campusReviewQueue(): array
{
    return campusQuery(
        "SELECT u.id, u.firstname, u.lastname, u.email, r.expires_at
         FROM CampusAccountReviews r
         JOIN Users u ON u.id = r.user_id
         JOIN UserSchools us ON us.UserId = r.user_id AND us.SchoolId = r.school_id
         JOIN Schools s ON s.id = r.school_id AND s.school_status = 'Activo'
         WHERE r.school_id = ? AND r.verified_at IS NULL AND u.userstatus = 'Activo' AND u.role = 'Alumno'
         ORDER BY r.expires_at, u.id LIMIT 50",
        [campusSchool()]
    )->fetchAll(PDO::FETCH_ASSOC);
}

function campusApproveReview(int $actor): void
{
    $target = filter_var(campusPost('user_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
    if ($target === false) {
        throw new CampusError('Selecciona una cuenta válida.');
    }
    $changed = campusQuery(
        "UPDATE CampusAccountReviews r
         JOIN Users u ON u.id = r.user_id AND u.role = 'Alumno' AND u.userstatus = 'Activo'
         JOIN Users a ON a.id = ? AND a.role = 'Administración' AND a.userstatus = 'Activo'
         JOIN UserSchools us ON us.UserId = r.user_id AND us.SchoolId = r.school_id
         JOIN Schools s ON s.id = r.school_id AND s.school_status = 'Activo'
         SET r.verified_at = UNIX_TIMESTAMP(), r.verified_by = a.id
         WHERE r.user_id = ? AND r.school_id = ? AND r.verified_at IS NULL",
        [$actor, $target, campusSchool()]
    )->rowCount();
    if ($changed !== 1) {
        throw new CampusError('La cuenta ya fue revisada o no pertenece al Campus.', 409);
    }
}
