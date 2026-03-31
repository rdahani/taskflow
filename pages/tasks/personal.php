<?php
// pages/tasks/personal.php — Tâches personnelles (visibles uniquement par leur auteur)
require_once __DIR__ . '/../../includes/layout_init.php';
$pageTitle  = 'Mes tâches personnelles';
$breadcrumbs = [
    ['label' => 'Accueil',           'url' => APP_URL . '/index.php'],
    ['label' => 'Tâches personnelles', 'url' => ''],
];

$pdo = getDB();
$uid = (int) $currentUser['id'];

// ── Traitements POST ────────────────────────────────────────────────────────
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    // ── Créer ──
    if ($action === 'create') {
        $titre      = trim($_POST['titre']      ?? '');
        $description= trim($_POST['description'] ?? '');
        $statut     = $_POST['statut']     ?? 'pas_fait';
        $priorite   = $_POST['priorite']   ?? 'normale';
        $echeance   = $_POST['date_echeance'] ?? '';
        $pourcent   = min(100, max(0, (int)($_POST['pourcentage'] ?? 0)));

        if ($titre === '') $errors[] = 'Le titre est obligatoire.';
        if (!array_key_exists($statut,   ['pas_fait'=>1,'en_cours'=>1,'en_attente'=>1,'termine'=>1,'annule'=>1])) $statut = 'pas_fait';
        if (!array_key_exists($priorite, TASK_PRIORITIES)) $priorite = 'normale';
        $echeance = ($echeance !== '' && strtotime($echeance)) ? $echeance : null;

        if (empty($errors)) {
            $stmt = $pdo->prepare(
                "INSERT INTO taches_personnelles
                 (user_id, titre, description, statut, priorite, date_echeance, pourcentage)
                 VALUES (?,?,?,?,?,?,?)"
            );
            $stmt->execute([$uid, $titre, $description, $statut, $priorite, $echeance, $pourcent]);
            setFlash('success', 'Tâche personnelle créée.');
            header('Location: personal.php');
            exit;
        }
    }

    // ── Modifier ──
    if ($action === 'edit') {
        $id         = (int)($_POST['id'] ?? 0);
        $titre      = trim($_POST['titre']       ?? '');
        $description= trim($_POST['description'] ?? '');
        $statut     = $_POST['statut']      ?? 'pas_fait';
        $priorite   = $_POST['priorite']    ?? 'normale';
        $echeance   = $_POST['date_echeance'] ?? '';
        $pourcent   = min(100, max(0, (int)($_POST['pourcentage'] ?? 0)));

        if ($titre === '') $errors[] = 'Le titre est obligatoire.';
        if (!array_key_exists($statut,   ['pas_fait'=>1,'en_cours'=>1,'en_attente'=>1,'termine'=>1,'annule'=>1])) $statut = 'pas_fait';
        if (!array_key_exists($priorite, TASK_PRIORITIES)) $priorite = 'normale';
        $echeance = ($echeance !== '' && strtotime($echeance)) ? $echeance : null;

        if (empty($errors) && $id > 0) {
            // S'assurer que la tâche appartient bien à l'utilisateur
            $stmt = $pdo->prepare(
                "UPDATE taches_personnelles
                 SET titre=?, description=?, statut=?, priorite=?, date_echeance=?, pourcentage=?
                 WHERE id=? AND user_id=?"
            );
            $stmt->execute([$titre, $description, $statut, $priorite, $echeance, $pourcent, $id, $uid]);
            setFlash('success', 'Tâche personnelle mise à jour.');
            header('Location: personal.php');
            exit;
        }
    }

    // ── Supprimer ──
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $pdo->prepare("DELETE FROM taches_personnelles WHERE id=? AND user_id=?")
                ->execute([$id, $uid]);
        }
        setFlash('success', 'Tâche supprimée.');
        header('Location: personal.php');
        exit;
    }
}

// ── Lecture des tâches ──────────────────────────────────────────────────────
$filterStatut   = $_GET['statut']   ?? '';
$filterPriorite = $_GET['priorite'] ?? '';
$filterSearch   = trim($_GET['q']   ?? '');

$where  = ['user_id = ?'];
$params = [$uid];

