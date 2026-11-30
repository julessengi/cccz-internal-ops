<?php

declare(strict_types=1);

function internal_options(PDO $db, string $sql, bool $enabled): array
{
    if (!$enabled) {
        return [];
    }

    $rows = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    return array_map(
        static fn (array $row): array => ['value' => (string) $row['id'], 'label' => (string) $row['name']],
        $rows
    );
}

function internal_field(string $name, string $label, string $type = 'text', bool $required = false, ?int $maxLength = null, array $options = [], ?string $step = null): array
{
    if ($type === 'textarea' && $maxLength === null) {
        $maxLength = 65535;
    }

    return [
        'name' => $name,
        'label' => $label,
        'type' => $type,
        'required' => $required,
        'max_length' => $maxLength,
        'options' => $options,
        'step' => $step,
    ];
}

function internal_module_page_data(PDO $db, string $module, bool $canCreate): array
{
    switch ($module) {
        case 'activites':
            return [
                'columns' => [
                    ['key' => 'title', 'label' => 'Activité'],
                    ['key' => 'project_title', 'label' => 'Projet'],
                    ['key' => 'status', 'label' => 'Statut'],
                    ['key' => 'due_date', 'label' => 'Échéance'],
                    ['key' => 'priority', 'label' => 'Priorité'],
                ],
                'fields' => [
                    internal_field('title', 'Titre', 'text', true, 255),
                    internal_field('description', 'Description', 'textarea'),
                    internal_field('project_id', 'Projet', 'select', false, null, internal_options($db, 'SELECT id, title AS name FROM projects ORDER BY title', $canCreate)),
                    internal_field('status_id', 'Statut', 'select', true, null, internal_options($db, 'SELECT id, name FROM activity_statuses ORDER BY id', $canCreate)),
                    internal_field('priority', 'Priorité (1 à 5)', 'number', true),
                    internal_field('assigned_to', 'Responsable', 'select', false, null, internal_options($db, 'SELECT id, name FROM users WHERE is_active = 1 ORDER BY name', $canCreate)),
                    internal_field('due_date', 'Échéance', 'date'),
                ],
                'items' => internal_fetch_rows($db, 'SELECT a.id, a.title, a.description, COALESCE(p.title, \'—\') AS project_title, COALESCE(s.name, \'—\') AS status, a.due_date, a.priority FROM activities a LEFT JOIN projects p ON p.id = a.project_id LEFT JOIN activity_statuses s ON s.id = a.status_id ORDER BY a.created_at DESC, a.id DESC LIMIT :limit'),
                'generic' => false,
            ];

        case 'projets':
            return [
                'columns' => [
                    ['key' => 'title', 'label' => 'Projet'],
                    ['key' => 'status', 'label' => 'Statut'],
                    ['key' => 'start_date', 'label' => 'Début'],
                    ['key' => 'end_date', 'label' => 'Fin'],
                    ['key' => 'owner_name', 'label' => 'Responsable'],
                ],
                'fields' => [
                    internal_field('title', 'Titre', 'text', true, 255),
                    internal_field('slug', 'Identifiant URL (slug)', 'text', true, 255),
                    internal_field('description', 'Description', 'textarea'),
                    internal_field('status_id', 'Statut', 'select', true, null, internal_options($db, 'SELECT id, name FROM project_statuses ORDER BY id', $canCreate)),
                    internal_field('start_date', 'Date de début', 'date'),
                    internal_field('end_date', 'Date de fin', 'date'),
                    internal_field('owner_id', 'Responsable', 'select', false, null, internal_options($db, 'SELECT id, name FROM users WHERE is_active = 1 ORDER BY name', $canCreate)),
                ],
                'items' => internal_fetch_rows($db, 'SELECT p.id, p.title, p.description, COALESCE(s.name, \'—\') AS status, p.start_date, p.end_date, COALESCE(u.name, \'—\') AS owner_name FROM projects p LEFT JOIN project_statuses s ON s.id = p.status_id LEFT JOIN users u ON u.id = p.owner_id ORDER BY p.created_at DESC, p.id DESC LIMIT :limit'),
                'generic' => false,
            ];

        case 'espaces':
            return [
                'columns' => [
                    ['key' => 'title', 'label' => 'Espace'],
                    ['key' => 'location', 'label' => 'Emplacement'],
                    ['key' => 'capacity', 'label' => 'Capacité'],
                    ['key' => 'description', 'label' => 'Description'],
                ],
                'fields' => [
                    internal_field('name', 'Nom', 'text', true, 160),
                    internal_field('slug', 'Identifiant URL (slug)', 'text', true, 160),
                    internal_field('description', 'Description', 'textarea'),
                    internal_field('capacity', 'Capacité', 'number'),
                    internal_field('location', 'Emplacement', 'text', false, 255),
                ],
                'items' => internal_fetch_rows($db, 'SELECT id, name AS title, description, location, capacity FROM spaces WHERE deleted_at IS NULL ORDER BY name LIMIT :limit'),
                'generic' => false,
            ];

        case 'partenaires':
            return [
                'columns' => [
                    ['key' => 'title', 'label' => 'Partenaire'],
                    ['key' => 'contact_email', 'label' => 'Contact'],
                    ['key' => 'website', 'label' => 'Site web'],
                    ['key' => 'description', 'label' => 'Description'],
                ],
                'fields' => [
                    internal_field('name', 'Nom', 'text', true, 255),
                    internal_field('slug', 'Identifiant URL (slug)', 'text', true, 255),
                    internal_field('description', 'Description', 'textarea'),
                    internal_field('website', 'Site web', 'url', false, 255),
                    internal_field('contact_email', 'E-mail de contact', 'email', false, 255),
                ],
                'items' => internal_fetch_rows($db, 'SELECT id, name AS title, description, website, contact_email FROM partners WHERE deleted_at IS NULL ORDER BY name LIMIT :limit'),
                'generic' => false,
            ];

        case 'culture-arts':
            return [
                'columns' => [
                    ['key' => 'title', 'label' => 'Artiste'],
                    ['key' => 'contact_email', 'label' => 'Contact'],
                    ['key' => 'website', 'label' => 'Site web'],
                    ['key' => 'bio', 'label' => 'Biographie'],
                ],
                'fields' => [
                    internal_field('name', 'Nom', 'text', true, 255),
                    internal_field('slug', 'Identifiant URL (slug)', 'text', true, 255),
                    internal_field('bio', 'Biographie', 'textarea'),
                    internal_field('website', 'Site web', 'url', false, 255),
                    internal_field('contact_email', 'E-mail de contact', 'email', false, 255),
                ],
                'items' => internal_fetch_rows($db, 'SELECT id, name AS title, bio, website, contact_email FROM artists WHERE deleted_at IS NULL ORDER BY name LIMIT :limit'),
                'generic' => false,
            ];

        case 'finances':
            return [
                'columns' => [
                    ['key' => 'date', 'label' => 'Date'],
                    ['key' => 'title', 'label' => 'Référence'],
                    ['key' => 'category', 'label' => 'Catégorie'],
                    ['key' => 'amount_display', 'label' => 'Montant'],
                    ['key' => 'status', 'label' => 'Statut'],
                ],
                'fields' => [
                    internal_field('reference', 'Référence', 'text', false, 64),
                    internal_field('project_id', 'Projet', 'select', false, null, internal_options($db, 'SELECT id, title AS name FROM projects ORDER BY title', $canCreate)),
                    internal_field('category_id', 'Catégorie', 'select', false, null, internal_options($db, 'SELECT id, name FROM finance_categories ORDER BY name', $canCreate)),
                    internal_field('date', 'Date', 'date', true),
                    internal_field('amount', 'Montant', 'number', true, null, [], '0.01'),
                    internal_field('currency', 'Devise (code ISO)', 'text', true, 3),
                    internal_field('description', 'Description', 'textarea'),
                ],
                'items' => internal_fetch_rows($db, 'SELECT f.id, COALESCE(NULLIF(f.reference, \'\'), CONCAT(\'Écriture #\', f.id)) AS title, COALESCE(fc.name, \'—\') AS category, f.date, CONCAT(FORMAT(f.amount, 2), \' \', f.currency) AS amount_display, f.status FROM finance_entries f LEFT JOIN finance_categories fc ON fc.id = f.category_id ORDER BY f.date DESC, f.id DESC LIMIT :limit'),
                'generic' => false,
            ];

        case 'personnel':
            return [
                'columns' => [
                    ['key' => 'title', 'label' => 'Nom'],
                    ['key' => 'email', 'label' => 'E-mail'],
                    ['key' => 'direction', 'label' => 'Direction'],
                    ['key' => 'status', 'label' => 'Compte'],
                    ['key' => 'last_login_at', 'label' => 'Dernière connexion'],
                ],
                'fields' => [],
                'items' => internal_fetch_rows($db, 'SELECT u.id, u.name AS title, u.email, d.name AS direction, IF(u.is_active = 1, \'Actif\', \'Désactivé\') AS status, u.last_login_at FROM users u JOIN directions d ON d.id = u.direction_id ORDER BY u.name LIMIT :limit'),
                'generic' => false,
            ];

        case 'documents':
            return [
                'columns' => [
                    ['key' => 'title', 'label' => 'Document'],
                    ['key' => 'mime_type', 'label' => 'Type'],
                    ['key' => 'created_at', 'label' => 'Ajouté le'],
                    ['key' => 'download', 'label' => 'Accès'],
                ],
                'fields' => [],
                'items' => internal_fetch_rows($db, 'SELECT id, title, mime_type, created_at FROM internal_documents ORDER BY created_at DESC, id DESC LIMIT :limit'),
                'generic' => false,
            ];

        case 'rapports':
            return [
                'columns' => [
                    ['key' => 'label', 'label' => 'Indicateur'],
                    ['key' => 'total', 'label' => 'Total'],
                ],
                'fields' => [],
                'items' => $db->query('SELECT \'Événements\' AS label, COUNT(*) AS total FROM events UNION ALL SELECT \'Projets\', COUNT(*) FROM projects UNION ALL SELECT \'Activités\', COUNT(*) FROM activities UNION ALL SELECT \'Écritures financières\', COUNT(*) FROM finance_entries UNION ALL SELECT \'Demandes de contact\', COUNT(*) FROM contact_requests')->fetchAll(PDO::FETCH_ASSOC),
                'generic' => false,
            ];

        default:
            return [
                'columns' => [
                    ['key' => 'title', 'label' => 'Titre'],
                    ['key' => 'status', 'label' => 'Statut'],
                    ['key' => 'creator_name', 'label' => 'Créé par'],
                    ['key' => 'updated_at', 'label' => 'Mis à jour'],
                ],
                'fields' => [
                    internal_field('title', 'Titre', 'text', true, 255),
                    internal_field('description', 'Description', 'textarea'),
                ],
                'items' => internal_fetch_rows($db, 'SELECT i.id, i.title, i.description, i.status, u.name AS creator_name, i.updated_at FROM internal_items i JOIN users u ON u.id = i.created_by WHERE i.module = :module ORDER BY i.updated_at DESC LIMIT :limit', $module),
                'generic' => true,
            ];
    }
}

