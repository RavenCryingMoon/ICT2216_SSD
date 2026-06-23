window.postLoginRedirect = window.location.href;

// ── Modal ────────────────────────────────────────────────────────────────────
const openBtn  = document.getElementById('openNewThread');
const modal    = document.getElementById('commModal');
const overlay  = document.getElementById('commOverlay');
const closeBtn = document.getElementById('closeCommModal');

function openCommModal()  { if (modal) { modal.style.display = 'block'; overlay.style.display = 'block'; } }
function closeCommModal() { if (modal) { modal.style.display = 'none';  overlay.style.display = 'none';  } }

if (openBtn)  openBtn.addEventListener('click', openCommModal);
if (closeBtn) closeBtn.addEventListener('click', closeCommModal);
if (overlay)  overlay.addEventListener('click', closeCommModal);
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeCommModal(); });

// ── Category filter (category cards ↔ filter bar, bidirectional) ─────────────
const filterBar    = document.getElementById('commFilter');
const postList     = document.getElementById('commPostList');
const categoryGrid = document.getElementById('categoryGrid');

function applyFilter(cat) {
    filterBar.querySelectorAll('.comm-filter-btn').forEach(b =>
        b.classList.toggle('active', b.dataset.cat === cat));
    categoryGrid.querySelectorAll('.forum-card').forEach(card =>
        card.classList.toggle('active', card.dataset.cat === cat));
    postList.querySelectorAll('.comm-post-card').forEach(card => {
        card.style.display = (!cat || card.dataset.cat === cat) ? '' : 'none';
    });
}

filterBar.addEventListener('click', e => {
    const btn = e.target.closest('.comm-filter-btn');
    if (btn) applyFilter(btn.dataset.cat);
});

categoryGrid.addEventListener('click', e => {
    const card = e.target.closest('.forum-card');
    if (!card) return;
    const alreadyActive = card.classList.contains('active');
    applyFilter(alreadyActive ? '' : card.dataset.cat);
    document.getElementById('threadFeed').scrollIntoView({ behavior: 'smooth', block: 'start' });
});

categoryGrid.querySelectorAll('.forum-card').forEach(card => {
    card.addEventListener('keydown', e => {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); card.click(); }
    });
});

// ── Create post ───────────────────────────────────────────────────────────────
const newPostForm = document.getElementById('commNewPostForm');
if (newPostForm) {
    newPostForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const fd = new FormData(newPostForm);
        fd.append('action', 'createpost');
        fetch('forum_process.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                const msg = document.getElementById('commPostResult');
                msg.className = 'comm-form-message ' + (data.success ? 'success' : 'error');
                msg.textContent = data.success ? 'Thread posted! Refreshing...' : data.message;
                if (data.success) setTimeout(() => location.reload(), 1200);
            })
            .catch(() => {
                const msg = document.getElementById('commPostResult');
                msg.className = 'comm-form-message error';
                msg.textContent = 'Error posting thread.';
            });
    });
}

// ── Delete post ───────────────────────────────────────────────────────────────
postList.querySelectorAll('.comm-post-delete').forEach(btn => {
    btn.addEventListener('click', function() {
        if (!confirm('Delete this thread and all its replies?')) return;
        const fd = new FormData();
        fd.append('action', 'deletepost');
        fd.append('public_id', this.dataset.publicid);
        fd.append('csrf_token', this.dataset.csrf);
        fetch('forum_process.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                if (data.success) this.closest('.comm-post-card').remove();
                else alert(data.message);
            });
    });
});
