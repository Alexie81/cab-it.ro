<?php
declare(strict_types=1);

/** Includes both the primary category and additional portfolio categories, without duplicates. */
function cms_category_rows(PDO $pdo): array
{
    $rows = $pdo->query('SELECT * FROM categories ORDER BY name, id')->fetchAll(PDO::FETCH_ASSOC);
    $links = $pdo->query('SELECT id AS work_id, category_id FROM works WHERE category_id IS NOT NULL
        UNION SELECT work_id, category_id FROM work_categories')->fetchAll(PDO::FETCH_ASSOC);
    $works = $pdo->query("SELECT id, title, slug FROM works WHERE state<>'deleted' ORDER BY title, id")->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
    $map = [];
    foreach ($links as $link) {
        $id = (int) $link['work_id'];
        if (isset($works[$id])) $map[(int) $link['category_id']][] = ['id' => $id] + $works[$id];
    }
    foreach ($rows as &$row) {
        $row['id'] = (int) $row['id'];
        $row['works'] = $map[$row['id']] ?? [];
        usort($row['works'], static fn($a, $b) => $a['id'] <=> $b['id']);
        $row['works_count'] = count($row['works']);
        $row['revision'] = hash('sha256', json_encode([$row['name'], $row['slug'], $row['created_at'], $row['default_image']??'', array_column($row['works'], 'id')]));
    }
    return $rows;
}

function cms_category_get(PDO $pdo, int $id): array
{
    foreach (cms_category_rows($pdo) as $row) if ($row['id'] === $id) return $row;
    throw new OutOfBoundsException('Categoria nu mai există. Reîncarcă lista.');
}

function cms_category_list(PDO $pdo, array $input): array
{
    $query = trim((string) ($input['q'] ?? ''));
    if (mb_strlen($query) > 120) throw new InvalidArgumentException('Caută folosind cel mult 120 de caractere.');
    $tokens = array_filter(explode('-', cms_slug($query)));
    $usage = (string) ($input['usage'] ?? '');
    $sort = (string) ($input['sort'] ?? 'name');
    $rows = cms_category_rows($pdo);
    $stats = ['all' => count($rows), 'used' => 0, 'empty' => 0];
    foreach ($rows as $row) $stats[$row['works_count'] ? 'used' : 'empty']++;
    $rows = array_values(array_filter($rows, static function ($row) use ($tokens, $usage) {
        if (($usage === 'used' && !$row['works_count']) || ($usage === 'empty' && $row['works_count'])) return false;
        $text = cms_slug($row['name'] . ' ' . $row['slug'] . ' ' . implode(' ', array_column($row['works'], 'title')));
        foreach ($tokens as $token) if (!str_contains($text, $token)) return false;
        return true;
    }));
    usort($rows, static function ($a, $b) use ($sort) {
        $order = match ($sort) {
            'works' => $b['works_count'] <=> $a['works_count'],
            'newest' => strcmp($b['created_at'], $a['created_at']),
            default => strcmp(cms_slug($a['name']), cms_slug($b['name'])),
        };
        return $order ?: $a['id'] <=> $b['id'];
    });
    $total = count($rows);
    $perPage = (int) ($input['per_page'] ?? 10);
    if (!in_array($perPage, [10, 20, 50], true)) $perPage = 10;
    $pages = max(1, (int) ceil($total / $perPage));
    $page = max(1, min($pages, (int) ($input['page'] ?? 1)));
    return ['items' => array_slice($rows, ($page - 1) * $perPage, $perPage), 'total' => $total,
        'page' => $page, 'pages' => $pages, 'per_page' => $perPage, 'stats' => $stats];
}

/** Atomic data mutation; the caller refreshes generated pages after a successful commit. */
function cms_category_change(PDO $pdo, array $input): array
{
    $action = (string) ($input['action'] ?? '');
    if (!in_array($action, ['save', 'delete'], true)) throw new InvalidArgumentException('Acțiune necunoscută.');
    $id = (int) ($input['id'] ?? 0);
    if ($id < 0 || ($action === 'delete' && !$id)) throw new InvalidArgumentException('Selectează o categorie.');
    $pdo->beginTransaction();
    try {
        $old = $id ? cms_category_get($pdo, $id) : null;
        if ($old && !hash_equals($old['revision'], (string) ($input['revision'] ?? ''))) {
            throw new UnexpectedValueException('Categoria sau proiectele asociate s-au modificat. Redeschide fișa înainte de salvare.');
        }
        if ($action === 'delete') {
            // Explicit cleanup also protects databases opened with foreign keys disabled.
            $pdo->prepare('UPDATE works SET category_id=NULL WHERE category_id=?')->execute([$id]);
            $pdo->prepare('DELETE FROM work_categories WHERE category_id=?')->execute([$id]);
            $pdo->prepare('DELETE FROM categories WHERE id=?')->execute([$id]);
        } else {
            $name = trim((string) ($input['name'] ?? ''));
            $rawSlug = trim((string) ($input['slug'] ?? ''));
            $slug = cms_slug($rawSlug ?: $name);
            if (mb_strlen($name) < 2 || mb_strlen($name) > 80 || preg_match('/[<>\x00-\x1F]/u', $name)) {
                throw new InvalidArgumentException('Numele trebuie să aibă între 2 și 80 de caractere, fără etichete HTML.');
            }
            if (strlen($rawSlug) > 100 || strlen($slug) > 100 || !cms_valid_slug($slug)) throw new InvalidArgumentException('Alege un identificator valid, de cel mult 100 de caractere.');
            foreach (cms_category_rows($pdo) as $candidate) {
                if ($candidate['id'] !== $id && (cms_slug($candidate['name']) === cms_slug($name) || $candidate['slug'] === $slug)) {
                    throw new InvalidArgumentException('Există deja o categorie cu acest nume sau identificator.');
                }
            }
            if ($id) $pdo->prepare('UPDATE categories SET name=?,slug=? WHERE id=?')->execute([$name, $slug, $id]);
            else {
                $pdo->prepare('INSERT INTO categories(name,slug,created_at) VALUES (?,?,?)')->execute([$name, $slug, date('c')]);
                $id = (int) $pdo->lastInsertId();
            }
        }
        if(array_key_exists('default_image',$input)&&$action==='save')$pdo->prepare('UPDATE categories SET default_image=? WHERE id=?')->execute([cms_portfolio_image((string)$input['default_image']),$id]);
        $pdo->exec('UPDATE portfolio_publication SET dirty=1');
        $pdo->commit();
        return ['id' => $id, 'affected_works' => array_column($old['works'] ?? [], 'id')];
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
}

function cms_category_refresh_pages(PDO $pdo, array $workIds): void
{
    $query = $pdo->prepare('SELECT w.*,c.name AS category_name FROM works w LEFT JOIN categories c ON c.id=w.category_id WHERE w.id=?');
    foreach ($workIds as $id) {
        $query->execute([$id]);
        if ($work = $query->fetch(PDO::FETCH_ASSOC)) cms_generate_work($pdo, $work);
    }
    cms_update_portfolio_index($pdo);
}