if ($filterStatut && array_key_exists($filterStatut, ['pas_fait'=>1,'en_cours'=>1,'en_attente'=>1,'termine'=>1,'annule'=>1,'en_retard'=>1])) {
    if ($filterStatut === 'en_retard') {
        $where[] = "statut NOT IN ('termine','annule')";
        $where[] = "date_echeance < CURDATE()";
    } else {
        $where[] = "statut = ?";
        $params[] = $filterStatut;
    }
}
if ($filterPriorite && array_key_exists($filterPriorite, TASK_PRIORITIES)) {
    $where[] = "priorite = ?";
    $params[] = $filterPriorite;
}
if ($filterSearch !== '') {
    $where[] = "(titre LIKE ? OR description LIKE ?)";
    $params[] = "%$filterSearch%";
    $params[] = "%$filterSearch%";
}

$whereStr = implode(' AND ', $where);
$tasks = $pdo->prepare(
    "SELECT * FROM taches_personnelles WHERE $whereStr
     ORDER BY FIELD(priorite,'urgente','haute','normale','basse'), date_echeance ASC"
);
$tasks->execute($params);
$tasks = $tasks->fetchAll();

$total = count($tasks);

// Statuts limités aux tâches personnelles
$PERSONAL_STATUSES = [
    'pas_fait'   => ['label' => 'À faire',     'color' => '#6366F1'],
    'en_cours'   => ['label' => 'En cours',     'color' => '#0086CD'],
    'en_attente' => ['label' => 'En attente',   'color' => '#D97706'],
    'termine'    => ['label' => 'Terminée',     'color' => '#059669'],
    'annule'     => ['label' => 'Annulée',      'color' => '#94A3B8'],
];

require_once __DIR__ . '/../../includes/header.php';
?>
<meta name="csrf" content="<?= csrfToken() ?>">

<div class="page-header">
  <div>
    <div class="page-title">
      <i class="fa-solid fa-lock" style="color:var(--primary);margin-right:8px;font-size:20px"></i>
      Mes tâches personnelles
    </div>
    <div class="page-subtitle"><?= $total ?> tâche<?= $total !== 1 ? 's' : '' ?> — visible<?= $total !== 1 ? 's' : '' ?> par vous seul<?= $total !== 1 ? 'e' : '' ?></div>
  </div>
  <button type="button" class="btn btn-primary" onclick="openCreate()">
    <i class="fa-solid fa-plus"></i> Nouvelle tâche
  </button>
</div>

<?php if (!empty($errors)): ?>
<div class="flash flash-danger" style="margin-bottom:1rem">
  <?php foreach ($errors as $e): ?><div><?= sanitize($e) ?></div><?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Filtres -->
<div class="filter-bar">
  <input type="text" id="searchInput" placeholder="Rechercher..." value="<?= sanitize($filterSearch) ?>" style="min-width:180px">
  <select id="filterStatut">
    <option value="">Tous les statuts</option>
    <?php foreach ($PERSONAL_STATUSES as $k => $s): ?>
      <option value="<?= $k ?>" <?= $filterStatut === $k ? 'selected' : '' ?>><?= $s['label'] ?></option>
    <?php endforeach; ?>
    <option value="en_retard" <?= $filterStatut === 'en_retard' ? 'selected' : '' ?>>En retard</option>
  </select>
  <select id="filterPriorite">
    <option value="">Toutes priorités</option>
    <?php foreach (TASK_PRIORITIES as $k => $p): ?>
      <option value="<?= $k ?>" <?= $filterPriorite === $k ? 'selected' : '' ?>><?= $p['label'] ?></option>
    <?php endforeach; ?>
  </select>
  <button onclick="applyFilters()" class="btn btn-primary btn-sm">Filtrer</button>
  <a href="?" class="btn btn-secondary btn-sm">Réinitialiser</a>
</div>

