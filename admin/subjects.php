<?php
require 'auth.php';
require_once '../config.php';

$subjectModel = new Subject($conn);
$user_id      = $logged_in_user['id'];

// ── PAGINATION ─────────────────────────────────────────────
$limit   = 5;
$page    = max(1, (int)($_GET['page'] ?? 1));
$offset  = ($page - 1) * $limit;
$total   = $subjectModel->countByUser($user_id);
$pages   = (int) ceil($total / $limit);

// ── HANDLE POST ACTIONS ────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $subjectModel->create([
            'user_id'  => $user_id,
            'code'     => strtoupper(trim($_POST['code'])),
            'name'     => trim($_POST['name']),
            'teacher'  => trim($_POST['teacher']),
            'units'    => (int) $_POST['units'],
            'schedule' => trim($_POST['schedule']),
        ]);
        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Subject added successfully.'];
    }

    if ($action === 'edit') {
        $subjectModel->update((int)$_POST['id'], [
            'code'     => strtoupper(trim($_POST['code'])),
            'name'     => trim($_POST['name']),
            'teacher'  => trim($_POST['teacher']),
            'units'    => (int) $_POST['units'],
            'schedule' => trim($_POST['schedule']),
        ]);
        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Subject updated successfully.'];
    }

    if ($action === 'delete') {
        $subjectModel->delete((int)$_POST['id']);
        $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Subject deleted.'];
    }

    header('Location: subjects.php?page=' . $page);
    exit;
}

// ── FLASH MESSAGE ──────────────────────────────────────────
$flash = null;
if (isset($_SESSION['flash'])) {
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
}

// ── FETCH DATA ─────────────────────────────────────────────
$subjects     = $subjectModel->getByUser($user_id, $limit, $offset);
$total_units  = array_sum(array_column($subjectModel->getByUser($user_id, 9999, 0), 'units'));

$active_page = 'subjects';
$page_title  = 'Subjects';
$page_icon   = '<i class="bi bi-journal-text"></i>';
include 'header.php';
?>

<?php if ($flash): ?>
<div class="alert-<?= $flash['type'] ?>">
    <?= $flash['type'] === 'success' ? '✅' : '🗑️' ?> <?= htmlspecialchars($flash['msg']) ?>
</div>
<?php endif; ?>

<!-- Stats -->
<div class="stats-row">
    <div class="stat-card">
        <div class="stat-label">Total Subjects</div>
        <div class="stat-value blue"><?= $total ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Units</div>
        <div class="stat-value green"><?= $total_units ?></div>
    </div>
</div>

<!-- Table Card -->
<div class="table-card">
    <div class="table-card-header">
        <div class="table-card-title">Enrolled Subjects</div>
        <div style="display:flex;align-items:center;gap:10px;">
            <span class="record-count"><?= $total ?> record<?= $total !== 1 ? 's' : '' ?></span>
            <button class="btn-add" onclick="openAddModal()">
                <i class="bi bi-plus-lg"></i> Add Subject
            </button>
        </div>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Code</th>
                <th>Subject Name</th>
                <th>Teacher</th>
                <th>Units</th>
                <th>Schedule</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($subjects)): ?>
            <tr>
                <td colspan="7" class="empty-row">No subjects yet. Click <strong>Add Subject</strong> to get started.</td>
            </tr>
        <?php else: ?>
            <?php foreach ($subjects as $i => $s): ?>
            <tr>
                <td class="id-cell"><?= $offset + $i + 1 ?></td>
                <td class="code-cell"><?= htmlspecialchars($s['code']) ?></td>
                <td><?= htmlspecialchars($s['name']) ?></td>
                <td><?= htmlspecialchars($s['teacher']) ?></td>
                <td class="id-cell"><?= $s['units'] ?> unit<?= $s['units'] > 1 ? 's' : '' ?></td>
                <td class="schedule-tag"><?= htmlspecialchars($s['schedule']) ?></td>
                <td>
                    <div class="action-btns">
                        <button class="btn-edit"
                            onclick="openEditModal(<?= htmlspecialchars(json_encode($s)) ?>)">
                            <i class="bi bi-pencil-fill"></i> Edit
                        </button>
                        <button class="btn-delete"
                            onclick="confirmDelete(<?= $s['id'] ?>, '<?= htmlspecialchars($s['name'], ENT_QUOTES) ?>')">
                            <i class="bi bi-trash3-fill"></i>
                        </button>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>

    <!-- Pagination -->
    <?php if ($pages > 1): ?>
    <div class="pagination-row">
        <span class="page-info">Page <?= $page ?> of <?= $pages ?></span>
        <div class="page-btns">
            <?php if ($page > 1): ?>
                <a href="?page=<?= $page - 1 ?>" class="page-btn"><i class="bi bi-chevron-left"></i></a>
            <?php endif; ?>
            <?php for ($p = 1; $p <= $pages; $p++): ?>
                <a href="?page=<?= $p ?>" class="page-btn <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
            <?php endfor; ?>
            <?php if ($page < $pages): ?>
                <a href="?page=<?= $page + 1 ?>" class="page-btn"><i class="bi bi-chevron-right"></i></a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- ══════════════════ ADD MODAL ══════════════════ -->