function internal_fetch_rows(PDO $db, string $sql, ?string $module = null, int $limit = 100): array
{
    $statement = $db->prepare($sql);
    if ($module !== null) {
        $statement->bindValue(':module', $module);
    }
    $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
    $statement->execute();
    return $statement->fetchAll(PDO::FETCH_ASSOC);
}

function internal_required_text(array $input, string $key, int $maxLength): string
{
    $value = trim((string) ($input[$key] ?? ''));
    if ($value === '' || internal_text_exceeds_length($value, $maxLength)) {
        throw new InvalidArgumentException('Vérifiez les champs obligatoires et leur longueur.');
    }
    return $value;
}

function internal_text_exceeds_length(string $value, int $maxLength): bool
{
    if ($maxLength >= 65535) {
        return strlen($value) > $maxLength;
    }

    $characterCount = preg_match_all('/./us', $value, $matches);
    if ($characterCount === false) {
        throw new InvalidArgumentException('Le texte contient un encodage invalide.');
    }
    return $characterCount > $maxLength;
}

function internal_optional_text(array $input, string $key, int $maxLength): ?string
{
    $value = trim((string) ($input[$key] ?? ''));
    if ($value === '') {
        return null;
    }
    if (internal_text_exceeds_length($value, $maxLength)) {
        throw new InvalidArgumentException('Un champ dépasse la longueur autorisée.');
    }
    return $value;
}