<!-- Tableau -->
<div class="card">
  <div class="table-wrapper">
    <table>
      <thead>
        <tr>
          <th>Titre</th>
          <th>Statut</th>
          <th>Priorité</th>
          <th>Échéance</th>
          <th style="width:90px">Avancement</th>
          <th style="width:80px">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($tasks as $t): ?>
        <?php
            $isLate = ($t['statut'] !== 'termine' && $t['statut'] !== 'annule'
                       && !empty($t['date_echeance']) && $t['date_echeance'] < date('Y-m-d'));
            $displayStatut = $isLate ? 'en_retard' : $t['statut'];
            $days = !empty($t['date_echeance']) ? daysUntil($t['date_echeance']) : null;
        ?>
        <tr>
          <td>
            <span style="font-weight:500"><?= sanitize($t['titre']) ?></span>
            <?php if (!empty($t['description'])): ?>
            <div style="font-size:12px;color:var(--text3);margin-top:2px;max-width:400px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
              <?= sanitize($t['description']) ?>
            </div>
            <?php endif; ?>
          </td>
          <td><?= getTaskStatusBadge($displayStatut) ?></td>
          <td><?= getPriorityBadge($t['priorite']) ?></td>
          <td>
            <?php if (!empty($t['date_echeance'])): ?>
            <span style="color:<?= $days !== null && $days < 0 ? '#DC2626' : ($days !== null && $days <= 3 ? '#D97706' : 'var(--text)') ?>;font-size:13px">
              <?= formatDate($t['date_echeance']) ?>
            </span>
            <?php else: ?>
            <span style="color:var(--text3);font-size:13px">—</span>
            <?php endif; ?>
          </td>
          <td>
            <div style="font-size:12px;margin-bottom:3px"><?= (int)$t['pourcentage'] ?>%</div>
            <div class="progress-bar" style="width:70px">
              <div class="progress-fill" style="width:<?= (int)$t['pourcentage'] ?>%"></div>
            </div>
          </td>
          <td>
            <div style="display:flex;gap:4px">
              <button type="button" class="btn-icon" title="Modifier"
                      onclick="openEdit(<?= htmlspecialchars(json_encode($t), ENT_QUOTES) ?>)">
                <i class="fa-solid fa-pen"></i>
              </button>
              <button type="button" class="btn-icon danger" title="Supprimer"
                      onclick="confirmDelete(<?= (int)$t['id'] ?>, <?= json_encode(sanitize($t['titre'])) ?>)">
                <i class="fa-solid fa-trash"></i>
              </button>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($tasks)): ?>
        <tr>
          <td colspan="6" style="text-align:center;color:var(--text3);padding:48px 20px">
            <i class="fa-solid fa-inbox" style="font-size:32px;display:block;margin-bottom:12px;opacity:0.4"></i>
            Aucune tâche personnelle<?= $filterStatut || $filterPriorite || $filterSearch ? ' pour ce filtre' : '' ?>
          </td>
        </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- ══ Modal Créer ══ -->
<div id="modalCreate" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="modalCreateTitle">
  <div class="modal" style="max-width:560px;width:100%">
    <div class="modal-header">
      <h2 class="modal-title" id="modalCreateTitle"><i class="fa-solid fa-plus"></i> Nouvelle tâche personnelle</h2>
      <button type="button" class="modal-close" onclick="closeCreate()" aria-label="Fermer"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <input type="hidden" name="action" value="create">
      <div class="modal-body">
        <?= renderPersonalForm() ?>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeCreate()">Annuler</button>
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Créer</button>
      </div>
    </form>
  </div>
</div>

<!-- ══ Modal Modifier ══ -->
<div id="modalEdit" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="modalEditTitle">
  <div class="modal" style="max-width:560px;width:100%">
    <div class="modal-header">
      <h2 class="modal-title" id="modalEditTitle"><i class="fa-solid fa-pen"></i> Modifier la tâche</h2>
      <button type="button" class="modal-close" onclick="closeEdit()" aria-label="Fermer"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <form method="POST" id="editForm">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="id" id="editId">
      <div class="modal-body" id="editBody">
        <?= renderPersonalForm('edit') ?>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeEdit()">Annuler</button>
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Enregistrer</button>
      </div>
    </form>
  </div>
</div>

<!-- ══ Modal Supprimer ══ -->
<div id="modalDelete" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="modalDeleteTitle">
  <div class="modal" style="max-width:440px;width:100%">
    <div class="modal-header">
      <h2 class="modal-title" id="modalDeleteTitle" style="color:var(--danger)"><i class="fa-solid fa-trash"></i> Supprimer</h2>
      <button type="button" class="modal-close" onclick="closeDelete()" aria-label="Fermer"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="modal-body">
      <p>Supprimer la tâche <strong id="deleteTitle"></strong> ? Cette action est irréversible.</p>
    </div>
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <input type="hidden" name="action" value="delete">
      <input type="hidden" name="id" id="deleteId">
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeDelete()">Annuler</button>
        <button type="submit" class="btn btn-danger"><i class="fa-solid fa-trash"></i> Supprimer</button>
      </div>
    </form>
  </div>
</div>

<script>
// ── Filtres ──
function applyFilters() {
    const p = new URLSearchParams();
    const q  = document.getElementById('searchInput').value.trim();
    const s  = document.getElementById('filterStatut').value;
    const pr = document.getElementById('filterPriorite').value;
    if (q)  p.set('q', q);
    if (s)  p.set('statut', s);
    if (pr) p.set('priorite', pr);
    location.href = '?' + p.toString();
}
document.getElementById('searchInput').addEventListener('keydown', e => {
    if (e.key === 'Enter') applyFilters();
});