<div id="addModal" class="modal-overlay" onclick="closeModal('addModal')">
    <div class="modal-box" onclick="event.stopPropagation()">
        <div class="modal-header">
            <div class="modal-title"><i class="bi bi-plus-circle"></i> Add New Subject</div>
            <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form method="POST" action="">
                <input type="hidden" name="action" value="add">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Subject Code</label>
                        <input type="text" name="code" placeholder="e.g. MATH101" required maxlength="10">
                    </div>
                    <div class="form-group" style="grid-column:span 2">
                        <label>Subject Name</label>
                        <input type="text" name="name" placeholder="e.g. General Mathematics" required>
                    </div>
                    <div class="form-group">
                        <label>Teacher</label>
                        <input type="text" name="teacher" placeholder="e.g. Ms. Cruz" required>
                    </div>
                    <div class="form-group">
                        <label>Units</label>
                        <select name="units" required>
                            <option value="">— Select —</option>
                            <option value="1">1 unit</option>
                            <option value="2">2 units</option>
                            <option value="3">3 units</option>
                            <option value="4">4 units</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Schedule</label>
                        <input type="text" name="schedule" placeholder="e.g. MWF 7:30–8:30" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeModal('addModal')">Cancel</button>
                    <button type="submit" class="btn-submit"><i class="bi bi-plus-lg"></i> Add Subject</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ══════════════════ EDIT MODAL ══════════════════ -->
<div id="editModal" class="modal-overlay" onclick="closeModal('editModal')">
    <div class="modal-box" onclick="event.stopPropagation()">
        <div class="modal-header">
            <div class="modal-title"><i class="bi bi-pencil-square"></i> Edit Subject</div>
            <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form method="POST" action="">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Subject Code</label>
                        <input type="text" name="code" id="edit_code" required maxlength="10">
                    </div>
                    <div class="form-group" style="grid-column:span 2">
                        <label>Subject Name</label>
                        <input type="text" name="name" id="edit_name" required>
                    </div>
                    <div class="form-group">
                        <label>Teacher</label>
                        <input type="text" name="teacher" id="edit_teacher" required>
                    </div>
                    <div class="form-group">
                        <label>Units</label>
                        <select name="units" id="edit_units" required>
                            <option value="1">1 unit</option>
                            <option value="2">2 units</option>
                            <option value="3">3 units</option>
                            <option value="4">4 units</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Schedule</label>
                        <input type="text" name="schedule" id="edit_schedule" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeModal('editModal')">Cancel</button>
                    <button type="submit" class="btn-submit"><i class="bi bi-check-lg"></i> Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ══════════════════ DELETE MODAL ══════════════════ -->
<div id="deleteModal" class="modal-overlay" onclick="closeModal('deleteModal')">
    <div class="modal-box modal-sm" onclick="event.stopPropagation()">
        <div class="modal-header">
            <div class="modal-title" style="color:var(--accent4)"><i class="bi bi-exclamation-triangle-fill"></i> Confirm Delete</div>
            <button class="modal-close" onclick="closeModal('deleteModal')">&times;</button>
        </div>
        <div class="modal-body">
            <p style="color:var(--text);font-size:14px;margin-bottom:6px;">Are you sure you want to delete:</p>
            <p id="delete_subject_name" style="color:var(--accent);font-weight:600;font-size:14px;"></p>
            <p style="color:var(--text-muted);font-size:12px;margin-top:10px;">This action cannot be undone.</p>
            <form method="POST" action="">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" id="delete_id">
                <div class="modal-footer" style="margin-top:20px">
                    <button type="button" class="btn-cancel" onclick="closeModal('deleteModal')">Cancel</button>
                    <button type="submit" class="btn-danger"><i class="bi bi-trash3-fill"></i> Delete</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openAddModal() {
    document.getElementById('addModal').classList.add('open');
}
function openEditModal(s) {
    document.getElementById('edit_id').value       = s.id;
    document.getElementById('edit_code').value     = s.code;
    document.getElementById('edit_name').value     = s.name;
    document.getElementById('edit_teacher').value  = s.teacher;
    document.getElementById('edit_units').value    = s.units;
    document.getElementById('edit_schedule').value = s.schedule;
    document.getElementById('editModal').classList.add('open');
}
function confirmDelete(id, name) {
    document.getElementById('delete_id').value           = id;
    document.getElementById('delete_subject_name').textContent = name;
    document.getElementById('deleteModal').classList.add('open');
}
function closeModal(id) {
    document.getElementById(id).classList.remove('open');
}
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
        ['addModal','editModal','deleteModal'].forEach(closeModal);
    }
});
</script>

<?php include 'footer.php'; ?>
