<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';

$user = requireAuth();
$pdo = getPDO();
$method = $_SERVER['REQUEST_METHOD'];

function mapResidentRow(array $r): array
{
    return [
        'id'             => $r['id'],
        'name'           => $r['name'],
        'latinName'      => $r['latin_name'],
        'role'           => $r['role'],
        'gender'         => $r['gender'],
        'dob'            => $r['dob'] ?? '',
        'pob'            => $r['pob'],
        'ordainDate'     => $r['ordain_date'] ?? '',
        'dharmaName'     => $r['dharma_name'],
        'ordainPlace'    => $r['ordain_place'],
        'idNumber'       => $r['id_number'],
        'school'         => $r['school'],
        'major'          => $r['major'],
        'fatherName'     => $r['father_name'],
        'fatherJob'      => $r['father_job'],
        'motherName'     => $r['mother_name'],
        'motherJob'      => $r['mother_job'],
        'siblingsTotal'  => $r['siblings_total'] !== null ? (string)$r['siblings_total'] : '',
        'siblingsMale'   => $r['siblings_male'] !== null ? (string)$r['siblings_male'] : '',
        'siblingsFemale' => $r['siblings_female'] !== null ? (string)$r['siblings_female'] : '',
        'phone'          => $r['phone'],
        'kutId'          => $r['kut_id'] ?? '',
        'year'           => $r['year_joined'],
        'status'         => $r['status'],
        'address'        => $r['address'],
        'rank'           => $r['rank_title'],
        'notes'          => $r['notes'],
    ];
}

if ($method === 'GET') {
    $rows = $pdo->query('SELECT * FROM residents ORDER BY created_at DESC')->fetchAll();
    jsonResponse(['data' => array_map('mapResidentRow', $rows)]);
}

if ($method === 'POST' || $method === 'PUT') {
    $data = jsonInput();
    $isUpdate = !empty($data['id']) && $method === 'PUT';
    requirePermission($user, $isUpdate ? 'can_edit' : 'can_create');

    $id = trim((string)($data['id'] ?? 'res-' . round(microtime(true) * 1000)));
    $name = trim((string)($data['name'] ?? ''));
    if ($name === '') jsonResponse(['error' => 'Resident name is required.'], 400);

    $nullIfEmpty = static fn($v) => ($v === null || trim((string)$v) === '') ? null : trim((string)$v);
    $intOrNull   = static fn($v) => ($v === null || trim((string)$v) === '') ? null : (int)$v;

    $stmt = $pdo->prepare('
        INSERT INTO residents (
            id, name, latin_name, role, gender, dob, pob, ordain_date, dharma_name,
            ordain_place, id_number, school, major, father_name, father_job,
            mother_name, mother_job, siblings_total, siblings_male, siblings_female,
            phone, kut_id, year_joined, status, address, rank_title, notes
        ) VALUES (
            :id, :name, :latin_name, :role, :gender, :dob, :pob, :ordain_date, :dharma_name,
            :ordain_place, :id_number, :school, :major, :father_name, :father_job,
            :mother_name, :mother_job, :siblings_total, :siblings_male, :siblings_female,
            :phone, :kut_id, :year_joined, :status, :address, :rank_title, :notes
        )
        ON DUPLICATE KEY UPDATE
            name = VALUES(name), latin_name = VALUES(latin_name), role = VALUES(role),
            gender = VALUES(gender), dob = VALUES(dob), pob = VALUES(pob),
            ordain_date = VALUES(ordain_date), dharma_name = VALUES(dharma_name),
            ordain_place = VALUES(ordain_place), id_number = VALUES(id_number),
            school = VALUES(school), major = VALUES(major),
            father_name = VALUES(father_name), father_job = VALUES(father_job),
            mother_name = VALUES(mother_name), mother_job = VALUES(mother_job),
            siblings_total = VALUES(siblings_total), siblings_male = VALUES(siblings_male),
            siblings_female = VALUES(siblings_female), phone = VALUES(phone),
            kut_id = VALUES(kut_id), year_joined = VALUES(year_joined),
            status = VALUES(status), address = VALUES(address),
            rank_title = VALUES(rank_title), notes = VALUES(notes)
    ');

    $stmt->execute([
        ':id'              => $id,
        ':name'            => $name,
        ':latin_name'      => strtoupper(trim((string)($data['latinName'] ?? ''))),
        ':role'            => $data['role'] ?? 'ភិក្ខុ',
        ':gender'          => $data['gender'] ?? 'ប្រុស',
        ':dob'             => $nullIfEmpty($data['dob'] ?? null),
        ':pob'             => trim((string)($data['pob'] ?? '')),
        ':ordain_date'     => $nullIfEmpty($data['ordainDate'] ?? null),
        ':dharma_name'     => trim((string)($data['dharmaName'] ?? '')),
        ':ordain_place'    => trim((string)($data['ordainPlace'] ?? '')),
        ':id_number'       => trim((string)($data['idNumber'] ?? '')),
        ':school'          => trim((string)($data['school'] ?? '')),
        ':major'           => trim((string)($data['major'] ?? '')),
        ':father_name'     => trim((string)($data['fatherName'] ?? '')),
        ':father_job'      => trim((string)($data['fatherJob'] ?? '')),
        ':mother_name'     => trim((string)($data['motherName'] ?? '')),
        ':mother_job'      => trim((string)($data['motherJob'] ?? '')),
        ':siblings_total'  => $intOrNull($data['siblingsTotal'] ?? null),
        ':siblings_male'   => $intOrNull($data['siblingsMale'] ?? null),
        ':siblings_female' => $intOrNull($data['siblingsFemale'] ?? null),
        ':phone'           => trim((string)($data['phone'] ?? '')),
        ':kut_id'          => $nullIfEmpty($data['kutId'] ?? null),
        ':year_joined'     => trim((string)($data['year'] ?? date('Y'))),
        ':status'          => $data['status'] ?? 'កំពុងស្នាក់នៅ',
        ':address'         => trim((string)($data['address'] ?? '')),
        ':rank_title'      => trim((string)($data['rank'] ?? '')),
        ':notes'           => trim((string)($data['notes'] ?? '')),
    ]);

    jsonResponse(['ok' => true, 'id' => $id]);
}

if ($method === 'DELETE') {
    requirePermission($user, 'can_delete');
    $id = trim((string)($_GET['id'] ?? ''));
    if ($id === '') jsonResponse(['error' => 'Missing id.'], 400);
    $stmt = $pdo->prepare('DELETE FROM residents WHERE id = ?');
    $stmt->execute([$id]);
    jsonResponse(['ok' => true]);
}

jsonResponse(['error' => 'Method not allowed.'], 405);