// ── Helpers modal ──
function openModal(id)  { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }

// ── Modal Créer ──
function openCreate() {
    openModal('modalCreate');
    setTimeout(() => document.querySelector('#modalCreate [name="titre"]').focus(), 50);
    flatpickr('#modalCreate .fp-date', {locale: 'fr', dateFormat: 'Y-m-d', allowInput: true});
    initSlider('#modalCreate');
}
function closeCreate() { closeModal('modalCreate'); }

// ── Modal Modifier ──
function openEdit(t) {
    document.getElementById('editId').value = t.id;
    document.querySelector('#editBody [name="titre"]').value        = t.titre;
    document.querySelector('#editBody [name="description"]').value  = t.description || '';
    document.querySelector('#editBody [name="statut"]').value       = t.statut;
    document.querySelector('#editBody [name="priorite"]').value     = t.priorite;

    // Réinitialiser flatpickr avant d'affecter la valeur
    const fpInput = document.querySelector('#editBody .fp-date');
    if (fpInput._flatpickr) fpInput._flatpickr.destroy();
    fpInput.value = t.date_echeance || '';
    flatpickr(fpInput, {locale: 'fr', dateFormat: 'Y-m-d', allowInput: true});

    const pct    = parseInt(t.pourcentage) || 0;
    const slider = document.querySelector('#editBody [name="pourcentage"]');
    const label  = document.querySelector('#editBody .pct-label');
    slider.value = pct;
    if (label) label.textContent = pct + '%';
    initSlider('#editBody');

    openModal('modalEdit');
}
function closeEdit() { closeModal('modalEdit'); }

// ── Modal Supprimer ──
function confirmDelete(id, titre) {
    document.getElementById('deleteId').value = id;
    document.getElementById('deleteTitle').textContent = titre;
    openModal('modalDelete');
}
function closeDelete() { closeModal('modalDelete'); }

// Fermer avec Échap
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') { closeCreate(); closeEdit(); closeDelete(); }
});
// Fermer en cliquant l'overlay
['modalCreate', 'modalEdit', 'modalDelete'].forEach(id => {
    document.getElementById(id).addEventListener('click', function(e) {
        if (e.target === this) closeModal(id);
    });
});

// ── Slider avancement ──
function initSlider(scope) {
    const slider = document.querySelector(scope + ' [name="pourcentage"]');
    const label  = document.querySelector(scope + ' .pct-label');
    if (!slider || !label) return;
    slider.oninput = () => label.textContent = slider.value + '%';
}
</script>

<?php
// ── Fonction helper : rendu du formulaire (partagé entre create et edit) ──
function renderPersonalForm(string $prefix = 'create'): string {
    $pfx = $prefix === 'edit' ? 'edit' : 'create';
    ob_start(); ?>
    <div style="display:flex;flex-direction:column;gap:16px">

      <div class="form-group">
        <label class="form-label" for="<?= $pfx ?>_titre">Titre <span style="color:var(--danger)">*</span></label>
        <input type="text" id="<?= $pfx ?>_titre" name="titre" class="form-control"
               placeholder="Intitulé de la tâche" maxlength="255" required>
      </div>

      <div class="form-group">
        <label class="form-label" for="<?= $pfx ?>_desc">Description</label>
        <textarea id="<?= $pfx ?>_desc" name="description" class="form-control" rows="3"
                  placeholder="Détails, notes…" style="resize:vertical"></textarea>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
        <div class="form-group">
          <label class="form-label">Statut</label>
          <select name="statut" class="form-control">
            <option value="pas_fait">À faire</option>
            <option value="en_cours">En cours</option>
            <option value="en_attente">En attente</option>
            <option value="termine">Terminée</option>
            <option value="annule">Annulée</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Priorité</label>
          <select name="priorite" class="form-control">
            <?php foreach (TASK_PRIORITIES as $k => $p): ?>
            <option value="<?= $k ?>"><?= $p['label'] ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="<?= $pfx ?>_date">Échéance</label>
        <input type="text" id="<?= $pfx ?>_date" name="date_echeance" class="form-control fp-date"
               placeholder="JJ/MM/AAAA" autocomplete="off">
      </div>

      <div class="form-group">
        <label class="form-label">Avancement : <span class="pct-label">0%</span></label>
        <input type="range" name="pourcentage" min="0" max="100" value="0"
               style="width:100%;accent-color:var(--primary)">
      </div>

    </div>
    <?php
    return ob_get_clean();
}
?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
