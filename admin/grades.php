<?php
require 'auth.php';
require_once '../config.php';

$gradeModel = new Grade($conn);
$user_id    = $logged_in_user['id'];

// ── PAGINATION ─────────────────────────────────────────────
$limit  = 5;
$page   = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;
$total  = $gradeModel->countByUser($user_id);
$pages  = (int) ceil($total / $limit);

// ── HANDLE POST ACTIONS ────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $prelim  = (int) $_POST['prelim'];
        $midterm = (int) $_POST['midterm'];
        $final   = (int) $_POST['final'];
        $grade   = (int) round(($prelim + $midterm + $final) / 3);
        $gradeModel->create([
            'user_id' => $user_id,
            'subject' => trim($_POST['subject']),
            'prelim'  => $prelim,
            'midterm' => $midterm,
            'final'   => $final,
            'grade'   => $grade,
        ]);
        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Grade record added. Final grade: ' . $grade];
    }

    if ($action === 'edit') {
        $prelim  = (int) $_POST['prelim'];
        $midterm = (int) $_POST['midterm'];
        $final   = (int) $_POST['final'];
        $grade   = (int) round(($prelim + $midterm + $final) / 3);
        $gradeModel->update((int)$_POST['id'], [
            'subject' => trim($_POST['subject']),
            'prelim'  => $prelim,
            'midterm' => $midterm,
            'final'   => $final,
            'grade'   => $grade,
        ]);
        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Grade updated. Final grade: ' . $grade];
    }

    if ($action === 'delete') {
        $gradeModel->delete((int)$_POST['id']);
        $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Grade record deleted.'];
    }

    header('Location: grades.php?page=' . $page);
    exit;
}

// ── FLASH ──────────────────────────────────────────────────
$flash = null;
if (isset($_SESSION['flash'])) {
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
}

// ── DATA ───────────────────────────────────────────────────
$grades = $gradeModel->getByUser($user_id, $limit, $offset);
$stats  = $gradeModel->statsByUser($user_id);

$active_page = 'grades';
$page_title  = 'My Grades';
$page_icon   = '<i class="bi bi-trophy-fill"></i>';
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
        <div class="stat-label">Avg Grade</div>
        <div class="stat-value blue"><?= $stats['avg_grade'] ?? '—' ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Highest</div>
        <div class="stat-value green"><?= $stats['highest'] ?? '—' ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Lowest</div>
        <div class="stat-value red"><?= $stats['lowest'] ?? '—' ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Records</div>
        <div class="stat-value"><?= $total ?></div>
    </div>
</div>

<!-- Table -->
<div class="table-card">
    <div class="table-card-header">
        <div class="table-card-title">Grade Report – 1st Semester</div>
        <div style="display:flex;align-items:center;gap:10px;">
            <span class="record-count"><?= $total ?> record<?= $total !== 1 ? 's' : '' ?></span>
            <button class="btn-add" onclick="openAddModal()">
                <i class="bi bi-plus-lg"></i> Add Grade
            </button>
        </div>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Subject</th>
                <th>Prelim</th>
                <th>Midterm</th>
                <th>Final Exam</th>
                <th>Final Grade</th>
                <th>Remarks</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($grades)): ?>
            <tr>
                <td colspan="8" class="empty-row">No grade records yet. Click <strong>Add Grade</strong> to start.</td>
            </tr>
        <?php else: ?>
            <?php foreach ($grades as $i => $g): ?>
            <?php
                $fg = $g['grade'];
                $gc = $fg >= 90 ? 'grade-high' : ($fg >= 85 ? 'grade-mid' : 'grade-low');
            ?>
            <tr>
                <td class="id-cell"><?= $offset + $i + 1 ?></td>
                <td><?= htmlspecialchars($g['subject']) ?></td>
                <td class="id-cell"><?= $g['prelim'] ?></td>
                <td class="id-cell"><?= $g['midterm'] ?></td>
                <td class="id-cell"><?= $g['final'] ?></td>
                <td><span class="<?= $gc ?>"><?= $fg ?></span></td>
                <td>
                    <span class="badge <?= $fg >= 75 ? 'badge-active' : 'badge-probation' ?>">
                        <?= $fg >= 75 ? 'Passed' : 'Failed' ?>
                    </span>
                </td>
                <td>
                    <div class="action-btns">
                        <button class="btn-edit"
                            onclick="openEditModal(<?= htmlspecialchars(json_encode($g)) ?>)">
                            <i class="bi bi-pencil-fill"></i> Edit
                        </button>
                        <button class="btn-delete"
                            onclick="confirmDelete(<?= $g['id'] ?>, '<?= htmlspecialchars($g['subject'], ENT_QUOTES) ?>')">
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
            <div class="modal-title"><i class="bi bi-plus-circle"></i> Add Grade Record</div>
            <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
        </div>
        <div class="modal-body">
            <p class="form-hint">Final Grade is auto-computed: (Prelim + Midterm + Final) ÷ 3</p>
            <form method="POST" action="">
                <input type="hidden" name="action" value="add">
                <div class="form-grid">
                    <div class="form-group" style="grid-column:span 3">
                        <label>Subject Name</label>
                        <input type="text" name="subject" placeholder="e.g. Statistics and Probability" required>
                    </div>
                    <div class="form-group">
                        <label>Prelim</label>
                        <input type="number" name="prelim" min="0" max="100" placeholder="0–100" required>
                    </div>
                    <div class="form-group">
                        <label>Midterm</label>
                        <input type="number" name="midterm" min="0" max="100" placeholder="0–100" required>
                    </div>
                    <div class="form-group">
                        <label>Final Exam</label>
                        <input type="number" name="final" min="0" max="100" placeholder="0–100" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeModal('addModal')">Cancel</button>
                    <button type="submit" class="btn-submit"><i class="bi bi-plus-lg"></i> Add Record</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ══════════════════ EDIT MODAL ══════════════════ -->
<div id="editModal" class="modal-overlay" onclick="closeModal('editModal')">
    <div class="modal-box" onclick="event.stopPropagation()">
        <div class="modal-header">
            <div class="modal-title"><i class="bi bi-pencil-square"></i> Edit Grade Record</div>
            <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
        </div>
        <div class="modal-body">
            <p class="form-hint">Final Grade is auto-computed: (Prelim + Midterm + Final) ÷ 3</p>
            <form method="POST" action="">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="form-grid">
                    <div class="form-group" style="grid-column:span 3">
                        <label>Subject Name</label>
                        <input type="text" name="subject" id="edit_subject" required>
                    </div>
                    <div class="form-group">
                        <label>Prelim</label>
                        <input type="number" name="prelim" id="edit_prelim" min="0" max="100" required>
                    </div>
                    <div class="form-group">
                        <label>Midterm</label>
                        <input type="number" name="midterm" id="edit_midterm" min="0" max="100" required>
                    </div>
                    <div class="form-group">
                        <label>Final Exam</label>
                        <input type="number" name="final" id="edit_final" min="0" max="100" required>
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
            <p style="color:var(--text);font-size:14px;margin-bottom:6px;">Delete grade record for:</p>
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
function openEditModal(g) {
    document.getElementById('edit_id').value      = g.id;
    document.getElementById('edit_subject').value = g.subject;
    document.getElementById('edit_prelim').value  = g.prelim;
    document.getElementById('edit_midterm').value = g.midterm;
    document.getElementById('edit_final').value   = g.final;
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
    if (e.key === 'Escape') ['addModal','editModal','deleteModal'].forEach(closeModal);
});
</script>

<?php include 'footer.php'; ?>