function internal_slug(array $input): string
{
    $slug = strtolower(internal_required_text($input, 'slug', 255));
    if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug)) {
        throw new InvalidArgumentException('Le slug doit contenir uniquement des lettres minuscules, chiffres et tirets.');
    }
    return $slug;
}

function internal_optional_id(array $input, string $key): ?int
{
    $value = trim((string) ($input[$key] ?? ''));
    if ($value === '') {
        return null;
    }
    $id = filter_var($value, FILTER_VALIDATE_INT);
    if ($id === false || $id < 1) {
        throw new InvalidArgumentException('Une sélection est invalide.');
    }
    return $id;
}

function internal_optional_date(array $input, string $key, bool $required = false): ?string
{
    $value = trim((string) ($input[$key] ?? ''));
    if ($value === '') {
        if ($required) {
            throw new InvalidArgumentException('Une date obligatoire est manquante.');
        }
        return null;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value) {
        throw new InvalidArgumentException('Une date est invalide.');
    }
    return $value;
}

function internal_optional_email(array $input, string $key): ?string
{
    $email = internal_optional_text($input, $key, 255);
    if ($email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        throw new InvalidArgumentException('Une adresse e-mail est invalide.');
    }
    return $email;
}

function internal_optional_url(array $input, string $key): ?string
{
    $url = internal_optional_text($input, $key, 255);
    if ($url !== null && filter_var($url, FILTER_VALIDATE_URL) === false) {
        throw new InvalidArgumentException('Une adresse web est invalide.');
    }
    return $url;
}

function internal_create_module_record(PDO $db, string $module, array $input, int $userId): int
{
    switch ($module) {
        case 'activites':
            $title = internal_required_text($input, 'title', 255);
            $description = internal_optional_text($input, 'description', 65535);
            $projectId = internal_optional_id($input, 'project_id');
            $statusId = filter_var($input['status_id'] ?? null, FILTER_VALIDATE_INT);
            $priority = filter_var($input['priority'] ?? null, FILTER_VALIDATE_INT);
            if ($statusId === false || $statusId < 1 || $priority === false || $priority < 1 || $priority > 5) {
                throw new InvalidArgumentException('Le statut ou la priorité est invalide.');
            }
            $assignedTo = internal_optional_id($input, 'assigned_to');
            $dueDate = internal_optional_date($input, 'due_date');
            $sql = 'INSERT INTO activities (project_id, title, description, status_id, priority, assigned_to, due_date, created_by) VALUES (:project_id, :title, :description, :status_id, :priority, :assigned_to, :due_date, :created_by)';
            $values = [':project_id' => $projectId, ':title' => $title, ':description' => $description, ':status_id' => $statusId, ':priority' => $priority, ':assigned_to' => $assignedTo, ':due_date' => $dueDate, ':created_by' => $userId];
            break;

        case 'projets':
            $title = internal_required_text($input, 'title', 255);
            $slug = internal_slug($input);
            $description = internal_optional_text($input, 'description', 65535);
            $statusId = filter_var($input['status_id'] ?? null, FILTER_VALIDATE_INT);
            if ($statusId === false || $statusId < 1) {
                throw new InvalidArgumentException('Le statut du projet est invalide.');
            }
            $startDate = internal_optional_date($input, 'start_date');
            $endDate = internal_optional_date($input, 'end_date');
            if ($startDate !== null && $endDate !== null && $endDate < $startDate) {
                throw new InvalidArgumentException('La date de fin doit être postérieure à la date de début.');
            }
            $ownerId = internal_optional_id($input, 'owner_id');
            $sql = 'INSERT INTO projects (title, slug, description, owner_id, status_id, start_date, end_date, created_by) VALUES (:title, :slug, :description, :owner_id, :status_id, :start_date, :end_date, :created_by)';
            $values = [':title' => $title, ':slug' => $slug, ':description' => $description, ':owner_id' => $ownerId, ':status_id' => $statusId, ':start_date' => $startDate, ':end_date' => $endDate, ':created_by' => $userId];
            break;

        case 'espaces':
            $name = internal_required_text($input, 'name', 160);
            $slug = strtolower(internal_required_text($input, 'slug', 160));
            if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug)) {
                throw new InvalidArgumentException('Le slug doit contenir uniquement des lettres minuscules, chiffres et tirets.');
            }
            $capacityValue = trim((string) ($input['capacity'] ?? ''));
            $capacity = $capacityValue === '' ? null : filter_var($capacityValue, FILTER_VALIDATE_INT);
            if ($capacity === false || ($capacity !== null && $capacity < 0)) {
                throw new InvalidArgumentException('La capacité doit être un nombre entier positif.');
            }
            $sql = 'INSERT INTO spaces (name, slug, description, capacity, location) VALUES (:name, :slug, :description, :capacity, :location)';
            $values = [':name' => $name, ':slug' => $slug, ':description' => internal_optional_text($input, 'description', 65535), ':capacity' => $capacity, ':location' => internal_optional_text($input, 'location', 255)];
            break;

        case 'partenaires':
        case 'culture-arts':
            $isArtist = $module === 'culture-arts';
            $name = internal_required_text($input, 'name', 255);
            $slug = internal_slug($input);
            $description = internal_optional_text($input, $isArtist ? 'bio' : 'description', 65535);
            $website = internal_optional_url($input, 'website');
            $contactEmail = internal_optional_email($input, 'contact_email');
            if ($isArtist) {
                $sql = 'INSERT INTO artists (name, slug, bio, website, contact_email) VALUES (:name, :slug, :description, :website, :contact_email)';
            } else {
                $sql = 'INSERT INTO partners (name, slug, description, website, contact_email) VALUES (:name, :slug, :description, :website, :contact_email)';
            }
            $values = [':name' => $name, ':slug' => $slug, ':description' => $description, ':website' => $website, ':contact_email' => $contactEmail];
            break;

        case 'finances':
            $reference = internal_optional_text($input, 'reference', 64);
            $projectId = internal_optional_id($input, 'project_id');
            $categoryId = internal_optional_id($input, 'category_id');
            $date = internal_optional_date($input, 'date', true);
            $amount = trim((string) ($input['amount'] ?? ''));
            if (!preg_match('/^-?\d{1,13}(?:\.\d{1,2})?$/D', $amount)) {
                throw new InvalidArgumentException('Le montant doit comporter au plus deux décimales.');
            }
            $currency = strtoupper(internal_required_text($input, 'currency', 3));
            if (!preg_match('/^[A-Z]{3}$/D', $currency)) {
                throw new InvalidArgumentException('La devise doit être un code de trois lettres.');
            }
            $sql = 'INSERT INTO finance_entries (reference, project_id, category_id, date, amount, currency, description, created_by) VALUES (:reference, :project_id, :category_id, :date, :amount, :currency, :description, :created_by)';
            $values = [':reference' => $reference, ':project_id' => $projectId, ':category_id' => $categoryId, ':date' => $date, ':amount' => $amount, ':currency' => $currency, ':description' => internal_optional_text($input, 'description', 65535), ':created_by' => $userId];
            break;

        default:
            $statement = $db->prepare('INSERT INTO internal_items (module, title, description, created_by, updated_by) VALUES (:module, :title, :description, :created_by, :updated_by)');
            $statement->execute([
                ':module' => $module,
                ':title' => internal_required_text($input, 'title', 255),
                ':description' => internal_optional_text($input, 'description', 65535),
                ':created_by' => $userId,
                ':updated_by' => $userId,
            ]);
            return (int) $db->lastInsertId();
    }

    $statement = $db->prepare($sql);
    $statement->execute($values);
    return (int) $db->lastInsertId();
}
